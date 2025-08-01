<?php
$hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
$password = 'admin123';

echo "Проверяем пароль: $password<br>";
echo "С хэшем: $hash<br><br>";

if (password_verify($password, $hash)) {
    echo "✅ Пароль совпадает!";
} else {
    echo "❌ Пароль НЕ совпадает!";
    
    // Генерация нового хэша для сравнения
    echo "<br><br>Новый хэш для 'admin123':<br>";
    $newHash = password_hash($password, PASSWORD_BCRYPT);
    echo $newHash;
}
?>