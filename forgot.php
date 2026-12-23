<?php
require __DIR__.'/config.php'; $msg=''; $t=(string)($_GET['t'] ?? ''); $u=$t?verify($t,'reset'):null;
if ($_SERVER['REQUEST_METHOD']==='POST') {
    check_csrf();
    if ($u) {
        $pw=(string)($_POST['password'] ?? '');
        if (strlen($pw)<8 || !preg_match('/[A-Za-z]/',$pw) || !preg_match('/\d/',$pw)) $msg='Use 8+ characters with letters and numbers.';
        else { q('UPDATE users SET password=? WHERE id=?',[password_hash($pw,PASSWORD_DEFAULT),$u['id']]); go('login.php'); }
    } elseif (!SITE_URL || !MAIL_FROM) $msg='Password email is not set up. Contact support.';
    elseif (allow('forgot')) {
        $x=q('SELECT * FROM users WHERE email=? AND status=1',[post('email')])->fetch();
        if ($x) mail($x['email'],'Reset your CloudMart password',SITE_URL.'/forgot.php?t='.sign($x,'reset',time()+1800),'From: '.MAIL_FROM);
        $msg='If that account exists, a reset link has been sent.';
    } else $msg='Too many requests. Try later.';
}
head_html('Reset password'); echo '<h1>Reset password</h1><p class="note">'.e($msg).'</p><form class="stack" method="post">'.field().($u?'<input type="password" name="password" placeholder="New password" required>':'<input type="email" name="email" placeholder="Email" required>').'<button>'.($u?'Save password':'Send reset link').'</button></form>'; foot_html();
