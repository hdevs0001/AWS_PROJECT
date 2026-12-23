<?php
require __DIR__.'/config.php';
if (isset($_GET['q'])) go('products.php?'.http_build_query($_GET));
head_html('Home');
echo '<p class="announce">Free shipping on orders over ₹999</p><section class="hero"><h1>Everyday things, delivered.</h1><p><a href="products.php">Shop all products</a></p></section><h2>Featured categories</h2><div class="grid">';
foreach (q('SELECT * FROM categories WHERE status=1') as $c) echo '<article><a href="products.php?cat='.e($c['slug']).'">'.($c['image']?'<img src="'.e($c['image']).'" alt="">':'').'<h3>'.e($c['name']).'</h3></a></article>';
echo '</div>';
foreach ([
    'Trending products'=>' ORDER BY (SELECT COALESCE(SUM(i.quantity),0) FROM order_items i JOIN orders o ON o.id=i.order_id WHERE i.product_id=p.id AND o.created_at>NOW()-INTERVAL 7 DAY) DESC,p.id',
    'Best sellers'=>' ORDER BY sold DESC', 'New arrivals'=>' ORDER BY p.id DESC',
    'Special offers'=>' AND p.discount_price IS NOT NULL ORDER BY p.discount_price/p.price'] as $title=>$tail) {
    echo "<h2>$title</h2><div class='grid'>"; foreach (q(PRODUCT_SQL.$tail.' LIMIT 4') as $p) card($p); echo '</div>';
}
echo '<section class="hero"><h2>Upgrade your home</h2><a href="products.php?cat=home">See home products</a></section><h2>Why shop with CloudMart?</h2><p>Cash on delivery, stock checked at checkout, and free shipping over ₹999.</p>';
$reviews=q('SELECT r.review,u.name FROM reviews r JOIN users u ON u.id=r.user_id WHERE r.status=1 AND r.rating>=4 AND r.review<>\'\' ORDER BY r.id DESC LIMIT 3')->fetchAll();
if ($reviews) { echo '<h2>What customers say</h2>'; foreach ($reviews as $r) echo '<p class="row">'.e($r['review']).' ('.e($r['name']).')</p>'; }
echo '<h2>Newsletter</h2><form method="post" action="contact.php">'.field().'<input type="email" name="email" placeholder="Email" required><button name="newsletter" value="1">Subscribe</button></form><p class="chips"><a href="https://instagram.com">Instagram</a><a href="https://facebook.com">Facebook</a><a href="https://x.com">X</a></p>';
foot_html();
