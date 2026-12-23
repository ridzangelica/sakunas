<?php
include __DIR__.'/user_umum.php';
kepala('Pengguna','Pengaturan','settings.php');
if($msg&&!isset($U[$siapa])){$siapa='';pesan('');}
?>
<div class="c"><a class="mn" href="user_status.php"><span class="nm">🟢 Status login</span>›</a></div>
<div class="c"><a class="mn" href="user_tambah.php"><span class="nm">➕ Tambah pengguna</span>›</a></div>
<h4>Daftar pengguna</h4>
<div class="c">
<?php foreach($U as $n=>$x): $n=(string)$n; ?>
<details class="u"<?=$siapa===$n?' open':''?>><summary><?=foto($n)?><span class="nm"><b><?=htmlspecialchars($n)?></b><div><?=lencana($x['r']??'')?></div></span><span class="tb">✏️ Edit</span></summary>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="t" value="<?=$_SESSION['t']?>"><input type="hidden" name="n" value="<?=htmlspecialchars($n)?>">
<select name="r"><?php opt($roleName,$x['r'])?></select>
<input type="password" name="p" placeholder="Password baru (min. 8, opsional)" autocomplete="new-password">
<div class="ket">Foto profil (maks. 5 MB)</div><input type="file" name="foto" accept="image/jpeg,image/png,image/webp,image/gif">
<?php if(is_file("$AV/$n")): ?><label><input type="checkbox" name="hapusfoto" value="1"> Hapus foto</label><br><?php endif ?>
<button>Simpan</button> <button type="reset" onclick="this.closest('details').open=false">Batal</button> <button name="del" value="1" onclick="return confirm('Hapus akun ini?')">Hapus</button></form>
<?php pesan($n) ?></details>
<?php endforeach ?>
</div>
