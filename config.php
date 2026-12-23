<?php
ini_set('display_errors', '0');
session_start(['cookie_httponly'=>true, 'cookie_samesite'=>'Lax', 'cookie_secure'=>!empty($_SERVER['HTTPS']), 'use_strict_mode'=>true]);
require_once __DIR__.'/db.php';
const TAX_RATE = 0.18;
// Fill in to enable features. SITE_URL has no trailing slash.
const SITE_URL = '';
const MAIL_FROM = '';
const RAZORPAY_KEY_ID = '';
const RAZORPAY_KEY_SECRET = '';
// Signed tokens stop working once the password changes, so no extra table is needed
function sign($u,$use,$exp) { return $u['id'].'.'.$exp.'.'.hash_hmac('sha256',"$use|{$u['id']}|$exp",DB_PASS.$u['password']); }
function verify($t,$use) {
    [$id,$exp] = array_pad(explode('.',(string)$t),2,0);
    $u = q('SELECT * FROM users WHERE id=? AND status=1',[(int)$id])->fetch();
    return $u && $exp>time() && hash_equals(sign($u,$use,(int)$exp),(string)$t) ? $u : null;
}
function load_cart() {
    return q('SELECT i.product_id,i.quantity FROM cart c JOIN cart_items i ON i.cart_id=c.id WHERE c.user_id=?',[$_SESSION['uid']])->fetchAll(PDO::FETCH_KEY_PAIR);
}
function save_cart() {
    if (empty($_SESSION['uid'])) return;
    q('DELETE FROM cart WHERE user_id=?',[$_SESSION['uid']]);
    q('INSERT INTO cart(user_id,session_id) VALUES(?,?)',[$_SESSION['uid'],session_id()]); $c=db()->lastInsertId();
    foreach ($_SESSION['cart'] ?? [] as $p=>$n) q('INSERT IGNORE INTO cart_items(cart_id,product_id,quantity) VALUES(?,?,?)',[$c,$p,$n]);
}
if (empty($_SESSION['uid']) && !empty($_COOKIE['remember']) && ($u=verify($_COOKIE['remember'],'remember'))) { session_regenerate_id(true); $_SESSION['uid']=$u['id']; }
if (!empty($_SESSION['uid'])) $_SESSION['cart']=load_cart();
function card($p) {
    $now=$p['discount_price'] ?? $p['price']; $img=$p['image'] ? '<img src="'.e($p['image']).'" alt="'.e($p['name']).'">' : '<div class="pic">'.e($p['name'][0]).'</div>';
    echo '<article><a href="product-details.php?id='.$p['id'].'">'.$img.'<h3>'.e($p['name']).'</h3></a><p><b>'.money($now).'</b>';
    if ($p['discount_price']!==null) echo ' <s>'.money($p['price']).'</s> '.round(100-$now/$p['price']*100).'% off';
    echo '</p><p>'.(!empty($p['rating'])?'★ '.round($p['rating'],1):'No ratings yet').'</p><button type="button" onclick="this.nextElementSibling.showModal()">Quick view</button><dialog>'.$img.'<h3>'.e($p['name']).'</h3><p>'.e($p['description']).'</p><form method="dialog"><button>Close</button></form></dialog> ';
    echo $p['stock'] ? '<form method="post" action="cart.php">'.field().'<input type="hidden" name="id" value="'.$p['id'].'"><button name="add" value="1">Add to cart</button></form>' : '<p>Out of stock</p>';
    echo '</article>';
}
const PRODUCT_SQL = 'SELECT p.*,(SELECT AVG(rating) FROM reviews r WHERE r.product_id=p.id AND r.status=1) rating,(SELECT COALESCE(SUM(i.quantity),0) FROM order_items i JOIN orders o ON o.id=i.order_id WHERE i.product_id=p.id AND o.order_status<>\'Cancelled\') sold FROM products p JOIN categories c ON c.id=p.category_id AND c.status=1 WHERE p.status=1';
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function money($v) { return '₹'.number_format($v, 2); }
function token() { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function field() { return '<input type="hidden" name="csrf" value="'.token().'">'; }
function check_csrf() { if (!hash_equals(token(), (string)($_POST['csrf'] ?? ''))) { http_response_code(403); exit('Session expired. Go back and reload.'); } }
function go($u) { header("Location: $u"); exit; }
function post($k) { return is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : ''; }
function cart_lines($lock = false) {
    $cart = $_SESSION['cart'] ?? []; if (!$cart) return [];
    $in = implode(',', array_fill(0, count($cart), '?'));
    $rows = q("SELECT * FROM products WHERE status=1 AND id IN ($in)".($lock ? ' FOR UPDATE' : ''), array_keys($cart))->fetchAll();
    foreach ($rows as &$r) { $r['qty'] = $cart[$r['id']]; $r['now'] = $r['discount_price'] ?? $r['price']; }
    return $rows;
}
function totals($lines) {
    $sub = $net = 0;
    foreach ($lines as $l) { $sub += $l['price']*$l['qty']; $net += $l['now']*$l['qty']; }
    $ship = ($net >= 999 || !$net) ? 0 : 49; $tax = round($net*TAX_RATE, 2);
    return ['Subtotal'=>$sub, 'Discount'=>$sub-$net, 'Shipping'=>$ship, 'Tax (18%)'=>$tax, 'Total'=>$net+$ship+$tax];
}
function head_html($title) {
    $n = array_sum($_SESSION['cart'] ?? []);
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.e($title).' | CloudMart</title><script>try{if(sessionStorage.getItem("cmIntroPlayed")){document.documentElement.classList.add("cm-intro-seen");}else{sessionStorage.setItem("cmIntroPlayed","1");}}catch(e){document.documentElement.classList.add("cm-intro-seen");}</script><link rel="stylesheet" href="assets/css/style.css"></head><body><header><a class="logo" href="index.php">☁ CloudMart</a><form action="products.php"><input name="q" placeholder="Search products" aria-label="Search"><button>Search</button></form><nav><a href="products.php">Shop</a><a href="cart.php">Cart ('.$n.')</a>';
    echo isset($_SESSION['uid']) ? '<form method="post" action="login.php">'.field().'<button name="logout" value="1">Log out</button></form>' : '<a href="login.php">Log in</a><a href="register.php">Register</a>';
    echo '</nav></header><main>';
}
function foot_html() {
    echo '</main><footer><a href="contact.php">Contact us</a> © '.date('Y').' CloudMart</footer>';
    echo '<script src="https://cdn.jsdelivr.net/npm/lenis@1.3.11/dist/lenis.min.js"></script>';
    echo '<script>
      (function () {
        if (!window.Lenis || window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
        var lenis = new Lenis({ duration: 1.15, smoothWheel: true, anchors: true });
        window.cloudMartLenis = lenis;
        function raf(time) { lenis.raf(time); requestAnimationFrame(raf); }
        requestAnimationFrame(raf);
      })();
    </script></body></html>';
}
// Records an attempt; false once 5 happen within 15 minutes
function allow($key) {
    $f = sys_get_temp_dir().'/cm_'.hash('sha256', $key.($_SERVER['REMOTE_ADDR'] ?? ''));
    $h = array_filter(is_file($f) ? json_decode(file_get_contents($f), true) ?? [] : [], fn($t)=>$t > time()-900);
    if (count($h) >= 5) return false;
    $h[] = time(); file_put_contents($f, json_encode(array_values($h)), LOCK_EX); return true;
}
