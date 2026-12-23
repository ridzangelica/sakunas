<?php
// Data akun disimpan terpisah dari kode: ~/nas-data/akun (jangan di-push)
if(!defined('AKUN')){
  define('AKUN',dirname(__DIR__).'/nas-data/akun');
  if(!is_dir(AKUN.'/avatar'))@mkdir(AKUN.'/avatar',0700,true);
  if(!is_file(AKUN.'/users.json')){
    // pindahan dari versi lama. File lama disalin, tidak dihapus
    $lama=dirname(__DIR__).'/.nas_users.json';$isi=null;
    if(is_file($lama))$isi=(string)file_get_contents($lama);
    elseif(is_file(__DIR__.'/config.php')){
      $auth_users=[];$roles=[];include __DIR__.'/config.php';
      $U=[];foreach($auth_users as $n=>$h)$U[$n]=['h'=>$h,'r'=>$roles[$n]??'admin'];
      if($U)$isi=json_encode($U);
    }
    if($isi!==null){
      foreach(glob(dirname(__DIR__).'/.nas_avatar/*')?:[] as $f)@copy($f,AKUN.'/avatar/'.basename($f));
      $t=AKUN.'/users.'.bin2hex(random_bytes(4));
      if(file_put_contents($t,$isi)===false||!rename($t,AKUN.'/users.json')){http_response_code(500);exit('Gagal memindahkan data akun');}
    }
  }
}
if(!defined('NAMA')){
  $d=dirname(AKUN);
  define('NAMA',htmlspecialchars(trim((string)@file_get_contents("$d/nama.txt"))?:'SakuNAS',ENT_QUOTES));
  $z=trim((string)@file_get_contents("$d/zona.txt"));
  if(!in_array($z,timezone_identifiers_list(),true))$z='Asia/Jakarta';
  define('ZONA',$z);
}
$U=json_decode((string)@file_get_contents(AKUN.'/users.json'),true)?:[];
$auth_users=[];$roles=[];
foreach($U as $n=>$x){$auth_users[$n]=$x['h'];$roles[$n]=$x['r'];}
