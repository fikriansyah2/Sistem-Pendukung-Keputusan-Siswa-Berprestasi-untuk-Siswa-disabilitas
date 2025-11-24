<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'guru') {
    header('Location: ../index.php');
    exit;
}
require_once '../../config/config.php';

// Ambil nip guru yang sedang login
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

// Bobot kriteria
$bobot = [
    'nilai_akademik' => 0.25,
    'nilai_sosial' => 0.30,
    'konversi_lomba' => 0.15,
    'nilai_kehadiran' => 0.30
];

// Ambil data siswa untuk dropdown (hanya siswa di kelas yang diajar guru)
$placeholders_siswa = '';
$bindParams_siswa = [];
for ($i = 0; $i < count($id_kelas_guru); $i++) {
    $placeholders_siswa .= ($i > 0 ? ',' : '') . ':siswa_kelas' . $i;
    $bindParams_siswa[':siswa_kelas' . $i] = $id_kelas_guru[$i];
}
$siswaListStmt = $pdo->prepare("SELECT nisn, nama_siswa, id_kelas FROM siswa WHERE id_kelas IN ($placeholders_siswa) ORDER BY nama_siswa");
foreach ($bindParams_siswa as $key => $value) {
    $siswaListStmt->bindValue($key, $value, PDO::PARAM_INT);
}
$siswaListStmt->execute();
$siswaList = $siswaListStmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil nisn yang sudah ada di kelola_nilai (hanya dari kelas guru)
$placeholders_used = '';
$bindParams_used = [];
for ($i = 0; $i < count($id_kelas_guru); $i++) {
    $placeholders_used .= ($i > 0 ? ',' : '') . ':used_kelas' . $i;
    $bindParams_used[':used_kelas' . $i] = $id_kelas_guru[$i];
}
$usedSiswaStmt = $pdo->prepare("SELECT kn.nisn FROM kelola_nilai kn 
    INNER JOIN siswa s ON kn.nisn = s.nisn 
    WHERE s.id_kelas IN ($placeholders_used)");
foreach ($bindParams_used as $key => $value) {
    $usedSiswaStmt->bindValue($key, $value, PDO::PARAM_INT);
}
$usedSiswaStmt->execute();
$usedSiswa = $usedSiswaStmt->fetchAll(PDO::FETCH_COLUMN);

// --- Tambahan pagination ---
$perPage = 5;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $perPage;
// Hitung total data (hanya dari kelas guru)
$placeholders_count = '';
$bindParams_count = [];
for ($i = 0; $i < count($id_kelas_guru); $i++) {
    $placeholders_count .= ($i > 0 ? ',' : '') . ':count_kelas' . $i;
    $bindParams_count[':count_kelas' . $i] = $id_kelas_guru[$i];
}
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM kelola_nilai kn 
    INNER JOIN siswa s ON kn.nisn = s.nisn 
    WHERE s.id_kelas IN ($placeholders_count)");
foreach ($bindParams_count as $key => $value) {
    $countStmt->bindValue($key, $value, PDO::PARAM_INT);
}
$countStmt->execute();
$totalData = $countStmt->fetchColumn();
$totalPages = ceil($totalData / $perPage);
// --- END Tambahan pagination ---

// Handle tambah data
if (isset($_POST['tambah'])) {
    $nisn = $_POST['nisn'];
    
    // Validasi: pastikan siswa yang dipilih adalah dari kelas yang diajar guru
    $placeholders_validasi = '';
    $bindParams_validasi = [];
    for ($i = 0; $i < count($id_kelas_guru); $i++) {
        $placeholders_validasi .= ($i > 0 ? ',' : '') . ':validasi_kelas' . $i;
        $bindParams_validasi[':validasi_kelas' . $i] = $id_kelas_guru[$i];
    }
    $validasiSiswaStmt = $pdo->prepare("SELECT COUNT(*) FROM siswa WHERE nisn = :nisn AND id_kelas IN ($placeholders_validasi)");
    $validasiSiswaStmt->bindValue(':nisn', $nisn, PDO::PARAM_STR);
    foreach ($bindParams_validasi as $key => $value) {
        $validasiSiswaStmt->bindValue($key, $value, PDO::PARAM_INT);
    }
    $validasiSiswaStmt->execute();
    if ($validasiSiswaStmt->fetchColumn() == 0) {
        $_SESSION['notif_error'] = 'Siswa yang dipilih tidak valid!';
        header('Location: kelola_nilai.php');
        exit;
    }
    
    // Konversi nilai akademik
    $nilai_akademik_input = (int)$_POST['nilai_akademik'];
    if ($nilai_akademik_input <= 59) {
        $nilai_akademik = 1;
    } elseif ($nilai_akademik_input <= 69) {
        $nilai_akademik = 2;
    } elseif ($nilai_akademik_input <= 79) {
        $nilai_akademik = 3;
    } elseif ($nilai_akademik_input <= 89) {
        $nilai_akademik = 4;
    } else {
        $nilai_akademik = 5;
    }
    // Konversi sosial
    $sosial_map = [
        'sangat kurang' => 1,
        'kurang' => 2,
        'cukup' => 3,
        'baik' => 4,
        'sangat baik' => 5
    ];
    $nilai_sosial = $sosial_map[$_POST['nilai_sosial']];
    // Konversi lomba
    $lomba_map = [
        'tidak mengikuti lomba' => 1,
        'ikut partisipasi' => 2,
        'juara harapan' => 3,
        'juara lomba se-kabupaten' => 4,
        'juara lomba se-nasional' => 5
    ];
    $konversi_lomba = $lomba_map[$_POST['konversi_lomba']];
    // Konversi kehadiran
    $kehadiran_map = [
        'selalu hadir' => 1,
        'tidak hadir 3 kali' => 2,
        'tidak hadir 7 kali' => 3,
        'tidak hadir 14 kali' => 4,
        'tidak hadir sebulan' => 5
    ];
    $nilai_kehadiran = $kehadiran_map[$_POST['nilai_kehadiran']];
    $stmt = $pdo->prepare("INSERT INTO kelola_nilai (nisn, nilai_akademik, nilai_akademik_asli, nilai_sosial, konversi_lomba, nilai_kehadiran, hasil) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$nisn, $nilai_akademik, $nilai_akademik_input, $nilai_sosial, $konversi_lomba, $nilai_kehadiran, 0]);
    $_SESSION['notif'] = 'Data nilai berhasil ditambahkan!';
    header('Location: kelola_nilai.php');
    exit;
}

// Handle hapus data
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    
    // Validasi: pastikan data yang dihapus adalah dari kelas yang diajar guru
    $placeholders_hapus = '';
    $bindParams_hapus = [];
    for ($i = 0; $i < count($id_kelas_guru); $i++) {
        $placeholders_hapus .= ($i > 0 ? ',' : '') . ':hapus_kelas' . $i;
        $bindParams_hapus[':hapus_kelas' . $i] = $id_kelas_guru[$i];
    }
    $validasiHapusStmt = $pdo->prepare("SELECT COUNT(*) FROM kelola_nilai kn 
        INNER JOIN siswa s ON kn.nisn = s.nisn 
        WHERE kn.id_nilai = :id_nilai AND s.id_kelas IN ($placeholders_hapus)");
    $validasiHapusStmt->bindValue(':id_nilai', $id, PDO::PARAM_INT);
    foreach ($bindParams_hapus as $key => $value) {
        $validasiHapusStmt->bindValue($key, $value, PDO::PARAM_INT);
    }
    $validasiHapusStmt->execute();
    if ($validasiHapusStmt->fetchColumn() == 0) {
        $_SESSION['notif_error'] = 'Data yang dipilih tidak valid!';
        header('Location: kelola_nilai.php');
        exit;
    }
    
    $stmt = $pdo->prepare("DELETE FROM kelola_nilai WHERE id_nilai = ?");
    $stmt->execute([$id]);
    $_SESSION['notif'] = 'Data nilai berhasil dihapus!';
    header('Location: kelola_nilai.php');
    exit;
}

// Handle edit data
if (isset($_POST['edit'])) {
    $id = $_POST['id_nilai'];
    $nisn = $_POST['nisn_hidden'];
    
    // Validasi: pastikan data yang diedit adalah dari kelas yang diajar guru
    $placeholders_edit = '';
    $bindParams_edit = [];
    for ($i = 0; $i < count($id_kelas_guru); $i++) {
        $placeholders_edit .= ($i > 0 ? ',' : '') . ':edit_kelas' . $i;
        $bindParams_edit[':edit_kelas' . $i] = $id_kelas_guru[$i];
    }
    $validasiEditStmt = $pdo->prepare("SELECT COUNT(*) FROM kelola_nilai kn 
        INNER JOIN siswa s ON kn.nisn = s.nisn 
        WHERE kn.id_nilai = :id_nilai AND s.id_kelas IN ($placeholders_edit)");
    $validasiEditStmt->bindValue(':id_nilai', $id, PDO::PARAM_INT);
    foreach ($bindParams_edit as $key => $value) {
        $validasiEditStmt->bindValue($key, $value, PDO::PARAM_INT);
    }
    $validasiEditStmt->execute();
    if ($validasiEditStmt->fetchColumn() == 0) {
        $_SESSION['notif_error'] = 'Data yang dipilih tidak valid!';
        header('Location: kelola_nilai.php');
        exit;
    }
    
    // Konversi nilai akademik
    $nilai_akademik_input = (int)$_POST['nilai_akademik'];
    if ($nilai_akademik_input <= 59) {
        $nilai_akademik = 1;
    } elseif ($nilai_akademik_input <= 69) {
        $nilai_akademik = 2;
    } elseif ($nilai_akademik_input <= 79) {
        $nilai_akademik = 3;
    } elseif ($nilai_akademik_input <= 89) {
        $nilai_akademik = 4;
    } else {
        $nilai_akademik = 5;
    }
    // Konversi sosial
    $sosial_map = [
        'sangat kurang' => 1,
        'kurang' => 2,
        'cukup' => 3,
        'baik' => 4,
        'sangat baik' => 5
    ];
    $nilai_sosial = $sosial_map[$_POST['nilai_sosial']];
    // Konversi lomba
    $lomba_map = [
        'tidak mengikuti lomba' => 1,
        'ikut partisipasi' => 2,
        'juara harapan' => 3,
        'juara lomba se-kabupaten' => 4,
        'juara lomba se-nasional' => 5
    ];
    $konversi_lomba = $lomba_map[$_POST['konversi_lomba']];
    // Konversi kehadiran
    $kehadiran_map = [
        'selalu hadir' => 1,
        'tidak hadir 3 kali' => 2,
        'tidak hadir 7 kali' => 3,
        'tidak hadir 14 kali' => 4,
        'tidak hadir sebulan' => 5
    ];
    $nilai_kehadiran = $kehadiran_map[$_POST['nilai_kehadiran']];
    $stmt = $pdo->prepare("UPDATE kelola_nilai SET nisn=?, nilai_akademik=?, nilai_akademik_asli=?, nilai_sosial=?, konversi_lomba=?, nilai_kehadiran=? WHERE id_nilai=?");
    $stmt->execute([$nisn, $nilai_akademik, $nilai_akademik_input, $nilai_sosial, $konversi_lomba, $nilai_kehadiran, $id]);
    $_SESSION['notif'] = 'Data nilai berhasil diupdate!';
    header('Location: kelola_nilai.php');
    exit;
}

// Ambil data kelola_nilai + nama siswa + kelas (hanya dari kelas yang diajar guru)
$placeholders = '';
$bindParams = [];
for ($i = 0; $i < count($id_kelas_guru); $i++) {
    $placeholders .= ($i > 0 ? ',' : '') . ':kelas' . $i;
    $bindParams[':kelas' . $i] = $id_kelas_guru[$i];
}

$stmt = $pdo->prepare("SELECT n.*, s.nama_siswa, k.nama_kelas, s.nisn FROM kelola_nilai n 
    LEFT JOIN siswa s ON n.nisn = s.nisn 
    LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
    WHERE s.id_kelas IN ($placeholders) 
    ORDER BY n.id_nilai ASC LIMIT :start, :perPage");

// Bind semua parameters
foreach ($bindParams as $key => $value) {
    $stmt->bindValue($key, $value, PDO::PARAM_INT);
}
$stmt->bindValue(':start', $start, PDO::PARAM_INT);
$stmt->bindValue(':perPage', $perPage, PDO::PARAM_INT);
$stmt->execute();
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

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

// Hitung skor SAW
$hasil = [];
foreach ($data as $d) {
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
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Perhitungan SAW - Kelola Nilai</title>
    <link rel="icon" type="image/jpeg" href="../../asset/img/icon.jpg">
    <link rel="stylesheet" href="../../asset/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <style>
        body { font-family: Arial, sans-serif; background: #f5f5f5; margin:0; padding:0; }
        .container { display: flex; height: 100vh; }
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
        .content {
            padding: 40px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 16px rgba(44,62,80,0.10);
            margin: 32px;
        }
        h2 { margin-bottom: 24px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 32px; }
        th, td { border: 1px solid #ddd; padding: 10px 8px; text-align: left; }
        th { background: #6a11cb; color: #fff; }
        tr:nth-child(even) { background: #f8f8f8; }
        .btn { padding: 6px 14px; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; }
        .btn-edit { background: #2980b9; color: #fff; }
        .btn-hapus { background: #e74c3c; color: #fff; }
        .btn-tambah { background: #27ae60; color: #fff; margin-bottom: 18px; float:right; }
        .modal-bg { display:none; position:fixed; top:0; left:0; width:100vw; height:100vh; background:rgba(44,62,80,0.25); z-index:1000; justify-content:center; align-items:center; }
        .modal { background:#fff; border-radius:8px; box-shadow:0 2px 16px rgba(44,62,80,0.18); padding:28px 32px 20px 32px; min-width:340px; max-width:95vw; position:relative; }
        .modal .close { position:absolute; top:10px; right:18px; font-size:22px; color:#888; cursor:pointer; }
        .form-group { margin-bottom: 14px; }
        label { display: block; margin-bottom: 5px; }
        input, select { width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px; }
        .form-title { font-size: 18px; margin-bottom: 12px; font-weight: bold; }
        .notif { display:none; position:fixed; top:30px; right:30px; background:#27ae60; color:#fff; padding:14px 28px; border-radius:6px; font-size:16px; z-index:2000; box-shadow:0 2px 8px rgba(44,62,80,0.12); }
        .notif.show { display:block; animation: fadein 0.5s, fadeout 0.5s 4.5s; }
        @keyframes fadein { from { opacity:0; right:0; } to { opacity:1; right:30px; } }
        @keyframes fadeout { from { opacity:1; right:30px; } to { opacity:0; right:0; } }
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
        <li><a href="kelola_nilai.php"><i class="fas fa-chalkboard"></i> Kelola Nilai</a></li>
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
        <h2>Kelola Nilai
            <button class="btn btn-tambah" onclick="openModalTambah()">+ Tambah Nilai</button>
        </h2>
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Siswa</th>
                    <th>Kelas</th>
                    <th>Akademik</th>
                    <th>Sosial</th>
                    <th>Lomba</th>
                    <th>Kehadiran</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php $no = $start + 1; foreach ($data as $d): ?>
                <tr>
                    <td><?php echo $no++; ?></td>
                    <td><?php echo $d['nama_siswa'] ? htmlspecialchars($d['nama_siswa']) : '<span style="color:#e74c3c;font-style:italic;">siswa tidak ditemukan</span>'; ?></td>
                    <td><?php echo $d['nama_kelas'] ? htmlspecialchars($d['nama_kelas']) : '<span style="color:#e74c3c;font-style:italic;">kelas tidak ditemukan</span>'; ?></td>
                    <td><?php echo htmlspecialchars($d['nilai_akademik']); ?></td>
                    <td><?php echo htmlspecialchars($d['nilai_sosial']); ?></td>
                    <td><?php echo htmlspecialchars($d['konversi_lomba']); ?></td>
                    <td><?php echo htmlspecialchars($d['nilai_kehadiran']); ?></td>
                    <td>
                        <button class="btn btn-edit" onclick='openModalEdit(<?php echo json_encode($d); ?>)'>Edit</button>
                        <a href="kelola_nilai.php?hapus=<?php echo $d['id_nilai']; ?>" class="btn btn-hapus btn-hapus-swal" data-id="<?php echo $d['id_nilai']; ?>">Hapus</a>
                    </td>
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
<!-- Modal Tambah/Edit -->
<div class="modal-bg" id="modalBg">
  <div class="modal">
    <span class="close" onclick="closeModal()">&times;</span>
    <div class="form-title" id="modalTitle">Tambah Nilai</div>
    <form method="post" id="formNilai">
      <input type="hidden" name="id_nilai" id="id_nilai">
      <input type="hidden" name="nisn_hidden" id="nisn_hidden">
      <div class="form-group">
        <label>Nama Siswa</label>
        <select name="nisn" id="nisn" required>
          <option value="">-- Pilih Siswa --</option>
          <?php foreach ($siswaList as $s): ?>
            <option value="<?php echo $s['nisn']; ?>" data-id_kelas="<?php echo $s['id_kelas']; ?>"
              <?php if (in_array($s['nisn'], $usedSiswa)) echo 'data-used="1"'; ?>>
              <?php 
                // Cari nama kelas untuk siswa ini
                $namaKelas = '';
                foreach ($kelasGuru as $k) {
                  if ($k['id_kelas'] == $s['id_kelas']) {
                    $namaKelas = $k['nama_kelas'];
                    break;
                  }
                }
                echo htmlspecialchars($s['nama_siswa']) . ' (' . htmlspecialchars($namaKelas) . ')';
              ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Nilai Akademik</label>
        <input type="number" name="nilai_akademik" id="nilai_akademik" required min="0" max="100">
      </div>
      <div class="form-group">
        <label>Nilai Sosial</label>
        <select name="nilai_sosial" id="nilai_sosial" required>
          <option value="">-- Pilih --</option>
          <option value="sangat kurang">Sangat Kurang</option>
          <option value="kurang">Kurang</option>
          <option value="cukup">Cukup</option>
          <option value="baik">Baik</option>
          <option value="sangat baik">Sangat Baik</option>
        </select>
      </div>
      <div class="form-group">
        <label>Konversi Lomba</label>
        <select name="konversi_lomba" id="konversi_lomba" required>
          <option value="">-- Pilih --</option>
          <option value="tidak mengikuti lomba">Tidak Mengikuti Lomba</option>
          <option value="ikut partisipasi">Ikut Partisipasi</option>
          <option value="juara harapan">Juara Harapan</option>
          <option value="juara lomba se-kabupaten">Juara Lomba Se-Kabupaten</option>
          <option value="juara lomba se-nasional">Juara Lomba Se-Nasional</option>
        </select>
      </div>
      <div class="form-group">
        <label>Nilai Kehadiran</label>
        <select name="nilai_kehadiran" id="nilai_kehadiran" required>
          <option value="">-- Pilih --</option>
          <option value="selalu hadir">Selalu Hadir</option>
          <option value="tidak hadir 3 kali">Tidak Hadir 3 Kali</option>
          <option value="tidak hadir 7 kali">Tidak Hadir 7 Kali</option>
          <option value="tidak hadir 14 kali">Tidak Hadir 14 Kali</option>
          <option value="tidak hadir sebulan">Tidak Hadir Sebulan</option>
        </select>
      </div>
      <button type="submit" class="btn" id="submitBtn" name="tambah">Tambah</button>
      <button type="button" class="btn" style="background:#888; color:#fff; margin-left:8px;" onclick="closeModal()">Batal</button>
    </form>
  </div>
</div>
<div class="notif" id="notif"></div>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
// Modal logic
const modalBg = document.getElementById('modalBg');
const modalTitle = document.getElementById('modalTitle');
const formNilai = document.getElementById('formNilai');
const submitBtn = document.getElementById('submitBtn');
function openModalTambah() {
  modalBg.style.display = 'flex';
  modalTitle.textContent = 'Tambah Nilai';
  submitBtn.name = 'tambah';
  submitBtn.textContent = 'Tambah';
  formNilai.reset();
  document.getElementById('id_nilai').value = '';
  document.getElementById('nisn').disabled = false;
  document.getElementById('nisn_hidden').value = '';
  
  // Sembunyikan siswa yang sudah pernah ditambahkan
  var siswaSelect = document.getElementById('nisn');
  var options = siswaSelect.options;
  for (var i = 0; i < options.length; i++) {
    var opt = options[i];
    if (opt.getAttribute('data-used') === '1') {
      opt.style.display = 'none';
    } else {
      opt.style.display = '';
    }
  }
}
function openModalEdit(data) {
  modalBg.style.display = 'flex';
  modalTitle.textContent = 'Edit Nilai';
  submitBtn.name = 'edit';
  submitBtn.textContent = 'Update';
  document.getElementById('id_nilai').value = data.id_nilai;
  document.getElementById('nisn').value = data.nisn;
  document.getElementById('nisn').disabled = true;
  document.getElementById('nisn_hidden').value = data.nisn;
  document.getElementById('nilai_akademik').value = data.nilai_akademik_asli;
  // Mapping angka ke label untuk sosial
  const sosialMap = {
    1: 'sangat kurang',
    2: 'kurang',
    3: 'cukup',
    4: 'baik',
    5: 'sangat baik'
  };
  document.getElementById('nilai_sosial').value = sosialMap[data.nilai_sosial];
  // Mapping angka ke label untuk lomba
  const lombaMap = {
    1: 'tidak mengikuti lomba',
    2: 'ikut partisipasi',
    3: 'juara harapan',
    4: 'juara lomba se-kabupaten',
    5: 'juara lomba se-nasional'
  };
  document.getElementById('konversi_lomba').value = lombaMap[data.konversi_lomba];
  // Mapping angka ke label untuk kehadiran
  const hadirMap = {
    1: 'selalu hadir',
    2: 'tidak hadir 3 kali',
    3: 'tidak hadir 7 kali',
    4: 'tidak hadir 14 kali',
    5: 'tidak hadir sebulan'
  };
  document.getElementById('nilai_kehadiran').value = hadirMap[data.nilai_kehadiran];
  
  // Tampilkan semua siswa untuk mode edit
  var siswaSelect = document.getElementById('nisn');
  var options = siswaSelect.options;
  for (var i = 0; i < options.length; i++) {
    options[i].style.display = '';
  }
}
function closeModal() {
  modalBg.style.display = 'none';
}
window.onclick = function(event) {
  if (event.target == modalBg) {
    closeModal();
  }
}
// Notifikasi sukses
<?php if (isset($_SESSION['notif'])): ?>
  showNotif("<?php echo addslashes($_SESSION['notif']); ?>");
  <?php unset($_SESSION['notif']); ?>
<?php endif; ?>
// Notifikasi error
<?php if (isset($_SESSION['notif_error'])): ?>
  showNotifError("<?php echo addslashes($_SESSION['notif_error']); ?>");
  <?php unset($_SESSION['notif_error']); ?>
<?php endif; ?>
function showNotif(msg) {
  const notif = document.getElementById('notif');
  notif.textContent = msg;
  notif.classList.add('show');
  setTimeout(() => {
    notif.classList.remove('show');
  }, 5000);
}
function showNotifError(msg) {
  Swal.fire({
    icon: 'error',
    title: 'Gagal',
    text: msg,
    confirmButtonColor: '#e74c3c'
  });
}
// Ganti konfirmasi hapus dengan SweetAlert
const hapusButtons = document.querySelectorAll('.btn-hapus-swal');
hapusButtons.forEach(btn => {
  btn.addEventListener('click', function(e) {
    e.preventDefault();
    const href = this.getAttribute('href');
    Swal.fire({
      title: 'Konfirmasi Hapus',
      text: 'Yakin ingin menghapus data ini?',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#e74c3c',
      cancelButtonColor: '#888',
      confirmButtonText: 'Hapus',
      cancelButtonText: 'Batal'
    }).then((result) => {
      if (result.isConfirmed) {
        window.location.href = href;
      }
    });
  });
});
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
