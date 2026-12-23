<?php
require __DIR__.'/_auth.php';
if (isset($_POST['toggle'])) { q('UPDATE users SET status=1-status WHERE id=?',[(int)post('id')]); go('customers.php'); }
top('Customers'); $like=search();
foreach (q('SELECT * FROM users WHERE name LIKE ? OR email LIKE ? ORDER BY id DESC',[$like,$like])->fetchAll() as $u) {
    echo '<div class="row"><span>'.e($u['name']).' | '.e($u['email']).' | '.e($u['phone']).'<br>';
    foreach (q('SELECT id,order_number FROM orders WHERE user_id=?',[$u['id']]) as $o) echo '<a href="orders.php?id='.$o['id'].'">'.e($o['order_number']).'</a> ';
    echo '</span>'.btn('toggle',$u['status']?'Deactivate':'Activate',$u['id']).'</div>';
}
