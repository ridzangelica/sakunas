<?php
include __DIR__.'/user_umum.php';
kepala('Status login','Pengguna','users.php');
$on=json_decode((string)@file_get_contents($of),true)?:[]; ?>
<details class="c" open><summary><span class="nm">🟢 <b><?=count($on)?> perangkat aktif</b></span>›</summary>
<?php foreach($on as $x): ?><div class="on"><?=foto((string)$x['u'])?><div><b><?=htmlspecialchars((string)$x['u'])?></b> · <?=htmlspecialchars(dev($x['ua']))?><div class="ket"><?=htmlspecialchars($x['ip'])?> · <?=floor((time()-$x['t'])/60)?> mnt lalu</div></div></div><?php endforeach ?></details>
