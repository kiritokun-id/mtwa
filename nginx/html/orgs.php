<?php require 'inc.php';$u=need_perm('menu.orgs');
if($_SERVER['REQUEST_METHOD']==='POST'){chk();if(!can('orgs.write'))exit('Forbidden');$id=(int)($_POST['id']??0);$do=$_POST['do']??'save';$nm=trim($_POST['name']??'');
 if($do==='del'){$c=(int)q("SELECT (SELECT COUNT(*) FROM users WHERE org_id=?)+(SELECT COUNT(*) FROM whitelist WHERE org_id=?)+(SELECT COUNT(*) FROM subnets WHERE org_id=?) c",[$id,$id,$id])->fetch()['c'];
  if($id==oid())flash('Organisasi yang sedang aktif tidak bisa dihapus (pindah organisasi dulu)',false);
  elseif($c>0)flash('Organisasi masih punya user / whitelist / subnet. Kosongkan dulu.',false);
  else{$n=q("SELECT name FROM orgs WHERE id=?",[$id])->fetch()['name']??'?';q("DELETE FROM orgs WHERE id=?",[$id]);q("DELETE FROM settings WHERE k LIKE ?",["$id:%"]);q("DELETE FROM history WHERE org_id=?",[$id]);hist($u['id'],$u['username'],'ORG','Hapus organisasi '.$n);flash("Organisasi $n dihapus");}}
 elseif($nm===''||mb_strlen($nm)>80)flash('Nama organisasi wajib diisi (maks 80 karakter)',false);
 elseif(q("SELECT 1 FROM orgs WHERE name=? AND id<>?",[$nm,$id])->fetch())flash('Nama organisasi sudah dipakai',false);
 else{if($id){q("UPDATE orgs SET name=? WHERE id=?",[$nm,$id]);hist($u['id'],$u['username'],'ORG','Ubah nama organisasi → '.$nm);flash('Nama organisasi diubah');}
  else{q("INSERT INTO orgs(name) VALUES(?)",[$nm]);$_SESSION['org']=(int)$GLOBALS['db']->lastInsertId();hist($u['id'],$u['username'],'ORG','Tambah organisasi '.$nm);flash("Organisasi $nm dibuat dan dipilih. Atur Cloudflare-nya di menu Configure.");}}
 header('Location: /orgs.php');exit;}
$rows=q("SELECT o.*,(SELECT COUNT(*) FROM users WHERE org_id=o.id) nu,(SELECT COUNT(DISTINCT ip) FROM whitelist WHERE org_id=o.id) ni,(SELECT COUNT(*) FROM subnets WHERE org_id=o.id) ns,(SELECT v FROM settings WHERE k=CONCAT(o.id,':last_test')) lt FROM orgs o ORDER BY o.name")->fetchAll();
head('Organization');?>
<div class="row" style="justify-content:space-between"><div><h2>Organization</h2><p class="mut">Setiap organisasi punya user, whitelist, subnet, history, dan konfigurasi Cloudflare sendiri</p></div><button onclick="om()">＋ Tambah Organisasi</button></div>
<div class="card"><table><thead><tr><th>Organisasi</th><th>User</th><th>IP</th><th>Subnet</th><th>Cloudflare</th><th></th></tr></thead><tbody>
<?php foreach($rows as $r):$lt=json_decode($r['lt']?:'null',true);?><tr><td><b><?=h($r['name'])?></b><?=$r['id']==oid()?' <span class="pill okp">aktif</span>':''?></td><td><?=$r['nu']?></td><td><?=$r['ni']?></td><td><?=$r['ns']?></td>
<td><?=$lt?($lt['ok']?'<span class="pill okp">OK · '.h($lt['t']).'</span>':'<span class="pill off2">Gagal</span>'):'<span class="pill wn">Belum diuji</span>'?></td>
<td class="act"><form method="post" action="/switch_org.php"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="org" value="<?=$r['id']?>"><button class="btn">Pilih</button></form>
<button class="btn" onclick='om(<?=json_encode(["id"=>$r["id"],"n"=>$r["name"]],JSON_HEX_APOS|JSON_HEX_QUOT)?>)'>Rename</button>
<form method="post" onsubmit="return confirm('Hapus organisasi ini?')"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="id" value="<?=$r['id']?>"><input type="hidden" name="do" value="del"><button class="danger">Hapus</button></form></td></tr><?php endforeach;?></tbody></table></div>
<dialog id="dm"><form method="post"><h3 id="dt">Tambah Organisasi</h3><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="id" id="fid" value="0">
<label>Nama Organisasi / Client</label><input name="name" id="fn" maxlength="80" required autocomplete="off">
<div class="row" style="margin-top:18px;justify-content:flex-end"><button type="button" class="btn" onclick="dm.close()">Batal</button><button>Simpan</button></div></form></dialog>
<script>const dm=document.getElementById('dm');function om(d){d=d||{id:0,n:''};dt.textContent=d.id?'Rename Organisasi':'Tambah Organisasi';fid.value=d.id;fn.value=d.n;dm.showModal()}dm.onclick=e=>{if(e.target===dm)dm.close()}</script>
<?php foot();
