<?php require 'inc.php';$me=need_perm('menu.subnet');$W=can('subnet.write');
function do_sync(){set_time_limit(180);
 $r=['t'=>date('Y-m-d H:i:s'),'ok'=>false,'add'=>0,'del'=>0,'keep'=>0,'msg'=>''];
 if(!cf_ready()){$r['msg']='Cloudflare belum dikonfigurasi / nonaktif';return $r;}
 [$lid,$e]=cf_list_id();if(!$lid){$r['msg']=cf_err($e);return $r;}
 $it=cf_items($lid);if(empty($it['success'])){$r['msg']=cf_err($it);return $r;}
 $want=[];foreach(q("SELECT DISTINCT ip FROM whitelist WHERE org_id=?",[oid()]) as $x)$want[$x['ip']]=1;foreach(q("SELECT cidr FROM subnets WHERE org_id=?",[oid()]) as $x)$want[$x['cidr']]=1;
 $have=[];$del=[];
 foreach($it['result'] as $x){$n=ip_norm($x['ip']??'');if($n===false)continue;
  if(owned($x['comment']??'')){if(isset($want[$n])&&!isset($have[$n]))$have[$n]=1;else $del[]=['id'=>$x['id']];}
  elseif(!isset($have[$n]))$have[$n]=2;}
 $add=[];foreach($want as $k=>$_)if(!isset($have[$k]))$add[]=['ip'=>$k,'comment'=>'MTWA'];
 foreach(array_chunk($del,100) as $c){$x=cf_op(cfreq('DELETE',cf_acc()."/rules/lists/$lid/items",['items'=>$c]));if(empty($x['success'])){$r['msg']='Gagal hapus: '.cf_err($x);return $r;}$r['del']+=count($c);}
 foreach(array_chunk($add,100) as $c){$x=cf_op(cfreq('POST',cf_acc()."/rules/lists/$lid/items",$c));if(empty($x['success'])){$r['msg']='Gagal tambah: '.cf_err($x);return $r;}$r['add']+=count($c);}
 $r['keep']=count($want)-count($add);q("UPDATE whitelist SET cf_rule_id='ok' WHERE org_id=?",[oid()]);q("UPDATE subnets SET synced='ok' WHERE org_id=?",[oid()]);$r['ok']=true;return $r;}
if($_SERVER['REQUEST_METHOD']==='POST'){chk();
 if(($_POST['do']??'')==='sync'){if(!can('sync.run'))exit('Forbidden');$r=do_sync();$r['by']=$me['username'];cfg_set('last_sync',json_encode($r));
  hist($me['id'],$me['username'],'SYNC',$r['ok']?"+{$r['add']} ditambah, -{$r['del']} dihapus, {$r['keep']} sudah sesuai":'GAGAL: '.$r['msg']);
  flash($r['ok']?'Sinkronisasi selesai':'Sinkronisasi gagal: '.$r['msg'],$r['ok']);header('Location: /subnet.php');exit;}
 if(!$W)exit('Forbidden');$id=(int)($_POST['id']??0);if($id&&!q("SELECT 1 FROM subnets WHERE id=? AND org_id=?",[$id,oid()])->fetch()){flash('Data tidak ditemukan',false);header('Location: /subnet.php');exit;}
 if(($_POST['do']??'')==='del'){$r=q("SELECT cidr FROM subnets WHERE id=?",[$id])->fetch();
  if($r){q("DELETE FROM subnets WHERE id=?",[$id]);$st=cf_detach($r['cidr']);hist($me['id'],$me['username'],'SUBNET','Hapus '.$r['cidr'].' | '.$st);flash('Dihapus: '.$r['cidr'].' · '.$st);}}
 else{$v=ip_norm($_POST['cidr']??'');$note=trim($_POST['note']??'');
  if($v===false)flash('Format tidak valid. Gunakan IP atau CIDR (IPv4 /8–/32, IPv6 /12–/128)',false);
  elseif(q("SELECT id FROM subnets WHERE cidr=? AND id<>? AND org_id=?",[$v,$id,oid()])->fetch())flash("$v sudah ada di daftar",false);
  else{
   if($id){$o=q("SELECT cidr FROM subnets WHERE id=?",[$id])->fetch();
    q("UPDATE subnets SET synced=IF(cidr=?,synced,NULL),cidr=?,note=? WHERE id=?",[$v,$v,$note,$id]);
    $st=cf_attach($v);if($o&&$o['cidr']!==$v)$st.='; lama '.$o['cidr'].': '.cf_detach($o['cidr']);}
   else{q("INSERT INTO subnets(cidr,note,created_by,org_id) VALUES(?,?,?,?)",[$v,$note,$me['username'],oid()]);$st=cf_attach($v);}
   hist($me['id'],$me['username'],'SUBNET',substr(($id?'Ubah ':'Tambah ')."$v | $st",0,250));flash("Tersimpan: $v · $st");}}
 header('Location: /subnet.php');exit;}
