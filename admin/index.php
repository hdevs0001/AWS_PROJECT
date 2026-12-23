<?php
require __DIR__.'/_auth.php'; top('Dashboard');
$s = q("SELECT (SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE order_status<>'Cancelled') revenue,(SELECT COUNT(*) FROM orders) orders,(SELECT COUNT(*) FROM products) products,(SELECT COUNT(*) FROM users) customers,(SELECT COUNT(*) FROM orders WHERE order_status='Pending') pending,(SELECT COUNT(*) FROM orders WHERE order_status='Delivered') delivered")->fetch();
echo '<div class="grid">'; foreach ($s as $k=>$v) echo '<article>'.ucfirst($k).'<h2>'.($k==='revenue'?money($v):(int)$v).'</h2></article>'; echo '</div><h2>Revenue, last 7 order days</h2>';
$days = q("SELECT DATE(created_at) d,SUM(total_amount) t FROM orders WHERE order_status<>'Cancelled' GROUP BY d ORDER BY d DESC LIMIT 7")->fetchAll();
$max = $days ? max(array_column($days,'t')) : 1;
foreach ($days as $d) echo '<p>'.e($d['d']).' '.money($d['t']).'<meter style="width:100%" max="'.$max.'" value="'.$d['t'].'"></meter></p>';
echo '<h2>Recent orders</h2>'; foreach (q('SELECT * FROM orders ORDER BY id DESC LIMIT 5') as $o) echo '<p class="row"><a href="orders.php?id='.$o['id'].'">'.e($o['order_number']).'</a><span>'.e($o['full_name']).'</span>'.money($o['total_amount']).'</p>';
echo '<h2>Recent customers</h2>'; foreach (q('SELECT name,email FROM users ORDER BY id DESC LIMIT 5') as $u) echo '<p class="row">'.e($u['name']).' ('.e($u['email']).')</p>';
