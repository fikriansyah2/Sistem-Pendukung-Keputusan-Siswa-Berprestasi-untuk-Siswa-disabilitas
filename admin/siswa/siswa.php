<?php
session_start();

// Cek autentikasi admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../../index.php');
    exit;
}

require_once '../../config/config.php';

// Debug: Log session data
error_log("Session data: " . print_r($_SESSION, true));
error_log("POST data: " . print_r($_POST, true));
error_log("GET data: " . print_r($_GET, true));

// Ambil data kelas untuk dropdown
$kelasList = $pdo->query("SELECT id_kelas, nama_kelas FROM kelas ORDER BY nama_kelas")->fetchAll(PDO::FETCH_ASSOC);
// Ambil daftar jenis disabilitas untuk dropdown
$jenisList = $pdo->query("SELECT jenis_disabilitas FROM jenis_disabilitas ORDER BY jenis_disabilitas")->fetchAll(PDO::FETCH_COLUMN);

// Handle tambah data - SEDERHANAKAN
if (isset($_POST['tambah'])) {
    error_log("=== FORM SUBMISSION START ===");
    error_log("Form data received: " . print_r($_POST, true));
    
    // Ambil data form
    $nama_siswa = trim($_POST['nama_siswa']);
    $id_kelas = trim($_POST['id_kelas']);
    $tahun_ajaran = trim($_POST['tahun_ajaran']);
    $nisn = trim($_POST['nisn']);
    $jenis_kelamin = trim($_POST['jenis_kelamin']);
    $jenis_disabilitas = trim($_POST['jenis_disabilitas']);
    $alamat = trim($_POST['alamat']);
    $ayah = trim($_POST['ayah']);
    $ibu = trim($_POST['ibu']);
    
    error_log("Processed data: $nama_siswa, $id_kelas, $tahun_ajaran, $nisn, $jenis_kelamin, $jenis_disabilitas, $alamat, $ayah, $ibu");
    
    // Validasi sederhana
    if (empty($nama_siswa) || empty($id_kelas) || empty($tahun_ajaran) || empty($nisn) || empty($jenis_disabilitas)) {
        error_log("Validation failed: Empty required fields");
        $_SESSION['notif_error'] = 'Field wajib harus diisi!';
        header('Location: siswa.php');
        exit;
    }
    // Validasi FK jenis_disabilitas
    $cekJenis = $pdo->prepare("SELECT COUNT(*) FROM jenis_disabilitas WHERE jenis_disabilitas = ?");
    $cekJenis->execute([$jenis_disabilitas]);
    if ($cekJenis->fetchColumn() == 0) {
        error_log("Invalid jenis_disabilitas detected");
        $_SESSION['notif_error'] = 'Jenis disabilitas tidak valid!';
        header('Location: siswa.php');
        exit;
    }
    
    // Cek duplikasi NISN
    $cekNisn = $pdo->prepare("SELECT COUNT(*) FROM siswa WHERE nisn = ?");
    $cekNisn->execute([$nisn]);
    if ($cekNisn->fetchColumn() > 0) {
        error_log("NISN duplicate detected");
        $_SESSION['notif_error'] = 'NISN sudah terdaftar!';
        header('Location: siswa.php');
        exit;
    }
    
    // Insert data
    try {
        error_log("Attempting database insert...");
        $stmt = $pdo->prepare("INSERT INTO siswa (nama_siswa, id_kelas, tahun_ajaran, nisn, jenis_kelamin, jenis_disabilitas, alamat, ayah, ibu) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $result = $stmt->execute([$nama_siswa, $id_kelas, $tahun_ajaran, $nisn, $jenis_kelamin, $jenis_disabilitas, $alamat, $ayah, $ibu]);
        
        if ($result) {
            error_log("Database insert successful.");
            $_SESSION['notif'] = 'Data siswa berhasil ditambahkan!';
        } else {
            error_log("Database insert failed");
            $_SESSION['notif_error'] = 'Gagal menambahkan data siswa!';
        }
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        $_SESSION['notif_error'] = 'Database error: ' . $e->getMessage();
    }
    
    error_log("=== FORM SUBMISSION END ===");
    header('Location: siswa.php');
    exit;
}

// Handle hapus data
if (isset($_GET['hapus'])) {
    $nisnHapus = $_GET['hapus'];
    $stmt = $pdo->prepare("DELETE FROM siswa WHERE nisn = ?");
    $stmt->execute([$nisnHapus]);
    $_SESSION['notif'] = 'Data siswa berhasil dihapus!';
    header('Location: siswa.php');
    exit;
}

// Handle edit data
if (isset($_POST['edit'])) {
    $old_nisn = $_POST['old_nisn'];
    $nama_siswa = $_POST['nama_siswa'];
    $id_kelas = $_POST['id_kelas'];
    $tahun_ajaran = $_POST['tahun_ajaran'];
    $nisn = $_POST['nisn'];
    $jenis_kelamin = $_POST['jenis_kelamin'];
    $jenis_disabilitas = $_POST['jenis_disabilitas'];
    $alamat = $_POST['alamat'];
    $ayah = $_POST['ayah'];
    $ibu = $_POST['ibu'];
    // Cek duplikasi NISN (kecuali milik sendiri)
    $cekNisn = $pdo->prepare("SELECT COUNT(*) FROM siswa WHERE nisn = ? AND nisn != ?");
    $cekNisn->execute([$nisn, $old_nisn]);
    if ($cekNisn->fetchColumn() > 0) {
        $_SESSION['notif_error'] = 'NISN sudah terdaftar, silakan gunakan NISN lain!';
        header('Location: siswa.php');
        exit;
    }
    // Validasi FK jenis_disabilitas
    $cekJenis = $pdo->prepare("SELECT COUNT(*) FROM jenis_disabilitas WHERE jenis_disabilitas = ?");
    $cekJenis->execute([$jenis_disabilitas]);
    if ($cekJenis->fetchColumn() == 0) {
        $_SESSION['notif_error'] = 'Jenis disabilitas tidak valid!';
        header('Location: siswa.php');
        exit;
    }
    $stmt = $pdo->prepare("UPDATE siswa SET nama_siswa=?, id_kelas=?, tahun_ajaran=?, nisn=?, jenis_kelamin=?, jenis_disabilitas=?, alamat=?, ayah=?, ibu=? WHERE nisn=?");
    $stmt->execute([$nama_siswa, $id_kelas, $tahun_ajaran, $nisn, $jenis_kelamin, $jenis_disabilitas, $alamat, $ayah, $ibu, $old_nisn]);
    $_SESSION['notif'] = 'Data siswa berhasil diupdate!';
    header('Location: siswa.php');
    exit;
}

// Handle pencarian dan filter
$search = isset($_GET['search']) ? $_GET['search'] : '';
$filter_kelas = isset($_GET['filter_kelas']) ? $_GET['filter_kelas'] : '';
$filter_tahun = isset($_GET['filter_tahun']) ? $_GET['filter_tahun'] : '';

$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(s.nama_siswa LIKE ? OR s.nisn LIKE ? OR s.jenis_disabilitas LIKE ? )";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if (!empty($filter_kelas)) {
    $where_conditions[] = "s.id_kelas = ?";
    $params[] = $filter_kelas;
}
if (!empty($filter_tahun)) {
    $where_conditions[] = "s.tahun_ajaran = ?";
    $params[] = $filter_tahun;
}
$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = "WHERE " . implode(" AND ", $where_conditions);
}

