<?php
require __DIR__.'/config.php';
$p=q('SELECT * FROM products WHERE id=? AND status=1',[(int)($_GET['id'] ?? 0)])->fetch();
if (!$p) { http_response_code(404); head_html('Not found'); echo '<h1>404: product not found</h1><a href="index.php">Back to shop</a>'; foot_html(); exit; }
$uid=$_SESSION['uid'] ?? 0;
$bought=$uid && q("SELECT 1 FROM orders o JOIN order_items i ON i.order_id=o.id WHERE o.user_id=? AND i.product_id=? AND o.order_status='Delivered'",[$uid,$p['id']])->fetch();
if ($_SERVER['REQUEST_METHOD']==='POST') {
    check_csrf(); $r=(int)post('rating'); $text=substr(post('review'),0,2000);
    if ($bought && $r>=1 && $r<=5) { q('DELETE FROM reviews WHERE user_id=? AND product_id=?',[$uid,$p['id']]); q('INSERT INTO reviews(user_id,product_id,rating,review,status) VALUES(?,?,?,?,1)',[$uid,$p['id'],$r,$text]); }
    go('product-details.php?id='.$p['id']);
}
head_html($p['name']); echo '<h1>'.e($p['name']).'</h1><div class="grid">';
foreach (q('SELECT image_path FROM product_images WHERE product_id=?',[$p['id']]) as $i) echo '<img src="'.e($i['image_path']).'" alt="'.e($p['name']).'">';
echo '</div><p>SKU: '.e($p['sku']).'</p><p>'.e($p['description']).'</p><h2>'.money($p['discount_price'] ?? $p['price']).'</h2><p>'.($p['stock']?'In stock':'Out of stock').'</p>';
if ($p['stock']) echo '<form method="post" action="cart.php">'.field().'<input type="hidden" name="id" value="'.$p['id'].'"><button name="add" value="1">Add to cart</button></form>';
echo '<h2>Reviews</h2>';
foreach (q('SELECT r.*,u.name FROM reviews r JOIN users u ON u.id=r.user_id WHERE r.product_id=? AND r.status=1 ORDER BY r.id DESC',[$p['id']]) as $r) echo '<p class="row">'.str_repeat('★',$r['rating']).' '.e($r['name']).': '.e($r['review']).'</p>';
if ($bought) echo '<form class="stack" method="post">'.field().'<select name="rating"><option>5</option><option>4</option><option>3</option><option>2</option><option>1</option></select><textarea name="review" placeholder="Your review"></textarea><button>Post review</button></form>';
else echo '<p>You can review this product after it is delivered to you.</p>';
echo '<h2>Related products</h2>'; foreach (q('SELECT id,name FROM products WHERE category_id=? AND id<>? AND status=1 LIMIT 4',[$p['category_id'],$p['id']]) as $r) echo '<p><a href="?id='.$r['id'].'">'.e($r['name']).'</a></p>';
foot_html();
