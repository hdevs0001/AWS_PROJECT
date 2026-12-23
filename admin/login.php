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
echo '<!doctype html><meta charset="utf-8"><link rel="stylesheet" href="../assets/css/style.css"><main><h1>Admin log in</h1><p class="note">'.e($err).'</p><form class="stack" method="post">'.field().'<input type="email" name="email" placeholder="Email" required><input type="password" name="password" placeholder="Password" required><button>Log in</button></form></main>';
