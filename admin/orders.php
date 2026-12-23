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
    echo '<div class="admin-panel admin-order-detail"><div class="admin-panel-heading"><div><p class="admin-kicker">ORDER DETAILS</p><h2>'.e($o['order_number']).'</h2></div><a class="admin-text-link" href="orders.php">← Back to orders</a></div>';
    echo '<div class="admin-detail-grid">';
    foreach (['full_name'=>'Customer','email'=>'Email','phone'=>'Phone','shipping_address'=>'Address','city'=>'City','state'=>'State','postal_code'=>'Postal code','country'=>'Country','total_amount'=>'Total','payment_method'=>'Payment method','payment_status'=>'Payment status','order_status'=>'Order status'] as $k=>$label) echo '<div><small>'.e($label).'</small><b>'.($k==='total_amount'?money($o[$k]):e($o[$k]??'—')).'</b></div>';
    echo '</div><h3 class="admin-subheading">Items in this order</h3><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Product</th><th>Quantity</th><th>Unit price</th><th>Total</th></tr></thead><tbody>';
    $items=q('SELECT * FROM order_items WHERE order_id=?',[$o['id']])->fetchAll();
    if(!$items) echo '<tr><td colspan="4" class="admin-empty-cell">No order items found.</td></tr>';
    foreach($items as $i) echo '<tr><td><b>'.e($i['product_name']).'</b></td><td>'.(int)$i['quantity'].'</td><td>'.money($i['price']??$i['total_price']).'</td><td>'.money($i['total_price']).'</td></tr>';
    echo '</tbody></table></div><form class="admin-status-form" method="post">'.field().'<input type="hidden" name="id" value="'.(int)$o['id'].'"><label>Update order status <select name="status">';
    foreach ($states as $s) echo '<option'.($s===$o['order_status']?' selected':'').'>'.e($s).'</option>';
    echo '</select></label><button>Update status</button></form></div>';
} else {
    $like=search(); $f=in_array($_GET['status'] ?? '',$states,true)?$_GET['status']:'%';
    echo '<div class="admin-filter-links"><a href="orders.php">All orders</a>'; foreach ($states as $s) echo '<a href="?status='.rawurlencode($s).'">'.e($s).'</a>'; echo '</div>';
    $rows=q('SELECT * FROM orders WHERE order_status LIKE ? AND (order_number LIKE ? OR full_name LIKE ?) ORDER BY id DESC',[$f,$like,$like])->fetchAll();
    echo '<div class="admin-panel admin-table-panel"><div class="admin-table-wrap"><table class="admin-table admin-data-table"><thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Payment</th><th>Status</th><th>Total</th><th>Action</th></tr></thead><tbody>';
    if(!$rows) echo '<tr><td colspan="7" class="admin-empty-cell">No orders found.</td></tr>';
    foreach($rows as $r) echo '<tr><td><b>'.e($r['order_number']).'</b></td><td>'.e($r['full_name']).'<small class="admin-cell-sub">'.e($r['email']).'</small></td><td>'.e(date('d M Y',strtotime($r['created_at']))).'</td><td>'.e($r['payment_method']).'<small class="admin-cell-sub">'.e($r['payment_status']).'</small></td><td><span class="admin-status">'.e($r['order_status']).'</span></td><td><b>'.money($r['total_amount']).'</b></td><td><a class="admin-product-edit" href="?id='.(int)$r['id'].'">View details</a></td></tr>';
    echo '</tbody></table></div></div>';
}
