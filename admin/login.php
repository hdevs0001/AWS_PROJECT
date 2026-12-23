<?php
require __DIR__.'/../config.php';
$err='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    check_csrf(); $m=strtolower(post('email'));
    if (!allow("admin$m")) $err='Too many attempts. Try again in 15 minutes.';
    else {
        $a=q('SELECT * FROM admins WHERE email=?',[$m])->fetch();
        if ($a && password_verify((string)($_POST['password'] ?? ''),$a['password'])) { session_regenerate_id(true); $_SESSION['aid']=$a['id']; go('index.php'); }
        $err='Email or password is incorrect.';
    }
}
echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin login | CloudMart</title><script>try{if(sessionStorage.getItem("cmIntroPlayed")){document.documentElement.classList.add("cm-intro-seen");}else{sessionStorage.setItem("cmIntroPlayed","1");}}catch(e){document.documentElement.classList.add("cm-intro-seen");}</script><link rel="stylesheet" href="../assets/css/style.css"></head><body class="admin-login-body"><main class="admin-login"><a class="logo" href="../index.php">☁ CloudMart</a><p class="admin-kicker">SECURE ADMIN ACCESS</p><h1>Welcome back.</h1><p class="admin-login-copy">Sign in to manage your store, orders and customers.</p><p class="note">'.e($err).'</p><form class="stack" method="post">'.field().'<label>Email address<input type="email" name="email" placeholder="admin@cloudmart.com" autocomplete="username" required></label><label>Password<input type="password" name="password" placeholder="Your password" autocomplete="current-password" required></label><button>Sign in to dashboard <span>↗</span></button></form><a class="admin-back-store" href="../index.php">← Back to CloudMart store</a></main></body></html>';
