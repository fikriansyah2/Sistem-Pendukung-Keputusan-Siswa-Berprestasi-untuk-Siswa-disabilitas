<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}
require_once '../config/config.php';
// Hitung jumlah guru, siswa, kelas
$jml_guru = $pdo->query("SELECT COUNT(*) FROM guru")->fetchColumn();
$jml_siswa = $pdo->query("SELECT COUNT(*) FROM siswa")->fetchColumn();
$jml_kelas = $pdo->query("SELECT COUNT(*) FROM kelas")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Dashboard Admin</title>
  <link rel="stylesheet" href="css/style.css">
  <!-- Font Awesome CDN -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <link rel="icon" type="image/png" href="../asset/img/icon.jpg" style="border-radius:50%">
</head>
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

/* Sidebar */
.sidebar {
  width: 250px;
  background: #2c3e50;
  color: white;
  padding: 20px;
}

.sidebar h2 {
  margin-bottom: 20px;
  font-size: 22px;
  border-bottom: 2px solid #ecf0f1;
  padding-bottom: 10px;
}

.sidebar ul {
  list-style-type: none;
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

/* Main Content */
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
<body>
  <div class="container">
    <!-- Sidebar -->
    <div class="sidebar">
      <img src="../asset/img/image.png" alt="Logo SLB C Terate" style="display:block; margin:0 auto 15px auto; width:100px; height:100px; object-fit:contain; border-radius:50%; background:#fff;" />
      <h2>SPK C Terate</h2>
      <ul>
        <li><a href="dashboard_admin.php"><i class="fas fa-home"></i> Dashboard</a></li>
        <li><a href="guru/guru.php"><i class="fas fa-user-tie"></i> Data Guru</a></li>
        <li><a href="siswa/siswa.php"><i class="fas fa-users"></i> Data Siswa</a></li>
        <li><a href="kelas/kelas.php"><i class="fas fa-chalkboard"></i> Data Kelas</a></li>
        <li><a href="jenis_disabilitas/jenis_disabilitas.php"><i class="fas fa-wheelchair"></i> Jenis Disabilitas</a></li>
        <li><a href="../logout.php" style="color: #e74c3c;" onclick="return confirmLogout()"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
      </ul>
    </div>

    <!-- Navbar dan Main Content -->
    <div style="flex-grow:1; width:100%;">
      <div class="navbar" style="width:100%; background:#fff; padding:15px 40px; box-shadow:0 2px 8px rgba(0,0,0,0.05); display:flex; justify-content:space-between; align-items:center;">
        <div style="font-weight:bold; font-size:16px; color:#2c3e50;">
          <?php echo isset($_SESSION['nama_guru']) ? $_SESSION['nama_guru'] : 'Admin'; ?>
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
            <div class="icon"><i class="fas fa-user-tie"></i></div>
            <div class="label">Jumlah Guru</div>
            <div class="value"><?php echo $jml_guru; ?></div>
          </div>
          <div class="card">
            <div class="icon"><i class="fas fa-users"></i></div>
            <div class="label">Jumlah Siswa</div>
            <div class="value"><?php echo $jml_siswa; ?></div>
          </div>
          <div class="card">
            <div class="icon"><i class="fas fa-chalkboard"></i></div>
            <div class="label">Jumlah Kelas</div>
            <div class="value"><?php echo $jml_kelas; ?></div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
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