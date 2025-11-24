<?php
session_start();
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM guru WHERE username = :username LIMIT 1");
    $stmt->execute(['username' => $username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Verifikasi password hash
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['nama_guru'] = $user['nama_guru'];
        $_SESSION['role'] = $user['role'];
        // Simpan nip untuk guru agar filter kelas berbasis nip
        $_SESSION['nip'] = $user['nip'];

        // Redirect berdasarkan role
        if ($user['role'] == 'admin') {
            header("Location: ../admin/dashboard_admin.php");
        } else {
            header("Location: ../guru/dashboard_guru.php");
        }
        exit;
    } else {
        $_SESSION['error'] = "Username atau password salah!";
        header("Location: ../index.php");
        exit;
    }
}
?>
