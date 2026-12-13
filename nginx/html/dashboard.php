<?php require 'inc.php';$u=need();$a=can('history.all');
if($_SERVER['REQUEST_METHOD']==='POST'){chk();$ip=trim($_POST['ip']??'');
 if(!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE))flash('IP tidak valid / bukan IP public',false);
 else{$st=wl_set($u['id'],$ip,$u['username']);flash($a?'Tersimpan · '.$st:'Data sudah disimpan. Whitelist IP Anda akan aktif setelah proses propagasi selesai (beberapa saat).');}
 header('Location: /dashboard.php');exit;}
$w=q("SELECT * FROM whitelist WHERE user_id=? AND org_id=?",[$u['id'],oid()])->fetch();$cur=myip();$same=$w&&$w['ip']===$cur;
head('Dashboard');?>
<h2>Selamat datang, <?=h(ucfirst($u['username']))?> 👋</h2><p class="mut" id="clk"></p>
<?php if($a):$o=oid();$cnt=function($sql)use($o){return q($sql,[$o])->fetch()['c'];};
$s=['Total User'=>$cnt("SELECT COUNT(*) c FROM users WHERE org_id=?"),'IP Ter-whitelist'=>$cnt("SELECT COUNT(DISTINCT ip) c FROM whitelist WHERE org_id=?"),'Perubahan Hari Ini'=>$cnt("SELECT COUNT(*) c FROM history WHERE org_id=? AND action='WHITELIST' AND DATE(created_at)=CURDATE()"),'Login Hari Ini'=>$cnt("SELECT COUNT(*) c FROM history WHERE org_id=? AND action='LOGIN' AND DATE(created_at)=CURDATE()")];?>
<div class="grid"><?php foreach($s as $k=>$v)echo "<div class='card stat'><small>$k</small><b>$v</b></div>";?></div>
<?php endif;?>
<div class="card"><h3>IP Whitelist Anda</h3>
<div class="grid wg">
<div class="wd"><small>IP Ter-whitelist</small><code class="big"><?=h($w['ip']??'Belum ada')?></code><?php if($w)echo '<span class="pill v">IPv'.$w['family'].'</span>';?></div>
<div class="wd"><small>IP Anda Saat Ini</small><code class="big"><?=h($cur)?></code><span class="pill <?=$same?'okp':'wn'?>"><?=!$w?'Belum di-whitelist':($same?'● Aktif / Sama':'▲ Berbeda — klik White My Address')?></span></div>
<div class="wd"><small>Terakhir Diperbarui</small><b class="mid"><?=h($w['updated_at']??'-')?></b></div></div>
<form method="post" class="row" style="margin-top:18px"><input type="hidden" name="t" value="<?=csrf()?>"><input name="ip" id="ipi" placeholder="Isi IP public manual (IPv4 / IPv6)" required autocomplete="off"><button type="button" class="btn" data-ip="<?=h($cur)?>" onclick="ipi.value=this.dataset.ip">Insert Current Address</button><button>White My Address</button></form></div>
<div class="card"><h3>History<?=$a?'':' Perubahan'?></h3><?php hist_view($a?null:$u['id']);?></div>
<script>const c=document.getElementById('clk');function tk(){c.textContent=new Date().toLocaleString('id-ID',{dateStyle:'full',timeStyle:'medium'})}tk();setInterval(tk,1000)</script>
<?php foot();
