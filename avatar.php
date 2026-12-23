<?php
include __DIR__.'/data.php';
session_save_path(dirname(__DIR__).'/.nas_sess');session_name('NAS');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Strict']);session_start();
$ok=isset($auth_users[$_SESSION['u']??'']);session_write_close();
$n=(string)($_GET['u']??'');
$f=AKUN.'/avatar/'.$n;
if(!$ok||!preg_match('/^[a-z0-9_-]{1,20}$/',$n)||!is_file($f)){http_response_code(404);exit;}
header('Content-Type: '.(getimagesize($f)['mime']??'image/jpeg'));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=86400');
readfile($f);
