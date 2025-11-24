<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'guru') {
    header('Location: ../index.php');
    exit;
}
require_once '../../config/config.php';

// Ambil nip yang sedang login
$nip_login = isset($_SESSION['nip']) ? $_SESSION['nip'] : null;

// Ambil data kelas yang diajar oleh guru yang login
$kelasGuruStmt = $pdo->prepare("SELECT id_kelas, nama_kelas FROM kelas WHERE nip = ? ORDER BY nama_kelas");
$kelasGuruStmt->execute([$nip_login]);
$kelasGuru = $kelasGuruStmt->fetchAll(PDO::FETCH_ASSOC);

// Jika guru tidak mengampu kelas manapun
if (empty($kelasGuru)) {
    $_SESSION['notif_error'] = 'Anda belum ditugaskan mengampu kelas manapun. Silakan hubungi admin.';
    header('Location: ../dashboard_guru.php');
    exit;
}

// Ambil id_kelas yang diajar guru
$id_kelas_guru = array_column($kelasGuru, 'id_kelas');

// Handle pencarian dan filter
$search = isset($_GET['search']) ? $_GET['search'] : '';
$filter_tahun = isset($_GET['filter_tahun']) ? $_GET['filter_tahun'] : '';

// Query dengan filter
$where_conditions = [];
$params = [];

// Tambahkan filter kelas guru sebagai kondisi wajib
$placeholders_kelas = '';
$bindParams_kelas = [];
for ($i = 0; $i < count($id_kelas_guru); $i++) {
    $placeholders_kelas .= ($i > 0 ? ',' : '') . ':kelas' . $i;
    $bindParams_kelas[':kelas' . $i] = $id_kelas_guru[$i];
}
$where_conditions[] = "s.id_kelas IN ($placeholders_kelas)";

if (!empty($search)) {
    $where_conditions[] = "(s.nama_siswa LIKE :search OR s.nisn LIKE :search OR s.jenis_disabilitas LIKE :search)";
}

if (!empty($filter_tahun)) {
    $where_conditions[] = "s.tahun_ajaran = :filter_tahun";
}

$where_clause = "WHERE " . implode(" AND ", $where_conditions);

// PAGINATION
$perPage = 5;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $perPage;
// Hitung total data untuk pagination
$countQuery = "SELECT COUNT(*) FROM siswa s $where_clause";
$countStmt = $pdo->prepare($countQuery);

// Bind parameters untuk count
foreach ($bindParams_kelas as $key => $value) {
    $countStmt->bindValue($key, $value, PDO::PARAM_INT);
}
if (!empty($search)) {
    $countStmt->bindValue(':search', "%$search%");
}
if (!empty($filter_tahun)) {
    $countStmt->bindValue(':filter_tahun', $filter_tahun);
}
$countStmt->execute();
$totalData = $countStmt->fetchColumn();
$totalPages = ceil($totalData / $perPage);

// Ambil data siswa dengan filter + pagination
$query = "SELECT s.*, k.nama_kelas FROM siswa s LEFT JOIN kelas k ON s.id_kelas = k.id_kelas $where_clause ORDER BY s.nisn ASC LIMIT :start, :perPage";
$stmt = $pdo->prepare($query);

