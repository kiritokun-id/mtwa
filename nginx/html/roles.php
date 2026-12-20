<?php require 'inc.php';$me=need_perm('menu.roles');$W=can('roles.write');
$ALL=[];foreach(menus() as $m){$ALL[]=$m[3];if($m[4])$ALL[]=$m[4];}foreach(extra_perms() as $k=>$_)$ALL[]=$k;
if($_SERVER['REQUEST_METHOD']==='POST'){chk();if(!$W)exit('Forbidden');$do=$_POST['do']??'';$id=(int)($_POST['id']??0);$rl=$id?q("SELECT * FROM roles WHERE id=?",[$id])->fetch():null;
 if($do==='add'){$nm=strtolower(trim($_POST['name']??''));$lb=trim($_POST['label']??'');
  if(!preg_match('/^[a-z0-9_]{2,30}$/',$nm)||$lb===''||mb_strlen($lb)>60)flash('Nama role 2–30 karakter (a-z, 0-9, _) dan label wajib diisi',false);
  elseif(q("SELECT 1 FROM roles WHERE name=?",[$nm])->fetch())flash('Nama role sudah ada',false);
  else{q("INSERT INTO roles(name,label,is_system) VALUES(?,?,0)",[$nm,$lb]);$nid=(int)$GLOBALS['db']->lastInsertId();$ur=q("SELECT id FROM roles WHERE name='user'")->fetch();
   if($ur)foreach(role_perms_of($ur['id']) as $p)if(can($p))q("INSERT INTO role_perms(role_id,perm) VALUES(?,?)",[$nid,$p]);
   hist($me['id'],$me['username'],'ROLE_SAVE',"Tambah role $nm");flash("Role $nm dibuat (izin awal sama dengan role user)");header('Location: /roles.php?r='.$nid);exit;}}
 elseif($do==='del'){if(!$rl)flash('Role tidak ditemukan',false);elseif($rl['is_system'])flash('Role bawaan tidak bisa dihapus',false);elseif(q("SELECT 1 FROM users WHERE role_id=?",[$id])->fetch())flash('Role masih dipakai user',false);
  else{q("DELETE FROM roles WHERE id=?",[$id]);hist($me['id'],$me['username'],'ROLE_DEL',"Hapus role {$rl['name']}");flash('Role dihapus');}}
 elseif($do==='save'){if(!$rl||$rl['name']==='admin')flash('Role ini tidak bisa diedit',false);
  else{$old=role_perms_of($id);$sub=array_map('strval',(array)($_POST['p']??[]));$new=[];
   foreach($ALL as $p)$new[$p]=can($p)?in_array($p,$sub,true):in_array($p,$old,true);
   foreach($old as $p)if(!in_array($p,$ALL,true))$new[$p]=true;
   foreach(menus() as $m)if($m[4]&&$new[$m[4]])$new[$m[3]]=true;
   q("DELETE FROM role_perms WHERE role_id=?",[$id]);foreach($new as $p=>$on)if($on)q("INSERT INTO role_perms(role_id,perm) VALUES(?,?)",[$id,$p]);
   hist($me['id'],$me['username'],'ROLE_SAVE',"Ubah izin role {$rl['name']} (".count(array_filter($new)).' izin)');flash('Izin role disimpan. Berlaku pada request berikutnya.');header('Location: /roles.php?r='.$id);exit;}}
 header('Location: /roles.php');exit;}
$roles=q("SELECT r.*,(SELECT COUNT(*) FROM users u WHERE u.role_id=r.id) nu FROM roles r ORDER BY r.id")->fetchAll();$cur=$roles[0];foreach($roles as $r)if($r['id']==(int)($_GET['r']??0))$cur=$r;
$perm=role_perms_of($cur['id']);$star=in_array('*',$perm,true);$lock=$star||!$W;
$cb=function($p)use($perm,$star,$lock){return '<input type="checkbox" name="p[]" value="'.h($p).'" data-p="'.h($p).'" '.(($star||in_array($p,$perm,true))?'checked':'').' '.(($lock||!can($p))?'disabled':'').'>';};
head('Roles');if(!$W)echo '<style>.addbtn{display:none}</style>';?>
<div class="row" style="justify-content:space-between"><div><h2>Roles & Izin</h2><p class="mut">Atur menu dan aksi yang boleh diakses tiap role. Menyembunyikan menu tidak cukup, server selalu memeriksa izin.</p></div><button class="addbtn" onclick="dm.showModal()">＋ Tambah Role</button></div>
<div class="rg"><div>
<?php foreach($roles as $r):?><a class="rc<?=$r['id']==$cur['id']?' on':''?>" href="?r=<?=$r['id']?>"><b><?=h($r['name'])?></b> <?=$r['is_system']?'<span class="pill v">system</span>':''?><br><small class="mut"><?=h($r['label'])?> · <?=$r['nu']?> user</small></a><?php endforeach;?></div>
<div class="card"><h3>🛡️ <?=h($cur['name'])?> <small class="mut">— <?=h($cur['label'])?></small></h3>
<?php if($star)echo '<p class="mut">Role <b>admin</b> memiliki semua izin dan terkunci.</p>';?>
<form method="post"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="id" value="<?=$cur['id']?>"><input type="hidden" name="do" value="save">
<table class="pm"><thead><tr><th>Menu</th><th class="c">👁 Lihat</th><th class="c">✍ Ubah</th></tr></thead><tbody>
<?php foreach(menus() as $m)echo '<tr><td>'.$m[1].' '.h($m[2]).'</td><td class="c">'.$cb($m[3]).'</td><td class="c">'.($m[4]?$cb($m[4]):'—').'</td></tr>';?></tbody></table>
<h4>Izin tambahan</h4><?php foreach(extra_perms() as $k=>$lb)echo '<label class="ck">'.$cb($k).' '.h($lb).'</label>';?>
<?php if(!$lock):?><div class="row" style="margin-top:16px"><button>💾 Simpan Izin</button></div><?php endif;?></form>
<?php if($W&&!$cur['is_system']):?><form method="post" onsubmit="return confirm('Hapus role ini?')" style="margin-top:12px"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="id" value="<?=$cur['id']?>"><input type="hidden" name="do" value="del"><button class="danger">Hapus Role</button></form><?php endif;?></div></div>
<dialog id="dm"><form method="post"><h3>Tambah Role</h3><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="do" value="add">
<label>Nama (huruf kecil, angka, _)</label><input name="name" required maxlength="30" pattern="[a-z0-9_]{2,30}" autocomplete="off"><label>Label</label><input name="label" required maxlength="60" autocomplete="off">
<p class="mut">Izin awal sama dengan role <b>user</b>; atur lebih lanjut setelah dibuat.</p><div class="row" style="margin-top:14px;justify-content:flex-end"><button type="button" class="btn" onclick="dm.close()">Batal</button><button>Buat</button></div></form></dialog>
<script>const dm=document.getElementById('dm');dm.onclick=e=>{if(e.target===dm)dm.close()};
document.querySelectorAll('.pm input').forEach(i=>i.onchange=()=>{const p=i.dataset.p;if(p.endsWith('.write')||p.endsWith('.run')||p.endsWith('.apply')){const row=i.closest('tr'),v=row.querySelector('input[data-p^="menu."]');if(i.checked&&v&&!v.disabled)v.checked=true}
 else if(p.startsWith('menu.')&&!i.checked){const w=i.closest('tr').querySelectorAll('input')[1];if(w&&!w.disabled)w.checked=false}});</script>
<?php foot();
