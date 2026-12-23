<?php
require __DIR__.'/config.php';
$err = isset($_GET['registered']) ? 'Account created. Log in below.' : '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    check_csrf();
    if (isset($_POST['logout'])) { setcookie('remember','',1,'/'); $_SESSION=[]; session_destroy(); go('index.php'); }
    $m = strtolower(post('email'));
    $f = sys_get_temp_dir().'/cm_'.hash('sha256', $_SERVER['REMOTE_ADDR'].$m);
    $hits = array_filter(is_file($f) ? json_decode(file_get_contents($f), true) ?? [] : [], fn($t)=>$t > time()-900);
    if (count($hits) >= 5) $err = 'Too many attempts. Try again in 15 minutes.';
    else {
        $u = q('SELECT * FROM users WHERE email=? AND status=1',[$m])->fetch();
        if ($u && password_verify((string)($_POST['password'] ?? ''), $u['password'])) { session_regenerate_id(true); $guest=$_SESSION['cart'] ?? []; $_SESSION['uid']=$u['id']; $_SESSION['cart']=$guest+load_cart(); save_cart(); @unlink($f); if (!empty($_POST['remember'])) { $exp=time()+2592000; setcookie('remember',sign($u,'remember',$exp),['expires'=>$exp,'path'=>'/','httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS'])]); } go('cart.php'); }
        $hits[] = time(); file_put_contents($f, json_encode(array_values($hits)), LOCK_EX); $err = 'Email or password is incorrect.';
    }
}
head_html('Log in'); echo '<h1>Log in</h1><p class="note">'.e($err).'</p><form class="stack" method="post">'.field().'<label>Email<input type="email" name="email" required></label><label>Password<input type="password" name="password" required></label><label><input type="checkbox" name="remember"> Remember me</label><button>Log in</button><a href="forgot.php">Forgot password?</a></form>'; foot_html();
