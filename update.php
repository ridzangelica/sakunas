<?php
// Update dan Terminal, khusus admin. Server berjalan sebagai root: jaga pengamanannya.
include __DIR__.'/data.php';
session_save_path(dirname(__DIR__).'/.nas_sess');session_name('NAS');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Strict']);session_start();
$me=$_SESSION['u']??'';
if(!isset($auth_users[$me])){header('Location: index.php');exit;}
if(($roles[$me]??'admin')!=='admin'){http_response_code(403);exit('Khusus admin');}
include __DIR__.'/track.php';
if(!is_file(dirname(AKUN).'/aktifkan-admin'))exit('Update web dan Terminal nonaktif. Aktifkan dari Termux: touch ~/nas-data/aktifkan-admin');
$_SESSION['t']??=bin2hex(random_bytes(16));
$P='/data/data/com.termux/files/usr';
$H=dirname(__DIR__);$W="$H/nas-update";if(!is_dir($W))mkdir($W,0700);
$msg='';$out=null;$skrip='';
function h($s){return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE);}
function sh($a,&$o=null){$o=[];exec(implode(' ',array_map('escapeshellarg',$a)).' 2>&1',$o,$c);return $c===0;}
function boleh($n){return preg_match('/^([a-z0-9_-]+\.php|theme\.js|manifest\.json|icon-\d+\.png|install\.sh|README\.md|LICENSE)$/',$n)&&!preg_match('/^config/',$n);}
function kode($d){$r=[];foreach(scandir($d) as $f)if(boleh($f)&&!in_array($f,['install.sh','README.md','LICENSE'],true)&&is_file("$d/$f"))$r[]=$f;return $r;}
function cadangan($W){$c=glob("$W/cadangan-*",GLOB_ONLYDIR)?:[];rsort($c);return $c;}
function salin($dari,$ke){foreach(kode($dari) as $f)if(!copy("$dari/$f","$ke/$f.baru")||!rename("$ke/$f.baru","$ke/$f"))return false;return true;}

function pasang($zip,$W,$P){
  if(!sh(["$P/bin/7z",'l','-slt','--',$zip],$o))return 'Zip tidak bisa dibaca';
  $isi=false;$nama=[];
  foreach($o as $l){if($l==='----------')$isi=true;elseif($isi&&strpos($l,'Path = ')===0)$nama[]=substr($l,7);}
  if(!$nama)return 'Zip kosong';
  foreach($nama as $n)if(!boleh($n))return "Ditolak, ada file yang tidak dikenal: $n";
  $s="$W/tmp-".bin2hex(random_bytes(6));mkdir($s,0700);
  $err='';
  if(!sh(["$P/bin/7z",'x',"-o$s",'--',$zip]))$err='Gagal mengekstrak';
  foreach($err?[]:$nama as $n){
    if(is_link("$s/$n")||!is_file("$s/$n")){$err="File tidak valid: $n";break;}
    if(substr($n,-4)==='.php'&&!sh(["$P/bin/php",'-l',"$s/$n"])){$err="Kode error di $n, update dibatalkan";break;}
  }
  if(!$err){
    $c="$W/cadangan-".date('Ymd-His');@mkdir($c,0700);
    if(!salin(__DIR__,$c))$err='Gagal membuat cadangan';
    elseif(!salin($s,__DIR__))$err='Gagal menyalin, pakai tombol Kembalikan';
    else foreach(array_slice(cadangan($W),5) as $lama)sh(["$P/bin/rm",'-rf','--',$lama]);
  }
  sh(["$P/bin/rm",'-rf','--',$s]);
  return $err;
}

