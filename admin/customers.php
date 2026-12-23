<?php
require __DIR__.'/_auth.php';
if (isset($_POST['toggle'])) { q('UPDATE users SET status=1-status WHERE id=?',[(int)post('id')]); go('customers.php'); }
top('Customers'); $like=search();
$rows=q('SELECT u.*, (SELECT COUNT(*) FROM orders o WHERE o.user_id=u.id) order_count FROM users u WHERE u.name LIKE ? OR u.email LIKE ? ORDER BY u.id DESC',[$like,$like])->fetchAll();
echo '<div class="admin-panel admin-table-panel"><div class="admin-table-wrap"><table class="admin-table admin-data-table"><thead><tr><th>Customer</th><th>Phone</th><th>Joined</th><th>Orders</th><th>Status</th><th>Action</th></tr></thead><tbody>';
if(!$rows) echo '<tr><td colspan="6" class="admin-empty-cell">No customers found.</td></tr>';
foreach($rows as $u) echo '<tr><td><b>'.e($u['name']).'</b><small class="admin-cell-sub">'.e($u['email']).'</small></td><td>'.e($u['phone']??'—').'</td><td>'.e(isset($u['created_at'])?date('d M Y',strtotime($u['created_at'])):'—').'</td><td><a href="orders.php">'.(int)$u['order_count'].' orders</a></td><td><span class="admin-status">'.($u['status']?'Active':'Inactive').'</span></td><td>'.btn('toggle',$u['status']?'Deactivate':'Activate',(int)$u['id']).'</td></tr>';
echo '</tbody></table></div></div>';
