<?php require 'inc.php';$u=need();$fc=q("SELECT must_change,pw_changed_at FROM users WHERE id=?",[$u['id']])->fetch();$forced=$fc['must_change']||pw_expired(oid(),$fc['pw_changed_at']);$sc=null;
if($_SERVER['REQUEST_METHOD']==='POST'&&($_POST['do']??'')==='regen'){chk();$r=q("SELECT password_hash FROM users WHERE id=?",[$u['id']])->fetch();
 if(!tfa_on($u['id']))flash('2FA belum aktif',false);elseif(!password_verify($_POST['pw']??'',$r['password_hash']))flash('Password salah',false);
 else{$ok=tfa_verify($u['id'],$_POST['code']??'');if($ok===true){$_SESSION['syscodes']=tfa_codes($u['id']);hist($u['id'],$u['username'],'TWOFA_RECOVERY','Kode pemulihan dibuat ulang');flash('Kode pemulihan baru dibuat. Simpan sekarang.');}elseif($ok==='lock')flash('Terlalu banyak percobaan. Coba lagi 5 menit lagi.',false);else flash('Kode 2FA salah',false);}
 header('Location: /system.php');exit;}
elseif($_SERVER['REQUEST_METHOD']==='POST'){chk();$r=q("SELECT password_hash FROM users WHERE id=?",[$u['id']])->fetch();$n=$_POST['new'];
 if(!password_verify($_POST['old'],$r['password_hash']))flash('Password lama salah',false);
 elseif($n!==$_POST['conf'])flash('Konfirmasi password tidak sama',false);
 elseif($n===$_POST['old'])flash('Password baru tidak boleh sama dengan yang lama',false);
 elseif($m=pw_ok($n,$u['username']))flash($m,false);
 else{q("UPDATE users SET password_hash=?,must_change=0,pw_changed_at=NOW() WHERE id=?",[password_hash($n,PASSWORD_DEFAULT),$u['id']]);hist($u['id'],$u['username'],'PASSWORD','Ganti password');flash('Password berhasil diganti ✔');if($forced){header('Location: /dashboard.php');exit;}}
 header('Location: /system.php');exit;}
head('Profile');if($forced)echo '<div class="msg er">⚠ Anda wajib mengganti password sebelum dapat menggunakan aplikasi.</div>';?>
<h2>👤 Profile</h2><p class="mut">Akun, password, dan keamanan.</p>
<?php $rl=q("SELECT label FROM roles WHERE name=?",[$u['role']])->fetch();$gl=can('scope.all_orgs');$tfo=tfa_on($u['id']);$sc=$_SESSION['syscodes']??null;unset($_SESSION['syscodes']);
$rem=$tfo?(int)q("SELECT COUNT(*) c FROM user_2fa_recovery WHERE user_id=? AND used_at IS NULL",[$u['id']])->fetch()['c']:0;?>
<div class="pg2"><div class="card"><h3>👤 Akun</h3><div class="acc">
<div class="wd"><small>Username</small><b class="big"><?=h($u['username'])?></b></div>
<div class="wd"><small>Role</small><span class="pill v" title="<?=h($rl['label']??'')?>"><?=h($u['role'])?></span></div>
<div class="wd"><small>Organisasi</small><span class="mid"><?=h(org_name())?></span><?php if($gl)echo '<span class="mut" style="font-size:12px">akses semua organisasi</span>';?></div></div></div>
<div class="card"><h3>🔑 Keamanan / 2FA</h3>
<?php if($tfo):?><p>Status: <span class="pill okp">✅ Aktif</span> <small class="mut"><?=$rem?> kode pemulihan tersisa</small></p>
<?php if($sc):?><p class="mut">Kode pemulihan baru (tampil sekali):</p><div class="cg"><?php foreach($sc as $c)echo '<code>'.h($c).'</code>';?></div><?php endif;?>
<details class="rg2"><summary>Buat ulang kode pemulihan</summary><form method="post"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="do" value="regen"><input type="password" name="pw" placeholder="Password" required autocomplete="current-password"><input name="code" placeholder="Kode 2FA 6 digit" inputmode="numeric" required autocomplete="off"><button style="width:100%;margin-top:8px">Buat Ulang Kode</button></form></details>
<p class="mut">Penonaktifan 2FA dilakukan oleh admin.</p>
<?php else:?><p>Status: <span class="pill wn">⚠ Belum aktif</span></p><p class="mut">Aktivasi 2FA dilakukan oleh admin.</p><?php endif;?></div></div>
<div class="card"><h3>🔒 Ganti password</h3><form method="post" id="pf"><input type="hidden" name="t" value="<?=csrf()?>"><div class="pwgrid"><div>
<label>Password saat ini</label><div class="pw"><input type="password" name="old" required autocomplete="current-password"><i onclick="vw(this)">👁</i></div>
<label>Password baru</label><div class="pw"><input type="password" name="new" id="np" required autocomplete="new-password"><i onclick="vw(this)">👁</i></div>
<label>Ulangi password baru</label><div class="pw"><input type="password" name="conf" id="cp" required autocomplete="new-password"><i onclick="vw(this)">👁</i></div><small id="mt"></small></div>
<div><label>Syarat password</label><ul class="rl" id="rl"><li data-r="len">Minimal 8 karakter</li><li data-r="up">Huruf besar</li><li data-r="lo">Huruf kecil</li><li data-r="dg">Angka</li><li data-r="sp">Karakter spesial</li><li data-r="nu">Tidak mengandung username</li></ul>
<div class="bar"><span id="bf"></span></div><small id="bl" class="mut">Kekuatan password</small></div></div>
<button id="sb" disabled class="full">💾 Simpan password</button></form></div>
<script>
const un=<?=json_encode(strtolower($u['username']))?>,np=document.getElementById('np'),cp=document.getElementById('cp'),sb=document.getElementById('sb');
function vw(e){const i=e.previousElementSibling;i.type=i.type==='password'?'text':'password'}
function ck(){const p=np.value,t={len:p.length>=8,up:/[A-Z]/.test(p),lo:/[a-z]/.test(p),dg:/\d/.test(p),sp:/[^A-Za-z0-9]/.test(p),nu:p&&!p.toLowerCase().includes(un)};
 let s=0;document.querySelectorAll('#rl li').forEach(l=>{const o=t[l.dataset.r];l.className=o?'y':'';if(o)s++});
 if(p.length>=12&&s==6)s=7;const c=['#ff4d6d','#ff4d6d','#ff4d6d','#ff9f43','#ff9f43','#feca57','#00dc96','#00d4ff'],n=['','Sangat lemah','Lemah','Lemah','Cukup','Sedang','Kuat','Sangat kuat'];
 const b=document.getElementById('bf');b.style.width=(p?s/7*100:0)+'%';b.style.background=c[s];document.getElementById('bl').textContent=p?n[s]:'Kekuatan password';
 const m=cp.value&&cp.value===p;document.getElementById('mt').textContent=cp.value?(m?'✔ Cocok':'✘ Tidak cocok'):'';
 sb.disabled=!(s>=6&&m)}
np.oninput=cp.oninput=ck;
</script><?php foot();
