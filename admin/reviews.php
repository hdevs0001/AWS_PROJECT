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
if(!$items) echo '<div class="admin-panel"><p class="admin-empty">No reviews in this view.</p></div>';
foreach($items as $r){
 $rating=max(0,min(5,(int)$r['rating']));
 echo '<article class="admin-review-card"><div class="admin-review-top"><div><b>'.e($r['product_name']??'Deleted product').'</b><small>'.e($r['customer_name']??'Customer').' · '.e(date('d M Y',strtotime($r['created_at']))).'</small></div><span class="admin-status">'.($r['status']?'Published':'Pending').'</span></div><p class="admin-review-stars">'.str_repeat('★',$rating).str_repeat('☆',5-$rating).'</p><p>'.nl2br(e($r['review'])).'</p><div class="admin-inline-actions">'.btn('toggle',$r['status']?'Unpublish':'Approve',(int)$r['id']).btn('delete','Delete',(int)$r['id']).'</div></article>';
}
