<?php
session_start();
$db=new PDO('mysql:host=mariadb;dbname='.getenv('DB_NAME').';charset=utf8mb4',getenv('DB_USER'),getenv('DB_PASS'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
function q($s,$p=[]){global $db;$t=$db->prepare($s);$t->execute($p);return $t;}
function h($s){return htmlspecialchars((string)$s,ENT_QUOTES);}
if(!q("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='must_change'")->fetch())q("ALTER TABLE users ADD must_change TINYINT(1) NOT NULL DEFAULT 0");
if(!q("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='active'")->fetch())q("ALTER TABLE users ADD active TINYINT(1) NOT NULL DEFAULT 1");
if(!q("SELECT COUNT(*) c FROM users")->fetch()['c']){$ap=getenv('ADMIN_PASS');if(!$ap){http_response_code(500);exit('ADMIN_PASS belum diisi di file .env');}q("INSERT INTO users(username,password_hash,role) VALUES('admin',?,'admin')",[password_hash($ap,PASSWORD_DEFAULT)]);}
function me(){return $_SESSION['u']??null;}
function need($role=null){$u=me();if(!$u){header('Location: /');exit;}
  $d=q("SELECT active,must_change,org_id,tfa_req,pw_changed_at,role FROM users WHERE id=?",[$u['id']])->fetch();
  if(!$d||!$d['active']){session_destroy();header('Location: /');exit;}
  $u['role']=$d['role'];$u['org']=(int)($d['org_id']??1);$_SESSION['u']=$u;$f=basename($_SERVER['SCRIPT_NAME']);
  if($d['tfa_req']&&!tfa_on($u['id'])){if(!in_array($f,['enroll.php','logout.php'],true)){header('Location: /enroll.php');exit;}}
  elseif($d['must_change']||pw_expired(oid(),$d['pw_changed_at'])){if(!in_array($f,['system.php','logout.php'],true)){header('Location: /system.php');exit;}}
  if($role&&!in_array($u['role'],(array)$role,true)){http_response_code(403);exit('Forbidden');}
  return $u;}
function csrf(){return $_SESSION['t']??=bin2hex(random_bytes(16));}
function chk(){if(($_POST['t']??'')!==csrf()){http_response_code(400);exit('CSRF');}}
function flash($m=null,$ok=true){if($m){$_SESSION['f']=[$m,$ok];return;}$f=$_SESSION['f']??null;unset($_SESSION['f']);return $f;}
function hist($uid,$un,$a,$d,$org=null){q("INSERT INTO history(user_id,username,action,detail,org_id) VALUES(?,?,?,?,?)",[$uid,$un,$a,mb_substr((string)$d,0,250),$org??oid()]);}
function myip(){$i=$_SERVER['HTTP_CF_CONNECTING_IP']??$_SERVER['REMOTE_ADDR'];return $i;}
q("CREATE TABLE IF NOT EXISTS settings(k VARCHAR(50) PRIMARY KEY,v TEXT)");
q("CREATE TABLE IF NOT EXISTS subnets(id INT AUTO_INCREMENT PRIMARY KEY,cidr VARCHAR(50) UNIQUE NOT NULL,note VARCHAR(100) DEFAULT '',synced VARCHAR(4) NULL,created_by VARCHAR(50),updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)");
q("CREATE TABLE IF NOT EXISTS orgs(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(80) UNIQUE NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
function col_has($t,$c){return (bool)q("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?",[$t,$c])->fetch();}
function try_q($s){try{q($s);}catch(Exception $e){}}
if(!q("SELECT COUNT(*) c FROM orgs")->fetch()['c']){q("INSERT INTO orgs(id,name) VALUES(1,'Default')");q("UPDATE settings SET k=CONCAT('1:',k) WHERE k NOT LIKE '%:%'");}
if(!col_has('users','org_id')){q("ALTER TABLE users ADD org_id INT NULL");q("UPDATE users SET org_id=1 WHERE role='user'");}
if(!col_has('history','org_id'))q("ALTER TABLE history ADD org_id INT NOT NULL DEFAULT 1");
if(!col_has('whitelist','org_id')){q("ALTER TABLE whitelist ADD org_id INT NOT NULL DEFAULT 1");q("ALTER TABLE whitelist ADD UNIQUE KEY uo(user_id,org_id)");try_q("ALTER TABLE whitelist DROP INDEX uu");try_q("ALTER TABLE whitelist DROP INDEX uf");}
if(!col_has('subnets','org_id')){q("ALTER TABLE subnets ADD org_id INT NOT NULL DEFAULT 1");q("ALTER TABLE subnets ADD UNIQUE KEY oc(org_id,cidr)");try_q("ALTER TABLE subnets DROP INDEX cidr");}
if(strpos((string)q("SELECT COLUMN_TYPE t FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='role'")->fetch()['t'],'operator')===false)q("ALTER TABLE users MODIFY role ENUM('admin','user','operator') DEFAULT 'user'");
function oid(){if(isset($GLOBALS['ORGX']))return $GLOBALS['ORGX'];$u=me();if(!$u)return 1;
  if(can('scope.all_orgs')){if(empty($_SESSION['org']))$_SESSION['org']=(int)q("SELECT MIN(id) m FROM orgs")->fetch()['m'];return (int)$_SESSION['org'];}
  return (int)($u['org']??1);}
function orgs_all(){return q("SELECT * FROM orgs ORDER BY name")->fetchAll();}
function org_name(){return q("SELECT name FROM orgs WHERE id=?",[oid()])->fetch()['name']??'-';}
q("CREATE TABLE IF NOT EXISTS roles(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(30) UNIQUE NOT NULL,label VARCHAR(60) NOT NULL,is_system TINYINT(1) NOT NULL DEFAULT 0,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
q("CREATE TABLE IF NOT EXISTS role_perms(role_id INT NOT NULL,perm VARCHAR(60) NOT NULL,PRIMARY KEY(role_id,perm),FOREIGN KEY(role_id) REFERENCES roles(id) ON DELETE CASCADE)");
q("CREATE TABLE IF NOT EXISTS user_2fa(user_id INT PRIMARY KEY,secret_enc TEXT,confirmed_at DATETIME NULL,last_step BIGINT NOT NULL DEFAULT 0,fail_count INT NOT NULL DEFAULT 0,locked_until DATETIME NULL)");
q("CREATE TABLE IF NOT EXISTS user_2fa_recovery(id INT AUTO_INCREMENT PRIMARY KEY,user_id INT NOT NULL,code_hash VARCHAR(255) NOT NULL,used_at DATETIME NULL,KEY(user_id))");
if(!col_has('users','role_id'))q("ALTER TABLE users ADD role_id INT NULL");
if(!col_has('users','tfa_req'))q("ALTER TABLE users ADD tfa_req TINYINT(1) NOT NULL DEFAULT 0");
if(!col_has('users','pw_changed_at')){q("ALTER TABLE users ADD pw_changed_at DATETIME NULL");q("UPDATE users SET pw_changed_at=NOW()");}
if(stripos(q("SELECT COLUMN_TYPE t FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='role'")->fetch()['t'],'enum')===0)q("ALTER TABLE users MODIFY role VARCHAR(30) NOT NULL DEFAULT 'user'");
if(!q("SELECT COUNT(*) c FROM roles")->fetch()['c']){
  $seed=['admin'=>['Administrator',['*']],'operator'=>['Operator',['menu.dashboard','menu.system','menu.sync','menu.history','menu.subnet','subnet.write']],'user'=>['User',['menu.dashboard','menu.system','menu.sync','menu.history']]];
  foreach($seed as $n=>$s){q("INSERT INTO roles(name,label,is_system) VALUES(?,?,1)",[$n,$s[0]]);$rid=$db->lastInsertId();foreach($s[1] as $p)q("INSERT INTO role_perms(role_id,perm) VALUES(?,?)",[$rid,$p]);}}
if(q("SELECT 1 FROM users WHERE role_id IS NULL LIMIT 1")->fetch())q("UPDATE users u JOIN roles r ON r.name=u.role SET u.role_id=r.id WHERE u.role_id IS NULL");
function ck(){return hash('sha256','wmt|'.getenv('DB_PASS'),true);} // prefix kunci dipertahankan agar kompatibel dengan instalasi lama
function cfg($k,$d=''){$r=q("SELECT v FROM settings WHERE k=?",[oid().':'.$k])->fetch();if(!$r)return $d;$v=$r['v'];
 if($k==='api_token'){$b=base64_decode($v);$x=openssl_decrypt(substr($b,16),'aes-256-cbc',ck(),OPENSSL_RAW_DATA,substr($b,0,16));return $x===false?'':$x;}return $v;}
function cfg_set($k,$v){if($k==='api_token'){$iv=random_bytes(16);$v=base64_encode($iv.openssl_encrypt($v,'aes-256-cbc',ck(),OPENSSL_RAW_DATA,$iv));}q("REPLACE INTO settings(k,v) VALUES(?,?)",[oid().':'.$k,$v]);}
function cfreq($m,$url,$body=null){
  $c=curl_init('https://api.cloudflare.com/client/v4'.$url);
  curl_setopt_array($c,[CURLOPT_CUSTOMREQUEST=>$m,CURLOPT_RETURNTRANSFER=>1,CURLOPT_TIMEOUT=>15,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.cfg('api_token'),'Content-Type: application/json']]);
  if($body)curl_setopt($c,CURLOPT_POSTFIELDS,json_encode($body));
  $o=curl_exec($c);$code=curl_getinfo($c,CURLINFO_HTTP_CODE);$er=curl_error($c);
  $j=json_decode((string)$o,true)?:['success'=>false,'errors'=>[['code'=>$code,'message'=>$er?:'tidak ada respon']]];$j['_http']=$code;return $j;
}
function owned($c){return strpos((string)$c,'MTWA')===0||strpos((string)$c,'WMT')===0;} // WMT = penanda lama (kompatibilitas)
function cf_acc(){$a=cfg('account_id');return $a?'/accounts/'.$a:'';}
function cf_ready(){return cfg('enabled','1')==='1'&&cfg('api_token')&&cfg('account_id')&&cfg('list_name','internal_address');}
function cf_list_id($force=false){
  if(!$force&&($id=cfg('list_id')))return [$id,null];
  $r=cfreq('GET',cf_acc().'/rules/lists');if(empty($r['success']))return [null,$r];
  foreach($r['result'] as $l)if(strcasecmp($l['name'],cfg('list_name','internal_address'))===0&&($l['kind']??'')==='ip'){cfg_set('list_id',$l['id']);return [$l['id'],null];}
  return [null,['errors'=>[['code'=>404,'message'=>'List "'.cfg('list_name','internal_address').'" (tipe IP) tidak ditemukan']]]];
}
function cf_op($r){
  if(empty($r['success']))return $r;$op=$r['result']['operation_id']??null;if(!$op)return $r;
  for($i=0;$i<8;$i++){$s=cfreq('GET',cf_acc().'/rules/lists/bulk_operations/'.$op);$st=$s['result']['status']??'';
    if($st==='completed')return ['success'=>true];
    if($st==='failed')return ['success'=>false,'errors'=>[['code'=>0,'message'=>$s['result']['error']??'operasi list gagal']]];usleep(500000);}
  return ['success'=>true];
}
function cf_items($lid){$all=[];$cur='';
  for($i=0;$i<20;$i++){$r=cfreq('GET',cf_acc()."/rules/lists/$lid/items?per_page=500".($cur?'&cursor='.urlencode($cur):''));
    if(empty($r['success']))return $r;$all=array_merge($all,$r['result']);$cur=$r['result_info']['cursors']['after']??'';if(!$cur||!$r['result'])break;}
  return ['success'=>true,'result'=>$all];
}
function cf_find($lid,$ip){$it=cf_items($lid);if(empty($it['success']))return [null,$it];
  foreach($it['result'] as $x){if(empty($x['ip']))continue;$n=ip_norm($x['ip']);if($n!==false&&$n===$ip)return [$x,null];}return [false,null];}
function cf_ip_add($ip){[$lid,$e]=cf_list_id();if(!$lid)return $e;[$x,$e]=cf_find($lid,$ip);if($e)return $e;
  if($x)return ['success'=>true,'note'=>'IP sudah ada di CF'];
  return cf_op(cfreq('POST',cf_acc()."/rules/lists/$lid/items",[['ip'=>$ip,'comment'=>'MTWA']]));}
function cf_ip_del($ip){[$lid,$e]=cf_list_id();if(!$lid)return $e;[$x,$e]=cf_find($lid,$ip);if($e)return $e;
  if(!$x)return ['success'=>true,'note'=>'IP tidak ada di CF'];
  if(!owned($x['comment']??''))return ['success'=>true,'note'=>'item manual, tidak dihapus'];
  return cf_op(cfreq('DELETE',cf_acc()."/rules/lists/$lid/items",['items'=>[['id'=>$x['id']]]]));}
function cf_err($r){return ($r['errors'][0]['message']??'?').' (kode '.($r['errors'][0]['code']??'?').') - cek menu Configure';}
function pw_ok($p,$un=''){
  if(strlen($p)<8)return 'Password minimal 8 karakter';
  if(!preg_match('/[A-Z]/',$p))return 'Harus ada huruf besar';
  if(!preg_match('/[a-z]/',$p))return 'Harus ada huruf kecil';
  if(!preg_match('/\d/',$p))return 'Harus ada angka';
  if(!preg_match('/[^A-Za-z0-9]/',$p))return 'Harus ada karakter spesial (!@#$%^&* dst)';
  if($un&&stripos($p,$un)!==false)return 'Password tidak boleh mengandung username';
  return '';
}
function ip_norm($s){$s=trim((string)$s);$len=null;
  if(strpos($s,'/')!==false){[$s,$len]=explode('/',$s,2);if(!ctype_digit($len))return false;$len=(int)$len;}
  $p=@inet_pton($s);if($p===false)return false;$bits=strlen($p)*8;
  if($len===null||$len===$bits)return inet_ntop($p);
  if($len<($bits==32?8:12)||$len>$bits)return false;
  for($i=0;$i<strlen($p);$i++){$b=max(0,min(8,$len-$i*8));$p[$i]=chr(ord($p[$i])&((0xFF00>>$b)&0xFF));}
  return inet_ntop($p).'/'.$len;}
function ref_count($v){return (int)q("SELECT (SELECT COUNT(*) FROM whitelist WHERE ip=? AND org_id=?)+(SELECT COUNT(*) FROM subnets WHERE cidr=? AND org_id=?) c",[$v,oid(),$v,oid()])->fetch()['c'];}
function is_syn($v){return (int)q("SELECT (SELECT COUNT(*) FROM whitelist WHERE ip=? AND org_id=? AND cf_rule_id='ok')+(SELECT COUNT(*) FROM subnets WHERE cidr=? AND org_id=? AND synced='ok') c",[$v,oid(),$v,oid()])->fetch()['c']>0;}
function mark_syn($v){q("UPDATE whitelist SET cf_rule_id='ok' WHERE ip=? AND org_id=?",[$v,oid()]);q("UPDATE subnets SET synced='ok' WHERE cidr=? AND org_id=?",[$v,oid()]);}
function cf_attach($v){if(is_syn($v))return 'sudah ada, tidak di-push ke CF';if(!cf_ready())return 'CF dilewati (belum dikonfigurasi)';
  $r=cf_ip_add($v);if(!empty($r['success'])){mark_syn($v);return 'CF: '.($r['note']??'ditambahkan');}return 'CF GAGAL: '.cf_err($r);}
function cf_detach($v){if(ref_count($v)>0)return 'masih dipakai entri lain, dipertahankan di CF';if(!cf_ready())return 'CF dilewati';
  $r=cf_ip_del($v);return !empty($r['success'])?'dihapus dari CF':'CF GAGAL: '.cf_err($r);}
function wl_set($uid,$ip,$by){  // DB MTWA = sumber utama; CF hanya mengikuti delta
  $ip=inet_ntop(inet_pton($ip));$fam=strpos($ip,':')!==false?6:4;$u=q("SELECT username FROM users WHERE id=?",[$uid])->fetch()['username'];
  $old=q("SELECT ip FROM whitelist WHERE user_id=? AND org_id=?",[$uid,oid()])->fetch();
  $syn=is_syn($ip);$ok=$syn;$m=[];
  if($syn)$m[]='IP sudah ada di database, tidak di-push ke CF';
  elseif(!cf_ready())$m[]='CF dilewati (belum dikonfigurasi)';
  else{$r=cf_ip_add($ip);$ok=!empty($r['success']);$m[]=$ok?'CF: IP baru '.($r['note']??'ditambahkan'):'CF GAGAL: '.cf_err($r);}
  q("REPLACE INTO whitelist(user_id,org_id,family,ip,cf_rule_id) VALUES(?,?,?,?,?)",[$uid,oid(),$fam,$ip,$ok?'ok':null]);
  if($ok&&!$syn)mark_syn($ip);
  if($old&&$old['ip']!==$ip){
    if(ref_count($old['ip'])>0)$m[]='IP lama '.$old['ip'].' masih dipakai user lain, dipertahankan di CF';
    elseif(cf_ready()){$r=cf_ip_del($old['ip']);$m[]=!empty($r['success'])?'IP lama dihapus dari CF':'CF GAGAL hapus IP lama: '.cf_err($r);}}
  $st=implode('; ',$m);hist($uid,$u,'WHITELIST',substr(($old?$old['ip'].' → ':'')."$ip (IPv$fam) oleh $by | $st",0,250));return $st;
}
function wl_unset($uid,$by){  // cabut whitelist user di semua organisasi
  $rows=q("SELECT w.ip,w.org_id,u.username FROM whitelist w JOIN users u ON u.id=w.user_id WHERE w.user_id=?",[$uid])->fetchAll();$out=[];
  foreach($rows as $o){$GLOBALS['ORGX']=(int)$o['org_id'];q("DELETE FROM whitelist WHERE user_id=? AND org_id=?",[$uid,$o['org_id']]);
    if(ref_count($o['ip'])>0)$st='masih dipakai user lain, tetap ada di CF';
    elseif(!cf_ready())$st='CF dilewati';
    else{$r=cf_ip_del($o['ip']);$st=!empty($r['success'])?'dihapus dari CF':'CF GAGAL: '.cf_err($r);}
    hist($uid,$o['username'],'UNWHITELIST',substr($o['ip']." dicabut oleh $by | $st",0,250));$out[]='whitelist '.$o['ip'].' dicabut ('.$st.')';}
  unset($GLOBALS['ORGX']);return implode('; ',$out);}
function head($t){$u=me();$a=can('scope.all_orgs');$cur=basename($_SERVER['SCRIPT_NAME']);
 $nv=function($f,$i,$l,$c='')use($cur){return '<a class="nv'.($c?' '.$c:'').($cur===$f?' on':'').'" href="/'.$f.'"><i>'.$i.'</i>'.$l.'</a>';};?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><title><?=h($t)?> · MTWA</title><script src="/assets/theme.js?v=<?=@filemtime(__DIR__."/assets/theme.js")?>"></script><link rel="stylesheet" href="/assets/style.css?v=<?=@filemtime(__DIR__."/assets/style.css")?>"></head><body><div class="orb o1"></div><div class="orb o2"></div><div class="bd" onclick="document.body.classList.remove('so')"></div>
<aside><div class="me"><span class="av"><?=h(strtoupper($u['username'][0]))?></span><div><b><?=h($u['username'])?></b><br><small><?=h($u['role'])?></small></div></div>
<?php if($a):?><form method="post" action="/switch_org.php" class="osw"><input type="hidden" name="t" value="<?=csrf()?>"><label>🏢 Organisasi</label><select name="org" onchange="this.form.submit()"><?php foreach(orgs_all() as $o)echo '<option value="'.$o['id'].'"'.($o['id']==oid()?' selected':'').'>'.h($o['name']).'</option>';?></select></form>
<?php else:?><div class="osw"><label>🏢 Organisasi</label><b><?=h(org_name())?></b></div><?php endif;?>
<?php $top=[];$grp=[];foreach(menus() as $m){if(!can($m[3]))continue;if($m[5]==='sys')$grp[]=$m;else $top[]=$m;}
foreach($top as $m)echo $nv($m[0],$m[1],$m[2]);
if($grp){$op=false;foreach($grp as $m)if($m[0]===$cur)$op=true;echo '<details class="grp"'.($op?' open':'').'><summary class="nv"><i>⚙</i>System<b class="chev">▸</b></summary><div class="subs">';foreach($grp as $m)echo $nv($m[0],$m[1],$m[2],'sub');echo '</div></details><script>(function(){try{var d=document.querySelector("details.grp");if(!d)return;if(d.open)localStorage.setItem("grp","1");else if(localStorage.getItem("grp")==="1")d.open=true;d.addEventListener("toggle",function(){localStorage.setItem("grp",d.open?"1":"0")})}catch(e){}})()</script>';}?>
<span class="sp"></span><button class="tgx" onclick="tg()">◐ &nbsp;Dark / Light</button><a class="nv out" href="/logout.php"><i>⏻</i>Logout</a></aside>
<div class="wrap"><header><button class="hb" onclick="document.body.classList.toggle('so')">☰</button><b>Management Tools Whitelist Address</b></header><main>
<?php if($f=flash()):?><div class="msg <?=$f[1]?'ok':'er'?>"><?=h($f[0])?></div><?php endif;}
function foot(){echo '</main></div></body></html>';}
function hist_view($uid=null){$cap=500;
 $rows=q("SELECT * FROM history WHERE org_id=? ".($uid?"AND user_id=? ":"")."ORDER BY id DESC LIMIT $cap",$uid?[oid(),$uid]:[oid()])->fetchAll();
 $o='<option value="">Semua aksi</option>';foreach(['LOGIN','LOGIN_FAIL','LOGOUT','WHITELIST','UNWHITELIST','PASSWORD','USER_SAVE','USER_DEL','USER_STATUS','ROLE_SAVE','ROLE_DEL','ROLE_ASSIGN','CONFIG','SUBNET','SYNC','ORG','TWOFA_ENABLE','TWOFA_DISABLE','TWOFA_FAIL','TWOFA_RECOVERY','TWOFA_RESET','LOG_ROTATE','SYSTEM_UPDATE'] as $x)$o.="<option>$x</option>";
 echo '<table id="ht" class="hist"><colgroup><col style="width:175px"><col style="width:140px"><col style="width:150px"><col></colgroup><thead><tr><th class="nw">Waktu</th><th>Aksi</th><th>User</th><th>Detail</th></tr><tr class="fr"><th></th><th><select class="hf" name="a">'.$o.'</select></th><th>'.($uid?'':'<input class="hf" name="u" placeholder="🔍 cari user" autocomplete="off">').'</th><th><input class="hf" name="d" placeholder="🔍 cari detail" autocomplete="off"></th></tr></thead><tbody>';
 foreach($rows as $r)echo '<tr data-u="'.h(strtolower($r['username'])).'" data-a="'.h($r['action']).'" data-d="'.h(strtolower($r['detail'])).'"><td class="nw">'.h($r['created_at']).'</td><td><span class="tag">'.h($r['action']).'</span></td><td>'.h($r['username']).'</td><td>'.h($r['detail']).'</td></tr>';
 echo '<tr id="hno" hidden><td colspan="4" class="mut">Tidak ada data</td></tr></tbody></table><div class="pager"><small class="mut" id="hin"></small><span id="hpg"></span></div>';
 echo <<<'JS'
<script>(function(){const per=15,cap=500,rs=[...document.querySelectorAll('#ht tbody tr[data-u]')],fi=[...document.querySelectorAll('#ht .hf')],pg=document.getElementById('hpg'),inf=document.getElementById('hin'),no=document.getElementById('hno');let p=1,m=rs;
const v=n=>(fi.find(x=>x.name===n)||{value:''}).value.toLowerCase().trim();
function ap(){const u=v('u'),a=(fi.find(x=>x.name==='a')||{value:''}).value,d=v('d');m=rs.filter(r=>r.dataset.u.includes(u)&&(!a||r.dataset.a===a)&&r.dataset.d.includes(d));p=1;rd()}
function bt(t,n,on){const a=document.createElement('a');a.href='#';a.className='pg'+(on?' on':'');a.textContent=t;a.onclick=e=>{e.preventDefault();p=n;rd()};pg.appendChild(a)}
function rd(){const n=Math.max(1,Math.ceil(m.length/per));p=Math.min(Math.max(p,1),n);rs.forEach(r=>r.hidden=true);m.slice((p-1)*per,p*per).forEach(r=>r.hidden=false);no.hidden=m.length>0;
inf.textContent=m.length+' data (dari '+cap+' terakhir) · hal '+p+'/'+n;pg.innerHTML='';
if(p>1){bt('«',1);bt('‹',p-1)}for(let i=Math.max(1,p-2);i<=Math.min(n,p+2);i++)bt(i,i,i===p);if(p<n){bt('›',p+1);bt('»',n)}}
fi.forEach(x=>{x.oninput=x.onchange=ap});ap()})()</script>
JS;
}

// ===== RBAC dinamis =====
function perms(){static $p=null;$u=me();if(!$u)return [];if($p===null)$p=array_column(q("SELECT perm FROM role_perms WHERE role_id=(SELECT role_id FROM users WHERE id=?)",[$u['id']])->fetchAll(),'perm');return $p;}
function can($x){$p=perms();return in_array('*',$p,true)||in_array($x,$p,true);}
function role_perms_of($r){return array_column(q("SELECT perm FROM role_perms WHERE role_id=?",[$r])->fetchAll(),'perm');}
function role_ok($r){if(!q("SELECT 1 FROM roles WHERE id=?",[$r])->fetch())return false;foreach(role_perms_of($r) as $p)if(!can($p))return false;return true;}
function role_global($r){$p=role_perms_of($r);return in_array('*',$p,true)||in_array('scope.all_orgs',$p,true);}
function need_perm($x){$u=need();if(!can($x)){http_response_code(403);exit('Forbidden');}return $u;}
function menus(){return [ // file, ikon, label, izin-lihat, izin-ubah, grup ('sys' = di dalam menu System)
 ['dashboard.php','▦','Dashboard','menu.dashboard',null,''],['subnet.php','🌐','White Subnet','menu.subnet','subnet.write',''],
 ['configure.php','🔧','Configure','menu.configure','configure.run',''],['system.php','👤','Profile','menu.system',null,''],
 ['users.php','👥','User','menu.users','users.write','sys'],['roles.php','🛡️','Roles','menu.roles','roles.write','sys'],['config.php','☁','Setting','menu.config','config.write','sys'],
 ['audit.php','📜','Audit Log','menu.history',null,'sys'],['orgs.php','🏢','Organization','menu.orgs','orgs.write','sys'],['update.php','🛠️','Development','menu.update','update.apply','sys']];}
function extra_perms(){return ['history.all'=>'Lihat log semua user (organisasi aktif)','sync.run'=>'Jalankan Sync Now (di White Subnet)','scope.all_orgs'=>'Akses semua organisasi (pindah organisasi)','security.2fa_policy'=>'Atur wajib 2FA per user','security.2fa_reset'=>'Reset 2FA user'];}
// ===== rotasi password & log =====
function cfg_o($o,$k,$d=''){$r=q("SELECT v FROM settings WHERE k=?",["$o:$k"])->fetch();return $r?$r['v']:$d;}
function pw_expired($org,$changed){$d=(int)cfg_o($org,'pw_rotate_days','0');return $d>0&&$changed&&strtotime($changed)<time()-$d*86400;}
function log_rotate($org){$d=(int)cfg_o($org,'log_keep_days','0');if($d<1)return 0;
  $n=q("DELETE FROM history WHERE org_id=? AND created_at < NOW() - INTERVAL $d DAY",[$org])->rowCount();
  if($n)hist(null,'system','LOG_ROTATE',"Hapus $n baris log lebih dari $d hari",$org);return $n;}
if(cfg_o(0,'rot_last')!==date('Y-m-d')){q("REPLACE INTO settings(k,v) VALUES('0:rot_last',?)",[date('Y-m-d')]);foreach(q("SELECT id FROM orgs")->fetchAll() as $o)log_rotate((int)$o['id']);}
// ===== 2FA (TOTP RFC 6238) =====
const B32='ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
function b32e($s){$b='';foreach(str_split($s) as $c)$b.=str_pad(decbin(ord($c)),8,'0',STR_PAD_LEFT);$o='';foreach(str_split($b,5) as $x)$o.=B32[bindec(str_pad($x,5,'0'))];return $o;}
function b32d($s){$b='';foreach(str_split(strtoupper($s)) as $c){$p=strpos(B32,$c);if($p===false)continue;$b.=str_pad(decbin($p),5,'0',STR_PAD_LEFT);}$o='';foreach(str_split($b,8) as $x)if(strlen($x)===8)$o.=chr(bindec($x));return $o;}
function totp($sec,$step){$h=hash_hmac('sha1',pack('J',$step),b32d($sec),true);$o=ord($h[19])&15;$n=((ord($h[$o])&0x7f)<<24)|(ord($h[$o+1])<<16)|(ord($h[$o+2])<<8)|ord($h[$o+3]);return str_pad((string)($n%1000000),6,'0',STR_PAD_LEFT);}
function enc($s){$iv=random_bytes(16);return base64_encode($iv.openssl_encrypt($s,'aes-256-cbc',ck(),OPENSSL_RAW_DATA,$iv));}
function dec($s){$b=base64_decode($s);return openssl_decrypt(substr($b,16),'aes-256-cbc',ck(),OPENSSL_RAW_DATA,substr($b,0,16));}
function tfa_on($uid){return (bool)q("SELECT 1 FROM user_2fa WHERE user_id=? AND confirmed_at IS NOT NULL",[$uid])->fetch();}
function tfa_fail($uid){$r=q("SELECT fail_count FROM user_2fa WHERE user_id=?",[$uid])->fetch();$fc=(int)($r['fail_count']??0)+1;$lock=$fc>=5;
  q("UPDATE user_2fa SET fail_count=?,locked_until=? WHERE user_id=?",[$lock?0:$fc,$lock?date('Y-m-d H:i:s',time()+300):null,$uid]);
  $u=q("SELECT username,org_id FROM users WHERE id=?",[$uid])->fetch();hist($uid,$u['username']??'?','TWOFA_FAIL',myip().($lock?' (dikunci 5 menit)':''),(int)($u['org_id']??1));}
function tfa_locked($uid){$r=q("SELECT locked_until FROM user_2fa WHERE user_id=?",[$uid])->fetch();return $r&&$r['locked_until']&&strtotime($r['locked_until'])>time();}
function tfa_verify($uid,$code){ // true | false | 'lock'
  $r=q("SELECT * FROM user_2fa WHERE user_id=? AND confirmed_at IS NOT NULL",[$uid])->fetch();if(!$r)return false;if(tfa_locked($uid))return 'lock';
  $sec=dec($r['secret_enc']);$st=(int)floor(time()/30);$c=preg_replace('/\D/','',$code);
  if(strlen($c)===6)for($i=-1;$i<=1;$i++){$s=$st+$i;if(hash_equals(totp($sec,$s),$c)&&$s>(int)$r['last_step']){q("UPDATE user_2fa SET last_step=?,fail_count=0,locked_until=NULL WHERE user_id=?",[$s,$uid]);return true;}}
  tfa_fail($uid);return false;}
function tfa_recover($uid,$code){
  if(tfa_locked($uid))return 'lock';$c=strtoupper(preg_replace('/[^A-Za-z0-9]/','',$code));
  if(strlen($c)===10)foreach(q("SELECT id,code_hash FROM user_2fa_recovery WHERE user_id=? AND used_at IS NULL",[$uid])->fetchAll() as $r)
    if(password_verify($c,$r['code_hash'])){q("UPDATE user_2fa_recovery SET used_at=NOW() WHERE id=?",[$r['id']]);q("UPDATE user_2fa SET fail_count=0,locked_until=NULL WHERE user_id=?",[$uid]);
      $u=q("SELECT username,org_id FROM users WHERE id=?",[$uid])->fetch();hist($uid,$u['username'],'TWOFA_RECOVERY','Memakai kode pemulihan',(int)($u['org_id']??1));return true;}
  tfa_fail($uid);return false;}
function tfa_codes($uid){q("DELETE FROM user_2fa_recovery WHERE user_id=?",[$uid]);$o=[];for($i=0;$i<10;$i++){$c=strtoupper(bin2hex(random_bytes(5)));q("INSERT INTO user_2fa_recovery(user_id,code_hash) VALUES(?,?)",[$uid,password_hash($c,PASSWORD_DEFAULT)]);$o[]=substr($c,0,5).'-'.substr($c,5);}return $o;}
