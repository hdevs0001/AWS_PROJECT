<?php
require __DIR__.'/_auth.php'; $msg='';
if ($_SERVER['REQUEST_METHOD']==='POST') try {
    $id=(int)post('id'); $n=post('name');
    if (isset($_POST['delete'])) q('DELETE FROM categories WHERE id=?',[$id]);
    elseif (isset($_POST['toggle'])) q('UPDATE categories SET status=1-status WHERE id=?',[$id]);
    elseif (isset($_POST['rename']) && $n && $id) q('UPDATE categories SET name=? WHERE id=?',[$n,$id]);
    elseif (isset($_FILES['image']) && $_FILES['image']['error']===0) {
        $x=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][mime_content_type($_FILES['image']['tmp_name'])] ?? null;
        if ($x && $_FILES['image']['size']<=2000000) {
            $path='uploads/products/'.bin2hex(random_bytes(12)).".$x";
            if (move_uploaded_file($_FILES['image']['tmp_name'],__DIR__."/../$path")) q('UPDATE categories SET image=? WHERE id=?',[$path,$id]);
        }
    }
    elseif ($n) q('INSERT INTO categories(name,slug) VALUES(?,?)',[$n,'c-'.bin2hex(random_bytes(5))]);
    go('categories.php');
} catch (PDOException $x) { $msg='This category could not be deleted or saved. Check whether products are assigned to it.'; }
top('Categories');
echo '<p class="note">'.e($msg).'</p><div class="admin-panel admin-category-create"><form method="post">'.field().'<input name="name" placeholder="New category name" required><button>Add category</button></form></div>';
$rows=q('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id=c.id) product_count FROM categories c ORDER BY c.id DESC')->fetchAll();
echo '<div class="admin-panel admin-table-panel"><div class="admin-table-wrap"><table class="admin-table admin-data-table"><thead><tr><th>Category</th><th>Products</th><th>Visibility</th><th>Rename</th><th>Image</th><th>Actions</th></tr></thead><tbody>';
if(!$rows) echo '<tr><td colspan="6" class="admin-empty-cell">No categories have been added yet.</td></tr>';
foreach($rows as $c) {
 echo '<tr><td><b>'.e($c['name']).'</b><small class="admin-cell-sub">#'.(int)$c['id'].'</small></td><td>'.(int)$c['product_count'].'</td><td><span class="admin-status">'.($c['status']?'Enabled':'Disabled').'</span></td>';
 echo '<td><form class="admin-table-form" method="post">'.field().'<input type="hidden" name="id" value="'.(int)$c['id'].'"><input name="name" value="'.e($c['name']).'" aria-label="Category name"><button name="rename" value="1">Save</button></form></td>';
 echo '<td><form class="admin-table-form admin-upload-form" method="post" enctype="multipart/form-data">'.field().'<input type="hidden" name="id" value="'.(int)$c['id'].'"><input type="file" name="image" accept="image/png,image/jpeg,image/webp" required><button>Upload</button></form></td><td><div class="admin-inline-actions">'.btn('toggle',$c['status']?'Disable':'Enable',(int)$c['id']).btn('delete','Delete',(int)$c['id']).'</div></td></tr>';
}
echo '</tbody></table></div></div>';
