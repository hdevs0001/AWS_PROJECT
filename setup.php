<?php
require __DIR__ . '/db.php';
ini_set('display_errors', '0');
$log = [];
$err = '';
$new = false;
try {
    $root = db(false);
    $log[] = 'Connected to Amazon RDS';
    $root->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $log[] = 'Database ready';
    $exists = db()->query("SHOW TABLES LIKE 'admins'")->fetch();
    if ($exists && q('SELECT COUNT(*) FROM admins')->fetchColumn()) {
        http_response_code(403);
        exit('CloudMart is already installed.');
    }
    $id = 'id INT AUTO_INCREMENT PRIMARY KEY';
    $at = 'created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP';
    $up = 'updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP';
    $fk = fn($c, $t, $d = 'CASCADE') => "FOREIGN KEY ($c) REFERENCES $t(id) ON DELETE $d";
    $m = 'DECIMAL(10,2) NOT NULL DEFAULT 0';
    $tables = [
        'users' => "$id,name VARCHAR(100) NOT NULL,email VARCHAR(190) NOT NULL UNIQUE,phone VARCHAR(20),password VARCHAR(255) NOT NULL,role VARCHAR(20) DEFAULT 'customer',status TINYINT DEFAULT 1,$at,$up",
        'admins' => "$id,name VARCHAR(100),email VARCHAR(190) NOT NULL UNIQUE,password VARCHAR(255) NOT NULL,must_change_password TINYINT DEFAULT 1,$at,$up",
        'categories' => "$id,name VARCHAR(100) NOT NULL,slug VARCHAR(120) NOT NULL UNIQUE,description TEXT,image VARCHAR(255),status TINYINT DEFAULT 1,$at",
        'products' => "$id,category_id INT NOT NULL,name VARCHAR(150) NOT NULL,slug VARCHAR(170) NOT NULL UNIQUE,description TEXT,price $m,discount_price DECIMAL(10,2),stock INT UNSIGNED DEFAULT 0,sku VARCHAR(50) NOT NULL UNIQUE,image VARCHAR(255),status TINYINT DEFAULT 1,$at,$up," . $fk('category_id', 'categories', 'RESTRICT'),
        'product_images' => "$id,product_id INT NOT NULL,image_path VARCHAR(255) NOT NULL,$at," . $fk('product_id', 'products'),
        'cart' => "$id,user_id INT,session_id VARCHAR(128),$at,$up," . $fk('user_id', 'users'),
        'cart_items' => "$id,cart_id INT NOT NULL,product_id INT NOT NULL,quantity INT UNSIGNED DEFAULT 1,$at,UNIQUE(cart_id,product_id)," . $fk('cart_id', 'cart') . ',' . $fk('product_id', 'products'),
        'orders' => "$id,order_number VARCHAR(30) NOT NULL UNIQUE,user_id INT NOT NULL,full_name VARCHAR(100),email VARCHAR(190),phone VARCHAR(20),shipping_address TEXT,city VARCHAR(80),state VARCHAR(80),postal_code VARCHAR(20),country VARCHAR(80),subtotal $m,shipping_charge $m,tax $m,discount $m,total_amount $m,payment_method VARCHAR(20),payment_status VARCHAR(20) DEFAULT 'Pending',order_status ENUM('Pending','Processing','Shipped','Delivered','Cancelled') DEFAULT 'Pending',$at,$up," . $fk('user_id', 'users', 'RESTRICT'),
        'order_items' => "$id,order_id INT NOT NULL,product_id INT,product_name VARCHAR(150),quantity INT UNSIGNED,unit_price $m,total_price $m," . $fk('order_id', 'orders') . ',' . $fk('product_id', 'products', 'SET NULL'),
        'payments' => "$id,order_id INT NOT NULL,payment_gateway VARCHAR(30),transaction_id VARCHAR(100) UNIQUE,amount $m,payment_status VARCHAR(20),$at," . $fk('order_id', 'orders'),
        'reviews' => "$id,user_id INT NOT NULL,product_id INT NOT NULL,rating TINYINT NOT NULL,review TEXT,status TINYINT DEFAULT 0,$at," . $fk('user_id', 'users') . ',' . $fk('product_id', 'products'),
        'contact_messages' => "$id,name VARCHAR(100),email VARCHAR(190),phone VARCHAR(20),subject VARCHAR(150),message TEXT,status VARCHAR(20) DEFAULT 'unread',$at",
        'newsletter_subscribers' => "$id,email VARCHAR(190) NOT NULL UNIQUE,status TINYINT DEFAULT 1,$at"
    ];
    foreach ($tables as $n => $cols) {
        db()->exec("CREATE TABLE IF NOT EXISTS $n ($cols) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $log[] = "$n table created";
    }
    db()->beginTransaction();
    foreach (['Electronics', 'Fashion', 'Home'] as $i => $c) q('INSERT IGNORE INTO categories(id,name,slug) VALUES(?,?,?)', [$i + 1, $c, strtolower($c)]);
    foreach ([[1, 'Wireless Headphones', 2999, 2199], [1, 'Smart Watch', 4999, 3999], [2, 'Cotton Hoodie', 1499, null], [2, 'Running Shoes', 2499, 1899], [3, 'Desk Lamp', 999, 799], [3, 'Coffee Mug Set', 699, null]] as $i => [$c, $n, $p, $d])
        q('INSERT IGNORE INTO products(category_id,name,slug,description,price,discount_price,stock,sku) VALUES(?,?,?,?,?,?,25,?)', [$c, $n, strtolower(str_replace(' ', '-', $n)), "Sample listing for $n.", $p, $d, 'CM-' . ($i + 1)]);
    q('INSERT INTO admins(name,email,password) VALUES(?,?,?)', ['Admin', 'admin@cloudmart.com', password_hash('admin123', PASSWORD_DEFAULT)]);
    db()->commit();
    $new = true;
    $log[] = 'Sample data and default administrator added';
} catch (Throwable $x) {
    error_log($x->getMessage());
    $err = 'Installation failed. See /var/log/apache2/error.log.';
}
echo '<!doctype html><meta charset="utf-8"><link rel="stylesheet" href="assets/css/style.css"><main><h1>CloudMart Installation</h1>';
foreach ($log as $l) echo "<p>✓ $l</p>";
echo $err ? "<p class='note'>$err</p>" : '<h2>CloudMart has been installed.</h2>';
if ($new) echo '<p>Admin record: admin@cloudmart.com / admin123</p><p class="note">Please delete or disable setup.php after installation.</p><a href="index.php">Visit homepage</a>';
echo '</main>';
