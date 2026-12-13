<?php require 'inc.php';need_perm('scope.all_orgs');
if($_SERVER['REQUEST_METHOD']==='POST'){chk();$id=(int)($_POST['org']??0);if(q("SELECT 1 FROM orgs WHERE id=?",[$id])->fetch())$_SESSION['org']=$id;}
$p=parse_url($_SERVER['HTTP_REFERER']??'',PHP_URL_PATH);header('Location: '.(($p&&$p[0]==='/'&&strpos($p,'//')!==0)?$p:'/dashboard.php'));
