<?php require 'inc.php';$u=need_perm('menu.config');$cw=can('config.write');
if($_SERVER['REQUEST_METHOD']==='POST'){chk();$d=$_POST['do']??'';if(!$cw)exit('Forbidden');
 if($d==='rot'){$lk=(int)($_POST['log_keep_days']??0);$pr=(int)($_POST['pw_rotate_days']??0);
  if(($lk!==0&&($lk<7||$lk>3650))||($pr!==0&&($pr<7||$pr>365)))flash('Log: 0 atau 7–3650 hari. Password: 0 atau 7–365 hari.',false);
  else{cfg_set('log_keep_days',(string)$lk);cfg_set('pw_rotate_days',(string)$pr);hist($u['id'],$u['username'],'CONFIG',"Rotasi: log $lk hari, password $pr hari");flash('Pengaturan rotasi disimpan');}}
 elseif($d==='proxy'){$ok=true;$list=[];foreach(preg_split('/[\s,;]+/',(string)($_POST['trusted_proxies']??'')) as $x){if($x==='')continue;$p=explode('/',$x,2);$ip=filter_var($p[0],FILTER_VALIDATE_IP);$mx=$ip&&strpos($p[0],':')!==false?128:32;
   if(!$ip||(isset($p[1])&&(!ctype_digit($p[1])||(int)$p[1]>$mx))){$ok=false;flash("Format tidak valid: $x (gunakan IP atau CIDR, pisahkan dengan koma)",false);break;}$list[]=$x;}
  if($ok){q("REPLACE INTO settings(k,v) VALUES('0:trusted_proxies',?)",[implode(',',$list)]);hist($u['id'],$u['username'],'CONFIG','Proxy tepercaya: '.($list?implode(', ',$list):'(kosong)'));flash('Pengaturan proxy disimpan');}}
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
<?php $dg=ip_diag();?>
<div class="card"><h3>🌐 Proxy &amp; Deteksi IP</h3>
<p class="mut">Jika MTWA diakses lewat reverse proxy (mis. Nginx Proxy Manager), daftarkan IP proxy agar IP asli pengunjung terbaca dari header <code>X-Real-IP</code> / <code>X-Forwarded-For</code> / <code>CF-Connecting-IP</code>. Rentang private, loopback, dan Cloudflare otomatis dipercaya. Jika nginx MTWA sudah memakai <code>real_ip</code>, kolom ini boleh dikosongkan.</p>
<form method="post"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="do" value="proxy">
<label>Proxy tepercaya tambahan (IP atau CIDR, pisahkan dengan koma)</label><input name="trusted_proxies" value="<?=h(cfg_o(0,'trusted_proxies',''))?>" placeholder="mis. 103.31.159.27" <?=$cw?'':'disabled'?> autocomplete="off">
<button class="full" <?=$cw?'':'disabled'?>>💾 Simpan</button></form>
<h4 style="margin:22px 0 8px">Hasil deteksi pada request Anda saat ini</h4>
<table><tbody><tr><td>REMOTE_ADDR (yang terhubung ke MTWA)</td><td><code><?=h($dg['remote'])?></code> <?=$dg['trusted']?'<span class="pill okp">proxy tepercaya</span>':'<span class="pill wn">bukan proxy tepercaya</span>'?></td></tr>
<?php foreach($dg['h'] as $n=>$v)echo '<tr><td>'.h($n).'</td><td>'.($v!==''?'<code>'.h($v).'</code>':'<span class="mut">-</span>').'</td></tr>';?>
<tr><td><b>IP terdeteksi</b></td><td><code class="big"><?=h($dg['result'])?></code></td></tr></tbody></table>
<?php $rx=$dg['remote'];$xp=explode(',',$dg['h']['X-Forwarded-For']);$hx=array_values(array_filter([ip_ok($dg['h']['CF-Connecting-IP']),ip_ok($dg['h']['X-Real-IP']),ip_ok(trim((string)end($xp)))]));
$df=array_filter($hx,function($v)use($rx){return $v!==$rx;});
if(!$dg['trusted']&&$df)echo '<div class="msg er" style="margin-top:14px">Header proxy menunjuk IP <b>'.h(implode(', ',array_unique($df))).'</b> yang berbeda dari REMOTE_ADDR <b>'.h($rx).'</b>, artinya ada proxy di depan MTWA yang belum dipercaya. Tambahkan IP <b>'.h($rx).'</b> (IP proxy) ke daftar di atas, lalu Simpan.</div>';
elseif(!$dg['trusted']&&$hx)echo '<div class="msg ok" style="margin-top:14px">✅ Header proxy sama dengan REMOTE_ADDR: IP asli pengunjung sudah terpasang (mis. oleh nginx <code>real_ip</code>). Tidak perlu mengisi apa pun.</div>';?></div>
<?php foot();
