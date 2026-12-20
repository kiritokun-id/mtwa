<?php require 'inc.php';if(!dev_on()){http_response_code(404);exit('Not found');}$me=need_perm('menu.update');$W=can('update.apply');
const ALLOW=['php','css','js','json','txt','md','html','png','jpg','jpeg','gif','svg','ico','webp','woff','woff2'];
$ROOT=__DIR__;$BKD='/var/log/php/deploy-backups';$TMP='/var/log/php/update-tmp';$DL="\n-- <<MTWA-STMT>>\n";
function zok($r){return (bool)preg_match('#^[A-Za-z0-9_\-./]+$#',$r)&&!preg_match('#(^|/)\.#',$r)&&in_array(strtolower(pathinfo($r,PATHINFO_EXTENSION)),ALLOW,true);}
function zfiles($ROOT){$o=[];$it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($ROOT,FilesystemIterator::SKIP_DOTS));foreach($it as $f){if(!$f->isFile())continue;$r=substr($f->getPathname(),strlen($ROOT)+1);if(zok($r))$o[$r]=$f->getPathname();}return $o;}
function zread($path){$d=@file_get_contents($path);if($d===false||strlen($d)<22)throw new Exception('File zip tidak terbaca');
 $p=strrpos($d,"PK\x05\x06");if($p===false)throw new Exception('Bukan file zip yang valid');
 $e=unpack('vdisk/vcdisk/vent/vtot/Vcsz/Voff/vcl',substr($d,$p+4,18));$o=$e['off'];$out=[];$sum=0;
 if($e['tot']>520)throw new Exception('Terlalu banyak file (maks 500)');
 for($i=0;$i<$e['tot'];$i++){if(substr($d,$o,4)!=="PK\x01\x02")throw new Exception('Struktur zip rusak');
  $h=unpack('vmade/vneed/vflags/vmethod/vtime/vdate/Vcrc/Vcsize/Vusize/vnlen/vxlen/vclen/vdisk/viattr/Veattr/Voff',substr($d,$o+4,42));
  $name=substr($d,$o+46,$h['nlen']);$o+=46+$h['nlen']+$h['xlen']+$h['clen'];if(substr($name,-1)==='/')continue;
  if($h['flags']&1)throw new Exception('Zip terenkripsi tidak didukung');
  $sum+=$h['usize'];if($sum>20971520)throw new Exception('Ukuran total melebihi 20 MB');
  $l=unpack('vnl/vxl',substr($d,$h['off']+26,4));$raw=substr($d,$h['off']+30+$l['nl']+$l['xl'],$h['csize']);
  if($h['method']===0)$data=$raw;elseif($h['method']===8){$data=@gzinflate($raw);if($data===false)throw new Exception("Gagal dekompresi: $name");}else throw new Exception("Metode kompresi tidak didukung: $name");
  if(strlen($data)!==$h['usize']||crc32($data)!==$h['crc'])throw new Exception("Checksum gagal: $name");
  $out[]=['name'=>str_replace('\\','/',$name),'data'=>$data];}
 return $out;}
function zwrite($path,$files){$o=fopen($path,'wb');$cd='';$n=0;
 foreach($files as $rel=>$abs){$d=file_get_contents($abs);$crc=crc32($d);$cmp=gzdeflate($d,6);$m=8;if($cmp===false||strlen($cmp)>=strlen($d)){$cmp=$d;$m=0;}
  $t=getdate(filemtime($abs));$dt=($t['hours']<<11)|($t['minutes']<<5)|($t['seconds']>>1);$dd=((max($t['year'],1980)-1980)<<9)|($t['mon']<<5)|$t['mday'];$off=ftell($o);$nl=strlen($rel);
  fwrite($o,pack('VvvvvvVVVvv',0x04034b50,20,0,$m,$dt,$dd,$crc,strlen($cmp),strlen($d),$nl,0).$rel.$cmp);
  $cd.=pack('VvvvvvvVVVvvvvvVV',0x02014b50,20,20,0,$m,$dt,$dd,$crc,strlen($cmp),strlen($d),$nl,0,0,0,0,32,$off).$rel;$n++;}
 $co=ftell($o);fwrite($o,$cd);fwrite($o,pack('VvvvvVVv',0x06054b50,0,0,$n,$n,strlen($cd),$co,0));fclose($o);return $n;}
