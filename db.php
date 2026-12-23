<?php
require_once __DIR__.'/rds_credentials.php';
function db($withName = true) {
    static $c = [];
    if (!isset($c[$withName])) {
        $dsn = 'mysql:host='.DB_HOST.';port='.DB_PORT.';charset='.DB_CHARSET.($withName ? ';dbname='.DB_NAME : '');
        try {
            $c[$withName] = new PDO($dsn, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false]);
        } catch (PDOException $e) {
            error_log($e->getMessage()); http_response_code(503);
            exit('Database unavailable. Check rds_credentials.php and the RDS security group.');
        }
    }
    return $c[$withName];
}
function q($sql, $p = []) { $s = db()->prepare($sql); $s->execute($p); return $s; }
