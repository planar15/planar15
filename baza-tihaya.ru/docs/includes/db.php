<?php
require_once 'config.php';

try {
    $conn = new PDO("mysql:host=baz7115567.mysql;dbname=baz7115567_db", "baz7115567_mysql", "_UxVFY4i");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Ошибка подключения к базе данных: " . $e->getMessage());
}


?>