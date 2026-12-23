<?php
require __DIR__.'/_auth.php'; $msg='';
if ($_SERVER['REQUEST_METHOD']==='POST') try {
    $id=(int)post('id'); $n=post('name');
    if (isset($_POST['delete'])) q('DELETE FROM categories WHERE id=?',[$id]);
    elseif (isset($_POST['toggle'])) q('UPDATE categories SET status=1-status WHERE id=?',[$id]);
    elseif ($n && $id) q('UPDATE categories SET name=? WHERE id=?',[$n,$id]);
    elseif (isset($_FILES['image']) && $_FILES['image']['error']===0) {
        $x=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][mime_content_type($_FILES['image']['tmp_name'])] ?? null;
        $path='uploads/products/'.bin2hex(random_bytes(12)).".$x";
        if ($x && $_FILES['image']['size']<=2000000 && move_uploaded_file($_FILES['image']['tmp_name'],__DIR__."/../$path")) q('UPDATE categories SET image=? WHERE id=?',[$path,$id]);
    }
    elseif ($n) q('INSERT INTO categories(name,slug) VALUES(?,?)',[$n,'c-'.bin2hex(random_bytes(5))]);
    go('categories.php');
} catch (PDOException $x) { $msg='A category with products cannot be deleted.'; }
top('Categories'); echo '<p class="note">'.e($msg).'</p><form method="post">'.field().'<input name="name" placeholder="New category" required><button>Add category</button></form><br>';
foreach (q('SELECT * FROM categories') as $c) echo '<div class="row"><form method="post">'.field().'<input type="hidden" name="id" value="'.$c['id'].'"><input name="name" value="'.e($c['name']).'"><button>Rename</button></form><form method="post" enctype="multipart/form-data">'.field().'<input type="hidden" name="id" value="'.$c['id'].'"><input type="file" name="image" required><button>Upload image</button></form><span></span>'.btn('toggle',$c['status']?'Disable':'Enable',$c['id']).btn('delete','Delete',$c['id']).'</div>';
