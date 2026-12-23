<?php
// Bagian bersama halaman Pengguna, khusus admin
$kunci=fopen(dirname(__DIR__).'/.nas_users.lock','c');flock($kunci,LOCK_EX);
include __DIR__.'/data.php';
session_save_path(dirname(__DIR__).'/.nas_sess');
session_name('NAS');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Strict']);
session_start();
$me=$_SESSION['u']??'';
$db=AKUN.'/users.json';
if(!isset($auth_users[$me])){header('Location: index.php');exit;}

$U=json_decode((string)@file_get_contents($db),true)?:[];
if(($U[$me]['r']??'')!=='admin'){http_response_code(403);exit('Khusus admin');}
$_SESSION['t']??=bin2hex(random_bytes(16));
$msg='';$siapa='';$baik=false;
$AV=AKUN.'/avatar';
if($_SERVER['REQUEST_METHOD']==='POST'&&hash_equals($_SESSION['t'],$_POST['t']??'')){
  $n=strtolower(trim($_POST['n']??''));$p=$_POST['p']??'';$r=$_POST['r']??'';
  $up=$_FILES['foto']??null;$ada=$up&&$up['error']!==UPLOAD_ERR_NO_FILE;
  if(!preg_match('/^[a-z0-9_-]{1,20}$/',$n))$msg='Username: huruf kecil, angka, - atau _';
  elseif(isset($_POST['baru'])&&isset($U[$n]))$msg='Username sudah dipakai';
  elseif(isset($_POST['del'])){
    if($n===$me)$msg='Tidak bisa menghapus akun sendiri';
    else{unset($U[$n]);@unlink("$AV/$n");$msg="$n dihapus";$baik=true;}
  }
  elseif(!in_array($r,['admin','editor','viewer'],true))$msg='Hak akses tidak valid';
  elseif($n===$me&&$r!=='admin')$msg='Tidak bisa menurunkan hak akun sendiri';
  elseif($p===''&&!isset($U[$n]))$msg='Akun baru wajib diisi password';
  elseif($p!==''&&strlen($p)<8)$msg='Password minimal 8 karakter';
  elseif($ada&&($up['error']!==UPLOAD_ERR_OK||$up['size']>5*1048576||!in_array(@getimagesize($up['tmp_name'])['mime']??'',['image/jpeg','image/png','image/webp','image/gif'],true)))$msg='Foto harus JPG, PNG, WEBP, atau GIF, maksimal 5 MB';
  else{
    $U[$n]=['h'=>$p===''?$U[$n]['h']:password_hash($p,PASSWORD_DEFAULT),'r'=>$r];
    $msg="$n disimpan";$baik=true;
    if(isset($_POST['hapusfoto']))@unlink("$AV/$n");
    if($ada){
      if(!is_dir($AV))mkdir($AV,0700);
      if(!move_uploaded_file($up['tmp_name'],"$AV/$n")){$msg="Data $n disimpan, tapi foto gagal diunggah";$baik=false;}
    }
  }
  // wajib tersisa minimal 1 admin
  if(!in_array('admin',array_column($U,'r'),true)){$U=json_decode(file_get_contents($db),true);$msg='Harus ada minimal 1 admin';$baik=false;}
  else file_put_contents($db,json_encode($U),LOCK_EX);
  $siapa=isset($_POST['baru'])?'+':$n;
}
function pesan($k){global $msg,$siapa,$baik;if($msg&&$siapa===$k)echo '<div class="ps" style="color:'.($baik?'#34a853':'#ea4335').'">'.($baik?'✔ ':'✖ ').htmlspecialchars($msg).'</div>';}
$roleName=['admin'=>'Admin','editor'=>'Editor','viewer'=>'Lihat saja'];
function opt($all,$cur){foreach($all as $k=>$v)echo "<option value=$k".($k==$cur?' selected':'').">$v</option>";}
include __DIR__.'/track.php';
function dev($ua){
  $os='Lainnya';foreach(['Android','iPhone','iPad','Windows','Mac OS','Linux'] as $x)if(stripos($ua,$x)!==false){$os=$x;break;}
  $br='Browser';foreach(['Edg'=>'Edge','OPR'=>'Opera','SamsungBrowser'=>'Samsung Internet','Firefox'=>'Firefox','Chrome'=>'Chrome','Safari'=>'Safari'] as $k=>$v)if(strpos($ua,$k)!==false){$br=$v;break;}
  return "$os · $br";
}
flock($kunci,LOCK_UN);
function kepala($judul,$balik,$ke){ ?><!doctype html>
<title><?=$judul?> · <?=NAMA?></title>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<style>body{font-family:sans-serif;background:#f1f3f4;margin:12px}.c{background:#fff;border-radius:14px;padding:12px;margin-bottom:8px}input,select,button{font:inherit;padding:8px;margin:3px 0;max-width:100%}.ket{font-size:12px;opacity:.65}.on{display:flex;gap:10px;align-items:center;margin-top:10px}h4{margin:12px 4px 8px}.ps{margin-top:6px;font-weight:700}
summary{cursor:pointer;list-style:none;display:flex;align-items:center;gap:10px}summary::-webkit-details-marker{display:none}
.u+.u{border-top:1px solid #8883;margin-top:10px;padding-top:10px}.nm{flex:1;min-width:0}.mn{display:flex;color:inherit;text-decoration:none;font-weight:700}.tb{border:1px solid #8886;border-radius:12px;padding:6px 10px;font-size:14px}
.av{width:40px;height:40px;flex:none;border-radius:50%;display:grid;place-items:center;overflow:hidden;color:#fff;font-weight:700}.av img{width:100%;height:100%;object-fit:cover}
.u form,.c form{padding:8px 0 0;margin:0;box-shadow:none;background:none!important}.c input:not([type=checkbox]),.c select{box-sizing:border-box;width:100%}</style>
<?php ui('home'); ?>
<div class="c"><a href="<?=$ke?>">← <?=$balik?></a> · <b><?=$judul?></b></div>
<?php }