function dbdump($path){global $db,$DL;$f=fopen($path,'wb');$w=function($s)use($f,$DL){fwrite($f,$s.$DL);};
 fwrite($f,"-- MTWA dump ".date('c')."\n");$w("SET NAMES utf8mb4");$w("SET FOREIGN_KEY_CHECKS=0");$nt=0;$nr=0;
 foreach($db->query("SHOW TABLES")->fetchAll(PDO::FETCH_NUM) as $tr){$t=$tr[0];$nt++;$c=$db->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM);$w("DROP TABLE IF EXISTS `$t`");$w($c[1]);
  $st=$db->query("SELECT * FROM `$t`");$b=[];
  while($r=$st->fetch(PDO::FETCH_NUM)){$nr++;$b[]='('.implode(',',array_map(function($v)use($db){return $v===null?'NULL':$db->quote((string)$v);},$r)).')';if(count($b)>=100){$w("INSERT INTO `$t` VALUES ".implode(",",$b));$b=[];}}
  if($b)$w("INSERT INTO `$t` VALUES ".implode(",",$b));}
 $w("SET FOREIGN_KEY_CHECKS=1");fclose($f);return [$nt,$nr];}
function dbrestore($sql){global $db,$DL;$sql=str_replace("\n-- <<WMT-STMT>>\n",$DL,$sql);foreach(explode($DL,$sql) as $s){$s=trim($s);if($s!=='')$db->exec($s);}}
function prune($d,$keep=3){$zs=glob("$d/*.zip")?:[];rsort($zs);foreach(array_slice($zs,$keep) as $z){@unlink($z);@unlink(substr($z,0,-4).'.json');}}
function mkbackup($ROOT,$BKD,$TMP,$kind,$by){set_time_limit(300);@mkdir($BKD,0775,true);@mkdir($TMP,0775,true);$id=date('Ymd-His').'-'.bin2hex(random_bytes(2));
 $fl=zfiles($ROOT);$sq="$TMP/$id.sql";[$tb,$rw]=dbdump($sq);$m=['id'=>$id,'kind'=>$kind,'by'=>$by,'t'=>date('c'),'files'=>count($fl),'tables'=>$tb,'rows'=>$rw];
 $mf="$TMP/$id.json";file_put_contents($mf,json_encode($m));$fl['_backup/db.sql']=$sq;$fl['_backup/manifest.json']=$mf;$zp="$BKD/$id.zip";zwrite($zp,$fl);@chmod($zp,0600);
 $m['size']=filesize($zp);file_put_contents("$BKD/$id.json",json_encode($m));@chmod("$BKD/$id.json",0600);@unlink($sq);@unlink($mf);prune($BKD,3);return $id;}
function zstrip($files,$ROOT){$names=array_column($files,'name');
 foreach(['nginx/html/','html/'] as $p){$all=count($names)>0;foreach($names as $n)if(strpos($n,$p)!==0){$all=false;break;}if($all){foreach($files as &$f)$f['name']=substr($f['name'],strlen($p));unset($f);return $files;}}
 $top=null;$st=count($files)>0;foreach($names as $n){$q=explode('/',$n);if(count($q)<2){$st=false;break;}if($top===null)$top=$q[0];elseif($top!==$q[0]){$st=false;break;}}
 if($st&&!is_dir("$ROOT/$top")){foreach($files as &$f)$f['name']=substr($f['name'],strlen($top)+1);unset($f);}return $files;}
function zplan($files,$ROOT){$meta=null;$sql=null;$rest=[];
 foreach($files as $f){if(strpos($f['name'],'_backup/')===0){if($f['name']==='_backup/manifest.json')$meta=json_decode($f['data'],true);elseif($f['name']==='_backup/db.sql')$sql=$f['data'];continue;}$rest[]=$f;}
 $rest=zstrip($rest,$ROOT);$plan=[];
 foreach($rest as $f){$n=$f['name'];$skip=null;
  if($n===''||$n[0]==='/'||strpos($n,"\0")!==false||preg_match('#(^|/)\.\.?(/|$)#',$n)||!preg_match('#^[A-Za-z0-9_\-./]+$#',$n))$skip='nama tidak aman';
  elseif(preg_match('#(^|/)\.#',$n))$skip='file tersembunyi';elseif(!zok($n))$skip='jenis file tidak diizinkan';
  $st=$skip?'skip':(is_file("$ROOT/$n")?(md5_file("$ROOT/$n")===md5($f['data'])?'sama':'ubah'):'baru');$plan[]=['name'=>$n,'data'=>$f['data'],'st'=>$st,'why'=>$skip];}
 $del=[];if($meta){$have=array_column($plan,'name');foreach(array_keys(zfiles($ROOT)) as $r)if(!in_array($r,$have,true)&&$r!=='update.php')$del[]=$r;}
 return ['plan'=>$plan,'meta'=>$meta,'sql'=>$sql,'del'=>$del];}
