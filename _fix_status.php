<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=arda_library;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
]);
$stmt = $pdo->prepare("UPDATE books SET status = 'available' WHERE id BETWEEN 5 AND 9");
$stmt->execute();
echo "Guncellenen satir: " . $stmt->rowCount() . "\n";
