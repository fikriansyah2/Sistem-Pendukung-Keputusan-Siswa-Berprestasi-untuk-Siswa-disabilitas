<?php
require_once 'config.php';

// Masukkan ID guru yang ingin diubah password-nya
$id_guru = 3;

// Masukkan password baru dalam bentuk plaintext
$password_baru = 'admin123';

// Buat hash password
$password_hash = password_hash($password_baru, PASSWORD_DEFAULT);

try {
    $stmt = $pdo->prepare("UPDATE guru SET password = :password WHERE id_guru = :id");
    $stmt->execute([
        ':password' => $password_hash,
        ':id' => $id_guru
    ]);
    echo "✅ Password berhasil di-hash dan diupdate untuk ID guru: $id_guru";
} catch (PDOException $e) {
    echo "❌ Gagal mengupdate password: " . $e->getMessage();
}
?>
