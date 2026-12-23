<?php
// Dashboard NAS - taruh di ~/fm/ (memakai akun dari data.php)
include __DIR__.'/data.php';
$db=AKUN.'/users.json';
$sess=dirname(__DIR__).'/.nas_sess';
if(!is_dir($sess)) mkdir($sess,0700);
session_save_path($sess);
session_name('NAS');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Strict']);
session_start();

$err='';
$setup=empty($auth_users)&&!is_file($db);
if($setup){
  $_SESSION['t']??=bin2hex(random_bytes(16));
  if(isset($_POST['setup'])&&hash_equals($_SESSION['t'],(string)($_POST['t']??''))){
    $u=strtolower(trim($_POST['u']??''));$p=$_POST['p']??'';
    if(!preg_match('/^[a-z0-9_-]{1,20}$/',$u))$err='Username: huruf kecil, angka, - atau _';
    elseif(strlen($p)<8)$err='Password minimal 8 karakter';
    elseif($p!==($_POST['p2']??''))$err='Ulangi password tidak sama';
    else{
      // mode x: gagal kalau admin sudah dibuat lebih dulu
      $f=@fopen($db,'x');
      if($f){fwrite($f,json_encode([$u=>['h'=>password_hash($p,PASSWORD_DEFAULT),'r'=>'admin']]));fclose($f);session_regenerate_id(true);$_SESSION['u']=$u;}
      header('Location: index.php');exit;
    }
  }
}
if(isset($_POST['logout'])){session_destroy();header('Location: index.php');exit;}
if(isset($_POST['user'])){
  $u=strtolower(trim($_POST['user']));
  $ff=dirname(__DIR__).'/.nas_fail.json';
  $key=$_SERVER['REMOTE_ADDR'].'|'.substr($u,0,20);
  $fail=json_decode((string)@file_get_contents($ff),true)?:[];
  $fail=array_filter($fail,function($x){return $x['t']>time()-300;});
  $blok=($fail[$key]['n']??0)>=5;
  if(!$blok&&isset($auth_users[$u])&&password_verify($_POST['pass']??'',$auth_users[$u])){
    unset($fail[$key]);file_put_contents($ff,json_encode($fail),LOCK_EX);session_regenerate_id(true);include_once __DIR__.'/track.php';logx('login berhasil',$u);$_SESSION['u']=$u;header('Location: index.php');exit;
  }
  include_once __DIR__.'/track.php';logx('login GAGAL dari '.$_SERVER['REMOTE_ADDR'],substr($u,0,20));sleep(2);$err='Username atau password salah';
  if($blok)$err='Terlalu banyak percobaan, tunggu 5 menit';
  else{$fail[$key]=['n'=>($fail[$key]['n']??0)+1,'t'=>time()];file_put_contents($ff,json_encode($fail),LOCK_EX);}
}
$in=isset($_SESSION['u'])&&isset($auth_users[$_SESSION['u']]);

function rd($f){return trim((string)@file_get_contents($f));}

