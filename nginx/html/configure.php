<?php require 'inc.php';$u=need_perm('menu.configure');$res=null;$W=can('configure.run');
function er($r){$e=$r['errors'][0]??[];return ($e['message']??'?').' (kode '.($e['code']??$r['_http']??'?').')';}
function cf_test(){$o=[];
 $r=cfreq('GET','/user/tokens/verify');$ok=!empty($r['success']);
 if(!$ok&&cfg('account_id')){$r2=cfreq('GET','/accounts/'.cfg('account_id').'/tokens/verify');if(!empty($r2['success'])){$r=$r2;$ok=true;}}
 $o[]=[$ok,'Verifikasi API Token',$ok?'Token valid, status: '.($r['result']['status']??'?'):er($r)];
 if(!cfg('account_id')){$o[]=[false,'Account ID','Belum diisi'];return $o;}
 [$lid,$e]=cf_list_id(true);$o[]=[(bool)$lid,'Cari List "'.cfg('list_name','internal_address').'"',$lid?'Ditemukan, ID: '.$lid:er($e)];
 if($lid){$r=cfreq('GET',cf_acc()."/rules/lists/$lid/items?per_page=5");$ok=!empty($r['success']);$o[]=[$ok,'Baca isi List',$ok?'OK, izin baca tersedia':er($r)];}
 return $o;}
function cf_test_write(){$o=[];$r=cf_ip_add('192.0.2.250');$ok=!empty($r['success']);$o[]=[$ok,'Tulis: tambah IP uji 192.0.2.250',$ok?'Berhasil':er($r)];
 if($ok){$r=cf_ip_del('192.0.2.250');$ok=!empty($r['success']);$o[]=[$ok,'Hapus IP uji',$ok?'Berhasil, list kembali seperti semula':er($r)];}return $o;}
function save_test($res,$by,$w){cfg_set('last_test',json_encode(['t'=>date('Y-m-d H:i:s'),'ok'=>!in_array(false,array_column($res,0),true),'by'=>$by,'w'=>$w,'s'=>$res]));}
if($_SERVER['REQUEST_METHOD']==='POST'){chk();if(!$W)exit('Forbidden');$d=$_POST['do']??'';
 if($d==='test'||$d==='write'){$res=cf_test();if($d==='write')$res=array_merge($res,cf_test_write());save_test($res,$u['username'],$d==='write');
  hist($u['id'],$u['username'],'CONFIG',($d==='write'?'Test tulis':'Test koneksi').' Cloudflare: '.(in_array(false,array_column($res,0),true)?'GAGAL':'OK'));}
 elseif($d==='save'){$ac=trim($_POST['account_id']??'');$ln=trim($_POST['list_name']??'');$tk=trim(preg_replace('/^Bearer\s+/i','',trim($_POST['api_token']??'')));
  if($ac!==''&&!preg_match('/^[a-f0-9]{32}$/i',$ac))flash('Account ID harus 32 karakter hex (tanpa spasi)',false);
  elseif($ln==='')flash('Nama List wajib diisi',false);
  else{cfg_set('enabled',isset($_POST['enabled'])?'1':'0');cfg_set('account_id',$ac);cfg_set('list_name',$ln);cfg_set('list_id','');cfg_set('last_test','');cfg_set('token_name',trim($_POST['token_name']??''));if($tk!=='')cfg_set('api_token',$tk);
   hist($u['id'],$u['username'],'CONFIG','Update konfigurasi Cloudflare List');flash('Konfigurasi disimpan. Jalankan Test Koneksi untuk memastikan.');}
  header('Location: /configure.php');exit;}}
