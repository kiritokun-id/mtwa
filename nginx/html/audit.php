<?php require 'inc.php';$u=need_perm('menu.history');head('Audit Log');?>
<h2>Audit Log</h2><p class="mut"><?=can('history.all')?'Seluruh aktivitas di organisasi ini':'Aktivitas akun Anda'?> · 500 kejadian terakhir</p>
<div class="card"><?php hist_view(can('history.all')?null:$u['id']);?></div>
<?php foot();
