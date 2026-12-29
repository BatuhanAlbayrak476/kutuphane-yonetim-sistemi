<?php
date_default_timezone_set('Europe/Istanbul');

$local = ($_SERVER['SERVER_NAME'] ?? '') === 'localhost';
$host  = $local ? 'localhost' : 'sqlXXX.infinityfree.com';
$name  = $local ? 'arda_library' : 'if0_XXXXXXXX_arda_library';
$user  = $local ? 'root' : 'if0_XXXXXXXX';
$pass  = $local ? '' : '***';

$pdo = new PDO(
    "mysql:host=$host;dbname=$name;charset=utf8mb4",
    $user,
    $pass,
    [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);