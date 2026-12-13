<?php require 'inc.php';$u=need();
if(tfa_on($u['id'])&&empty($_SESSION['codes'])){header('Location: /dashboard.php');exit;}
if(empty($_SESSION['enr']))$_SESSION['enr']=b32e(random_bytes(20));$sec=$_SESSION['enr'];$codes=$_SESSION['codes']??null;
if($_SERVER['REQUEST_METHOD']==='POST'){chk();
 if(($_POST['do']??'')==='done'){unset($_SESSION['codes']);header('Location: /dashboard.php');exit;}
 if(!$codes){$st=(int)floor(time()/30);$c=preg_replace('/\D/','',$_POST['code']??'');$hit=null;
  if(strlen($c)===6)for($i=-1;$i<=1;$i++)if(hash_equals(totp($sec,$st+$i),$c))$hit=$st+$i;
  if($hit===null)flash('Kode salah. Pastikan jam ponsel akurat lalu coba lagi.',false);
  else{q("REPLACE INTO user_2fa(user_id,secret_enc,confirmed_at,last_step,fail_count,locked_until) VALUES(?,?,NOW(),?,0,NULL)",[$u['id'],enc($sec),$hit]);
   $codes=$_SESSION['codes']=tfa_codes($u['id']);unset($_SESSION['enr']);hist($u['id'],$u['username'],'TWOFA_ENABLE','Pendaftaran authenticator selesai');}}}
$uri='otpauth://totp/'.rawurlencode('MTWA').':'.rawurlencode($u['username']).'?secret='.$sec.'&issuer='.rawurlencode('MTWA');
head('Daftar 2FA');?>
<h2>🔑 Verifikasi Dua Langkah</h2>
<?php if($codes):?><p class="mut">2FA berhasil diaktifkan. <b>Simpan kode pemulihan ini sekarang</b>, tiap kode hanya bisa dipakai sekali dan tidak akan ditampilkan lagi.</p>
<div class="card narrow"><div class="cg"><?php foreach($codes as $c)echo '<code>'.h($c).'</code>';?></div>
<div class="row" style="margin-top:16px"><a class="btn" download="kode-pemulihan-mtwa.txt" href="data:text/plain;charset=utf-8,<?=rawurlencode("Kode pemulihan MTWA (".$u['username'].")\n".implode("\n",$codes)."\n")?>">⬇ Unduh .txt</a>
<form method="post"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="do" value="done"><button>Saya sudah menyimpannya →</button></form></div></div>
<?php else:?><p class="mut">Akun Anda diwajibkan memakai authenticator (Google Authenticator, Microsoft Authenticator, Authy, 1Password, dll).</p>
<div class="grid sg"><div class="card"><h3>1. Scan QR</h3><div id="qr" class="qrbox"></div><p class="mut">Tidak bisa scan? Masukkan secret ini secara manual:</p><code class="big" style="word-break:break-all"><?=h(trim(chunk_split($sec,4,' ')))?></code>
<p><a href="<?=h($uri)?>">Buka di aplikasi authenticator (perangkat ini)</a></p></div>
<div class="card"><h3>2. Masukkan kode</h3><form method="post"><input type="hidden" name="t" value="<?=csrf()?>"><input name="code" placeholder="Kode 6 digit" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required autofocus><button style="width:100%;margin-top:10px">Aktifkan 2FA</button></form>
<p class="mut">Jam server dan ponsel harus akurat (otomatis/NTP).</p></div></div>
<script src="/assets/qr.js?v=<?=@filemtime(__DIR__.'/assets/qr.js')?>"></script><script>try{drawQR('qr',<?=json_encode($uri)?>,5)}catch(e){document.getElementById('qr').textContent='QR gagal dibuat, gunakan secret manual.'}</script><?php endif;?>
<?php foot();
