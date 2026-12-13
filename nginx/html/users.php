<?php require 'inc.php';$me=need_perm('menu.users');$W=can('users.write');
function tgt_ok($id){$t=q("SELECT role_id,org_id FROM users WHERE id=?",[$id])->fetch();if(!$t||!role_ok((int)$t['role_id']))return false;return can('scope.all_orgs')||(int)$t['org_id']===oid();}
if($_SERVER['REQUEST_METHOD']==='POST'){chk();if(!$W)exit('Forbidden');$id=(int)($_POST['id']??0);$do=$_POST['do']??'save';
 if($id&&!tgt_ok($id)){flash('Tidak diizinkan: user di luar organisasi / hak akses melebihi hak Anda',false);header('Location: /users.php');exit;}
 if($do==='toggle'){if($id==$me['id'])flash('Tidak bisa menonaktifkan diri sendiri',false);else{$r0=q("SELECT username,active FROM users WHERE id=?",[$id])->fetch();if($r0){$na=$r0['active']?0:1;q("UPDATE users SET active=? WHERE id=?",[$na,$id]);$m=$na?'diaktifkan':'dinonaktifkan';if(!$na&&($w0=wl_unset($id,$me['username'])))$m.=' · '.$w0;hist($me['id'],$me['username'],'USER_STATUS',$r0['username'].' '.$m);flash("User {$r0['username']} $m");}}}
 elseif($do==='del'){if($id==$me['id'])flash('Tidak bisa menghapus diri sendiri',false);else{$n=q("SELECT username FROM users WHERE id=?",[$id])->fetch()['username']??'?';wl_unset($id,$me['username']);q("DELETE FROM user_2fa WHERE user_id=?",[$id]);q("DELETE FROM user_2fa_recovery WHERE user_id=?",[$id]);q("DELETE FROM users WHERE id=?",[$id]);hist($me['id'],$me['username'],'USER_DEL',$n);flash("User $n dihapus");}}
 elseif($do==='tfareset'){if(!can('security.2fa_reset'))exit('Forbidden');q("DELETE FROM user_2fa WHERE user_id=?",[$id]);q("DELETE FROM user_2fa_recovery WHERE user_id=?",[$id]);$n=q("SELECT username FROM users WHERE id=?",[$id])->fetch()['username']??'?';hist($me['id'],$me['username'],'TWOFA_RESET',$n);flash("2FA $n direset. User harus mendaftar ulang saat login berikutnya.");}
 else{$un=trim($_POST['username']??'');$pw=$_POST['password']??'';$rid=(int)($_POST['role_id']??0);$mc=isset($_POST['mc'])?1:0;
  try{
   if(!preg_match('/^[A-Za-z0-9_.-]{2,50}$/',$un))throw new Exception('Username 2–50 karakter (huruf, angka, titik, strip, underscore)');
   $rl=q("SELECT * FROM roles WHERE id=?",[$rid])->fetch();if(!$rl||!role_ok($rid))throw new Exception('Role tidak valid atau melebihi hak Anda');
   if(($pw!==''||!$id)&&($m=pw_ok($pw,$un)))throw new Exception($m);
   $org=role_global($rid)?null:oid();$old=null;
   if($id){$old=q("SELECT u.role_id,r.name FROM users u LEFT JOIN roles r ON r.id=u.role_id WHERE u.id=?",[$id])->fetch();
    if($id==$me['id']&&(int)$old['role_id']!==$rid)throw new Exception('Tidak bisa mengubah role diri sendiri');
    q("UPDATE users SET username=?,role=?,role_id=?,must_change=?,org_id=? WHERE id=?",[$un,$rl['name'],$rid,$mc,$org,$id]);
    if($pw!=='')q("UPDATE users SET password_hash=?,must_change=1,pw_changed_at=NOW() WHERE id=?",[password_hash($pw,PASSWORD_DEFAULT),$id]);}
   else{q("INSERT INTO users(username,password_hash,role,role_id,must_change,org_id,pw_changed_at) VALUES(?,?,?,?,?,?,NOW())",[$un,password_hash($pw,PASSWORD_DEFAULT),$rl['name'],$rid,$mc,$org]);$id=(int)$GLOBALS['db']->lastInsertId();}
   if($old&&(int)$old['role_id']!==$rid)hist($me['id'],$me['username'],'ROLE_ASSIGN',"$un: ".($old['name']??'?').' → '.$rl['name']);
   if(can('security.2fa_policy')){$tf=isset($_POST['tfa'])?1:0;$cur=(int)(q("SELECT tfa_req FROM users WHERE id=?",[$id])->fetch()['tfa_req']??0);
    if($tf!==$cur){q("UPDATE users SET tfa_req=? WHERE id=?",[$tf,$id]);if(!$tf){q("DELETE FROM user_2fa WHERE user_id=?",[$id]);q("DELETE FROM user_2fa_recovery WHERE user_id=?",[$id]);hist($me['id'],$me['username'],'TWOFA_DISABLE',"2FA dinonaktifkan: $un");}else hist($me['id'],$me['username'],'TWOFA_ENABLE',"Wajib 2FA: $un");}}
   hist($me['id'],$me['username'],'USER_SAVE',"$un ({$rl['name']})");flash('User disimpan');
  }catch(PDOException $e){flash('Gagal: username sudah dipakai',false);}catch(Exception $e){flash('Gagal: '.$e->getMessage(),false);}}
 header('Location: /users.php');exit;}
