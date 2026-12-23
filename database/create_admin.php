<?php
// Run from the project root after importing database/schema.sql:
// php database/create_admin.php
require __DIR__ . '/../config.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

function prompt_value(string $label): string {
    fwrite(STDOUT, $label);
    return trim((string) fgets(STDIN));
}

$name = prompt_value('Admin name: ');
$email = strtolower(prompt_value('Admin email: '));
fwrite(STDOUT, 'Admin password (minimum 12 characters): ');
$password = trim((string) fgets(STDIN));

if ($name === '' || strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Invalid name or email. No admin was created.\n");
    exit(1);
}
if (strlen($password) < 12) {
    fwrite(STDERR, "Password must contain at least 12 characters. No admin was created.\n");
    exit(1);
}
if (q('SELECT id FROM admins WHERE email=?', [$email])->fetch()) {
    fwrite(STDERR, "An admin with that email already exists. No changes made.\n");
    exit(1);
}

q('INSERT INTO admins(name,email,password,must_change_password) VALUES(?,?,?,0)', [
    $name,
    $email,
    password_hash($password, PASSWORD_DEFAULT)
]);

fwrite(STDOUT, "Admin account created. Sign in at /admin/login.php\n");