$terbuka=($_SESSION['buka']??0)>time();
if($_SERVER['REQUEST_METHOD']==='POST'&&hash_equals($_SESSION['t'],(string)($_POST['t']??''))){
  $a=$_POST['a']??'';
  if($a==='buka'){
    if(password_verify($_POST['pw']??'',$auth_users[$me])){$_SESSION['buka']=time()+300;$_SESSION['salah']=0;$terbuka=true;logx('buka Update/Terminal');}
    else{sleep(2);logx('password Terminal SALAH');$msg='Password salah';
      if(($_SESSION['salah']=($_SESSION['salah']??0)+1)>=5){session_destroy();header('Location: index.php');exit;}}
  }
  elseif($a==='kunci'){unset($_SESSION['buka']);$terbuka=false;}
  elseif(!$terbuka)$msg='Terkunci, masukkan password lagi';
  elseif($a==='update'){
    $n=basename($_FILES['zip']['name']??'');$tmp=$_FILES['zip']['tmp_name']??'';
    $zip="$W/".date('Ymd-His').'.zip';
    if(!$tmp||!preg_match('/\.zip$/i',$n)||!move_uploaded_file($tmp,$zip))$msg='Pilih file .zip';
    else{$msg=pasang($zip,$W,$P)?:'Update terpasang';logx("update $n: $msg");}
  }
  elseif($a==='kembali'){
    $c=cadangan($W)[0]??null;
    if(!$c)$msg='Belum ada cadangan';
    else{$msg=salin($c,__DIR__)?'Dikembalikan ke versi sebelum update terakhir':'Gagal mengembalikan';logx($msg);}
  }
  elseif($a==='run'){
    $skrip=str_replace("\r",'',(string)($_POST['skrip']??''));
    if(trim($skrip)!==''){
      logx('terminal: '.substr($skrip,0,200));
      session_write_close();set_time_limit(0);
      $f=tempnam($W,'run');$hasil="$f.out";file_put_contents($f,$skrip);
      $env="HOME=".escapeshellarg($H)." PREFIX=$P PATH=$P/bin:/system/bin:/system/xbin";
      exec("cd ".escapeshellarg($H)." && $env $P/bin/timeout -k 5 60 $P/bin/bash ".escapeshellarg($f)." </dev/null >".escapeshellarg($hasil)." 2>&1",$x,$kd);
      $out=(string)file_get_contents($hasil,false,null,max(0,filesize($hasil)-100000));
      $out.="\n[selesai, kode $kd".($kd===124?' - dihentikan setelah 60 detik':'').']';
      @unlink($f);@unlink($hasil);
    }
  }
}
?><!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Update · <?=NAMA?></title>
<style>body{font-family:sans-serif;margin:12px}.c{background:var(--card,#fff);border-radius:14px;padding:12px;margin-bottom:8px}input,button,textarea{font:inherit;padding:8px;margin:3px 0;max-width:100%}
textarea{box-sizing:border-box;width:100%;min-height:160px;font-family:monospace;font-size:13px;background:#000;color:#8f8;border-radius:10px}pre{background:#000;color:#ddd;padding:10px;border-radius:10px;white-space:pre-wrap;word-break:break-all;max-height:50vh;overflow:auto;font-size:12px}</style>
<?php ui('home'); ?></head><body>
<div class="c"><a href="settings.php">← Pengaturan</a> · <b>Update &amp; Terminal</b></div>
<?php if($msg): ?><div class="c"><?=h($msg)?></div><?php endif ?>
<?php $tk='<input type="hidden" name="t" value="'.$_SESSION['t'].'">'; if(!$terbuka): ?>
<form method="post" class="c"><?=$tk?><input type="hidden" name="a" value="buka">Masukkan password untuk membuka<br>
<input type="password" name="pw" required> <button>Buka</button></form>
<?php else: ?>
<form method="post" enctype="multipart/form-data" class="c" onsubmit="return confirm('Pasang update ini?')"><?=$tk?><b>Update</b><br>
<input type="file" name="zip" accept=".zip" required> <button name="a" value="update">Pasang</button></form>
<form method="post" class="c" onsubmit="return confirm('Kembalikan versi sebelumnya?')"><?=$tk?><button name="a" value="kembali">↩ Kembalikan versi sebelumnya</button>
<div>Cadangan: <?=count(cadangan($W))?></div></form>
<form method="post" class="c"><?=$tk?><b>Terminal</b> (root, maks. 60 detik)
<textarea name="skrip" placeholder="ls -l" spellcheck="false" autocapitalize="none" autocomplete="off" required><?=h($skrip)?></textarea>
<button name="a" value="run">▶ Jalankan</button>
<?php if($out!==null): ?><pre><?=h($out)?></pre><?php endif ?></form>
<form method="post" class="c"><?=$tk?><button name="a" value="kunci">🔒 Kunci sekarang</button></form>
<?php endif ?>
</body></html>
