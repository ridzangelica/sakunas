<?php
include __DIR__.'/data.php';
session_save_path(dirname(__DIR__).'/.nas_sess');session_name('NAS');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Strict']);session_start();
$me=$_SESSION['u']??'';
if(!isset($auth_users[$me])){header('Location: index.php');exit;}
include __DIR__.'/track.php';
$adm=($roles[$me]??'admin')==='admin';
$_SESSION['t']??=bin2hex(random_bytes(16));
$msg='';
$power='';
if($adm&&$_SERVER['REQUEST_METHOD']==='POST'&&hash_equals($_SESSION['t'],$_POST['t']??'')&&isset($_POST['power'])){
  if(password_verify($_POST['pw']??'',$auth_users[$me])){$power=$_POST['power']==='off'?'off':'reboot';$msg=$power=='off'?'Mematikan tablet…':'Restart tablet…';}
  else{sleep(2);$msg='Password salah';}
}
elseif($adm&&$_SERVER['REQUEST_METHOD']==='POST'&&hash_equals($_SESSION['t'],$_POST['t']??'')){
  $w=($_POST['w']??'')==='login'?'login':'home';$f=__DIR__."/wp_$w.jpg";
  if(isset($_POST['del'])){@unlink($f);$msg='Wallpaper dihapus';}
  else{
    $tmp=$_FILES['img']['tmp_name']??'';$i=$tmp?@getimagesize($tmp):false;
    $msg=$i&&in_array($i[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP])&&move_uploaded_file($tmp,$f)?'Wallpaper dipasang':'Gagal: pakai JPG, PNG, atau WEBP';
  }
}
function h($s){return htmlspecialchars((string)$s,ENT_QUOTES);}
function prop($k){return trim((string)shell_exec("/system/bin/getprop $k"));}
if(isset($_GET['info'])){
  session_write_close();
function sis($c){return (string)shell_exec('env -u LD_LIBRARY_PATH -u LD_PRELOAD /system/bin/'.$c.' 2>/dev/null');}
function baca($f){return trim((string)@file_get_contents($f));}
function gb($b){return round($b/1073741824,1).' GB';}
$tt='Tidak diketahui';
preg_match('/MemTotal:\s+(\d+)/',baca('/proc/meminfo'),$mt);preg_match('/MemAvailable:\s+(\d+)/',baca('/proc/meminfo'),$ma);
$ram=$mt?gb($mt[1]*1024).($ma?'<small>'.gb($ma[1]*1024).' kosong</small>':''):$tt;
$dt=@disk_total_space('/data');$int=$dt?gb($dt).'<small>'.gb(disk_free_space('/data')).' kosong</small>':$tt;
$bp='/sys/class/power_supply/battery/';
$mah=(int)baca($bp.'charge_full_design')?:(int)baca($bp.'charge_full');$mah=$mah>100000?intdiv($mah,1000):$mah;
if($mah<500&&preg_match('/Capacity:\s*(\d+)/',sis('dumpsys batterystats'),$g))$mah=(int)$g[1];
$persen=baca($bp.'capacity');
$bat=($persen!==''?(int)$persen.'%':$tt).($mah>=500?"<small>$mah mAh</small>":'');
$net=[];$ip=[];
if(preg_match_all('/^\d+:\s+((?:wlan|eth)\d+)\s+inet\s+([\d.]+)/m',sis('ip -4 -o addr'),$g,PREG_SET_ORDER))foreach($g as $x){
  $ip[]=$x[2];
  if($x[1][0]==='e')$net[]='Ethernet';
  else{$ssid=preg_match('/mWifiInfo.*?SSID: (.*?), BSSID/',sis('dumpsys wifi'),$w)?trim($w[1],'" '):'';$net[]='WiFi'.($ssid!==''&&$ssid!=='<unknown ssid>'?'<small>'.htmlspecialchars($ssid).'</small>':'<small>nama tidak diketahui</small>');}
}
$gpu=preg_match('/GLES:\s*([^,\n]+),\s*([^,\n]+)/',sis('dumpsys SurfaceFlinger'),$g)?htmlspecialchars(trim($g[2])).'<small>'.htmlspecialchars(trim($g[1])).'</small>':$tt;
  $box=['RAM'=>$ram,'Internal'=>$int,'Baterai'=>$bat];
  if($adm)$box+=['Jaringan'=>$net?implode('',$net):'Tidak terhubung','IP lokal'=>$ip?implode('<br>',$ip):$tt];
  $h='';foreach($box as $k=>$v)$h.="<div><span>$k</span><b>$v</b></div>";
  header('Content-Type: application/json');
  echo json_encode(['gpu'=>trim(html_entity_decode(strip_tags(str_replace('<small>',' · ',$gpu)))),'box'=>$h],JSON_INVALID_UTF8_SUBSTITUTE);exit;
}
function row($k,$v){echo '<div><b>'.h($k).'</b>: '.h($v).'</div>';}
if($power){logx($power=='off'?'matikan tablet':'restart tablet');exec('(sleep 3; /system/bin/reboot'.($power=='off'?' -p':'').') >/dev/null 2>&1 &');}
?><!doctype html>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<style>body{font-family:sans-serif;margin:12px}.c{background:var(--card,#fff);border-radius:14px;padding:12px;margin-bottom:8px}input,select,button{font:inherit;padding:8px;margin:3px 0;max-width:100%}a{color:var(--ac)}pre{overflow:auto;font-size:12px}summary{font-weight:700}details.c{margin:0}.g{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin-bottom:10px}.g details[open]{grid-column:1/-1}.g summary{list-style:none;text-align:center;font-size:15px}.bar{height:10px;background:#8883;border-radius:9px;overflow:hidden}.bar i{display:block;height:100%;background:var(--ac)}.g.sub{display:block}.g.sub>:not(.on){display:none}.g.sub summary{pointer-events:none;margin-bottom:8px}.tm{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}.tm label{display:block;min-width:0}.tm select,.tm input{display:block;width:100%;height:44px;box-sizing:border-box;margin-top:4px}.info{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:10px}.info>div{background:#8882;border-radius:14px;padding:10px 6px;text-align:center;min-width:0;overflow-wrap:anywhere}.info span{display:block;font-size:12px;opacity:.65;margin-bottom:4px}.info small{display:block;font-weight:400;font-size:11px;opacity:.75}#back{display:none;margin-bottom:8px}</style>
<?php ui('home'); ?>
<div class="c"><b>Pengaturan</b> <?=h($msg)?></div>
<button type="button" id="back">← Kembali</button>
<div class="g">
<details class="c"><summary>🎨<br>Tema</summary>
<div class="tm"><label><b>Warna</b><select id="th"><option value="dark">Hitam</option><option value="light">Terang</option></select>
</label>
<label><b>Aksen</b><input type="color" id="ac"></label>
<label><b>Refresh</b><select id="iv"><option value="3">Refresh 3 dtk</option><option value="5">5 dtk</option><option value="15">15 dtk</option></select></label></div>
<?php if($adm): ?><hr><b>Wallpaper</b><br>
<?php foreach(['login'=>'Login','home'=>'Beranda'] as $k=>$v): ?>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="t" value="<?=$_SESSION['t']?>"><input type="hidden" name="w" value="<?=$k?>">
<b><?=$v?></b><br><input type="file" name="img" accept="image/*"><button>Pasang</button><button name="del" value="1">Hapus</button></form>
<?php endforeach ?>
<?php endif ?></details>
<?php if($adm): ?>

<a class="c" style="text-align:center;text-decoration:none;margin:0;font-weight:700" href="users.php">👥<br>Pengguna</a>
<a class="c" style="text-align:center;text-decoration:none;margin:0;font-weight:700" href="update.php">🔄<br>Update &amp; Terminal</a>
<details class="c"><summary>🌐<br>Jaringan</summary><pre><?=h(shell_exec('/system/bin/ip -4 -o addr 2>&1'))?></pre><b>Tailscale</b><pre><?=h(shell_exec('/data/data/com.termux/files/usr/bin/tailscale --socket=/data/adb/tailscale/tailscaled.sock status 2>&1'))?></pre></details>
<?php endif ?>
<details class="c"><summary>📱<br>Tentang Perangkat</summary><?php
$ci=(string)@file_get_contents('/proc/cpuinfo');
preg_match('/^Hardware\s*:\s*(.+)$/m',$ci,$hw);
row('Perangkat',prop('ro.product.manufacturer').' '.prop('ro.product.model'));
row('Android',prop('ro.build.version.release'));
row('Kernel',php_uname('r'));
row('Arsitektur',php_uname('m'));
row('CPU',$hw[1]??'-');
echo '<div><b>GPU</b>: <span id="gpu">memuat…</span></div>';
row('Core',preg_match_all('/^processor/m',$ci));
echo '<div class="info" id="info"></div>';
?></details>
<details class="c"><summary>ℹ️<br>Tentang NAS</summary><?php $log=[
'2.0.2'=>['Lisensi diganti menjadi All Rights Reserved'],
'2.0.1'=>['Nama pemegang lisensi menjadi ridzangelica','Alamat GitHub di README diisi'],
'2.0'=>['Rilis publik pertama dengan nama SakuNAS','Nama server dan zona waktu bisa diatur','Update web dan Terminal nonaktif secara bawaan','README dan lisensi MIT'],
'1.11 (development)'=>['Data akun dipisah ke folder nas-data','Nama server menjadi labubu','Halaman Pengguna dipisah: daftar, tambah pengguna, dan status login','Pemasangan baru langsung diminta membuat akun admin','Harus selalu ada minimal 1 admin','Username yang sudah dipakai tidak bisa ditambahkan lagi'],
'1.10 (development)'=>['Jam dan tanggal pindah ke sebelah nama NAS di Beranda','Foto profil, username, dan role tampil di Beranda','Role diberi warna: Admin merah, Editor biru, Lihat saja hijau','Warna role juga tampil di daftar Pengguna'],
'1.9'=>['Daftar pengguna diringkas jadi satu kotak','Tombol Edit di tiap pengguna, dengan Simpan, Batal, dan Hapus','Logo profil: huruf awal berwarna atau foto sendiri','Status login jadi satu baris, ketuk untuk detail','Form tambah pengguna muncul setelah diketuk'],
'1.8'=>['Spesifikasi menjadi Tentang Perangkat, berisi info RAM, penyimpanan, baterai, jaringan, IP, dan GPU','Status login digabung ke halaman Pengguna'],
'1.7'=>['Panel Tema dirapikan','Penyimpanan dihapus dari Spesifikasi','Ikon Daya diperbaiki','Menu bawah tidak terpotong','Keterangan password di Pengguna','Info perangkat di halaman Pengguna'],
'1.6'=>['Wallpaper digabung ke panel Tema','Update lewat web dengan cadangan dan tombol Kembalikan','Terminal untuk menjalankan skrip (khusus admin, pakai password)','Menu bawah melayang berbentuk kapsul'],
'1.5'=>['Tampilan desktop dengan menu samping','Kilatan putih saat pindah halaman dikurangi','Penampil foto dan video dengan geser','Urutkan file: nama, tanggal, ukuran','Bisa dipasang di layar utama HP','Pulihkan file dari Sampah','Jam dan tanggal di Beranda','Peringatan penyimpanan penuh hilang setelah 10 detik'],
'1.4'=>['Tombol di atas Beranda dihapus, Keluar pindah ke Pengaturan','Upload menampilkan persen, kecepatan, sisa waktu, dan tombol Batal','Sampah dihapus otomatis setelah 30 hari','Changelog di Tentang NAS','Perbaikan tampilan file setelah upload'],
'1.3'=>['Thumbnail foto dan video','Tampilan Daftar dan Grid','Panel Pengaturan dibuka sebagai halaman sendiri','Perbaikan kotak cari','Keamanan: blokir symlink keluar drive, batas percobaan login','Server PHP hidup lagi otomatis jika mati'],
'1.1'=>['Peringatan di Beranda: penyimpanan penuh, baterai panas atau lemah','Log aktivitas untuk admin','Restart dan matikan perangkat dari web, dengan password','Menu bawah Beranda, File, Pengaturan','Tombol aksi file muncul setelah file dipilih','Pengaturan berbentuk kartu'],
'1.0'=>['Halaman login dan dashboard CPU, RAM, penyimpanan, baterai','File manager: salin, potong, tempel, ganti nama, hapus, ZIP, 7z, ekstrak','Kelola pengguna: Admin, Editor, Lihat saja','Preview foto, video, musik dan progres upload','Sampah untuk file yang dihapus','Tema hitam aksen biru, wallpaper login dan beranda','Spesifikasi, jaringan, daftar login, dan Tentang NAS','Auto-start setelah reboot'],
];
row('Nama',html_entity_decode(NAMA,ENT_QUOTES));row('Versi',array_key_first($log));row('PHP',PHP_VERSION);row('Dibuat oleh','ridz & Claude');
echo '<h4>Changelog</h4>';
foreach($log as $v=>$items){echo '<b>Versi '.h($v).'</b><ul>';foreach($items as $i)echo '<li>'.h($i).'</li>';echo '</ul>';} ?></details>
<?php if($adm): ?>
<details class="c"><summary>📜<br>Log aktivitas</summary><pre><?=h(implode('',array_reverse(array_slice(@file(dirname(__DIR__).'/.nas_log')?:[],-100))))?></pre></details>
<details class="c"><summary>🔌<br>Daya</summary><form method="post" onsubmit="return confirm('Yakin?')"><input type="hidden" name="t" value="<?=$_SESSION['t']?>">
<input type="password" name="pw" placeholder="Password kamu" required><br><button name="power" value="reboot">Restart</button> <button name="power" value="off">Matikan</button></form></details>
<?php endif ?>
</div>
<form method="post" action="index.php" id="out"><button name="logout" style="width:100%;margin-top:10px">Keluar</button></form>
<script>
let dimuat=false;
async function info(){if(dimuat)return;dimuat=true;const gp=document.getElementById('gpu');
try{const d=await(await fetch('settings.php?info=1')).json();gp.textContent=d.gpu;document.getElementById('info').innerHTML=d.box}catch(e){dimuat=false;gp.textContent='gagal dimuat'}}
const g=document.querySelector('.g'),ds=[...g.querySelectorAll('details')],back=document.getElementById('back');
let inApp=false;
function page(){const d=ds[location.hash.slice(3)];g.classList.toggle('sub',!!d);back.style.display=d?'inline-block':'none';document.getElementById('out').hidden=!!d;
ds.forEach(x=>{x.open=x===d;x.classList.toggle('on',x===d)});if(d&&d.querySelector('#gpu'))info();scrollTo(0,0)}
ds.forEach((d,i)=>d.querySelector('summary').onclick=e=>{e.preventDefault();if(d.classList.contains('on'))return;inApp=true;location.hash='p-'+i});
back.onclick=()=>{if(inApp)history.back();else{history.replaceState(null,'',location.pathname);page()}};
addEventListener('hashchange',page);addEventListener('popstate',page);page();
let c={th:'dark',ac:'#1a73e8',iv:'5'};try{c={...c,...JSON.parse(localStorage.nas||'{}')}}catch(e){}
for(const k of ['th','ac','iv']){const e=document.getElementById(k);e.value=c[k];e.onchange=()=>{c[k]=e.value;try{localStorage.nas=JSON.stringify(c)}catch(x){}location.reload()}}
</script>
