<?php
$of=dirname(__DIR__).'/.nas_online.json';
if(isset($_SESSION['u'],$auth_users[$_SESSION['u']])){
  $on=json_decode((string)@file_get_contents($of),true)?:[];
  $on[substr(hash('sha256',session_id()),0,12)]=['u'=>$_SESSION['u'],'ip'=>$_SERVER['REMOTE_ADDR'],'ua'=>$_SERVER['HTTP_USER_AGENT']??'','t'=>time()];
  $on=array_filter($on,function($x){return $x['t']>time()-300;});
  file_put_contents($of,json_encode($on),LOCK_EX);
}
function logx($t,$u=null){
  $f=dirname(__DIR__).'/.nas_log';
  $l=is_file($f)?array_slice(file($f),-499):[];
  $l[]=date('d/m H:i').' '.($u??$_SESSION['u']??'-').' '.str_replace(["\r","\n"],' ',$t)."\n";
  file_put_contents($f,implode('',$l),LOCK_EX);
}
date_default_timezone_set(ZONA);
// hapus isi Sampah yang lebih dari 30 hari, dicek paling sering sejam sekali
function bersihSampah(){
  $m=dirname(__DIR__).'/.nas_bersih';
  if(is_file($m)&&filemtime($m)>time()-3600)return;
  touch($m);
  foreach(glob(dirname(__DIR__).'/drives/*')?:[] as $d){
    $tr="$d/.sampah";
    if(is_link($tr)||!is_dir($tr))continue;
    foreach(array_diff(scandir($tr),['.','..']) as $f){
      if(!preg_match('/^(\d{10})_/',$f,$g)||(int)$g[1]>time()-30*86400)continue;
      exec('/data/data/com.termux/files/usr/bin/rm -rf -- '.escapeshellarg("$tr/$f"));
      logx("sampah otomatis dihapus: $f",'sistem');
    }
  }
}
bersihSampah();
function foto($n){
  $f=AKUN."/avatar/$n";
  $isi=is_file($f)?'<img src="avatar.php?u='.rawurlencode($n).'&amp;v='.filemtime($f).'" alt="">':htmlspecialchars(strtoupper(substr($n,0,1)));
  return '<span class="av" style="background:hsl('.(crc32($n)%360).',55%,42%)">'.$isi.'</span>';
}
function lencana($r){
  [$nama,$warna]=['admin'=>['Admin','#d93025'],'editor'=>['Editor','#1a73e8'],'viewer'=>['Lihat saja','#188038']][$r]??[$r,'#5f6368'];
  return '<span style="display:inline-block;padding:2px 10px;border-radius:20px;font-size:12px;font-weight:700;color:#fff;background:'.$warna.'">'.htmlspecialchars($nama).'</span>';
}
function ui($w){
  echo <<<'H'
<meta name="color-scheme" content="dark light"><meta name="theme-color" content="#000000">
<link rel="manifest" href="manifest.json"><link rel="icon" href="icon-192.png"><link rel="apple-touch-icon" href="icon-192.png">
<meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-capable" content="yes">
<style>@view-transition{navigation:auto}</style>
<script>(function(){var t='dark';try{if(JSON.parse(localStorage.nas||'{}').th==='light')t='light'}catch(e){}var h=document.documentElement;h.style.colorScheme=t;h.className=t==='dark'?'dark':'';document.querySelector('meta[name=color-scheme]').content=t})()</script>
H;
  echo "<script src=theme.js></script>";
  $f="wp_$w.jpg";
  if(is_file(__DIR__."/$f")) echo "<style>body{background:url($f?".filemtime(__DIR__."/$f").") center/cover fixed!important}</style>";
}
