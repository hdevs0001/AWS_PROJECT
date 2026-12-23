<?php
require __DIR__.'/config.php';
$g=fn($k)=>is_string($_GET[$k] ?? null)?trim($_GET[$k]):'';
$w=''; $a=[]; $price='COALESCE(p.discount_price,p.price)';
foreach (['q'=>'p.name LIKE ?','cat'=>'c.slug=?','min'=>"$price>=?",'max'=>"$price<=?"] as $k=>$sql) if ($g($k)!=='') { $w.=" AND $sql"; $a[]=$k==='q'?'%'.$g($k).'%':$g($k); }
if ($g('stock')) $w.=' AND p.stock>0';
$having=(int)$g('rating') ? ' HAVING rating>='.(int)$g('rating') : '';
$sort=['new'=>'id DESC','low'=>'COALESCE(discount_price,price)','high'=>'COALESCE(discount_price,price) DESC','popular'=>'sold DESC'][$g('sort')] ?? 'id DESC';
$sql=PRODUCT_SQL.$w.$having;
$pages=max(1,ceil(q("SELECT COUNT(*) FROM ($sql) x",$a)->fetchColumn()/9)); $page=max(1,min($pages,(int)$g('page')));
$rows=q("$sql ORDER BY $sort LIMIT 9 OFFSET ".(($page-1)*9),$a)->fetchAll();
head_html('Products'); echo '<h1>Products</h1><form class="chips"><input type="hidden" name="q" value="'.e($g('q')).'">';
$sel=function($name,$opts) use($g) { echo "<select name='$name' aria-label='$name'>"; foreach ($opts as $v=>$l) echo '<option value="'.e($v).'"'.($g($name)===(string)$v?' selected':'').'>'.e($l).'</option>'; echo '</select>'; };
$sel('cat',[''=>'All categories']+q('SELECT slug,name FROM categories WHERE status=1')->fetchAll(PDO::FETCH_KEY_PAIR));
foreach (['min','max'] as $k) echo '<input type="number" min="0" name="'.$k.'" placeholder="'.ucfirst($k).' price" value="'.e($g($k)).'">';
$sel('stock',[''=>'Any availability','1'=>'In stock']); $sel('rating',[''=>'Any rating','4'=>'4★ and up','3'=>'3★ and up']);
$sel('sort',['new'=>'Newest','low'=>'Price: low to high','high'=>'Price: high to low','popular'=>'Popularity']);
echo '<button>Apply</button><a href="products.php">Clear filters</a></form><div class="grid">';
foreach ($rows as $p) card($p);
echo '</div>'.($rows?'':'<p>No products match these filters.</p>').'<p class="chips">';
for ($i=1;$i<=$pages;$i++) echo $i==$page?"<b>$i</b>":'<a href="?'.e(http_build_query(['page'=>$i]+$_GET)).'">'.$i.'</a>';
echo '</p>'; foot_html();
