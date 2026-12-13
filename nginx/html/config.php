<?php require 'inc.php';$u=need_perm('menu.config');$cw=can('config.write');
if($_SERVER['REQUEST_METHOD']==='POST'){chk();$d=$_POST['do']??'';if(!$cw)exit('Forbidden');
 if($d==='rot'){$lk=(int)($_POST['log_keep_days']??0);$pr=(int)($_POST['pw_rotate_days']??0);
  if(($lk!==0&&($lk<7||$lk>3650))||($pr!==0&&($pr<7||$pr>365)))flash('Log: 0 atau 7–3650 hari. Password: 0 atau 7–365 hari.',false);
  else{cfg_set('log_keep_days',(string)$lk);cfg_set('pw_rotate_days',(string)$pr);hist($u['id'],$u['username'],'CONFIG',"Rotasi: log $lk hari, password $pr hari");flash('Pengaturan rotasi disimpan');}}
 elseif($d==='rotnow'){$n=log_rotate(oid());hist($u['id'],$u['username'],'CONFIG',"Jalankan log rotate manual ($n baris)");flash("Log rotate dijalankan: $n baris dihapus");}
 header('Location: /config.php');exit;}
head('Setting');?>
<h2>☁ Setting</h2><p class="mut">Pengaturan untuk organisasi <b><?=h(org_name())?></b> (disimpan di database).</p>
<div class="card"><h3>♻ Rotasi</h3><form method="post"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="do" value="rot">
<label>Log rotate — simpan audit log selama (hari, 0 = tanpa batas)</label><input type="number" name="log_keep_days" min="0" max="3650" value="<?=(int)cfg('log_keep_days','0')?>" <?=$cw?'':'disabled'?>>
<small class="mut" style="display:block;margin:2px 0 8px">Log lebih lama dihapus otomatis sekali per hari. Minimal 7 hari.</small>
<label>Password rotation — password kedaluwarsa setelah (hari, 0 = tidak pernah)</label><input type="number" name="pw_rotate_days" min="0" max="365" value="<?=(int)cfg('pw_rotate_days','0')?>" <?=$cw?'':'disabled'?>>
<small class="mut" style="display:block;margin:2px 0 8px">User wajib mengganti password saat login berikutnya setelah masa berlaku habis.</small>
<button class="full" <?=$cw?'':'disabled'?>>💾 Simpan</button></form>
<form method="post" style="margin-top:10px" onsubmit="return confirm('Hapus log lama sekarang?')"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="do" value="rotnow"><button class="btn" style="padding:11px 16px" <?=$cw?'':'disabled'?>>♻ Jalankan rotasi log sekarang</button></form></div>
<?php foot();