$rows=q("SELECT * FROM subnets WHERE org_id=? ORDER BY id DESC",[oid()])->fetchAll();
$l=json_decode(cfg('last_sync')?:'null',true);$cs=can('sync.run');
head('White Subnet');if(!$W)echo '<style>td.act,.addbtn{display:none}</style>';?>
<div class="row" style="justify-content:space-between"><div><h2>White Subnet</h2><p class="mut">Whitelist IP / blok subnet (CIDR) · <span id="cnt"><?=count($rows)?></span> / <?=count($rows)?> ditampilkan</p></div><button class="addbtn" onclick="om()">＋ Tambah IP / Subnet</button></div>
<div class="card"><h3>⟳ Synchronize</h3><p class="mut" style="margin-top:-6px">Menyamakan whitelist di database MTWA ke Cloudflare List (item dengan comment <code>MTWA</code>)</p><div class="grid wg">
<div class="wd"><small>Status Sync Terakhir</small><?php if(!$l)echo '<span class="pill wn">Belum pernah sync</span>';else echo $l['ok']?'<span class="pill okp">● Berhasil</span>':'<span class="pill off2">✘ Gagal</span>';?></div>
<div class="wd"><small>Waktu</small><b class="mid"><?=h($l['t']??'-')?></b><small>oleh <?=h($l['by']??'-')?></small></div>
<div class="wd"><small>Hasil</small><b class="mid"><?php if($l&&$l['ok'])echo '+'.(int)$l['add'].' ditambah · −'.(int)$l['del'].' dihapus · '.(int)$l['keep'].' sesuai';else echo h($l['msg']??'-');?></b></div></div>
<?php if($cs):?><form method="post" style="margin-top:18px" onsubmit="return confirm('Sinkronkan seluruh whitelist database ke Cloudflare sekarang?')"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="do" value="sync"><button <?=cf_ready()?'':'disabled'?>>⟳ Sync Now</button><?=cf_ready()?'':' <small class="mut">Cloudflare belum dikonfigurasi (menu Configure)</small>'?></form><?php endif;?></div>
<div class="card"><table id="ut" class="tbl"><colgroup><col style="width:56px"><col style="width:340px"><col><col style="width:125px"><col style="width:185px"><col style="width:210px"></colgroup><thead><tr><th>ID</th><th>IP / Subnet</th><th>Keterangan</th><th>Status CF</th><th>Update</th><th></th></tr>
<tr class="fr"><th></th><th><input class="flt" placeholder="🔍 cari IP / subnet"></th><th><input class="flt" placeholder="🔍 cari keterangan"></th><th></th><th></th><th></th></tr></thead><tbody>
<?php foreach($rows as $r):?><tr data-c="<?=h(strtolower($r['cidr']))?>" data-n="<?=h(strtolower($r['note']))?>"><td><?=$r['id']?></td><td class="nw"><code><?=h($r['cidr'])?></code></td><td><?=h($r['note']?:'-')?></td><td><?=$r['synced']==='ok'?'<span class="pill okp">Tersinkron</span>':'<span class="pill wn">Belum</span>'?></td><td class="nw"><?=h($r['updated_at'])?></td>
<td class="act"><button class="btn" onclick='om(<?=json_encode(["id"=>$r["id"],"c"=>$r["cidr"],"n"=>$r["note"]],JSON_HEX_APOS|JSON_HEX_QUOT)?>)'>Edit</button>
<form method="post" onsubmit="return confirm('Hapus entri ini?')"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="id" value="<?=$r['id']?>"><input type="hidden" name="do" value="del"><button class="danger">Hapus</button></form></td></tr><?php endforeach;?></tbody></table><div class="pager"><small class="mut" id="sin"></small><span id="spg"></span></div></div>
<dialog id="dm"><form method="post"><h3 id="dt">Tambah IP / Subnet</h3><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="id" id="fid" value="0">
<label>IP atau Subnet (CIDR)</label><input name="cidr" id="fc" placeholder="contoh 203.0.113.0/24 atau 203.0.113.10" required autocomplete="off"><small class="mut">IPv4 /8–/32, IPv6 /12–/128. Bit host otomatis dinormalkan.</small>
<label>Keterangan</label><input name="note" id="fn" maxlength="100" placeholder="mis. Kantor cabang Surabaya" autocomplete="off">
<div class="row" style="margin-top:18px;justify-content:flex-end"><button type="button" class="btn" onclick="dm.close()">Batal</button><button>Simpan</button></div></form></dialog>
<script>
const dm=document.getElementById('dm'),f=[...document.querySelectorAll('.flt')];
function om(d){const e=!!d;d=d||{id:0,c:'',n:''};dt.textContent=e?'Edit IP / Subnet':'Tambah IP / Subnet';fid.value=d.id;fc.value=d.c;fn.value=d.n;dm.showModal()}
const rows=[...document.querySelectorAll('#ut tbody tr')],per=15;let pg=1;
function ap(reset){if(reset!==false)pg=1;const a=f[0].value.toLowerCase(),b=f[1].value.toLowerCase();const m=rows.filter(r=>r.dataset.c.includes(a)&&r.dataset.n.includes(b));const n=Math.max(1,Math.ceil(m.length/per));pg=Math.min(pg,n);
 rows.forEach(r=>r.hidden=true);m.slice((pg-1)*per,pg*per).forEach(r=>r.hidden=false);cnt.textContent=m.length;
 const pe=document.getElementById('spg');pe.innerHTML='';const bt=(t,p,on)=>{const x=document.createElement('a');x.href='#';x.className='pg'+(on?' on':'');x.textContent=t;x.onclick=e=>{e.preventDefault();pg=p;ap(false)};pe.appendChild(x)};
 if(pg>1){bt('«',1);bt('‹',pg-1)}for(let i=Math.max(1,pg-2);i<=Math.min(n,pg+2);i++)bt(i,i,i===pg);if(pg<n){bt('›',pg+1);bt('»',n)}
 document.getElementById('sin').textContent=m.length+' data · hal '+pg+'/'+n}
f.forEach(x=>x.oninput=ap);dm.onclick=e=>{if(e.target===dm)dm.close()};ap();
</script><?php foot();