$tk=cfg('api_token');$lt=json_decode(cfg('last_test')?:'null',true);if(!$res&&$lt)$res=$lt['s'];
head('Configure');?>
<h2>🔧 Configure</h2><p class="mut">Organisasi <b><?=h(org_name())?></b> · Integrasi Cloudflare List (disimpan di database, token terenkripsi)</p>
<?php if($lt):?><div class="msg <?=$lt['ok']?'ok':'er'?>"><?=$lt['ok']?'✅ Token & koneksi Cloudflare OK':'❌ Test terakhir GAGAL'?> — dicek terakhir <b><?=h($lt['t'])?></b> oleh <?=h($lt['by'])?><?=$lt['ok']&&$lt['w']?' · uji tulis berhasil':''?>.<?=$lt['ok']?' Tidak perlu mengubah konfigurasi.':' Periksa konfigurasi di bawah.'?></div>
<?php else:?><div class="msg er">Belum ada hasil test untuk konfigurasi saat ini.</div><?php endif;?>
<div class="pg2"><div class="card"><h3>☁ Cloudflare List</h3><form method="post"><input type="hidden" name="t" value="<?=csrf()?>">
<label class="ck"><input type="checkbox" name="enabled" value="1" <?=cfg('enabled','1')==='1'?'checked':''?>> Aktifkan sinkronisasi ke Cloudflare</label>
<label>Account ID</label><input name="account_id" value="<?=h(cfg('account_id'))?>" placeholder="32 karakter hex" autocomplete="off">
<label>Nama List (tipe IP)</label><input name="list_name" value="<?=h(cfg('list_name','internal_address'))?>" autocomplete="off">
<label>Token Name (label)</label><input name="token_name" value="<?=h(cfg('token_name'))?>" placeholder="mis. MTWA-List">
<label>API Token</label><div class="pw"><input type="password" name="api_token" placeholder="<?=$tk?'Tersimpan (••••'.h(substr($tk,-4)).') — kosongkan jika tidak diganti':'Tempel API Token di sini'?>" autocomplete="new-password"><i onclick="vw(this)">👁</i></div>
<div class="btns" style="display:flex;gap:14px;flex-wrap:wrap;margin:22px 0 10px"><button name="do" value="save" style="flex:1;min-width:130px" <?=$W?'':'disabled'?>>💾 Simpan</button><button name="do" value="test" class="btn" style="flex:1;min-width:130px;padding:11px 20px" <?=$W?'':'disabled'?>>🔌 Test Koneksi</button><button name="do" value="write" class="btn" style="flex:1;min-width:130px;padding:11px 20px" <?=$W?'':'disabled'?>>✍ Test Tulis</button></div>
<small class="mut" style="white-space:nowrap;display:block;overflow:hidden;text-overflow:ellipsis">Test memakai data tersimpan. Simpan dulu jika ada perubahan.</small></form></div>
<div class="card"><h3>🧪 Hasil Test</h3><?php if($res):?><ul class="rl"><?php foreach($res as $r)echo '<li class="'.($r[0]?'y':'n').'"><b>'.h($r[1]).'</b><br><small>'.h($r[2]).'</small></li>';?></ul>
<?php if(in_array(false,array_column($res,0),true))echo '<div class="msg er">Cek: token punya izin <b>Account → Account Filter Lists → Edit</b> dan mencakup account ini, Account ID benar, dan nama List sama persis.</div>';?>
<?php else:?><p class="mut"><b>Test Koneksi</b> hanya membaca. <b>Test Tulis</b> menambah lalu menghapus IP uji 192.0.2.250.</p><?php endif;?>
<h3 style="margin-top:22px">ℹ️ Cara kerja</h3><p class="mut">• Database MTWA adalah sumber utama whitelist; Cloudflare hanya mengikuti perubahan.<br>• IP baru di-push ke CF hanya jika belum ada di database; IP lama dihapus dari CF hanya jika tidak dipakai user lain.<br>• Item list yang di-comment <code>MTWA</code> saja yang boleh dihapus aplikasi.<br>• WAF Custom Rule harus memakai list ini, mis. <code>ip.src in $<?=h(cfg('list_name','internal_address'))?></code></p></div></div>
<script>function vw(e){const i=e.previousElementSibling;i.type=i.type==='password'?'text':'password'}</script>
<?php foot();
