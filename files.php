<?php
include __DIR__.'/data.php';
session_save_path(dirname(__DIR__).'/.nas_sess');
session_name('NAS');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Strict']);
session_start();
if(!isset($auth_users[$_SESSION['u']??''])){header('Location: index.php');exit;}
$_SESSION['t']??=bin2hex(random_bytes(16));
$ro=($roles[$_SESSION['u']]??'admin')==='viewer';
include __DIR__.'/track.php';
$B='/data/data/com.termux/files/usr/bin/';

$roots=[];
foreach(glob(dirname(__DIR__).'/drives/*')?:[] as $d) if($p=realpath($d)) $roots[basename($d)]=$p;
$r=$_REQUEST['r']??'';
$rel=trim($_REQUEST['p']??'','/');
$dir=null;
if(isset($roots[$r])){
  $x=realpath($roots[$r].'/'.$rel);
  if($x!==false&&is_dir($x)&&strpos($x.'/',$roots[$r].'/')===0) $dir=$x;
}
function h($s){return htmlspecialchars($s,ENT_QUOTES);}
function url($r,$p,$e=[]){return 'files.php?'.http_build_query(['r'=>$r,'p'=>$p]+$e);}
function size($b){foreach(['B','KB','MB','GB'] as $u){if($b<1024||$u=='GB')return round($b,1)." $u";$b/=1024;}}
function ok($n){return $n!==''&&$n!=='.'&&$n!=='..'&&strpos($n,'/')===false;}
function inside($f,$root){$x=realpath($f);return $x!==false&&strpos($x,$root.'/')===0;}
function run($a){exec(implode(' ',array_map('escapeshellarg',$a)).' 2>&1',$o,$c);return $c?implode(' ',array_slice($o,-3)):'';}

$mime=['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','gif'=>'image/gif','webp'=>'image/webp','mp4'=>'video/mp4','webm'=>'video/webm','mp3'=>'audio/mpeg','m4a'=>'audio/mp4','ogg'=>'audio/ogg'];
if($dir&&isset($_GET['view'])&&ok($v=$_GET['view'])&&is_file($f="$dir/$v")&&inside($f,$roots[$r])){
  $m=$mime[strtolower(pathinfo($v,PATHINFO_EXTENSION))]??null;
  if($m){
    session_write_close();
    $z=filesize($f);$a=0;$b=$z-1;
    if(preg_match('/bytes=(\d+)-(\d*)/',$_SERVER['HTTP_RANGE']??'',$g)){$a=(int)$g[1];if($g[2]!=='')$b=min($b,(int)$g[2]);http_response_code(206);header("Content-Range: bytes $a-$b/$z");}
    header("Content-Type: $m");header('Accept-Ranges: bytes');header('Content-Length: '.($b-$a+1));
    while(ob_get_level())ob_end_clean();
    $h=fopen($f,'rb');fseek($h,$a);$left=$b-$a+1;
    while($left>0&&!feof($h)){$d=fread($h,min(65536,$left));echo $d;$left-=strlen($d);flush();}
    exit;
  }
}
$tf=['jpg'=>'image2','jpeg'=>'image2','png'=>'image2','gif'=>'gif','webp'=>'webp_pipe','mp4'=>'mov','mov'=>'mov','3gp'=>'mov','webm'=>'matroska','mkv'=>'matroska'];
if($dir&&isset($_GET['thumb'])&&ok($v=$_GET['thumb'])&&is_file($f="$dir/$v")&&inside($f,$roots[$r])){
  session_write_close();
  $x=strtolower(pathinfo($v,PATHINFO_EXTENSION));
  if(!isset($tf[$x])){http_response_code(404);exit;}
  $cache=dirname(__DIR__).'/.nas_thumbs';if(!is_dir($cache))@mkdir($cache,0700);
  $out="$cache/".md5($f.'|'.filemtime($f).'|'.filesize($f)).'.jpg';
  if(!is_file($out)){
    // maksimal 2 ffmpeg bersamaan supaya tablet tidak berat
    $lock=null;
    foreach([0,1] as $i){$l=fopen("$cache/lock$i",'c');if(flock($l,LOCK_EX|LOCK_NB)){$lock=$l;break;}fclose($l);}
    if(!$lock){http_response_code(503);exit;}
    $video=in_array($tf[$x],['mov','matroska'],true);
    foreach($video?['1','0']:['0'] as $ss){
      $cmd=[$B.'ffmpeg','-nostdin','-v','error','-y','-protocol_whitelist','file','-f',$tf[$x]];
      if($tf[$x]==='image2')array_push($cmd,'-pattern_type','none');
      if($ss!=='0')array_push($cmd,'-ss',$ss);
      array_push($cmd,'-i',$f,'-frames:v','1','-vf','scale=320:320:force_original_aspect_ratio=increase,crop=320:320','-f','mjpeg',"$out.tmp");
      run($cmd);clearstatcache();
      if(@filesize("$out.tmp"))break;
    }
    // hasil kosong = gagal, disimpan agar tidak dicoba terus
    if(@filesize("$out.tmp"))rename("$out.tmp",$out);elseif(is_file($B.'ffmpeg')){@unlink("$out.tmp");touch($out);}
    flock($lock,LOCK_UN);clearstatcache();
  }
  if(!@filesize($out)){http_response_code(404);exit;}
  header('Content-Type: image/jpeg');header('Cache-Control: private, max-age=86400');header('Content-Length: '.filesize($out));
  readfile($out);exit;
}
if($dir&&isset($_GET['dl'])&&ok($_GET['dl'])&&is_file($f="$dir/".$_GET['dl'])&&inside($f,$roots[$r])){
  session_write_close();
  header('Content-Type: application/octet-stream');
  header("Content-Disposition: attachment; filename*=UTF-8''".rawurlencode($_GET['dl']));
  header('Content-Length: '.filesize($f));
  while(ob_get_level())ob_end_clean();
  readfile($f);exit;
}