// Bind parameters untuk data
foreach ($bindParams_kelas as $key => $value) {
    $stmt->bindValue($key, $value, PDO::PARAM_INT);
}
if (!empty($search)) {
    $stmt->bindValue(':search', "%$search%");
}
if (!empty($filter_tahun)) {
    $stmt->bindValue(':filter_tahun', $filter_tahun);
}
$stmt->bindValue(':start', $start, PDO::PARAM_INT);
$stmt->bindValue(':perPage', $perPage, PDO::PARAM_INT);
$stmt->execute();
$siswa = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil data tahun ajaran unik untuk filter (hanya dari kelas guru)
$placeholders_tahun = '';
$bindParams_tahun = [];
for ($i = 0; $i < count($id_kelas_guru); $i++) {
    $placeholders_tahun .= ($i > 0 ? ',' : '') . ':tahun_kelas' . $i;
    $bindParams_tahun[':tahun_kelas' . $i] = $id_kelas_guru[$i];
}
$tahunStmt = $pdo->prepare("SELECT DISTINCT tahun_ajaran FROM siswa WHERE id_kelas IN ($placeholders_tahun) ORDER BY tahun_ajaran");
foreach ($bindParams_tahun as $key => $value) {
    $tahunStmt->bindValue($key, $value, PDO::PARAM_INT);
}
$tahunStmt->execute();
$tahunList = $tahunStmt->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Siswa</title>
    <link rel="icon" type="image/jpeg" href="../../asset/img/icon.jpg">
    <link rel="stylesheet" href="../../asset/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <style>
        body { font-family: Arial, sans-serif; background: #f5f5f5; margin:0; padding:0; }
        .container { 
            display: flex; 
            min-height: 100vh; 
            align-items: flex-start;
        }
        .sidebar {
            width: 250px;
            background: #2c3e50;
            color: white;
            padding: 20px;
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
            flex-shrink: 0;
            z-index: 50;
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
        .main-area { 
            flex-grow: 1; 
            width: 100%; 
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .navbar {
            background: #fff;
            padding: 15px 40px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-shrink: 0;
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
        .content {
            padding: 40px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 16px rgba(44,62,80,0.10);
            margin: 32px;
            flex-grow: 1;
            overflow-y: auto;
        }
        h2 { margin-bottom: 24px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 32px; }
        th, td { border: 1px solid #ddd; padding: 10px 8px; text-align: left; }
        th { background: #6a11cb; color: #fff; }
        tr:nth-child(even) { background: #f8f8f8; }
    </style>
</head>
<body>
<div class="container">
    <!-- Sidebar -->
    <div class="sidebar">
      <img src="../../asset/img/image.png" alt="Logo SLB C Terate" />
      <h2>SPK C Terate</h2>
      <ul>
        <li><a href="../dashboard_guru.php"><i class="fas fa-home"></i> Dashboard</a></li>
        <li><a href="siswa.php"><i class="fas fa-user-tie"></i> Data Siswa</a></li>
        <li><a href="../bobot/bobot.php"><i class="fas fa-user-tie"></i> Bobot</a></li>
        <li><a href="../kelola_nilai/kelola_nilai.php"><i class="fas fa-chalkboard"></i> Kelola Nilai</a></li>
        <li><a href="../perangkingan/perangkingan.php"><i class="fas fa-trophy"></i> Perangkingan</a></li>
        <li><a href="../../logout.php" style="color: #e74c3c;" onclick="return confirmLogout()"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
      </ul>
    </div>
    <!-- Main Area -->
    <div class="main-area">
      <div class="navbar">
        <div class="nama">
          <?php echo isset($_SESSION['nama_guru']) ? $_SESSION['nama_guru'] : 'Guru'; ?>
          <div style="font-size: 12px; color: #7f8c8d; margin-top: 2px;">
            Kelas: <?php echo implode(", ", array_column($kelasGuru, 'nama_kelas')); ?>
          </div>
        </div>
        <div>
          <a href="../../logout.php" style="color: #e74c3c; text-decoration: none; font-size: 15px;" onclick="return confirmLogout()">
            <i class="fas fa-sign-out-alt"></i> Logout
          </a>
        </div>
      </div>
      <div class="content">
        <h2>Data Siswa</h2>
        
        <!-- Form Pencarian dan Filter -->
        <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
          <form method="GET" style="display: flex; gap: 15px; align-items: end; flex-wrap: wrap;">
            <div style="width: 400px;">
              <label style="display: block; margin-bottom: 5px; font-weight: bold;">Cari Siswa:</label>
              <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Nama, NISN, atau Jenis Disabilitas..." style="width: 90%; padding: 8px; border: 1px solid #ccc; border-radius: 4px;">
            </div>
            <div style="min-width: 200px;">
              <label style="display: block; margin-bottom: 5px; font-weight: bold;">Filter Tahun Ajaran:</label>
              <select name="filter_tahun" style="width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px;">
                <option value="">Semua Tahun</option>
                <?php foreach ($tahunList as $tahun): ?>
                  <option value="<?php echo htmlspecialchars($tahun); ?>" <?php echo $filter_tahun == $tahun ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($tahun); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div style="display: flex; gap: 10px;">
              <button type="submit" class="btn" style="background: #2980b9; color: #fff; padding: 8px 16px;">Cari</button>
              <a href="siswa.php" class="btn" style="background: #888; color: #fff; padding: 8px 16px; text-decoration: none;">Reset</a>
            </div>
          </form>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Siswa</th>
                    <th>Kelas</th>
                    <th>Tahun Ajaran</th>
                    <th>NISN</th>
                    <th>Jenis Kelamin</th>
                    <th>Jenis Disabilitas</th>
                    <th>Alamat</th>
                    <th>Ayah</th>
                    <th>Ibu</th>
                </tr>
            </thead>
            <tbody>
            <?php $no = $start + 1; foreach ($siswa as $s): ?>
                <tr>
                    <td><?php echo $no++; ?></td>
                    <td><?php echo htmlspecialchars($s['nama_siswa']); ?></td>
                    <td><?php echo htmlspecialchars($s['nama_kelas']); ?></td>
                    <td><?php echo htmlspecialchars($s['tahun_ajaran']); ?></td>
                    <td><?php echo htmlspecialchars($s['nisn']); ?></td>
                    <td><?php echo htmlspecialchars($s['jenis_kelamin']); ?></td>
                    <td><?php echo htmlspecialchars($s['jenis_disabilitas']); ?></td>
                    <td><?php echo htmlspecialchars($s['alamat']); ?></td>
                    <td><?php echo htmlspecialchars($s['ayah']); ?></td>
                    <td><?php echo htmlspecialchars($s['ibu']); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <!-- Pagination -->
        <div style="margin-top:18px; text-align:center;">
          <?php if ($totalPages > 1): ?>
            <nav style="display:inline-block;">
              <ul style="list-style:none; padding:0; margin:0; display:flex; gap:6px;">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                  <li>
                    <a href="?page=<?php echo $i; ?>" style="padding:6px 12px; border-radius:4px; border:1px solid #ccc; background:<?php echo $i == $page ? '#6a11cb' : '#fff'; ?>; color:<?php echo $i == $page ? '#fff' : '#2c3e50'; ?>; text-decoration:none; font-weight:<?php echo $i == $page ? 'bold' : 'normal'; ?>;">
                      <?php echo $i; ?>
                    </a>
                  </li>
                <?php endfor; ?>
              </ul>
            </nav>
          <?php endif; ?>
        </div>
      </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
// Notifikasi error
<?php if (isset($_SESSION['notif_error'])): ?>
  showNotifError("<?php echo addslashes($_SESSION['notif_error']); ?>");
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
      window.location.href = '../../logout.php';
    }
  });
  return false;
}

function showNotifError(message) {
  Swal.fire({
    title: 'Error',
    text: message,
    icon: 'error',
    confirmButtonColor: '#e74c3c'
  });
}
</script>
</body>
</html>
