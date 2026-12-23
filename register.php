<?php
require __DIR__.'/config.php';
$err = '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    check_csrf(); $n=post('name'); $m=strtolower(post('email')); $ph=post('phone'); $pw=(string)($_POST['password'] ?? '');
    if (!$n || strlen($n)>100 || !filter_var($m,FILTER_VALIDATE_EMAIL) || !preg_match('/^\+?\d{10,15}$/',$ph)) $err='Enter a name, valid email and 10 to 15 digit phone.';
    elseif (strlen($pw)<8 || !preg_match('/[A-Za-z]/',$pw) || !preg_match('/\d/',$pw)) $err='Password needs 8+ characters with letters and numbers.';
    elseif ($pw !== ($_POST['confirm'] ?? '')) $err='Passwords do not match.';
    elseif (empty($_POST['terms'])) $err='Accept the terms to continue.';
    elseif (q('SELECT 1 FROM users WHERE email=?',[$m])->fetch()) $err='That email is already registered.';
    else { q('INSERT INTO users(name,email,phone,password) VALUES(?,?,?,?)',[$n,$m,$ph,password_hash($pw,PASSWORD_DEFAULT)]); go('login.php?registered=1'); }
}
head_html('Register'); echo '<h1>Create account</h1><p class="note">'.e($err).'</p><form class="stack" method="post">'.field();
foreach (['name'=>'text','email'=>'email','phone'=>'tel','password'=>'password','confirm'=>'password'] as $k=>$t) echo '<label>'.ucfirst($k)."<input name='$k' type='$t' required></label>";
echo '<label><input type="checkbox" name="terms" required> I accept the terms</label><button>Register</button></form>'; foot_html();