include_once __DIR__.'/track.php';
if(isset($_GET['data'])){
  if(!$in){http_response_code(401);exit;}
  $st=preg_split('/\s+/',trim(strtok(rd('/proc/stat'),"\n")));array_shift($st);
  preg_match_all('/^(\w+):\s+(\d+)/m',rd('/proc/meminfo'),$m);
  $r=array_combine($m[1],$m[2])?:[];
  $k=function($n)use($r){return (int)($r[$n]??0)*1024;};
  $disk=[];
  foreach(glob(dirname(__DIR__).'/drives/*')?:[] as $d){
    $t=@disk_total_space($d);if(!$t)continue;
    $disk[]=['n'=>basename($d),'t'=>$t,'u'=>$t-disk_free_space($d)];
  }
  $b='/sys/class/power_supply/battery/';
  header('Content-Type: application/json');
  echo json_encode([
    'total'=>array_sum($st),'idle'=>($st[3]??0)+($st[4]??0),
    'ram'=>[$k('MemTotal')-$k('MemFree')-$k('Buffers')-$k('Cached'),$k('MemTotal')],
    'swap'=>[$k('SwapTotal')-$k('SwapFree'),$k('SwapTotal')],
    'disk'=>$disk,
    'bat'=>(int)rd($b.'capacity'),'temp'=>(int)rd($b.'temp')/10,'chg'=>rd($b.'status'),
    'up'=>(int)rd('/proc/uptime'),'load'=>implode(' ',array_slice(explode(' ',rd('/proc/loadavg')),0,3)),
    'kernel'=>php_uname('r')
  ]);
  exit;
}
?><!doctype html>
<html lang="id"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=NAMA?></title>
<style>
:root{--bg:#f1f3f4;--card:#fff;--tx:#202124;--mut:#5f6368;--line:#e3e5e8;--ac:#1a73e8}
.dark{--bg:#111418;--card:#1c2127;--tx:#e8eaed;--mut:#9aa0a6;--line:#2c333b}
*{box-sizing:border-box}
body{margin:0;padding:14px;font-family:Roboto,sans-serif;background:var(--bg);color:var(--tx)}
main{max-width:720px;margin:auto}
.card{background:var(--card);border-radius:18px;padding:16px;margin-bottom:12px;box-shadow:0 1px 4px #0002}
.row{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.ring{width:110px;height:110px;margin:8px auto;border-radius:50%;display:grid;place-items:center;background:conic-gradient(var(--ac) calc(var(--p)*1%),var(--line) 0)}
.ring span{width:86px;height:86px;border-radius:50%;background:var(--card);display:grid;place-items:center;font-size:22px;font-weight:700}
.bar{height:10px;background:var(--line);border-radius:9px;overflow:hidden;margin:6px 0 14px}
.bar i{display:block;height:100%;background:var(--ac)}
.av{width:52px;height:52px;flex:none;border-radius:50%;display:grid;place-items:center;overflow:hidden;color:#fff;font-weight:700;font-size:20px}.av img{width:100%;height:100%;object-fit:cover}
.mut{color:var(--mut);font-size:13px}.c{text-align:center}
input,select,button,.btn{font:inherit;padding:10px 14px;border-radius:10px;border:1px solid var(--line);background:var(--card);color:var(--tx);text-decoration:none}
button.p,.btn{background:var(--ac);border-color:var(--ac);color:#fff}
.login{max-width:340px;margin:15vh auto}.login input,.login button{width:100%;margin-top:10px}
</style><?php ui($in?'home':'login'); ?></head><body><main>
<?php if($setup): ?>
<form method="post" class="card login">
<h2 class="c"><?=NAMA?></h2>
<div class="c mut">Buat akun admin pertama</div>
<div class="c mut"><?=htmlspecialchars($err)?></div>
<input type="hidden" name="t" value="<?=$_SESSION['t']?>">
<input name="u" placeholder="Username" autocapitalize="none" required>
<input name="p" type="password" placeholder="Password (min. 8 karakter)" autocomplete="new-password" required>
<input name="p2" type="password" placeholder="Ulangi password" autocomplete="new-password" required>
<button class="p" name="setup" value="1">Buat admin</button>
</form>
<?php elseif(!$in): ?>
<form method="post" class="card login">
<h2 class="c"><?=NAMA?></h2>
<div class="c mut"><?=htmlspecialchars($err)?></div>
<input name="user" placeholder="Username" autocapitalize="none" required>
<input name="pass" type="password" placeholder="Password" required>
<button class="p">Masuk</button>
</form>
<?php else: ?>
<div class="card half row"><b><?=NAMA?></b><div style="text-align:right"><div id="jam" style="font-size:24px;font-weight:700"></div><div class="mut" id="tgl"></div></div></div>
<?php $me=(string)$_SESSION['u']; ?>
<div class="card half" style="display:flex;gap:12px;align-items:center"><?=foto($me)?><div><b><?=htmlspecialchars($me)?></b><div><?=lencana($roles[$me]??'admin')?></div></div></div>
<div id="alp"></div>
<div id="al"></div>
<div class="grid">
<div class="card c">CPU<div class="ring" id="cr" style="--p:0"><span id="cv">…</span></div><div class="mut" id="load"></div></div>
<div class="card c">RAM<div class="ring" id="rr" style="--p:0"><span id="rv">…</span></div><div class="mut" id="ramt"></div></div>
</div>
<div class="card half"><b>Penyimpanan</b><div id="disk"></div></div>
<div class="card half" id="info"></div>
<script>
const $=id=>document.getElementById(id),gb=b=>(b/1073741824).toFixed(1)+' GB';
let prev,timer;
let cfg={th:'dark',ac:'#1a73e8',iv:'5'};
try{cfg={...cfg,...JSON.parse(localStorage.nas||'{}')}}catch(e){}
function apply(){clearInterval(timer);timer=setInterval(load,cfg.iv*1000)}
function ring(r,v,p){$(r).style.setProperty('--p',p);$(v).textContent=p+'%'}
const full=new Set();
function diskAlert(list){for(const x of list){if(!(x.u/x.t>0.9)){full.delete(x.n);continue}if(full.has(x.n))continue;full.add(x.n);
const e=document.createElement('div');e.className='card';e.style.borderLeft='5px solid #ea4335';e.textContent='⚠️ '+x.n+' hampir penuh';$('alp').appendChild(e);setTimeout(()=>e.remove(),10000)}}
function jam(){const n=new Date(),z={timeZone:'<?=ZONA?>'};$('jam').textContent=n.toLocaleTimeString('id-ID',{...z,hour12:false}).replace(/\./g,':');
$('tgl').textContent=n.toLocaleDateString('id-ID',{...z,weekday:'long',day:'numeric',month:'long',year:'numeric'})+' · WIB'}
jam();setInterval(jam,1000);
async function load(){
  try{
    const res=await fetch('index.php?data');
    if(res.status===401)return location.reload();
    const d=await res.json();
    if(prev&&d.total>prev.total)ring('cr','cv',Math.max(0,Math.min(100,Math.round(100*(1-(d.idle-prev.idle)/(d.total-prev.total))))));
    prev=d;
    diskAlert(d.disk);
    const w=[];
    if(d.temp>45)w.push('Baterai panas: '+d.temp+' °C');
    if(d.bat<20&&d.chg!=='Charging')w.push('Baterai lemah: '+d.bat+'%');
    $('al').replaceChildren(...w.map(t=>{const e=document.createElement('div');e.className='card';e.style.borderLeft='5px solid #ea4335';e.textContent='⚠️ '+t;return e}));
    ring('rr','rv',Math.round(100*d.ram[0]/d.ram[1]||0));
    $('ramt').textContent=gb(d.ram[0])+' / '+gb(d.ram[1]);
    $('load').textContent='Load '+d.load;
    $('disk').replaceChildren(...d.disk.map(x=>{
      const e=document.createElement('div'),p=Math.round(100*x.u/x.t);
      e.innerHTML='<div class="row"><span></span><span class="mut">'+gb(x.u)+' / '+gb(x.t)+'</span></div><div class="bar"><i style="width:'+p+'%"></i></div>';
      e.querySelector('span').textContent=x.n;return e}));
    $('info').innerHTML='🔋 '+d.bat+'% · '+d.temp+' °C · <span></span><br>⏱ Uptime '+Math.floor(d.up/3600)+' jam '+Math.floor(d.up%3600/60)+' menit<br>💾 Swap '+gb(d.swap[0])+' / '+gb(d.swap[1])+'<br>🐧 Kernel <span></span>';
    const s=$('info').querySelectorAll('span');s[0].textContent=d.chg;s[1].textContent=d.kernel;
  }catch(e){$('load').textContent='Server tidak merespons'}
}
apply();load();setTimeout(load,1000);
</script>
<?php endif ?>
</main></body></html>
