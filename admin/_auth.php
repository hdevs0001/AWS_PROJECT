<?php
require __DIR__.'/../config.php';
$admin=q('SELECT * FROM admins WHERE id=?',[$_SESSION['aid']??0])->fetch();
if(!$admin) go('login.php');
if($admin['must_change_password'] && basename($_SERVER['SCRIPT_NAME'])!=='settings.php') go('settings.php');
if($_SERVER['REQUEST_METHOD']==='POST') check_csrf();
function top($t){ global $admin;
 $items=['index'=>['Overview','▦'],'products'=>['Products','◇'],'categories'=>['Categories','▤'],'orders'=>['Orders','▣'],'customers'=>['Customers','♙'],'enquiries'=>['Enquiries','✉'],'reviews'=>['Reviews','☆'],'newsletter'=>['Newsletter','⌁'],'settings'=>['Settings','⚙']];
 $current=basename($_SERVER['SCRIPT_NAME'],'.php');
 echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.e($t).' | CloudMart admin</title><script>try{if(sessionStorage.getItem("cmIntroPlayed")){document.documentElement.classList.add("cm-intro-seen");}else{sessionStorage.setItem("cmIntroPlayed","1");}}catch(e){document.documentElement.classList.add("cm-intro-seen");}</script><link rel="stylesheet" href="../assets/css/style.css"></head><body class="admin-body">';
 echo '<div class="admin-sidebar-backdrop" id="adminSidebarBackdrop" onclick="document.getElementById(\'adminSidebar\').classList.remove(\'is-open\');document.body.classList.remove(\'admin-sidebar-open\')"></div><aside class="admin-sidebar" id="adminSidebar"><a class="admin-brand" href="index.php"><span class="admin-brand-mark">☁</span><span>CloudMart<small>ADMIN WORKSPACE</small></span></a><p class="admin-sidebar-label">WORKSPACE</p><nav class="admin-side-nav" aria-label="Admin navigation">';
 foreach($items as $f=>$v){$active=$current===$f?' is-active':'';echo '<a class="admin-side-link'.$active.'" href="'.$f.'.php"><span class="admin-side-icon">'.$v[1].'</span><span>'.$v[0].'</span></a>';}
 echo '</nav><div class="admin-sidebar-bottom"><a class="admin-side-link" href="../index.php"><span class="admin-side-icon">↗</span><span>View storefront</span></a><a class="admin-side-link admin-logout-link" href="logout.php"><span class="admin-side-icon">⇥</span><span>Sign out</span></a></div></aside>';
 echo '<div class="admin-workspace"><header class="admin-topbar"><button class="admin-menu-toggle" type="button" aria-label="Toggle sidebar" aria-expanded="false" onclick="var s=document.getElementById(\'adminSidebar\');var o=s.classList.toggle(\'is-open\');document.body.classList.toggle(\'admin-sidebar-open\',o);this.setAttribute(\'aria-expanded\',o?\'true\':\'false\')">☰</button><div class="admin-topbar-title">CloudMart <b>/ '.e($t).'</b></div><div class="admin-topbar-right"><i></i>'.e($admin['name']?:'Admin').'</div></header><main class="admin-main"><div class="admin-page-heading"><div><p class="admin-kicker">CLOUDMART CONTROL CENTRE</p><h1>'.e($t).'</h1></div><p class="admin-date">'.e(date('l, d M Y')).'</p></div>';
}
function btn($name,$label,$id){return '<form method="post">'.field().'<input type="hidden" name="id" value="'.(int)$id.'"><button name="'.$name.'" value="1">'.$label.'</button></form>';}
function search(){$s=is_string($_GET['q']??null)?$_GET['q']:'';echo '<form class="admin-search-form" method="get"><input type="search" name="q" value="'.e($s).'" placeholder="Search" aria-label="Search"><button type="submit">Search</button></form>';return "%$s%";}
