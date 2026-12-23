<?php
require __DIR__.'/config.php';
if (!isset($_SESSION['uid'])) go('login.php');
if (!q('SELECT 1 FROM users WHERE id=? AND status=1',[$_SESSION['uid']])->fetch()) { unset($_SESSION['uid']); go('login.php'); }
$fields = ['full_name','email','phone','shipping_address','city','state','postal_code','country'];
$err = ''; $done = '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    check_csrf(); $v = array_map('post', $fields);
    if (in_array('', $v, true) || !filter_var($v[1],FILTER_VALIDATE_EMAIL) || !preg_match('/^\+?\d{10,15}$/',$v[2])) $err='Fill every field with a valid email and phone.';
    elseif (empty($_SESSION['once']) || !hash_equals($_SESSION['once'], post('once'))) $err='This order was already submitted.';
    else try {
        db()->beginTransaction();
        $lines = cart_lines(true);
        if (!$lines || count($lines) !== count($_SESSION['cart'])) throw new DomainException('Some items are unavailable. Review your cart.');
        foreach ($lines as $l) if ($l['qty'] > $l['stock']) throw new DomainException('Not enough stock for '.$l['name']);
        $method = RAZORPAY_KEY_SECRET && post('method')==='Online' ? 'Online' : 'COD'; $t = array_values(totals($lines)); $no = 'CM'.date('Ymd').strtoupper(bin2hex(random_bytes(4)));
        q('INSERT INTO orders(order_number,user_id,'.implode(',',$fields).',subtotal,discount,shipping_charge,tax,total_amount,payment_method) VALUES('.rtrim(str_repeat('?,',16),',').')', array_merge([$no,$_SESSION['uid']], $v, $t, [$method]));
        $oid = db()->lastInsertId();
        foreach ($lines as $l) {
            q('INSERT INTO order_items(order_id,product_id,product_name,quantity,unit_price,total_price) VALUES(?,?,?,?,?,?)',[$oid,$l['id'],$l['name'],$l['qty'],$l['now'],$l['now']*$l['qty']]);
            q('UPDATE products SET stock=stock-? WHERE id=?',[$l['qty'],$l['id']]);
        }
        q('INSERT INTO payments(order_id,payment_gateway,amount,payment_status) VALUES(?,?,?,?)',[$oid,$method,$t[4],'Pending']);
        db()->commit(); unset($_SESSION['cart'], $_SESSION['once']); save_cart(); $done = $no;
        if ($method==='Online') go("pay.php?order=$oid");
    } catch (Throwable $x) {
        if (db()->inTransaction()) db()->rollBack();
        $err = $x instanceof DomainException ? $x->getMessage() : 'Order could not be placed. Try again.'; error_log($x->getMessage());
    }
}
head_html('Checkout');
if ($done) echo '<h1>Order placed</h1><p>Your order number is <b>'.e($done).'</b>. Pay cash on delivery.</p>';
elseif (empty($_SESSION['cart'])) echo '<p>Your cart is empty. <a href="index.php">Browse products</a></p>';
else {
    $_SESSION['once'] ??= bin2hex(random_bytes(16));
    echo '<h1>Checkout</h1><p class="note">'.e($err).'</p>';
    $lines = cart_lines(); foreach ($lines as $l) echo '<p>'.e($l['name']).' × '.$l['qty'].'</p>';
    foreach (totals($lines) as $k=>$v2) echo "<p>$k: <b>".money($v2).'</b></p>';
    echo '<form class="stack" method="post">'.field().'<input type="hidden" name="once" value="'.$_SESSION['once'].'">';
    foreach ($fields as $k) echo '<label>'.ucfirst(str_replace('_',' ',$k)).'<input name="'.$k.'" value="'.e(post($k)).'" required></label>';
    echo '<select name="method"><option value="COD">Cash on delivery</option>'.(RAZORPAY_KEY_SECRET?'<option value="Online">Pay online</option>':'').'</select><button>Place order</button></form>';
}
foot_html();