if($dir&&!$ro&&$_SERVER['REQUEST_METHOD']==='POST'&&hash_equals($_SESSION['t'],$_POST['t']??'')){
  $a=$_POST['a']??'';$n=trim($_POST['n']??'');$e='';
  $sel=array_values(array_filter((array)($_POST['s']??[]),'ok'));
  $full=array_map(function($s)use($dir){return "$dir/$s";},$sel);
  if($a=='mkdir'&&ok($n)){if(!@mkdir("$dir/$n"))$e='Gagal membuat folder';}
  elseif($a=='copy'||$a=='cut'){$_SESSION['clip']=[$a,$full];}
  elseif($a=='paste'&&!empty($_SESSION['clip'])){
    [$m,$src]=$_SESSION['clip'];
    foreach($src as $s) $e.=run($m=='cut'?[$B.'mv','-n','--',$s,$dir]:[$B.'cp','-rn','--',$s,$dir]);
    unset($_SESSION['clip']);
  }
  elseif($a=='delete'){
    $tr=$roots[$r].'/.sampah';
    $af=dirname(__DIR__).'/.nas_asal.json';$asal=json_decode((string)@file_get_contents($af),true)?:[];$ubah=false;
    foreach($full as $s){
      if(basename($s)=='.sampah'||strpos("$s/","$tr/")===0)$e.=run([$B.'rm','-rf','--',$s]);
      else{@mkdir($tr);$nm=time().'_'.basename($s);$er=run([$B.'mv','-n','--',$s,"$tr/$nm"]);$e.=$er;if(!$er){$asal["$r/$nm"]=$rel;$ubah=true;}}
    }
  }
  if($a=='delete'&&!empty($ubah))file_put_contents($af,json_encode($asal),LOCK_EX);
  if($a=='restore'&&$dir===$roots[$r].'/.sampah'){
    $af=dirname(__DIR__).'/.nas_asal.json';$asal=json_decode((string)@file_get_contents($af),true)?:[];
    foreach($sel as $s){
      $to=realpath($roots[$r].'/'.($asal["$r/$s"]??''));
      if($to===false||!is_dir($to)||strpos($to.'/',$roots[$r].'/')!==0)$to=$roots[$r];
      $nm=preg_replace('/^\d{10}_/','',$s);$pi=pathinfo($nm);$x=$nm;
      for($i=2;file_exists("$to/$x")||is_link("$to/$x");$i++)$x=($pi['filename']!==''?$pi['filename']:$nm)." ($i)".($pi['filename']!==''&&isset($pi['extension'])?'.'.$pi['extension']:'');
      $er=run([$B.'mv','-n','--',"$dir/$s","$to/$x"]);$e.=$er;if(!$er)unset($asal["$r/$s"]);
    }
    file_put_contents($af,json_encode($asal),LOCK_EX);
  }
  elseif($a=='rename'&&count($sel)==1&&ok($n)){if(file_exists("$dir/$n")||!@rename($full[0],"$dir/$n"))$e='Gagal ganti nama';}
  elseif(($a=='zip'||$a=='7z')&&$sel){
    $out="$dir/".(ok($n)?$n:'arsip').".$a";
    if(file_exists($out))$e='Nama arsip sudah ada';
    else{chdir($dir);$e=run(array_merge([$B.'7z','a',"-t$a",$out,'--'],array_map(function($s){return "./$s";},$sel)));}
  }
  elseif($a=='extract'){
    foreach($full as $s){
      if(!is_file($s))continue;
      $to="$dir/".pathinfo($s,PATHINFO_FILENAME).'_ekstrak';
      @mkdir($to);
      $e.=run(preg_match('/\.rar$/i',$s)?[$B.'unrar','x','-o-','--',$s,"$to/"]:[$B.'7z','x','-aos',"-o$to",'--',$s]);
    }
  }
  elseif($a=='upload'){
    foreach($_FILES['f']['name']??[] as $i=>$fn){
      $fn=basename($fn);
      if(!ok($fn)||file_exists("$dir/$fn")||!@move_uploaded_file($_FILES['f']['tmp_name'][$i],"$dir/$fn"))$e.="Gagal upload $fn. ";
    }
  }
  if(in_array($a,['upload','delete','extract'],true))logx("$a di $r/$rel: ".implode(', ',$a=='upload'?($_FILES['f']['name']??[]):$sel).($e?' (ada error)':''));
  $_SESSION['msg']=$e?:'Selesai';
  header('Location: '.url($r,$rel));exit;
}
if($_SERVER['REQUEST_METHOD']==='POST'&&!$_POST&&($_SERVER['CONTENT_LENGTH']??0)>0) $_SESSION['msg']='Gagal: total upload melebihi 2 GB';
$msg=$_SESSION['msg']??'';unset($_SESSION['msg']);
$list=$dir?array_diff(scandir($dir),['.','..']):[];
usort($list,function($a,$b)use($dir){return (is_dir("$dir/$b")<=>is_dir("$dir/$a"))?:strnatcasecmp($a,$b);});
?><!doctype html>
<html lang="id"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>File · <?=NAMA?></title>
<style>
:root{--bg:#f1f3f4;--card:#fff;--tx:#202124;--mut:#5f6368;--ac:#1a73e8}
.dark{--bg:#111418;--card:#1c2127;--tx:#e8eaed;--mut:#9aa0a6}
body{margin:0;padding:10px 10px 150px;font-family:Roboto,sans-serif;background:var(--bg);color:var(--tx)}
a{color:inherit;text-decoration:none}
.card{background:var(--card);border-radius:14px;padding:12px;margin-bottom:8px}
.it{display:flex;gap:10px;align-items:center}.it a{flex:1;word-break:break-all}
.mut{color:var(--mut);font-size:12px}
input,button{font:inherit;padding:9px 11px;border-radius:9px;border:1px solid #8884;background:var(--card);color:var(--tx)}
input[type=checkbox]{width:20px;height:20px}
select{font:inherit;background:var(--card);color:var(--tx)}
#pv{position:fixed;inset:0;background:#000;z-index:20;display:flex;flex-direction:column;color:#fff;touch-action:pan-y}#pv[hidden]{display:none}
#pv header{display:flex;gap:8px;align-items:center;padding:8px}#pv header span{flex:1;overflow:hidden;white-space:nowrap;text-overflow:ellipsis}
#pvm{flex:1;min-height:0;display:grid;place-items:center;grid-template:100%/100%}#pvm>*{max-width:100%;max-height:100%}
#pv .nv{position:absolute;top:50%;background:#0008;color:#fff;font-size:24px}
.f[hidden]{display:none}
.th{position:relative;width:52px;height:52px;flex:none;display:grid;place-items:center;font-size:22px;border-radius:10px;overflow:hidden;background:#8882}
.th img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:0}.th img.ok{opacity:1}
.th.v.has::after{content:'▶';position:absolute;right:4px;bottom:3px;font-size:11px;color:#fff;background:#0009;border-radius:6px;padding:2px 5px}
#ls.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(105px,1fr));gap:8px}
#ls.grid .f{flex-direction:column;align-items:stretch;gap:5px;margin:0;padding:7px;position:relative;min-width:0}
#ls.grid .th{width:100%;height:auto;aspect-ratio:1;font-size:36px}
#ls.grid input[type=checkbox]{position:absolute;top:10px;left:10px;z-index:2;margin:0}
#ls.grid a{font-size:12px}#ls.grid .dlb{display:none}
#bar{position:fixed;left:0;right:0;bottom:0;background:var(--card);padding:8px;display:flex;flex-wrap:wrap;gap:6px;justify-content:center;box-shadow:0 -1px 6px #0004}
</style><?php ui('home'); ?></head><body>
<div class="card" style="color:var(--ac)"><a href="index.php">🏠 Dashboard</a> · <a href="files.php">💾 Penyimpanan</a></div>
<?php if($msg): ?><div class="card"><?=h($msg)?></div><?php endif ?>
<?php if(!$dir): foreach($roots as $n=>$p): $t=@disk_total_space($p); ?>
<div class="card it">💾 <a href="<?=h(url($n,''))?>"><?=h($n)?><div class="mut"><?=$t?size($t-disk_free_space($p)).' terpakai dari '.size($t):''?></div></a></div>
<?php endforeach; else: ?>
<div class="mut card"><?=h("$r/$rel")?> · <a href="<?=h(url($r,'.sampah'))?>">🗑️ Sampah</a></div>
<input class="card" style="width:100%;box-sizing:border-box" placeholder="🔍 Cari di folder ini" oninput="for(const e of document.querySelectorAll('.f'))e.hidden=!e.dataset.n.includes(this.value.toLowerCase())">
<button type="button" id="vw" style="margin-bottom:8px"></button>
<select id="so" style="padding:9px;margin-bottom:8px"><option value="n">Nama A-Z</option><option value="new">Terbaru</option><option value="old">Terlama</option><option value="big">Terbesar</option><option value="small">Terkecil</option></select>
<div class="card it">📁 <a href="<?=h($rel===''?'files.php':url($r,dirname($rel)=='.'?'':dirname($rel)))?>">..</a></div>
<form method="post" enctype="multipart/form-data" action="<?=h(url($r,$rel))?>" id="fm">
<input type="hidden" name="t" value="<?=$_SESSION['t']?>"><input type="hidden" name="n" id="n">
<div id="ls"><?php foreach($list as $f): $p="$dir/$f"; $d=is_dir($p);
$x=strtolower(pathinfo($f,PATHINFO_EXTENSION)); $hasT=!$d&&isset($tf[$x]);
$ic=$d?'📁':(preg_match('/\.(zip|7z|rar|tar|gz|xz)$/i',$f)?'🗜️':'📄'); ?>
<div class="card it f" data-n="<?=h(mb_strtolower($f))?>" data-d="<?=(int)$d?>" data-m="<?=(int)@filemtime($p)?>" data-s="<?=$d?0:(float)@filesize($p)?>"><input type="checkbox" name="s[]" value="<?=h($f)?>">
<span class="th<?=$hasT&&in_array($tf[$x],['mov','matroska'],true)?' v':''?>" onclick="this.parentNode.querySelector('a').click()"><?=$ic?><?php if($hasT): ?><img alt="" data-src="<?=h(url($r,$rel,['thumb'=>$f]))?>"><?php endif ?></span>
<a href="<?=h($d?url($r,ltrim("$rel/$f",'/')):url($r,$rel,[(isset($mime[strtolower(pathinfo($f,PATHINFO_EXTENSION))])?'view':'dl')=>$f]))?>"><?=h($f)?><div class="mut"><?=$d?'Folder':size((float)@filesize($p))?></div></a><?php if(!$d): ?><span class="dlb" onclick="location.href=this.dataset.u" data-u="<?=h(url($r,$rel,['dl'=>$f]))?>">⬇️</span><?php endif ?></div>
<?php endforeach ?></div>
<div id="bar"<?=$ro?' hidden':''?>>
<?php if($dir===$roots[$r].'/.sampah'): ?><button name="a" value="restore">♻️ Pulihkan</button><?php endif ?>
<button name="a" value="copy">Salin</button><button name="a" value="cut">Potong</button>
<?php if(!empty($_SESSION['clip'])): ?><button name="a" value="paste">📋 Tempel</button><?php endif ?>
<button name="a" value="rename" onclick="return ask('Nama baru')">Ganti nama</button>
<button name="a" value="delete" onclick="return confirm('Hapus? Masuk ke Sampah, atau permanen jika sudah di Sampah.')">Hapus</button>
<button name="a" value="zip" onclick="return ask('Nama arsip ZIP')">ZIP</button>
<button name="a" value="7z" onclick="return ask('Nama arsip 7z')">7z</button>
<button name="a" value="extract">Ekstrak</button>
<button name="a" value="mkdir" onclick="return ask('Nama folder')">+ Folder</button>
<input type="file" name="f[]" multiple style="max-width:190px"><button name="a" value="upload" onclick="return up()">Upload</button><div id="up" hidden style="width:100%;text-align:center"><progress id="pg" max="100" value="0" style="width:100%"></progress><div id="upt" class="mut"></div><button type="button" id="upx">Batal</button></div>
</div></form>
<div id="pv" hidden><header><span id="pvn"></span><a id="pvd" style="color:#fff">⬇️</a><button type="button" id="pvx">✕</button></header><div id="pvm"></div>
<button type="button" class="nv" id="pvp" style="left:8px">‹</button><button type="button" class="nv" id="pvr" style="right:8px">›</button></div>
<script>{
const so=document.getElementById('so');
function urut(){const k=so.value,a=[...document.querySelectorAll('#ls .f')];
const nm=(x,y)=>x.dataset.n.localeCompare(y.dataset.n,'id',{numeric:true});
a.sort((x,y)=>(y.dataset.d-x.dataset.d)||({new:y.dataset.m-x.dataset.m,old:x.dataset.m-y.dataset.m,big:y.dataset.s-x.dataset.s,small:x.dataset.s-y.dataset.s}[k]||0)||nm(x,y));
a.forEach(e=>document.getElementById('ls').appendChild(e))}
try{so.value=localStorage.nasSort||'n'}catch(e){}if(!so.value)so.value='n';urut();so.onchange=()=>{try{localStorage.nasSort=so.value}catch(e){}urut()};
const pv=document.getElementById('pv'),pm=document.getElementById('pvm'),isM=a=>/[?&]view=/.test(a.getAttribute('href'))&&/\.(jpe?g|png|gif|webp|mp4|webm)$/i.test(a.closest('.f').dataset.n);
let items=[],at=0,sx=null,sy=0;
function show(i){at=(i+items.length)%items.length;const a=items[at],nama=a.closest('.f').querySelector('input').value,v=/\.(mp4|webm)$/i.test(nama);
const m=document.createElement(v?'video':'img');if(v){m.controls=true;m.autoplay=true;m.playsInline=true}m.src=a.href;pm.replaceChildren(m);
document.getElementById('pvn').textContent=nama+'  ('+(at+1)+'/'+items.length+')';document.getElementById('pvd').href=a.href.replace('&view=','&dl=')}
function tutup(){pv.hidden=true;pm.replaceChildren()}
document.getElementById('ls').addEventListener('click',e=>{const a=e.target.closest('a');if(!a||!isM(a))return;e.preventDefault();
items=[...document.querySelectorAll('#ls .f:not([hidden]) a')].filter(isM);pv.hidden=false;history.pushState({pv:1},'');show(items.indexOf(a))});
document.getElementById('pvx').onclick=()=>history.back();addEventListener('popstate',tutup);
document.getElementById('pvp').onclick=()=>show(at-1);document.getElementById('pvr').onclick=()=>show(at+1);
addEventListener('keydown',e=>{if(pv.hidden)return;if(e.key==='Escape')history.back();if(e.key==='ArrowLeft')show(at-1);if(e.key==='ArrowRight')show(at+1)});
pm.addEventListener('touchstart',e=>{sx=e.touches[0].clientX;sy=e.touches[0].clientY},{passive:true});
pm.addEventListener('touchend',e=>{if(sx===null)return;const dx=e.changedTouches[0].clientX-sx,dy=e.changedTouches[0].clientY-sy;sx=null;if(Math.abs(dx)>60&&Math.abs(dx)>Math.abs(dy))show(at+(dx<0?1:-1))});
const ls=document.getElementById('ls'),vw=document.getElementById('vw');
function view(m){ls.className=m==='grid'?'grid':'';vw.textContent=m==='grid'?'☰ Daftar':'▦ Grid'}
let vm='list';try{vm=localStorage.nasView||'list'}catch(e){}view(vm);
vw.onclick=()=>{vm=vm==='grid'?'list':'grid';try{localStorage.nasView=vm}catch(e){}view(vm)};
const io=new IntersectionObserver(es=>es.forEach(e=>{if(!e.isIntersecting)return;io.unobserve(e.target);const i=e.target;let n=0;
i.onload=()=>{i.classList.add('ok');i.parentNode.classList.add('has')};
i.onerror=()=>{if(++n<20)setTimeout(()=>i.src=i.dataset.src+'&n='+n,500+n*300)};
i.src=i.dataset.src}),{rootMargin:'200px'});
document.querySelectorAll('img[data-src]').forEach(i=>io.observe(i));
function ask(q){const v=prompt(q);if(!v)return false;document.getElementById('n').value=v;return true}
function up(){const f=document.getElementById('fm'),d=new FormData(f);d.set('a','upload');
const $=i=>document.getElementById(i),x=new XMLHttpRequest(),btn=document.querySelector('[value=upload]');
if(!f.querySelector('[type=file]').files.length){alert('Pilih file dulu');return false}
const mb=n=>(n/1048576).toFixed(1)+' MB',dur=s=>s<60?s+' dtk':Math.floor(s/60)+' mnt '+s%60+' dtk',t0=Date.now();
btn.disabled=true;$('up').hidden=false;$('pg').value=0;$('upt').textContent='Memulai…';
const stop=t=>{btn.disabled=false;$('up').hidden=true;if(t)alert(t)};
x.upload.onprogress=e=>{if(!e.lengthComputable)return;const v=e.loaded/Math.max((Date.now()-t0)/1000,0.1),p=Math.floor(e.loaded/e.total*100);$('pg').value=p;
$('upt').textContent=p<100?p+'% · '+mb(e.loaded)+' / '+mb(e.total)+' · '+mb(v)+'/dtk · sisa '+dur(Math.ceil((e.total-e.loaded)/v)):'Menyimpan di server…'};
x.onload=()=>{if(x.status!==200)return stop('Upload gagal ('+x.status+')');document.open();document.write(x.responseText);document.close()};
x.onerror=()=>stop('Upload gagal');x.onabort=()=>stop();$('upx').onclick=()=>x.abort();
x.open('POST',f.getAttribute('action'));x.send(d);return false}
}</script>
<?php endif ?>
</body></html>
