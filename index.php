<?php
require __DIR__.'/config.php';
if (isset($_GET['q'])) go('products.php?'.http_build_query($_GET));
head_html('Home');

$categories = q('SELECT * FROM categories WHERE status=1 ORDER BY name')->fetchAll();
$popular = q(PRODUCT_SQL.' ORDER BY sold DESC,p.id DESC LIMIT 5')->fetchAll();
$newArrivals = q(PRODUCT_SQL.' ORDER BY p.id DESC LIMIT 4')->fetchAll();
$deals = q(PRODUCT_SQL.' AND p.discount_price IS NOT NULL ORDER BY p.discount_price/p.price LIMIT 4')->fetchAll();
$heroProduct = $popular[0] ?? ($newArrivals[0] ?? null);

echo '<p class="announce"><span>✦</span> Free shipping on orders over ₹999 <span class="announce__divider">•</span> Secure checkout <span class="announce__divider">•</span> Easy shopping</p>';

echo '<section class="home-hero">';
echo '<div class="home-hero__copy"><span class="eyebrow"><i></i> THE CLOUDMART EDIT</span><h1>Little things.<br><em>Better living.</em></h1><p>Discover everyday essentials, thoughtful finds and great deals — all in one place.</p><div class="home-hero__actions"><a class="button-primary" href="products.php">Explore the collection <span>↗</span></a><a class="text-link" href="#popular">Discover what's popular</a></div><div class="home-hero__trust"><span>✦ Carefully selected finds</span><span>✓ Convenient shopping</span></div></div>';
echo '<div class="home-hero__art"><div class="hero-orbit hero-orbit--one"></div><div class="hero-orbit hero-orbit--two"></div>';
if ($heroProduct) {
    $heroImage = $heroProduct['image'] ? '<img src="'.e($heroProduct['image']).'" alt="'.e($heroProduct['name']).'">' : '<span class="hero-product__fallback">✦</span>';
    echo '<a class="hero-product" href="product-details.php?id='.(int)$heroProduct['id'].'"><span class="hero-product__tag">A CLOUDMART FIND</span>'.$heroImage.'<span class="hero-product__caption"><span>'.e($heroProduct['name']).'</span><b>'.money($heroProduct['discount_price'] ?? $heroProduct['price']).' <i>↗</i></b></span></a>';
}
echo '<span class="art-spark art-spark--one">✳</span><span class="art-spark art-spark--two">✦</span><span class="art-note">GOOD FINDS<br>GOOD DAYS</span></div></section>';

echo '<section class="category-section"><div class="section-heading"><div><span class="eyebrow">FIND YOUR FAVOURITES</span><h2>Shop by category</h2></div><a class="section-link" href="products.php">View everything <span>↗</span></a></div><div class="category-rail">';
$categoryIcons = ['electronics'=>'⌁','fashion'=>'✧','home'=>'⌂','beauty'=>'❋','sports'=>'◎','books'=>'▤','toys'=>'♧','pet'=>'♡'];
foreach ($categories as $c) {
    $key = strtolower($c['name']);
    $icon = '✦';
    foreach ($categoryIcons as $needle=>$symbol) if (str_contains($key,$needle)) { $icon=$symbol; break; }
    echo '<a class="category-tile" href="products.php?cat='.e($c['slug']).'"><span class="category-tile__visual">'.($c['image'] ? '<img src="'.e($c['image']).'" alt="">' : '<b>'.e($icon).'</b>').'</span><span>'.e($c['name']).'</span></a>';
}
echo '</div></section>';

echo '<section id="popular" class="product-section"><div class="section-heading"><div><span class="eyebrow">THE CROWD PLEASERS</span><h2>Popular right now <span class="heading-spark">✦</span></h2><p>Customer favourites worth a closer look.</p></div><a class="section-link" href="products.php">Shop all products <span>↗</span></a></div><div class="grid home-product-grid">';
foreach ($popular as $p) card($p);
echo '</div></section>';

echo '<section class="promo-band"><div class="promo-band__copy"><span class="eyebrow">A LITTLE SOMETHING FOR EVERY SPACE</span><h2>Make room for<br><em>the good stuff.</em></h2><p>From daily essentials to unexpected favourites, find something that makes your day.</p><a class="button-light" href="products.php">Browse the shop <span>→</span></a></div><div class="promo-band__visual">';
foreach (array_slice($newArrivals,0,3) as $i=>$p) {
    echo '<a class="promo-product promo-product--'.($i+1).'" href="product-details.php?id='.(int)$p['id'].'">'.($p['image'] ? '<img src="'.e($p['image']).'" alt="'.e($p['name']).'">' : '<span>✦</span>').'</a>';
}
echo '<span class="promo-sticker">GOOD<br>CHOICES</span></div></section>';

if ($deals) {
    echo '<section class="product-section"><div class="section-heading"><div><span class="eyebrow">DON’T MISS OUT</span><h2>Good finds. Better prices.</h2><p>Take a look at what’s on offer.</p></div><a class="section-link" href="products.php">See all deals <span>↗</span></a></div><div class="grid home-product-grid">';
    foreach ($deals as $p) card($p);
    echo '</div></section>';
}

echo '<section class="benefit-strip"><div><span class="benefit-icon">↗</span><span><b>Easy to explore</b><small>Find what you need, simply</small></span></div><div><span class="benefit-icon">♡</span><span><b>Everyday favourites</b><small>Discover something new</small></span></div><div><span class="benefit-icon">✓</span><span><b>Secure checkout</b><small>Shop with confidence</small></span></div><div><span class="benefit-icon">✉</span><span><b>Here to help</b><small><a href="contact.php">Contact our team</a></small></span></div></section>';

$reviews=q('SELECT r.review,u.name,r.rating FROM reviews r JOIN users u ON u.id=r.user_id WHERE r.status=1 AND r.rating>=4 AND r.review<>\'\' ORDER BY r.id DESC LIMIT 3')->fetchAll();
if ($reviews) {
    echo '<section class="review-section"><div class="section-heading"><div><span class="eyebrow">KIND WORDS FROM CUSTOMERS</span><h2>Good things are shared.</h2></div><span class="review-mark">“ ”</span></div><div class="review-grid">';
    foreach ($reviews as $r) echo '<article class="review-card"><div class="review-stars">'.str_repeat('★',max(1,min(5,(int)$r['rating']))).'</div><p>“'.e($r['review']).'”</p><b>'.e($r['name']).'</b></article>';
    echo '</div></section>';
}

echo '<section class="newsletter-panel"><div class="newsletter-icon">✉</div><div class="newsletter-copy"><span class="eyebrow">THE CLOUDMART NOTE</span><h2>A little good news<br>in your inbox.</h2><p>Hear about fresh finds and special offers.</p></div><form method="post" action="contact.php">'.field().'<label class="sr-only" for="newsletter-email">Email address</label><div class="newsletter-input"><input id="newsletter-email" type="email" name="email" placeholder="Your email address" required><button name="newsletter" value="1">Keep me posted <span>→</span></button></div><small>Only the good stuff. Unsubscribe whenever you like.</small></form></section>';

foot_html();
