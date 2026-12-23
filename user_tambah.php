<?php
include __DIR__.'/user_umum.php';
kepala('Tambah pengguna','Pengguna','users.php');
?>
<div class="c">
<form method="post"><input type="hidden" name="baru" value="1"><input type="hidden" name="t" value="<?=$_SESSION['t']?>">
<input name="n" placeholder="username" autocapitalize="none" required>
<input type="password" name="p" placeholder="password (min. 8 karakter)" autocomplete="new-password" required>
<select name="r"><?php opt($roleName,'viewer')?></select> <button>Tambah</button></form>
<?php pesan('+') ?></div>