$rows=q("SELECT u.*,w.ip,w.updated_at,(SELECT COUNT(*) FROM user_2fa f WHERE f.user_id=u.id AND f.confirmed_at IS NOT NULL) tfa FROM users u LEFT JOIN whitelist w ON w.user_id=u.id AND w.org_id=? WHERE u.org_id=? OR u.org_id IS NULL ORDER BY u.id",[oid(),oid()])->fetchAll();
$roles=q("SELECT * FROM roles ORDER BY id")->fetchAll();$okr=array_values(array_filter($roles,function($r){return role_ok((int)$r['id']);}));$defr=0;foreach($okr as $r)if($r['name']==='user')$defr=$r['id'];
head('User');if(!$W)echo '<style>td.act,.addbtn{display:none}</style>';?>
<div class="row" style="justify-content:space-between"><div><h2>Manajemen User</h2><p class="mut"><span id="cnt"><?=count($rows)?></span> / <?=count($rows)?> user ditampilkan</p></div><button class="addbtn" onclick="om()">＋ Tambah User</button></div>
<div class="card"><table id="ut" class="tbl"><colgroup><col style="width:56px"><col style="width:170px"><col style="width:110px"><col style="width:330px"><col style="width:185px"><col></colgroup><thead><tr><th>ID</th><th>Username</th><th>Role</th><th>Whitelisted IP</th><th>Update</th><th></th></tr>
<tr class="fr"><th></th><th><input class="flt" placeholder="🔍 cari username"></th><th><select class="flt"><option value="">Semua</option><?php foreach($roles as $r)echo '<option>'.h($r['name']).'</option>';?></select></th><th><input class="flt" placeholder="🔍 cari IP"></th><th></th><th></th></tr></thead><tbody>
<?php foreach($rows as $r):?><tr class="<?=$r['active']?'':'off'?>" data-un="<?=h(strtolower($r['username']))?>" data-role="<?=h($r['role'])?>" data-ip="<?=h(strtolower($r['ip']??''))?>"><td><?=$r['id']?></td><td><?=h($r['username'])?><?=$r['tfa']?' <span title="2FA aktif">🔑</span>':''?></td><td><span class="tag"><?=h($r['role'])?></span></td>
<td class="nw"><?=$r['ip']?'<code>'.h($r['ip']).'</code>':'-'?></td><td class="nw"><?=h($r['updated_at']?:'-')?></td><td class="act"><button class="btn" onclick='om(<?=json_encode(["id"=>$r["id"],"un"=>$r["username"],"rid"=>(int)$r["role_id"],"ip"=>$r["ip"]??"","mc"=>(int)$r["must_change"],"tfa"=>(int)$r["tfa_req"]],JSON_HEX_APOS|JSON_HEX_QUOT)?>)'>Edit</button>
<form method="post" onsubmit="return confirm('<?=$r['active']?'Nonaktifkan user ini? Whitelist IP-nya akan dicabut.':'Aktifkan kembali user ini?'?>')"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="id" value="<?=$r['id']?>"><input type="hidden" name="do" value="toggle"><button class="btn"><?=$r['active']?'Disable':'Enable'?></button></form>
<?php if(can('security.2fa_reset')&&($r['tfa']||$r['tfa_req'])):?><form method="post" onsubmit="return confirm('Reset 2FA user ini? User harus mendaftar ulang.')"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="id" value="<?=$r['id']?>"><input type="hidden" name="do" value="tfareset"><button class="btn">Reset 2FA</button></form><?php endif;?>
<form method="post" onsubmit="return confirm('Hapus user ini?')"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="id" value="<?=$r['id']?>"><input type="hidden" name="do" value="del"><button class="danger">Hapus</button></form></td></tr><?php endforeach;?></tbody></table></div>
<dialog id="dm"><form method="post"><h3 id="dt">Tambah User</h3><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="id" id="fid" value="0">
<label>Username</label><input name="username" id="fu" required autocomplete="off"><label>Password</label><input type="password" name="password" id="fp" autocomplete="new-password"><small class="mut" id="fh"></small>
<label class="ck"><input type="checkbox" name="mc" id="fm" value="1"> Force reset password setelah login</label>
<?php if(can('security.2fa_policy')):?><label class="ck"><input type="checkbox" name="tfa" id="ft" value="1"> Wajib 2FA (authenticator)</label><?php endif;?>
<label>Role</label><select name="role_id" id="fr"><?php foreach($okr as $r)echo '<option value="'.$r['id'].'">'.h($r['name']).'</option>';?></select>
<p class="mut" id="fw" style="margin:12px 0 0"></p>
<div class="row" style="margin-top:18px;justify-content:flex-end"><button type="button" class="btn" onclick="dm.close()">Batal</button><button>Simpan</button></div></form></dialog>
<script>
const dm=document.getElementById('dm'),f=[...document.querySelectorAll('.flt')],DR=<?=(int)$defr?>;
function om(d){const e=!!d;d=d||{id:0,un:'',rid:DR,ip:'',mc:1,tfa:0};dt.textContent=e?'Edit User':'Tambah User';fid.value=d.id;fu.value=d.un;fr.value=d.rid;fp.value='';fp.required=!e;fm.checked=!!d.mc;if(window.ft)ft.checked=!!d.tfa;
 fh.textContent=e?'Kosongkan jika tidak diganti (jika diisi, user wajib ganti password saat login)':'Min 8 karakter, huruf besar, kecil, angka & karakter spesial';fw.textContent=e?(d.ip?'IP whitelist saat ini: '+d.ip:'Belum ada IP whitelist'):'';dm.showModal()}
function ap(){const v=f.map(x=>x.value.toLowerCase());let n=0;document.querySelectorAll('#ut tbody tr').forEach(r=>{const c=[r.dataset.un,r.dataset.role.toLowerCase(),r.dataset.ip];r.hidden=!((!v[0]||c[0].includes(v[0]))&&(!v[1]||c[1]===v[1])&&(!v[2]||c[2].includes(v[2])));if(!r.hidden)n++});cnt.textContent=n}
f.forEach(x=>{x.oninput=x.onchange=ap});dm.onclick=e=>{if(e.target===dm)dm.close()};
</script><?php foot();
