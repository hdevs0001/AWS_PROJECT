<?php
require __DIR__.'/_auth.php';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $id=(int)post('id');
    if(isset($_POST['toggle'])) q('UPDATE reviews SET status=1-status WHERE id=?',[$id]);
    if(isset($_POST['delete'])) q('DELETE FROM reviews WHERE id=?',[$id]);
    go('reviews.php');
}
top('Product reviews');
$filter=$_GET['status']??'all';
$where=$filter==='pending'?'WHERE r.status=0':($filter==='published'?'WHERE r.status=1':'');
echo '<div class="admin-filter-links"><a href="reviews.php">All</a><a href="?status=pending">Pending</a><a href="?status=published">Published</a></div>';
$items=q("SELECT r.*,u.name customer_name,p.name product_name FROM reviews r LEFT JOIN users u ON u.id=r.user_id LEFT JOIN products p ON p.id=r.product_id $where ORDER BY r.id DESC")->fetchAll();
echo '<div class="admin-panel admin-table-panel"><div class="admin-table-wrap"><table class="admin-table admin-data-table"><thead><tr><th>Product</th><th>Customer</th><th>Rating</th><th>Review</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead><tbody>';
if(!$items) echo '<tr><td colspan="7" class="admin-empty-cell">No reviews in this view.</td></tr>';
foreach($items as $r) {
 $rating=max(0,min(5,(int)$r['rating']));
 echo '<tr><td><b>'.e($r['product_name']??'Deleted product').'</b></td><td>'.e($r['customer_name']??'Customer').'</td><td><span class="admin-review-stars">'.str_repeat('★',$rating).str_repeat('☆',5-$rating).'</span></td><td class="admin-review-message">'.nl2br(e($r['review'])).'</td><td>'.e(date('d M Y',strtotime($r['created_at']))).'</td><td><span class="admin-status">'.($r['status']?'Published':'Pending').'</span></td><td><div class="admin-inline-actions">'.btn('toggle',$r['status']?'Unpublish':'Approve',(int)$r['id']).btn('delete','Delete',(int)$r['id']).'</div></td></tr>';
}
echo '</tbody></table></div></div>';