function zapply($R,$ROOT,$TMP,$BKD,$by){$todo=array_values(array_filter($R['plan'],function($x){return in_array($x['st'],['baru','ubah'],true);}));$full=(bool)$R['meta'];
 if(!$todo&&!$R['del']&&!($full&&$R['sql']))throw new Exception('Tidak ada perubahan untuk diterapkan');
 foreach(array_merge(array_column($todo,'name'),$R['del']) as $n){$dir=dirname("$ROOT/$n");while(!is_dir($dir))$dir=dirname($dir);if(!is_writable($dir))throw new Exception("Folder tidak bisa ditulis: ".substr($dir,strlen($ROOT)).". Jalankan chown (lihat petunjuk di bawah).");}
 $ld="$TMP/lint-".bin2hex(random_bytes(4));@mkdir($ld,0775,true);$bad=[];$linted=false;
 foreach($todo as $x)if(strtolower(pathinfo($x['name'],PATHINFO_EXTENSION))==='php'){$f="$ld/".md5($x['name']).'.php';file_put_contents($f,$x['data']);
  $o=function_exists('shell_exec')?@shell_exec('php -l '.escapeshellarg($f).' 2>&1'):null;if($o===null||stripos($o,'not found')!==false)break;$linted=true;
  if(stripos($o,'No syntax errors')===false)$bad[]=$x['name'].': '.trim(str_replace($f,$x['name'],$o));}
 foreach(glob("$ld/*")?:[] as $g)@unlink($g);@rmdir($ld);if($bad)throw new Exception("Syntax error, dibatalkan:\n".implode("\n",$bad));
 $snap=mkbackup($ROOT,$BKD,$TMP,'auto',$by);
 foreach($todo as $x){$t="$ROOT/{$x['name']}";@mkdir(dirname($t),0775,true);$n=$t.'.new';if(file_put_contents($n,$x['data'])===false||!rename($n,$t))throw new Exception("Gagal menulis {$x['name']}. Gunakan Rollback ke backup pengaman $snap.");}
 foreach($R['del'] as $r)if(zok($r)&&is_file("$ROOT/$r"))@unlink("$ROOT/$r");
 if($full&&$R['sql'])dbrestore($R['sql']);if(function_exists('opcache_reset'))@opcache_reset();return [count($todo),count($R['del']),$full&&$R['sql'],$linted,$snap];}
function bid($s){return preg_match('/^\d{8}-\d{6}-[a-f0-9]{4}$/',(string)$s)?$s:null;}
if(isset($_GET['dl'])){if(!$W)exit('Forbidden');$id=bid($_GET['dl']);$p=$id?"$BKD/$id.zip":'';if(!$id||!is_file($p))exit('Tidak ditemukan');
 header('Content-Type: application/zip');header('Content-Disposition: attachment; filename="mtwa-backup-'.$id.'.zip"');header('Content-Length: '.filesize($p));readfile($p);exit;}
