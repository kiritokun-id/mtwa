<?php require 'inc.php';
if(me()){header('Location: /dashboard.php');exit;}
function login_ok($id){$r=q("SELECT * FROM users WHERE id=?",[$id])->fetch();session_regenerate_id(true);unset($_SESSION['pre']);
 $_SESSION['u']=['id'=>$r['id'],'username'=>$r['username'],'role'=>$r['role'],'org'=>(int)($r['org_id']??1)];hist($r['id'],$r['username'],'LOGIN',myip());header('Location: /dashboard.php');exit;}
$e='';
if($_SERVER['REQUEST_METHOD']==='POST'){chk();
 if(($_POST['do']??'')==='cancel'){unset($_SESSION['pre']);header('Location: /');exit;}
 if(!empty($_SESSION['pre'])){$p=$_SESSION['pre'];
  if($p['t']<time()-300){unset($_SESSION['pre']);$e='Sesi verifikasi habis, silakan login ulang';}
  else{$code=trim($_POST['code']??'');$ok=!empty($_POST['rec'])?tfa_recover($p['id'],$code):tfa_verify($p['id'],$code);
   if($ok===true)login_ok($p['id']);$e=$ok==='lock'?'Terlalu banyak percobaan salah. Coba lagi 5 menit lagi.':'Kode salah';}}
 else{$un=trim($_POST['username']??'');$r=q("SELECT * FROM users WHERE username=?",[$un])->fetch();
  if($r&&password_verify($_POST['password']??'',$r['password_hash'])){
   if(!$r['active'])$e='Akun dinonaktifkan, hubungi admin';
   elseif(tfa_on($r['id'])){$_SESSION['pre']=['id'=>(int)$r['id'],'t'=>time()];}
   else login_ok($r['id']);}
  else{$e='Username / password salah';hist($r['id']??null,mb_substr($un,0,50),'LOGIN_FAIL',myip(),(int)($r['org_id']??1));}}}
$step2=!empty($_SESSION['pre']);
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Login · MTWA</title><script src="/assets/theme.js?v=<?=@filemtime(__DIR__.'/assets/theme.js')?>"></script><link rel="stylesheet" href="/assets/style.css?v=<?=@filemtime(__DIR__.'/assets/style.css')?>"></head><body class="c"><div class="orb o1"></div><div class="orb o2"></div>
<button class="tgb fl" onclick="tg()" type="button" title="Dark / Light">◐</button>
<form method="post" class="card login"><h1>◈ MTWA</h1><p class="mut" style="margin-top:-8px">Management Tools Whitelist Address</p>
<?php if($step2):?><p class="mut">🔑 Verifikasi dua langkah: masukkan kode 6 digit dari aplikasi authenticator.</p><?php else:?><p class="mut">Masuk untuk mengelola akses IP Anda</p><?php endif;?>
<?php if($e)echo '<div class="msg er">'.h($e).'</div>';?><input type="hidden" name="t" value="<?=csrf()?>">
<?php if($step2):?><input name="code" placeholder="Kode 6 digit / kode pemulihan" inputmode="numeric" autocomplete="one-time-code" required autofocus>
<label class="ck"><input type="checkbox" name="rec" value="1"> Pakai kode pemulihan</label><button>Verifikasi →</button><button name="do" value="cancel" class="btn" formnovalidate style="margin-top:8px;width:100%">← Kembali</button>
<?php else:?><input name="username" placeholder="Username" required autofocus><input type="password" name="password" placeholder="Password" required><button>Masuk →</button><?php endif;?></form></body></html>
