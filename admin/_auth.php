<?php
require __DIR__.'/../config.php';
$admin = q('SELECT * FROM admins WHERE id=?', [$_SESSION['aid'] ?? 0])->fetch();
if (!$admin) go('login.php');
if ($admin['must_change_password'] && basename($_SERVER['SCRIPT_NAME']) !== 'settings.php') go('settings.php');
if ($_SERVER['REQUEST_METHOD']==='POST') check_csrf();
function top($t) {
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.e($t).' | CloudMart admin</title><script>try{if(sessionStorage.getItem("cmIntroPlayed")){document.documentElement.classList.add("cm-intro-seen");}else{sessionStorage.setItem("cmIntroPlayed","1");}}catch(e){document.documentElement.classList.add("cm-intro-seen");}</script><link rel="stylesheet" href="../assets/css/style.css"></head><body class="admin-body"><header class="admin-header"><a class="logo" href="index.php">☁ CloudMart <span>ADMIN</span></a><nav class="admin-nav">';
    foreach (['index'=>'Overview','products'=>'Products','categories'=>'Categories','orders'=>'Orders','customers'=>'Customers','enquiries'=>'Enquiries','reviews'=>'Reviews','newsletter'=>'Newsletter','settings'=>'Settings'] as $f=>$l) echo "<a href='$f.php'>$l</a>";
    echo '</nav><a class="admin-view-store" href="../index.php">View store ↗</a></header><main class="admin-main"><div class="admin-page-heading"><div><p class="admin-kicker">CLOUDMART CONTROL CENTRE</p><h1>'.e($t).'</h1></div><p class="admin-date">'.e(date('l, d M Y')).'</p></div>';
}
function btn($name, $label, $id) { return '<form method="post">'.field().'<input type="hidden" name="id" value="'.(int)$id.'"><button name="'.$name.'" value="1">'.$label.'</button></form>'; }
function search() { $s = is_string($_GET['q'] ?? null) ? $_GET['q'] : ''; echo '<form><input name="q" value="'.e($s).'" placeholder="Search"><button>Search</button></form><br>'; return "%$s%"; }
