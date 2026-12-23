<?php
require __DIR__.'/config.php';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    check_csrf();
    $id = (int)post('id'); $p = q('SELECT stock FROM products WHERE id=? AND status=1', [$id])->fetch();
    $n = isset($_POST['add']) ? ($_SESSION['cart'][$id] ?? 0)+1 : (int)post('qty');
    if ($p && $n > 0 && $p['stock'] > 0) $_SESSION['cart'][$id] = min($n, $p['stock']); else unset($_SESSION['cart'][$id]);
    save_cart(); go('cart.php');
}
$lines = cart_lines(); head_html('Cart'); echo '<h1>Your cart</h1>';
if (!$lines) echo '<p>Your cart is empty. <a href="index.php">Browse products</a></p>';
else {
    foreach ($lines as $l) echo '<form class="row" method="post">'.field().'<input type="hidden" name="id" value="'.$l['id'].'"><span>'.e($l['name']).' ('.money($l['now']).')</span><input type="number" name="qty" min="0" value="'.$l['qty'].'" aria-label="Quantity"><button>Update</button><button name="qty" value="0">Remove</button></form>';
    foreach (totals($lines) as $k=>$v) echo "<p>$k: <b>".money($v).'</b></p>';
    echo '<a href="checkout.php">Proceed to checkout</a>';
}
foot_html();