// PAGINATION
$perPage = 5; // 5 data per halaman
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $perPage;

// Hitung total data untuk pagination
$countQuery = "SELECT COUNT(*) FROM siswa s $where_clause";
$countStmt = $pdo->prepare($countQuery);
$countStmt->execute($params);
$totalData = $countStmt->fetchColumn();
$totalPages = ceil($totalData / $perPage);

// Ambil data siswa dengan filter + pagination (semua positional)
$query = "SELECT s.*, k.nama_kelas FROM siswa s LEFT JOIN kelas k ON s.id_kelas = k.id_kelas $where_clause ORDER BY s.nisn ASC LIMIT ?, ?";
$stmt = $pdo->prepare($query);
// Bind params filter
$paramIdx = 1;
if (!empty($params)) {
    foreach ($params as $param) {
        $stmt->bindValue($paramIdx++, $param);
    }
}
// Bind params pagination (setelah filter)
$stmt->bindValue($paramIdx++, $start, PDO::PARAM_INT);
$stmt->bindValue($paramIdx++, $perPage, PDO::PARAM_INT);
$stmt->execute();
$siswa = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil data tahun ajaran unik untuk filter
$tahunList = $pdo->query("SELECT DISTINCT tahun_ajaran FROM siswa ORDER BY tahun_ajaran")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Siswa</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <link rel="icon" type="image/png" href="../../asset/img/icon.jpg" style="border-radius:50%">
    <style>
        body { font-family: Arial, sans-serif; background: #f5f5f5; margin:0; padding:0; }
        .container { display: flex; min-height: 100vh; }
        .sidebar {
            width: 250px;
            background: #2c3e50;
            color: white;
            padding: 20px;
            position: sticky;
            top: 0;
            height: 100vh;
            box-sizing: border-box;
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
        input, select, textarea { width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px; }
        textarea { resize: vertical; min-height: 40px; }
        .form-title { font-size: 18px; margin-bottom: 12px; font-weight: bold; }
    </style>
</head>
<body>
<div class="container">
    <!-- Sidebar -->
    <div class="sidebar">
      <img src="../../asset/img/image.png" alt="Logo SLB C Terate" />
      <h2>SPK C Terate</h2>
      <ul>
        <li><a href="../dashboard_admin.php"><i class="fas fa-home"></i> Dashboard</a></li>
        <li><a href="../guru/guru.php"><i class="fas fa-user-tie"></i> Data Guru</a></li>
        <li><a href="siswa.php"><i class="fas fa-users"></i> Data Siswa</a></li>
        <li><a href="../kelas/kelas.php"><i class="fas fa-chalkboard"></i> Data Kelas</a></li>
        <li><a href="../jenis_disabilitas/jenis_disabilitas.php"><i class="fas fa-wheelchair"></i> Jenis Disabilitas</a></li>
        <li><a href="../../logout.php" style="color: #e74c3c;" onclick="return confirmLogout()"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
      </ul>
    </div>
    <!-- Main Area -->
    <div class="main-area">
      <div class="navbar">
        <div class="nama">
          <?php echo isset($_SESSION['nama_guru']) ? $_SESSION['nama_guru'] : 'Admin'; ?>
        </div>
        <div>
          <a href="../../logout.php" style="color: #e74c3c; text-decoration: none; font-size: 15px;" onclick="return confirmLogout()">
            <i class="fas fa-sign-out-alt"></i> Logout
          </a>
        </div>
      </div>
      <div class="content">
        <h2>Data Siswa
            <button class="btn btn-tambah" onclick="openModalTambah()">+ Tambah Siswa</button>
        </h2>
        
        <!-- Form Pencarian dan Filter -->
        <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
          <form method="GET" style="display: flex; gap: 15px; align-items: end; flex-wrap: wrap;">
            <div style="width: 300px;">
              <label style="display: block; margin-bottom: 5px; font-weight: bold;">Cari Siswa:</label>
              <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Nama, NISN, atau Jenis Disabilitas..." style="width: 90%; padding: 8px; border: 1px solid #ccc; border-radius: 4px; gap: 10px;">
            </div>
            <div style="min-width: 150px;">
              <label style="display: block; margin-bottom: 5px; font-weight: bold;">Filter Kelas:</label>
              <select name="filter_kelas" style="width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px;">
                <option value="">Semua Kelas</option>
                <?php foreach ($kelasList as $k): ?>
                  <option value="<?php echo $k['id_kelas']; ?>" <?php echo $filter_kelas == $k['id_kelas'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($k['nama_kelas']); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div style="min-width: 150px;">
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
                    <th>NISN / NIS</th>
                    <th>Jenis Kelamin</th>
                    <th>Jenis Disabilitas</th>
                    <th>Alamat</th>
                    <th>Ayah</th>
                    <th>Ibu</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php $no = $start + 1; foreach ($siswa as $s): ?>
                <tr>
                    <td><?php echo $no++; ?></td>
                    <td><?php echo htmlspecialchars($s['nama_siswa']); ?></td>
                    <td><?php echo $s['nama_kelas'] ? htmlspecialchars($s['nama_kelas']) : '<span style="color:#e74c3c;font-style:italic;">kelas tidak ditemukan</span>'; ?></td>
                    <td><?php echo htmlspecialchars($s['tahun_ajaran']); ?></td>
                    <td><?php echo htmlspecialchars($s['nisn']); ?></td>
                    <td><?php echo htmlspecialchars($s['jenis_kelamin']); ?></td>
                    <td><?php echo htmlspecialchars($s['jenis_disabilitas']); ?></td>
                    <td><?php echo htmlspecialchars($s['alamat']); ?></td>
                    <td><?php echo htmlspecialchars($s['ayah']); ?></td>
                    <td><?php echo htmlspecialchars($s['ibu']); ?></td>
                    <td>
                      <div style="display:flex; gap:6px;">
                        <button class="btn btn-edit" onclick='openModalEdit(<?php echo json_encode($s); ?>)'>Edit</button>
                        <a href="siswa.php?hapus=<?php echo $s['nisn']; ?>" class="btn btn-hapus btn-hapus-swal" data-id="<?php echo $s['nisn']; ?>">Hapus</a>
                      </div>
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
    <div class="form-title" id="modalTitle">Tambah Siswa</div>
    <form method="post" id="formSiswa" action="siswa.php">
      <input type="hidden" name="old_nisn" id="old_nisn">
      <div class="form-group">
        <label>Nama Siswa</label>
        <input type="text" name="nama_siswa" id="nama_siswa" required>
      </div>
      <div class="form-group">
        <label>Kelas</label>
        <select name="id_kelas" id="id_kelas" required>
          <option value="">-- Pilih Kelas --</option>
          <?php foreach ($kelasList as $k): ?>
            <option value="<?php echo $k['id_kelas']; ?>"><?php echo htmlspecialchars($k['nama_kelas']); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Tahun Ajaran</label>
        <input type="text" name="tahun_ajaran" id="tahun_ajaran" required>
      </div>
      <div class="form-group">
        <label>NISN / NIS</label>
        <input type="text" name="nisn" id="nisn" required>
      </div>
      <div class="form-group">
        <label>Jenis Kelamin</label>
        <select name="jenis_kelamin" id="jenis_kelamin" required>
          <option value="">-- Pilih --</option>
          <option value="Laki-laki">Laki-laki</option>
          <option value="Perempuan">Perempuan</option>
        </select>
      </div>
      <div class="form-group">
        <label>Jenis Disabilitas</label>
        <select name="jenis_disabilitas" id="jenis_disabilitas" required>
          <option value="">-- Pilih Jenis Disabilitas --</option>
          <?php foreach ($jenisList as $j): ?>
            <option value="<?php echo htmlspecialchars($j); ?>"><?php echo htmlspecialchars($j); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Alamat</label>
        <textarea name="alamat" id="alamat" required></textarea>
      </div>
      <div class="form-group">
        <label>Ayah</label>
        <input type="text" name="ayah" id="ayah" required>
      </div>
      <div class="form-group">
        <label>Ibu</label>
        <input type="text" name="ibu" id="ibu" required>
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
const formSiswa = document.getElementById('formSiswa');
const submitBtn = document.getElementById('submitBtn');

function closeModal() {
  modalBg.style.display = 'none';
  document.body.style.overflow = 'auto';
}
window.onclick = function(event) { if (event.target == modalBg) { closeModal(); } }

function openModalTambah() {
  modalBg.style.display = 'flex';
  modalTitle.textContent = 'Tambah Siswa';
  submitBtn.name = 'tambah';
  submitBtn.textContent = 'Tambah';
  formSiswa.reset();
  document.getElementById('old_nisn').value = '';
  document.body.style.overflow = 'hidden';
}
function openModalEdit(data) {
  modalBg.style.display = 'flex';
  modalTitle.textContent = 'Edit Siswa';
  submitBtn.name = 'edit';
  submitBtn.textContent = 'Update';
  document.getElementById('old_nisn').value = data.nisn;
  document.getElementById('nama_siswa').value = data.nama_siswa;
  document.getElementById('id_kelas').value = data.id_kelas;
  document.getElementById('tahun_ajaran').value = data.tahun_ajaran;
  document.getElementById('nisn').value = data.nisn;
  document.getElementById('jenis_kelamin').value = data.jenis_kelamin;
  document.getElementById('jenis_disabilitas').value = data.jenis_disabilitas;
  document.getElementById('alamat').value = data.alamat;
  document.getElementById('ayah').value = data.ayah;
  document.getElementById('ibu').value = data.ibu;
  document.body.style.overflow = 'hidden';
}

// Notifikasi
<?php if (isset($_SESSION['notif'])): ?>
  Swal.fire({ icon: 'success', title: 'Berhasil', text: "<?php echo addslashes($_SESSION['notif']); ?>", confirmButtonColor: '#27ae60' });
  <?php unset($_SESSION['notif']); ?>
<?php endif; ?>
<?php if (isset($_SESSION['notif_error'])): ?>
  Swal.fire({ icon: 'error', title: 'Gagal', text: "<?php echo addslashes($_SESSION['notif_error']); ?>", confirmButtonColor: '#e74c3c' });
  <?php unset($_SESSION['notif_error']); ?>
<?php endif; ?>

// Konfirmasi hapus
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

// Auto-resize textarea
const alamatEl = document.getElementById('alamat');
if (alamatEl) {
  alamatEl.addEventListener('input', function() { this.style.height = 'auto'; this.style.height = Math.min(this.scrollHeight, 120) + 'px'; });
}
</script>
</body>
</html>
