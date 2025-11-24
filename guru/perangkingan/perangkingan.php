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

// Handle pencarian siswa dan filter jenis disabilitas
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_jenis = isset($_GET['filter_jenis']) ? trim($_GET['filter_jenis']) : '';

// Ambil daftar jenis disabilitas untuk filter
$jenisList = $pdo->query("SELECT jenis_disabilitas FROM jenis_disabilitas ORDER BY jenis_disabilitas")->fetchAll(PDO::FETCH_COLUMN);

// Ambil data kelola_nilai + nama siswa + kelas dengan pencarian
$placeholders = '';
$bindParams = [];
for ($i = 0; $i < count($id_kelas_guru); $i++) {
    $placeholders .= ($i > 0 ? ',' : '') . ':kelas' . $i;
    $bindParams[':kelas' . $i] = $id_kelas_guru[$i];
}

$where_conditions = ["s.id_kelas IN ($placeholders)"];

if (!empty($search)) {
    $where_conditions[] = "(s.nama_siswa LIKE :search OR s.nisn LIKE :search OR s.jenis_disabilitas LIKE :search)";
    $bindParams[':search'] = "%$search%";
}
if (!empty($filter_jenis)) {
    $where_conditions[] = "s.jenis_disabilitas = :filter_jenis";
    $bindParams[':filter_jenis'] = $filter_jenis;
}

$where_clause = implode(' AND ', $where_conditions);

