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
top('Products'); echo '<p class="note">'.e($msg).'</p><form class="stack" method="post" enctype="multipart/form-data">'.field().'<input type="hidden" name="id" value="'.($p['id'] ?? 0).'"><select name="category_id">';
foreach (q('SELECT * FROM categories') as $c) echo '<option value="'.$c['id'].'"'.(($p['category_id'] ?? 0)==$c['id']?' selected':'').'>'.e($c['name']).'</option>';
echo '</select>'; foreach (['name','sku','description','price','discount_price','stock'] as $k) echo '<label>'.ucfirst(str_replace('_',' ',$k)).'<input name="'.$k.'" value="'.e($p[$k] ?? '').'"></label>';
echo '<input type="file" name="image" accept="image/*"><label><input type="checkbox" name="status"'.(($p['status'] ?? 1)?' checked':'').'> Active</label><button name="save" value="1">Save product</button></form><h2>All products</h2>';
$like=search(); foreach (q('SELECT * FROM products WHERE name LIKE ? OR sku LIKE ? ORDER BY id DESC',[$like,$like]) as $r) echo '<div class="row"><span>'.e($r['name']).' | '.e($r['sku']).' | stock '.$r['stock'].($r['status']?'':' | hidden').'</span><a href="?edit='.$r['id'].'">Edit</a>'.btn('delete','Delete',$r['id']).'</div>';
