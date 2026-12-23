<?php
require __DIR__.'/config.php';
ini_set('display_errors','0');

/* Protected, one-time demo seeder. Sign in as admin before opening this page. */
$admin=q('SELECT id FROM admins WHERE id=?',[(int)($_SESSION['aid']??0)])->fetch();
if(!$admin) go('admin/login.php');
db()->exec("CREATE TABLE IF NOT EXISTS cloudmart_demo_seed(id TINYINT UNSIGNED PRIMARY KEY,seeded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$done=(bool)q('SELECT id FROM cloudmart_demo_seed WHERE id=1')->fetchColumn();
$message=$done?'Demo data has already been added. No duplicates were created.':'Add sample categories, products, customers, orders, reviews, enquiries and newsletter subscribers.';
if($_SERVER['REQUEST_METHOD']==='POST'){
 check_csrf();
 if($done){$message='Demo data has already been added. No records were changed.';}
 else try{
  db()->beginTransaction();
  $cats=[['Electronics','electronics'],['Fashion','fashion'],['Home','home'],['Beauty & Care','beauty-care'],['Sports & Outdoors','sports-outdoors']];
  foreach($cats as [$name,$slug]) q('INSERT IGNORE INTO categories(name,slug,description,status) VALUES(?,?,?,1)',[$name,$slug,'CloudMart demo category']);
  $cids=[];foreach($cats as [$name,$slug])$cids[$slug]=(int)q('SELECT id FROM categories WHERE slug=?',[$slug])->fetchColumn();
  $products=[
   ['electronics','Bluetooth Speaker','CM-DEMO-001',2499,1999,32,'Portable demo speaker with rich everyday sound.'],
   ['electronics','Wireless Earbuds','CM-DEMO-002',3499,2799,18,'Compact wireless earbuds for music and calls.'],
   ['fashion','Everyday Cotton Hoodie','CM-DEMO-003',1799,1499,24,'Comfortable cotton hoodie for daily wear.'],
   ['fashion','Classic Running Shoes','CM-DEMO-004',2999,2499,4,'Lightweight running shoes with cushioned soles.'],
   ['home','Minimal Desk Lamp','CM-DEMO-005',1299,999,15,'Minimal lamp for work and study spaces.'],
   ['home','Ceramic Coffee Mug Set','CM-DEMO-006',899,null,40,'Two-piece ceramic mug set.'],
   ['beauty-care','Daily Care Kit','CM-DEMO-007',1199,999,12,'Sample personal care gift set.'],
   ['sports-outdoors','Insulated Water Bottle','CM-DEMO-008',799,null,3,'Reusable insulated bottle for everyday use.']
  ];
  foreach($products as [$cat,$name,$sku,$price,$discount,$stock,$desc]) q('INSERT IGNORE INTO products(category_id,name,slug,description,price,discount_price,stock,sku,status) VALUES(?,?,?,?,?,?,?,?,1)',[$cids[$cat],$name,strtolower($sku),$desc,$price,$discount,$stock,$sku]);
  $people=[['Aarav Sharma','aarav.demo@example.com','9876501001'],['Meera Kapoor','meera.demo@example.com','9876501002'],['Kabir Singh','kabir.demo@example.com','9876501003']];
  $uids=[];foreach($people as [$name,$email,$phone]){q("INSERT IGNORE INTO users(name,email,phone,password,role,status) VALUES(?,?,?,?,'customer',1)",[$name,$email,$phone,password_hash(bin2hex(random_bytes(16)),PASSWORD_DEFAULT)]);$uids[]=(int)q('SELECT id FROM users WHERE email=?',[$email])->fetchColumn();}
  $sampleProducts=q('SELECT id,name,price FROM products WHERE sku IN (?,?,?) ORDER BY sku',['CM-DEMO-001','CM-DEMO-003','CM-DEMO-005'])->fetchAll();
  $states=['Pending','Processing','Shipped'];
  foreach($uids as $i=>$uid){
   $p=$sampleProducts[$i];$orderNo='CM-DEMO-'.str_pad((string)($i+1),3,'0',STR_PAD_LEFT);$price=(float)$p['price'];
   q("INSERT IGNORE INTO orders(order_number,user_id,full_name,email,phone,shipping_address,city,state,postal_code,country,subtotal,shipping_charge,tax,discount,total_amount,payment_method,payment_status,order_status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",[$orderNo,$uid,$people[$i][0],$people[$i][1],$people[$i][2],'DEMO ONLY - not for delivery','Chandigarh','Chandigarh','160001','India',$price,0,round($price*.18,2),0,round($price*1.18,2),'COD','Pending',$states[$i]]);
   $oid=(int)q('SELECT id FROM orders WHERE order_number=?',[$orderNo])->fetchColumn();
   if(!q('SELECT id FROM order_items WHERE order_id=? LIMIT 1',[$oid])->fetchColumn())q('INSERT INTO order_items(order_id,product_id,product_name,quantity,unit_price,total_price) VALUES(?,?,?,?,?,?)',[$oid,$p['id'],$p['name'],1,$price,$price]);
  }
  $rp=(int)q('SELECT id FROM products WHERE sku=?',['CM-DEMO-001'])->fetchColumn();
  q('INSERT INTO reviews(user_id,product_id,rating,review,status) VALUES(?,?,?,?,1)',[$uids[0],$rp,5,'Demo review: excellent sample product and quick service.']);
  q("INSERT INTO contact_messages(name,email,phone,subject,message,status) VALUES(?,?,?,?,?,'unread')",['Demo Customer','hello.demo@example.com','9876501004','Product availability','Could you share more details about the demo product range?']);
  foreach(['aarav.demo@example.com','meera.demo@example.com','kabir.demo@example.com'] as $email)q('INSERT IGNORE INTO newsletter_subscribers(email,status) VALUES(?,1)',[$email]);
  q('INSERT INTO cloudmart_demo_seed(id) VALUES(1)');
  db()->commit();$message='Demo data added successfully. Existing store records were preserved.';
 }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();error_log('CloudMart demo seeder: '.$e->getMessage());$message='Could not add demo data. Check /var/log/apache2/error.log.';}
 $done=(bool)q('SELECT id FROM cloudmart_demo_seed WHERE id=1')->fetchColumn();
}
echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>CloudMart demo setup</title><link rel="stylesheet" href="assets/css/style.css"></head><body class="admin-login-body"><main class="admin-login"><p class="admin-kicker">CLOUDMART ADMIN TOOLS</p><h1>Demo data setup</h1><p>'.e($message).'</p>';
if(!$done)echo '<form method="post" class="stack">'.field().'<button type="submit">Add demo data</button></form>';else echo '<p class="admin-status">Demo data seeded</p>';
echo '<a class="admin-back-store" href="admin/index.php">← Back to dashboard</a><p class="note">Demo orders use a non-delivery address. Demo customer passwords are random. Remove setup.php from the server after use.</p></main></body></html>';