$stmt = $pdo->prepare("SELECT n.*, s.nama_siswa, s.nisn, s.jenis_disabilitas, k.nama_kelas FROM kelola_nilai n 
    LEFT JOIN siswa s ON n.nisn = s.nisn 
    LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
    WHERE $where_clause 
    ORDER BY n.id_nilai ASC");

foreach ($bindParams as $key => $value) {
    if ($key === ':search' || $key === ':filter_jenis') {
        $stmt->bindValue($key, $value, PDO::PARAM_STR);
    } else {
        $stmt->bindValue($key, $value, PDO::PARAM_INT);
    }
}
$stmt->execute();
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil bobot untuk jenis (jika difilter gunakan yang itu, kalau tidak, petakan per jenis_siswa)
$bobotMap = [];
$bobotStmt = $pdo->query("SELECT jenis_disabilitas, bobot_akademik, bobot_sosial, bobot_lomba, bobot_kehadiran FROM bobot");
foreach ($bobotStmt as $row) {
    $bobotMap[$row['jenis_disabilitas']] = [
        'nilai_akademik' => (float)$row['bobot_akademik'],
        'nilai_sosial' => (float)$row['bobot_sosial'],
        'konversi_lomba' => (float)$row['bobot_lomba'],
        'nilai_kehadiran' => (float)$row['bobot_kehadiran'],
    ];
}
$defaultBobot = [
    'nilai_akademik' => 0.25,
    'nilai_sosial' => 0.30,
    'konversi_lomba' => 0.15,
    'nilai_kehadiran' => 0.30,
];

// Cari max/min untuk normalisasi
$max = $min = [
    'nilai_akademik' => null,
    'nilai_sosial' => null,
    'konversi_lomba' => null,
    'nilai_kehadiran' => null
];
foreach ($data as $d) {
    foreach ($max as $k => $v) {
        if ($max[$k] === null || $d[$k] > $max[$k]) $max[$k] = $d[$k];
        if ($min[$k] === null || $d[$k] < $min[$k]) $min[$k] = $d[$k];
    }
}

// Hitung skor SAW menggunakan bobot berdasarkan jenis disabilitas
$hasil = [];
foreach ($data as $d) {
    $jenis = $d['jenis_disabilitas'] ?? '';
    $bobot = $bobotMap[$jenis] ?? $defaultBobot;

    // Normalisasi
    $norm = [];
    $norm['nilai_akademik'] = $max['nilai_akademik'] ? $d['nilai_akademik'] / $max['nilai_akademik'] : 0;
    $norm['nilai_sosial'] = $max['nilai_sosial'] ? $d['nilai_sosial'] / $max['nilai_sosial'] : 0;
    $norm['konversi_lomba'] = $max['konversi_lomba'] ? $d['konversi_lomba'] / $max['konversi_lomba'] : 0;
    $norm['nilai_kehadiran'] = $min['nilai_kehadiran'] ? $min['nilai_kehadiran'] / ($d['nilai_kehadiran'] ?: 1) : 0; // cost

    // Skor akhir
    $skor = 0;
    foreach ($bobot as $k => $b) {
        $skor += $norm[$k] * $b;
    }
    $hasil[] = [
        'id_nilai' => $d['id_nilai'],
        'nama_siswa' => $d['nama_siswa'],
        'nisn' => $d['nisn'],
        'jenis_disabilitas' => $d['jenis_disabilitas'],
        'nama_kelas' => $d['nama_kelas'],
        'nilai_akademik' => $d['nilai_akademik'],
        'nilai_sosial' => $d['nilai_sosial'],
        'konversi_lomba' => $d['konversi_lomba'],
        'nilai_kehadiran' => $d['nilai_kehadiran'],
        'skor' => $skor
    ];
}
// Urutkan hasil dari skor terbesar
usort($hasil, function($a, $b) { return $b['skor'] <=> $a['skor']; });

// --- Tambahan pagination ---
$perPage = 5;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$totalData = count($hasil);
$totalPages = ceil($totalData / $perPage);
$start = ($page - 1) * $perPage;
$hasil_page = array_slice($hasil, $start, $perPage);
// --- END Tambahan pagination ---
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Perangkingan SAW</title>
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
            width: 200px;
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
            position: sticky;
            top: 0;
            z-index: 100;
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
            margin-top: 20px;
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
        <li><a href="../siswa/siswa.php"><i class="fas fa-user-tie"></i> Data Siswa</a></li>
        <li><a href="../bobot/bobot.php"><i class="fas fa-user-tie"></i> Bobot</a></li>
        <li><a href="../kelola_nilai/kelola_nilai.php"><i class="fas fa-chalkboard"></i> Kelola Nilai</a></li>
        <li><a href="perangkingan.php"><i class="fas fa-trophy"></i> Perangkingan</a></li>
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
        <h2>Perangkingan SAW</h2>

        <!-- Form Pencarian Siswa -->
        <form method="GET" style="margin-bottom: 20px;">
          <div style="display: flex; gap: 15px; align-items: end; margin-bottom: 15px; flex-wrap: wrap;">
            <div style="width: 300px;">
              <label for="search" style="display: block; margin-bottom: 5px; font-weight: bold;">Cari Siswa:</label>
              <input type="text" name="search" id="search" value="<?php echo htmlspecialchars($search); ?>" 
                     placeholder="Nama, NISN, atau Jenis Disabilitas..." 
                     style="width: 90%; padding: 8px; border: 1px solid #ccc; border-radius: 4px;">
            </div>
            <div style="min-width: 220px;">
              <label style="display: block; margin-bottom: 5px; font-weight: bold;">Filter Jenis Disabilitas:</label>
              <select name="filter_jenis" style="width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px;">
                <option value="">Semua Jenis</option>
                <?php foreach ($jenisList as $j): ?>
                  <option value="<?php echo htmlspecialchars($j); ?>" <?php echo $filter_jenis===$j?'selected':''; ?>>
                    <?php echo htmlspecialchars($j); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <button type="submit" style="padding: 8px 16px; background: #6a11cb; color: #fff; border: none; border-radius: 4px; cursor: pointer;">
                <i class="fas fa-search"></i> Terapkan
              </button>
              <?php if (!empty($search) || !empty($filter_jenis)): ?>
                <a href="perangkingan.php" style="padding: 8px 16px; background: #888; color: #fff; border: none; border-radius: 4px; text-decoration: none; margin-left: 8px;">
                  <i class="fas fa-times"></i> Reset
                </a>
              <?php endif; ?>
            </div>
          </div>
        </form>

        <?php if (!empty($search) || !empty($filter_jenis)): ?>
          <div style="margin-bottom: 20px; padding: 10px; background: #e8f4fd; border-left: 4px solid #6a11cb; border-radius: 4px;">
            <strong>Filter:</strong>
            <?php if (!empty($search)): ?> Kata kunci "<?php echo htmlspecialchars($search); ?>".<?php endif; ?>
            <?php if (!empty($filter_jenis)): ?> Jenis "<?php echo htmlspecialchars($filter_jenis); ?>".<?php endif; ?>
          </div>
        <?php endif; ?>

        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>NISN</th>
                    <th>Nama Siswa</th>
                    <th>Jenis Disabilitas</th>
                    <th>Kelas</th>
                    <th>Akademik</th>
                    <th>Sosial</th>
                    <th>Lomba</th>
                    <th>Kehadiran</th>
                    <th>Skor SAW</th>
                    <th>Rangking</th>
                </tr>
            </thead>
            <tbody>
            <?php $no = $start + 1; foreach ($hasil_page as $h): ?>
                <tr>
                    <td><?php echo $no; ?></td>
                    <td><?php echo $h['nisn'] ? htmlspecialchars($h['nisn']) : '-'; ?></td>
                    <td><?php echo $h['nama_siswa'] ? htmlspecialchars($h['nama_siswa']) : '<span style="color:#e74c3c;font-style:italic;">siswa tidak ditemukan</span>'; ?></td>
                    <td><?php echo $h['jenis_disabilitas'] ? htmlspecialchars($h['jenis_disabilitas']) : '-'; ?></td>
                    <td><?php echo $h['nama_kelas'] ? htmlspecialchars($h['nama_kelas']) : '<span style="color:#e74c3c;font-style:italic;">kelas tidak ditemukan</span>'; ?></td>
                    <td><?php echo htmlspecialchars($h['nilai_akademik']); ?></td>
                    <td><?php echo htmlspecialchars($h['nilai_sosial']); ?></td>
                    <td><?php echo htmlspecialchars($h['konversi_lomba']); ?></td>
                    <td><?php echo htmlspecialchars($h['nilai_kehadiran']); ?></td>
                    <td><b><?php echo number_format($h['skor'], 4); ?></b></td>
                    <td><b><?php echo $no++; ?></b></td>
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
                    <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $filter_jenis ? '&filter_jenis=' . urlencode($filter_jenis) : ''; ?>" style="padding:6px 12px; border-radius:4px; border:1px solid #ccc; background:<?php echo $i == $page ? '#6a11cb' : '#fff'; ?>; color:<?php echo $i == $page ? '#fff' : '#2c3e50'; ?>; text-decoration:none; font-weight:<?php echo $i == $page ? 'bold' : 'normal'; ?>;">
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
      window.location.href = '../../logout.php';
    }
  });
  return false;
}
</script>
</body>
</html>
