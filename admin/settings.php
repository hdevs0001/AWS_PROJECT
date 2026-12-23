<?php
require __DIR__.'/_auth.php'; $msg='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $new=(string)($_POST['new'] ?? ''); $name=post('name'); $m=strtolower(post('email'));
    if (!password_verify((string)($_POST['current'] ?? ''),$admin['password'])) $msg='Current password is incorrect.';
    elseif (!$name || !filter_var($m,FILTER_VALIDATE_EMAIL)) $msg='Enter a name and valid email.';
    elseif (($admin['must_change_password'] || $new!=='') && (strlen($new)<10 || $new==='admin123')) $msg='New password needs at least 10 characters.';
    else {
        q('UPDATE admins SET name=?,email=?,password=?,must_change_password=0 WHERE id=?',[$name,$m,$new!==''?password_hash($new,PASSWORD_DEFAULT):$admin['password'],$admin['id']]);
        session_regenerate_id(true); go('index.php');
    }
}
top('Settings'); echo '<p class="note">'.e($msg).'</p><form class="stack" method="post">'.field().'<input name="name" value="'.e($admin['name']).'" required><input type="email" name="email" value="'.e($admin['email']).'" required><input type="password" name="current" placeholder="Current password" required><input type="password" name="new" placeholder="New password"><button>Save changes</button></form><br><form method="post" action="logout.php">'.field().'<button>Log out</button></form>';
