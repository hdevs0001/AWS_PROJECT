<?php
require __DIR__.'/_auth.php'; $msg='';
if (isset($_POST['delete'])) { q('DELETE FROM products WHERE id=?',[(int)post('id')]); go('products.php'); }
if (isset($_POST['save'])) {
    $id=(int)post('id'); $price=post('price'); $disc=post('discount_price'); $stock=post('stock'); $img=null; $f=$_FILES['image'] ?? null;
    if ($f && $f['error']!==UPLOAD_ERR_NO_FILE) {
        $ext = $f['error']===0 && $f['size']<=2000000 ? (['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][mime_content_type($f['tmp_name'])] ?? null) : null;
        if ($ext) { $img='uploads/products/'.bin2hex(random_bytes(12)).".$ext"; if (!move_uploaded_file($f['tmp_name'],__DIR__."/../$img")) { $msg='Upload folder is not writable.'; } }
        else $msg='Use a JPG, PNG or WebP under 2 MB.';
    }
    if (!post('name') || !post('sku') || !is_numeric($price) || $price<=0 || !ctype_digit($stock) || ($disc!=='' && (!is_numeric($disc) || $disc<0 || $disc>=$price))) $msg='Check name, SKU, prices and stock.';
    if (!$msg) try {
        $v=[(int)post('category_id'),post('name'),post('description'),$price,$disc===''?null:$disc,(int)$stock,post('sku'),(int)isset($_POST['status'])];
        if ($id) q('UPDATE products SET category_id=?,name=?,description=?,price=?,discount_price=?,stock=?,sku=?,status=? WHERE id=?',[...$v,$id]);
        else { q('INSERT INTO products(category_id,name,description,price,discount_price,stock,sku,status,slug) VALUES(?,?,?,?,?,?,?,?,?)',[...$v,'p-'.bin2hex(random_bytes(6))]); $id=db()->lastInsertId(); }
        if ($img) { q('UPDATE products SET image=? WHERE id=?',[$img,$id]); q('INSERT INTO product_images(product_id,image_path) VALUES(?,?)',[$id,$img]); }
        go('products.php');
    } catch (PDOException $x) { $msg='Could not save. The SKU may already exist.'; }
}
$p = q('SELECT * FROM products WHERE id=?',[(int)($_GET['edit'] ?? 0)])->fetch() ?: [];
top('Products');
echo '<section class="admin-products-intro"><div><p class="admin-kicker">CATALOGUE MANAGEMENT</p><h2>'.($p?'Edit product':'Add a product').'</h2><p class="admin-products-help">Manage product details, pricing, stock and visibility.</p></div><span class="admin-products-count">'.(int)q('SELECT COUNT(*) FROM products')->fetchColumn().' products in catalogue</span></section>';
if($msg) echo '<p class="note">'.e($msg).'</p>';
echo '<section class="admin-panel admin-product-form"><form class="stack" method="post" enctype="multipart/form-data">'.field().'<input type="hidden" name="id" value="'.($p['id'] ?? 0).'"><div class="admin-product-form-grid"><label>Category<select name="category_id" required>';
foreach (q('SELECT * FROM categories ORDER BY name') as $c) echo '<option value="'.$c['id'].'"'.(($p['category_id'] ?? 0)==$c['id']?' selected':'').'>'.e($c['name']).'</option>';
echo '</select></label>';
foreach (['name','sku','description','price','discount_price','stock'] as $k) echo '<label>'.ucfirst(str_replace('_',' ',$k)).'<input name="'.$k.'" value="'.e($p[$k] ?? '').'"'.(in_array($k,['name','sku','price','stock'],true)?' required':'').'></label>';
echo '<label>Product image<input type="file" name="image" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG or WebP · Maximum 2 MB</small></label><label class="admin-product-active"><input type="checkbox" name="status"'.(($p['status'] ?? 1)?' checked':'').'> Active on storefront</label></div><div class="admin-product-form-actions"><button name="save" value="1">'.($p?'Update product':'Add product').'</button>'.($p?'<a class="admin-product-cancel" href="products.php">Cancel edit</a>':'').'</div></form></section>';
echo '<section class="admin-panel admin-product-list"><div class="admin-panel-heading"><div><p class="admin-kicker">YOUR INVENTORY</p><h2>All products</h2></div></div>';
$like=search();
$rows=q('SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.name LIKE ? OR p.sku LIKE ? ORDER BY p.id DESC',[$like,$like])->fetchAll();
echo '<div class="admin-product-table-wrap"><table class="admin-table admin-products-table"><thead><tr><th>Product</th><th>SKU</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr></thead><tbody>';
if(!$rows) echo '<tr><td colspan="7" class="admin-product-empty">No products found. Try another search or add a product above.</td></tr>';
foreach($rows as $r){
 $image=trim((string)($r['image']??''));
 $imageHtml=$image!==''?'<img src="../'.e(ltrim($image,'/')).'" alt="" loading="lazy">':'<span class="admin-product-placeholder">□</span>';
 $price=(float)($r['discount_price']?:$r['price']);
 echo '<tr><td><div class="admin-product-identity">'.$imageHtml.'<span><b>'.e($r['name']).'</b><small>#'.(int)$r['id'].'</small></span></div></td><td><code>'.e($r['sku']).'</code></td><td>'.e($r['category_name']??'Uncategorised').'</td><td><b>₹'.number_format($price,2).'</b>'.(!empty($r['discount_price'])?'<small class="admin-product-old-price">₹'.number_format((float)$r['price'],2).'</small>':'').'</td><td><span class="'.((int)$r['stock']<=5?'admin-stock-low':'admin-stock-ok').'">'.(int)$r['stock'].' in stock</span></td><td><span class="'.($r['status']?'admin-status':'admin-status admin-status-off').'">'.($r['status']?'Active':'Hidden').'</span></td><td><div class="admin-inline-actions"><a class="admin-product-edit" href="?edit='.(int)$r['id'].'">Edit</a>'.btn('delete','Delete',(int)$r['id']).'</div></td></tr>';
}
echo '</tbody></table></div></section>';
