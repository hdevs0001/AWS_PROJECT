<?php
require __DIR__.'/_auth.php';
top('Dashboard');

$stats = q("SELECT
 (SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE order_status<>'Cancelled') revenue,
 (SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE order_status<>'Cancelled' AND DATE(created_at)=CURDATE()) today_revenue,
 (SELECT COUNT(*) FROM orders) orders,
 (SELECT COUNT(*) FROM orders WHERE order_status IN ('Pending','Processing')) open_orders,
 (SELECT COUNT(*) FROM products WHERE status=1) products,
 (SELECT COUNT(*) FROM products WHERE status=1 AND stock<=5) low_stock,
 (SELECT COUNT(*) FROM users WHERE status=1) customers,
 (SELECT COUNT(*) FROM contact_messages WHERE status='unread') unread_messages,
 (SELECT COUNT(*) FROM reviews WHERE status=0) pending_reviews,
 (SELECT COUNT(*) FROM newsletter_subscribers WHERE status=1) subscribers")->fetch();

echo '<section class="admin-stat-grid">';
$cards = [
 ['Total revenue',money($stats['revenue']),'All non-cancelled orders','revenue'],
 ['Revenue today',money($stats['today_revenue']),'Today so far','today'],
 ['Orders',(int)$stats['orders'],'All orders','orders'],
 ['Needs attention',(int)$stats['open_orders'],'Pending or processing','attention'],
 ['Active products',(int)$stats['products'],'Visible in the store','products'],
 ['Low stock',(int)$stats['low_stock'],'Five or fewer remaining','stock'],
 ['Customers',(int)$stats['customers'],'Active accounts','customers'],
 ['Unread enquiries',(int)$stats['unread_messages'],'Customer messages','messages'],
 ['Reviews to approve',(int)$stats['pending_reviews'],'Waiting for moderation','reviews'],
 ['Newsletter',(int)$stats['subscribers'],'Active subscribers','newsletter']
];
foreach($cards as $c) echo '<a class="admin-stat-card" href="'.(['orders'=>'orders.php','attention'=>'orders.php?status=Pending','products'=>'products.php','stock'=>'products.php','customers'=>'customers.php','messages'=>'enquiries.php','reviews'=>'reviews.php','newsletter'=>'newsletter.php'][$c[3]] ?? 'orders.php').'"><span>'.e($c[0]).'</span><strong>'.e($c[1]).'</strong><small>'.e($c[2]).'</small></a>';
echo '</section>';

echo '<section class="admin-dashboard-grid"><div class="admin-panel"><div class="admin-panel-heading"><div><p class="admin-kicker">SALES PERFORMANCE</p><h2>Last 7 days</h2></div><span class="admin-panel-note">Revenue</span></div>';
$from = date('Y-m-d', strtotime('-6 days'));
$rows = q("SELECT DATE(created_at) day, SUM(total_amount) amount FROM orders WHERE order_status<>'Cancelled' AND created_at>=? GROUP BY DATE(created_at)",[$from])->fetchAll(PDO::FETCH_KEY_PAIR);
$max = max(1,(float)($rows ? max($rows) : 0));
for($i=6;$i>=0;$i--){
 $day=date('Y-m-d',strtotime("-$i days"));
 $amount=(float)($rows[$day] ?? 0);
 $width=$amount>0?max(2,($amount/$max)*100):0;
 echo '<div class="admin-chart-row"><span>'.e(date('D, d M',strtotime($day))).'</span><div class="admin-chart-track"><i style="width:'.number_format($width,2,'.','').'%"></i></div><b>'.money($amount).'</b></div>';
}
echo '</div><div class="admin-panel"><div class="admin-panel-heading"><div><p class="admin-kicker">QUICK ACTIONS</p><h2>Store management</h2></div></div><div class="admin-quick-links"><a href="products.php">＋ Add a product <span>↗</span></a><a href="categories.php">＋ Add a category <span>↗</span></a><a href="orders.php?status=Pending">Review pending orders <span>↗</span></a><a href="reviews.php">Moderate product reviews <span>↗</span></a><a href="enquiries.php">Read customer enquiries <span>↗</span></a></div></div></section>';

echo '<section class="admin-panel admin-table-panel"><div class="admin-panel-heading"><div><p class="admin-kicker">LATEST ACTIVITY</p><h2>Recent orders</h2></div><a class="admin-text-link" href="orders.php">View all orders ↗</a></div><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Status</th><th>Total</th><th></th></tr></thead><tbody>';
$recent=q('SELECT id,order_number,full_name,created_at,order_status,total_amount FROM orders ORDER BY id DESC LIMIT 8')->fetchAll();
if(!$recent) echo '<tr><td colspan="6">No orders have been placed yet.</td></tr>';
foreach($recent as $o) echo '<tr><td><b>'.e($o['order_number']).'</b></td><td>'.e($o['full_name']).'</td><td>'.e(date('d M Y',strtotime($o['created_at']))).'</td><td><span class="admin-status">'.e($o['order_status']).'</span></td><td>'.money($o['total_amount']).'</td><td><a href="orders.php?id='.(int)$o['id'].'">Details →</a></td></tr>';
echo '</tbody></table></div></section>';

echo '<section class="admin-dashboard-grid"><div class="admin-panel"><div class="admin-panel-heading"><div><p class="admin-kicker">INVENTORY</p><h2>Low stock products</h2></div><a class="admin-text-link" href="products.php">Manage ↗</a></div>';
$low=q('SELECT id,name,sku,stock FROM products WHERE status=1 AND stock<=5 ORDER BY stock ASC,name LIMIT 8')->fetchAll();
if(!$low) echo '<p class="admin-empty">All active products have more than five units in stock.</p>';
foreach($low as $p) echo '<div class="admin-list-row"><span><b>'.e($p['name']).'</b><small>'.e($p['sku']).'</small></span><strong class="'.((int)$p['stock']===0?'admin-danger':'admin-warning').'">'.(int)$p['stock'].' left</strong></div>';
echo '</div><div class="admin-panel"><div class="admin-panel-heading"><div><p class="admin-kicker">CUSTOMER CARE</p><h2>Latest enquiries</h2></div><a class="admin-text-link" href="enquiries.php">View all ↗</a></div>';
$messages=q('SELECT id,name,subject,status,created_at FROM contact_messages ORDER BY id DESC LIMIT 6')->fetchAll();
if(!$messages) echo '<p class="admin-empty">No customer enquiries yet.</p>';
foreach($messages as $m) echo '<a class="admin-list-row" href="enquiries.php"><span><b>'.e($m['subject']).'</b><small>'.e($m['name']).' · '.e(date('d M',strtotime($m['created_at']))).'</small></span><strong class="admin-status">'.e($m['status']).'</strong></a>';
echo '</div></section>';
