<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'guru') {
    header('Location: ../index.php');
    exit;
}
require_once '../config/config.php';

// Ambil nip guru yang sedang login
$nip_login = isset($_SESSION['nip']) ? $_SESSION['nip'] : null;

// Ambil data kelas yang diajar oleh guru yang login
$kelasGuruStmt = $pdo->prepare("SELECT id_kelas, nama_kelas FROM kelas WHERE nip = ? ORDER BY nama_kelas");
$kelasGuruStmt->execute([$nip_login]);
$kelasGuru = $kelasGuruStmt->fetchAll(PDO::FETCH_ASSOC);

// Jika guru tidak mengampu kelas manapun
if (empty($kelasGuru)) {
    $jml_siswa = 0;
    $jml_nilai = 0;
    $jml_perangkingan = 0;
    $nama_kelas_guru = "Belum ditugaskan";
} else {
    // Ambil id_kelas yang diajar guru
    $id_kelas_guru = array_column($kelasGuru, 'id_kelas');
    
    // Query jumlah siswa (hanya dari kelas yang diajar guru)
    $placeholders_siswa = str_repeat('?,', count($id_kelas_guru) - 1) . '?';
    $jml_siswaStmt = $pdo->prepare("SELECT COUNT(*) FROM siswa WHERE id_kelas IN ($placeholders_siswa)");
    $jml_siswaStmt->execute($id_kelas_guru);
    $jml_siswa = $jml_siswaStmt->fetchColumn();
    
    // Query jumlah nilai (hanya dari kelas yang diajar guru)
    $placeholders_nilai = str_repeat('?,', count($id_kelas_guru) - 1) . '?';
    $jml_nilaiStmt = $pdo->prepare("SELECT COUNT(*) FROM kelola_nilai kn 
        INNER JOIN siswa s ON kn.nisn = s.nisn 
        WHERE s.id_kelas IN ($placeholders_nilai)");
    $jml_nilaiStmt->execute($id_kelas_guru);
    $jml_nilai = $jml_nilaiStmt->fetchColumn();
    
    // Query jumlah perangkingan (sama dengan jumlah nilai, karena ranking dari nilai)
    $jml_perangkingan = $jml_nilai;
    
    // Nama kelas yang diajar guru
    $nama_kelas_guru = implode(", ", array_column($kelasGuru, 'nama_kelas'));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Dashboard Guru</title>
  <link rel="icon" type="image/jpeg" href="../asset/img/icon.jpg">
  <link rel="stylesheet" href="../asset/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <style> 
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: Arial, sans-serif;
    }
    body {
      background: #f5f5f5;
    }
    .container {
      display: flex;
      height: 100vh;
    }
    .sidebar {
      width: 250px;
      background: #2c3e50;
      color: white;
      padding: 20px;
    }
    .sidebar img {
      display: block;
      margin: 0 auto 15px auto;
      width: 100px;
      height: 100px;
      object-fit: contain;
      border-radius: 50%;
      background: #fff;
    }
    .sidebar h2 {
      margin-bottom: 20px;
      font-size: 22px;
      border-bottom: 2px solid #ecf0f1;
      padding-bottom: 10px;
      text-align: center;
    }
    .sidebar ul {
      list-style-type: none;
      padding-left: 0;
    }
    .sidebar ul li {
      margin: 15px 0;
    }
    .sidebar ul li a {
      color: white;
      text-decoration: none;
      display: flex;
      align-items: center;
    }
    .sidebar ul li a i {
      margin-right: 10px;
    }
    .main-area { flex-grow: 1; width: 100%; }
    .navbar {
      background: #fff;
      padding: 15px 40px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.05);
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .navbar .nama {
      font-weight: bold;
      font-size: 16px;
      color: #2c3e50;
    }
    .navbar a {
      color: #2980b9;
      text-decoration: none;
      font-size: 15px;
    }
    .main-content {
      flex-grow: 1;
      padding: 40px;
    }
    .cards {
      display: flex;
      gap: 32px;
      margin-bottom: 32px;
      flex-wrap: wrap;
      justify-content: flex-start;
    }
    .card {
      background: #fff;
      border-radius: 10px;
      box-shadow: 0 2px 16px rgba(44,62,80,0.10);
      padding: 28px 36px;
      min-width: 180px;
      flex: 1 1 220px;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      margin-bottom: 16px;
    }
    .card .icon {
      font-size: 2.2rem;
      margin-bottom: 10px;
      color: #6a11cb;
    }
    .card .label {
      font-size: 1.1rem;
      color: #2c3e50;
      margin-bottom: 6px;
    }
    .card .value {
      font-size: 2rem;
      font-weight: bold;
      color: #2575fc;
    }
    @media (max-width: 900px) {
      .cards {
        gap: 16px;
      }
      .card {
        padding: 18px 10px;
        min-width: 120px;
        font-size: 0.95rem;
      }
    }
    @media (max-width: 600px) {
      .cards {
        flex-direction: column;
        gap: 12px;
      }
      .card {
        min-width: 0;
        width: 100%;
        align-items: flex-start;
      }
    }
  </style>
</head>
<body>
  <div class="container">
    <!-- Sidebar -->
    <div class="sidebar">
      <img src="../asset/img/image.png" alt="Logo SLB C Terate" />
      <h2>SPK C Terate</h2>
      <ul>
        <li><a href="dashboard_guru.php"><i class="fas fa-home"></i> Dashboard</a></li>
        <li><a href="siswa/siswa.php"><i class="fas fa-user-tie"></i> Data Siswa</a></li>
        <li><a href="bobot/bobot.php"><i class="fas fa-user-tie"></i> Bobot</a></li>
        <li><a href="kelola_nilai/kelola_nilai.php"><i class="fas fa-chalkboard"></i> Kelola Nilai</a></li>
        <li><a href="perangkingan/perangkingan.php"><i class="fas fa-trophy"></i> Perangkingan</a></li>
        <li><a href="../logout.php" style="color: #e74c3c;" onclick="return confirmLogout()"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
      </ul>
    </div>
    <!-- Navbar dan Main Content -->
    <div style="flex-grow:1; width:100%;">
      <div class="navbar">
        <div class="nama">
          <?php echo isset($_SESSION['nama_guru']) ? $_SESSION['nama_guru'] : 'Guru'; ?>
          <?php if (!empty($kelasGuru)): ?>
          <div style="font-size: 12px; color: #7f8c8d; margin-top: 2px;">
            Kelas: <?php echo htmlspecialchars($nama_kelas_guru); ?>
          </div>
          <?php endif; ?>
        </div>
        <div>
          <a href="../logout.php" style="color: #e74c3c; text-decoration: none; font-size: 15px;" onclick="return confirmLogout()">
            <i class="fas fa-sign-out-alt"></i> Logout
          </a>
        </div>
      </div>
      <div class="main-content">
        <div class="cards">
          <div class="card">
            <div class="icon"><i class="fas fa-users"></i></div>
            <div class="label">Jumlah Siswa</div>
            <div class="value"><?php echo $jml_siswa; ?></div>
          </div>
          <div class="card">
            <div class="icon"><i class="fas fa-chalkboard"></i></div>
            <div class="label">Jumlah Nilai</div>
            <div class="value"><?php echo $jml_nilai; ?></div>
          </div>
          <div class="card">
            <div class="icon"><i class="fas fa-trophy"></i></div>
            <div class="label">Jumlah Perangkingan</div>
            <div class="value"><?php echo $jml_perangkingan; ?></div>
          </div>
          <div class="card">
            <div class="icon"><i class="fas fa-chalkboard-teacher"></i></div>
            <div class="label">Kelas yang Diajar</div>
            <div class="value" style="font-size: 1.2rem;"><?php echo htmlspecialchars($nama_kelas_guru); ?></div>
          </div>
        </div>
        <?php if (empty($kelasGuru)): ?>
        <div style="background: #fff3cd; border: 1px solid #ffeaa7; color: #856404; padding: 15px; border-radius: 5px; margin-top: 20px;">
          <strong>Peringatan:</strong> Anda belum ditugaskan mengampu kelas manapun. Silakan hubungi admin untuk penugasan kelas.
        </div>
        <?php endif; ?>
        
      </div>
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
  // Notifikasi error
  <?php if (isset($_SESSION['notif_error'])): ?>
    Swal.fire({
      icon: 'error',
      title: 'Gagal',
      text: "<?php echo addslashes($_SESSION['notif_error']); ?>",
      confirmButtonColor: '#e74c3c'
    });
    <?php unset($_SESSION['notif_error']); ?>
  <?php endif; ?>
  
  function confirmLogout() {
    Swal.fire({
      title: 'Konfirmasi Logout',
      text: 'Yakin ingin keluar dari sistem?',
      icon: 'question',
      showCancelButton: true,
      confirmButtonColor: '#e74c3c',
      cancelButtonColor: '#888',
      confirmButtonText: 'Ya, Logout',
      cancelButtonText: 'Batal'
    }).then((result) => {
      if (result.isConfirmed) {
        window.location.href = '../logout.php';
      }
    });
    return false;
  }
  </script>
</body>
</html>