$R=null;
if($_SERVER['REQUEST_METHOD']==='POST'){chk();if(!$W)exit('Forbidden');$do=$_POST['do']??'';@mkdir($TMP,0775,true);
 try{
  if($do==='upload'){$f=$_FILES['zip']??null;if(!$f||$f['error']!==UPLOAD_ERR_OK)throw new Exception('Upload gagal (kode '.($f['error']??'?').'). Batas upload PHP: '.ini_get('upload_max_filesize'));
   if(strtolower(pathinfo($f['name'],PATHINFO_EXTENSION))!=='zip')throw new Exception('File harus berekstensi .zip');
   $tk=bin2hex(random_bytes(8));if(!move_uploaded_file($f['tmp_name'],"$TMP/$tk.zip"))throw new Exception('Tidak bisa menyimpan file sementara');
   $_SESSION['upd']=$tk;$R=zplan(zread("$TMP/$tk.zip"),$ROOT);}
  elseif($do==='apply'){$tk=$_SESSION['upd']??'';if(!preg_match('/^[a-f0-9]{16}$/',$tk)||!is_file("$TMP/$tk.zip"))throw new Exception('Sesi update habis, unggah ulang file zip');
   $R=zplan(zread("$TMP/$tk.zip"),$ROOT);$full=(bool)$R['meta'];[$n,$d,$dbr,$lint,$snap]=zapply($R,$ROOT,$TMP,$BKD,$me['username']);@unlink("$TMP/$tk.zip");unset($_SESSION['upd']);
   hist($me['id'],$me['username'],'SYSTEM_UPDATE',($full?'Pulihkan backup':'Update')." $n file".($d?", hapus $d":'').($dbr?', database dipulihkan':'').", pengaman $snap");
   flash(($full?'Pemulihan':'Update')." berhasil: $n file".($d?", $d dihapus":'').($dbr?', database dipulihkan':'').". Backup pengaman: $snap".($lint?'':' (pengecekan syntax tidak tersedia)'));header('Location: /update.php');exit;}
  elseif($do==='cancel'){$tk=$_SESSION['upd']??'';if(preg_match('/^[a-f0-9]{16}$/',$tk))@unlink("$TMP/$tk.zip");unset($_SESSION['upd']);header('Location: /update.php');exit;}
  elseif($do==='backup'){$id=mkbackup($ROOT,$BKD,$TMP,'manual',$me['username']);hist($me['id'],$me['username'],'SYSTEM_UPDATE',"Backup manual $id");flash("Backup selesai: $id");header('Location: /update.php');exit;}
  elseif($do==='rollback'){$id=bid($_POST['bk']??'');if(!$id||!is_file("$BKD/$id.zip"))throw new Exception('Backup tidak ditemukan');
   $R=zplan(zread("$BKD/$id.zip"),$ROOT);if(!$R['meta'])throw new Exception('File bukan backup lengkap');[$n,$d,$dbr,$lint,$snap]=zapply($R,$ROOT,$TMP,$BKD,$me['username']);
   hist($me['id'],$me['username'],'SYSTEM_UPDATE',"Rollback $id: $n file, hapus $d".($dbr?', database dipulihkan':'').", pengaman $snap");flash("Rollback ke $id selesai: $n file, $d dihapus".($dbr?', database dipulihkan':'').". Backup pengaman: $snap");header('Location: /update.php');exit;}
  elseif($do==='delete'){$id=bid($_POST['bk']??'');if($id){@unlink("$BKD/$id.zip");@unlink("$BKD/$id.json");hist($me['id'],$me['username'],'SYSTEM_UPDATE',"Hapus backup $id");flash('Backup dihapus');}header('Location: /update.php');exit;}
 }catch(Exception $e){flash($e->getMessage(),false);if(in_array($do,['apply','rollback'],true)){header('Location: /update.php');exit;}}}
