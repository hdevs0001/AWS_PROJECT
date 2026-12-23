<?php
require __DIR__.'/_auth.php';
$states=['Pending','Processing','Shipped','Delivered','Cancelled'];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $id=(int)post('id'); $new=post('status');
    db()->beginTransaction();
    $old=q('SELECT order_status FROM orders WHERE id=? FOR UPDATE',[$id])->fetchColumn();
    if ($old && $old!=='Cancelled' && in_array($new,$states,true)) {
        q('UPDATE orders SET order_status=? WHERE id=?',[$new,$id]);
        if ($new==='Cancelled') q('UPDATE products p JOIN order_items i ON i.product_id=p.id SET p.stock=p.stock+i.quantity WHERE i.order_id=?',[$id]);
        if ($new==='Delivered' && q('SELECT payment_method FROM orders WHERE id=?',[$id])->fetchColumn()==='COD') { q("UPDATE orders SET payment_status='Paid' WHERE id=?",[$id]); q("UPDATE payments SET payment_status='Paid' WHERE order_id=?",[$id]); }
    }
    db()->commit(); go("orders.php?id=$id");
}
top('Orders');
if ($o=q('SELECT * FROM orders WHERE id=?',[(int)($_GET['id'] ?? 0)])->fetch()) {
    foreach (['order_number','full_name','email','phone','shipping_address','city','state','postal_code','country','total_amount','payment_method','payment_status','order_status'] as $k) echo '<p>'.ucfirst(str_replace('_',' ',$k)).': <b>'.e($o[$k]).'</b></p>';
    foreach (q('SELECT * FROM order_items WHERE order_id=?',[$o['id']]) as $i) echo '<p class="row">'.e($i['product_name']).' × '.$i['quantity'].' = '.money($i['total_price']).'</p>';
    echo '<form method="post">'.field().'<input type="hidden" name="id" value="'.$o['id'].'"><select name="status">'; foreach ($states as $s) echo '<option'.($s===$o['order_status']?' selected':'').">$s</option>"; echo '</select><button>Update status</button></form>';
} else {
    $like=search(); $f=in_array($_GET['status'] ?? '',$states,true)?$_GET['status']:'%';
    echo '<p class="chips"><a href="orders.php">All</a>'; foreach ($states as $s) echo "<a href='?status=$s'>$s</a>"; echo '</p>';
    foreach (q('SELECT * FROM orders WHERE order_status LIKE ? AND (order_number LIKE ? OR full_name LIKE ?) ORDER BY id DESC',[$f,$like,$like]) as $r) echo '<p class="row"><a href="?id='.$r['id'].'">'.e($r['order_number']).'</a><span>'.e($r['full_name']).'</span>'.e($r['order_status']).' '.money($r['total_amount']).'</p>';
}