$wr=is_writable($ROOT);$bks=[];foreach(glob("$BKD/*.json")?:[] as $j){$m=json_decode((string)@file_get_contents($j),true);if($m&&is_file(substr($j,0,-5).'.zip'))$bks[]=$m;}
usort($bks,function($a,$b){return strcmp($b['id'],$a['id']);});$bks=array_slice($bks,0,3);
head('Development');?>
<h2>🛠️ Development</h2><p class="mut">Unggah update source tanpa scp/ssh, serta backup &amp; rollback source code + database.</p>
<div class="card"><h3>⬆️ Unggah Update</h3>
<p class="mut" style="font-size:13px">File .zip — paket update (isi folder <code>html</code>; boleh berprefix <code>html/</code> atau <code>nginx/html/</code>) <b>atau</b> file backup lengkap hasil tombol Backup (dikenali otomatis).</p>
<?php if(!$wr)echo '<div class="msg er">PHP tidak punya izin menulis ke folder aplikasi. Jalankan sekali di server: <code>sudo chown -R 82:82 &lt;folder-proyek&gt;/nginx/html</code></div>';?>
<?php if($R===null):?><form method="post" enctype="multipart/form-data"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="do" value="upload"><input type="file" name="zip" accept=".zip" required>
<p class="mut" style="font-size:12.5px;margin:4px 0 12px">Paket update: <?=h(implode(', ',ALLOW))?> · maks 500 file / 20 MB. File tersembunyi (.env, .htaccess), path <code>..</code>, dan jenis lain ditolak. Batas upload PHP saat ini: <b><?=h(ini_get('upload_max_filesize'))?></b>. Setiap penerapan otomatis membuat backup pengaman (source + database) terlebih dulu.</p>
<button class="full" style="margin-top:0" <?=$W?'':'disabled'?>>⇪ Unggah &amp; pratinjau</button></form>
<?php else:$c=array_count_values(array_column($R['plan'],'st'));$n=($c['baru']??0)+($c['ubah']??0);$m=$R['meta'];?>
<div class="msg <?=$m?'er':'ok'?>"><?php if($m):?>📦 <b>File backup lengkap</b> (<?=h($m['t']??'-')?>, oleh <?=h($m['by']??'-')?>): source <?=(int)($m['files']??0)?> file<?=$R['sql']?' + database '.(int)($m['tables']??0).' tabel / '.number_format((int)($m['rows']??0)).' baris akan dipulihkan':''?>. <?=count($R['del'])?> file di server yang tidak ada di backup akan dihapus.<?php else:?>📄 <b>Paket update (delta)</b>: hanya file baru/berubah yang diterapkan, tidak ada yang dihapus.<?php endif;?></div>
<table class="up"><thead><tr><th>File</th><th>Status</th><th>Ukuran</th></tr></thead><tbody>
<?php foreach($R['plan'] as $x){$cl=['baru'=>'okp','ubah'=>'wn','sama'=>'v','skip'=>'off2'][$x['st']];echo '<tr><td><code>'.h($x['name']).'</code></td><td><span class="pill '.$cl.'">'.h($x['st']).'</span>'.($x['why']?' <small class="mut">'.h($x['why']).'</small>':'').'</td><td class="nw">'.number_format(strlen($x['data'])).' B</td></tr>';}
foreach($R['del'] as $r)echo '<tr><td><code>'.h($r).'</code></td><td><span class="pill off2">hapus</span></td><td class="nw">-</td></tr>';?></tbody></table>
<div class="row" style="margin-top:16px"><form method="post"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="do" value="apply"><button <?=($n||$R['del']||($m&&$R['sql']))&&$wr?'':'disabled'?> onclick="return confirm('Terapkan sekarang? Backup pengaman dibuat otomatis.')">✅ <?=$m?'Pulihkan':'Terapkan'?></button></form>
<form method="post"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="do" value="cancel"><button class="btn">Batal</button></form></div><?php endif;?></div>
<div class="card"><div class="row" style="justify-content:space-between;align-items:center"><h3 style="margin:0">♻ Backup &amp; Rollback</h3>
<form method="post" onsubmit="return confirm('Buat backup source code + database sekarang?')"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="do" value="backup"><button <?=$W?'':'disabled'?>>💾 Backup</button></form></div>
<p class="mut" style="margin:14px 0">Tombol Backup menyimpan <b>seluruh source code dan database</b> menjadi satu file .zip (3 terakhir disimpan). File ini bisa diunduh, lalu diunggah kembali lewat ⬆️ <b>Unggah Update</b> untuk dipulihkan. Setiap pemulihan otomatis membuat snapshot pengaman terlebih dulu.</p>
<?php if($bks):?><table class="up bk"><thead><tr><th>Backup</th><th>Jenis</th><th>Waktu</th><th>Ukuran</th><th></th></tr></thead><tbody>
<?php foreach($bks as $b){$id=h($b['id']);echo '<tr><td><code>'.$id.'.zip</code></td><td>'.($b['kind']==='manual'?'Lengkap · manual':'Pengaman · otomatis').'<br><small class="mut">'.(int)$b['files'].' file · '.number_format((int)$b['rows']).' baris DB</small></td><td class="nw">'.h(date('d-m-Y H:i:s',strtotime($b['t']))).'</td><td class="nw">'.number_format(($b['size']??0)/1024,1).' KB</td>
<td><div class="acts"><form method="post" onsubmit="return confirm(\'Rollback source + database ke backup ini? Perubahan setelahnya akan hilang (snapshot pengaman dibuat otomatis).\')"><input type="hidden" name="t" value="'.csrf().'"><input type="hidden" name="do" value="rollback"><input type="hidden" name="bk" value="'.$id.'"><button class="btn"'.($W&&$wr?'':' disabled').'>Rollback</button></form>
<a class="btn" href="?dl='.$id.'">Download</a>
<form method="post" onsubmit="return confirm(\'Hapus backup ini?\')"><input type="hidden" name="t" value="'.csrf().'"><input type="hidden" name="do" value="delete"><input type="hidden" name="bk" value="'.$id.'"><button class="danger"'.($W?'':' disabled').'>Delete</button></form></div></td></tr>';}?></tbody></table>
<?php else:?><p class="mut">Belum ada backup.</p><?php endif;?>
<p class="mut" style="font-size:12.5px;margin-top:12px">Disimpan di <code>/var/log/php/deploy-backups</code> (di luar web root). Berisi hash password &amp; data sensitif — simpan file unduhan dengan aman.</p></div>
<?php foot();
