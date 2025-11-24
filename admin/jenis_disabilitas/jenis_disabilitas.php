<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../../index.php');
    exit;
}
require_once '../../config/config.php';

// Tambah data
if (isset($_POST['tambah'])) {
    $nama = trim($_POST['jenis_disabilitas']);
    if ($nama === '') {
        $_SESSION['notif_error'] = 'Nama jenis disabilitas wajib diisi!';
        header('Location: jenis_disabilitas.php');
        exit;
    }
    // Cek duplikasi
    $cek = $pdo->prepare("SELECT COUNT(*) FROM jenis_disabilitas WHERE jenis_disabilitas = ?");
    $cek->execute([$nama]);
    if ($cek->fetchColumn() > 0) {
        $_SESSION['notif_error'] = 'Jenis disabilitas sudah ada!';
        header('Location: jenis_disabilitas.php');
        exit;
    }
    $stmt = $pdo->prepare("INSERT INTO jenis_disabilitas (jenis_disabilitas) VALUES (?)");
    $stmt->execute([$nama]);
    $_SESSION['notif'] = 'Data berhasil ditambahkan!';
    header('Location: jenis_disabilitas.php');
    exit;
}

// Hapus data
if (isset($_GET['hapus'])) {
    $nama = $_GET['hapus'];
    $stmt = $pdo->prepare("DELETE FROM jenis_disabilitas WHERE jenis_disabilitas = ?");
    $stmt->execute([$nama]);
    $_SESSION['notif'] = 'Data berhasil dihapus!';
    header('Location: jenis_disabilitas.php');
    exit;
}

// Edit data
if (isset($_POST['edit'])) {
    $old = $_POST['old_jenis'];
    $nama = trim($_POST['jenis_disabilitas']);
    if ($nama === '') {
        $_SESSION['notif_error'] = 'Nama jenis disabilitas wajib diisi!';
        header('Location: jenis_disabilitas.php');
        exit;
    }
    // Cek duplikasi selain miliknya sendiri
    $cek = $pdo->prepare("SELECT COUNT(*) FROM jenis_disabilitas WHERE jenis_disabilitas = ? AND jenis_disabilitas != ?");
    $cek->execute([$nama, $old]);
    if ($cek->fetchColumn() > 0) {
        $_SESSION['notif_error'] = 'Jenis disabilitas sudah ada!';
        header('Location: jenis_disabilitas.php');
        exit;
    }
    $stmt = $pdo->prepare("UPDATE jenis_disabilitas SET jenis_disabilitas=? WHERE jenis_disabilitas=?");
    $stmt->execute([$nama, $old]);
    $_SESSION['notif'] = 'Data berhasil diupdate!';
    header('Location: jenis_disabilitas.php');
    exit;
}

// Pagination
$perPage = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $perPage;
$totalData = $pdo->query("SELECT COUNT(*) FROM jenis_disabilitas")->fetchColumn();
$totalPages = ceil($totalData / $perPage);
$stmt = $pdo->prepare("SELECT * FROM jenis_disabilitas ORDER BY jenis_disabilitas ASC LIMIT :start, :perPage");
$stmt->bindValue(':start', $start, PDO::PARAM_INT);
$stmt->bindValue(':perPage', $perPage, PDO::PARAM_INT);
$stmt->execute();
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Jenis Disabilitas</title>
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <link rel="icon" type="image/png" href="../../asset/img/icon.jpg" style="border-radius:50%">
  <style>
    body { font-family: Arial, sans-serif; background: #f5f5f5; margin:0; padding:0; }
    .container { display:flex; height: 100vh; }
    .sidebar { width:250px; background:#2c3e50; color:#fff; padding:20px; }
    .sidebar img { display:block; margin:0 auto 15px; width:100px; height:100px; object-fit:contain; border-radius:50%; background:#fff; }
    .sidebar h2 { margin-bottom:20px; font-size:22px; border-bottom:2px solid #ecf0f1; padding-bottom:10px; text-align:center; }
    .sidebar ul { list-style-type:none; padding-left:0; }
    .sidebar ul li { margin:15px 0; }
    .sidebar ul li a { color:#fff; text-decoration:none; display:flex; align-items:center; }
    .sidebar ul li a i { margin-right:10px; }
    .main-area { flex-grow:1; width:100%; }
    .navbar { background:#fff; padding:15px 40px; box-shadow:0 2px 8px rgba(0,0,0,0.05); display:flex; justify-content:space-between; align-items:center; }
    .content { padding:40px; background:#fff; border-radius:10px; box-shadow:0 2px 16px rgba(44,62,80,0.10); margin:32px; }
    table { width:100%; border-collapse:collapse; margin-bottom: 20px; }
    th, td { border:1px solid #ddd; padding:10px 8px; text-align:left; }
    th { background:#6a11cb; color:#fff; }
    tr:nth-child(even) { background:#f8f8f8; }
    .btn { padding:6px 14px; border:none; border-radius:4px; cursor:pointer; font-size:14px; }
    .btn-edit { background:#2980b9; color:#fff; }
    .btn-hapus { background:#e74c3c; color:#fff; }
    .btn-tambah { background:#27ae60; color:#fff; margin-bottom:18px; float:right; }
    .modal-bg { display:none; position:fixed; top:0; left:0; width:100vw; height:100vh; background:rgba(44,62,80,0.25); z-index:1000; justify-content:center; align-items:center; }
    .modal { background:#fff; border-radius:8px; box-shadow:0 2px 16px rgba(44,62,80,0.18); padding:28px 32px 20px 32px; min-width:340px; max-width:95vw; position:relative; }
    .modal .close { position:absolute; top:10px; right:18px; font-size:22px; color:#888; cursor:pointer; }
    .form-group { margin-bottom:14px; }
    label { display:block; margin-bottom:5px; }
    input { width:100%; padding:8px; border:1px solid #ccc; border-radius:4px; }
    .notif { display:none; position:fixed; top:30px; right:30px; background:#27ae60; color:#fff; padding:14px 28px; border-radius:6px; font-size:16px; z-index:2000; box-shadow:0 2px 8px rgba(44,62,80,0.12); }
    .notif.show { display:block; animation: fadein 0.5s, fadeout 0.5s 4.5s; }
  </style>
</head>
<body>
<div class="container">
  <div class="sidebar">
    <img src="../../asset/img/image.png" alt="Logo SLB C Terate" />
    <h2>SPK C Terate</h2>
    <ul>
      <li><a href="../dashboard_admin.php"><i class="fas fa-home"></i> Dashboard</a></li>
      <li><a href="../guru/guru.php"><i class="fas fa-user-tie"></i> Data Guru</a></li>
      <li><a href="../siswa/siswa.php"><i class="fas fa-users"></i> Data Siswa</a></li>
      <li><a href="../kelas/kelas.php"><i class="fas fa-chalkboard"></i> Data Kelas</a></li>
      <li><a href="jenis_disabilitas.php"><i class="fas fa-wheelchair"></i> Jenis Disabilitas</a></li>
      <li><a href="../../logout.php" style="color:#e74c3c;" onclick="return confirmLogout()"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
    </ul>
  </div>
  <div class="main-area">
    <div class="navbar">
      <div class="nama"><?php echo isset($_SESSION['nama_guru']) ? $_SESSION['nama_guru'] : 'Admin'; ?></div>
      <div><a href="../../logout.php" style="color:#e74c3c; text-decoration:none; font-size:15px;" onclick="return confirmLogout()"><i class="fas fa-sign-out-alt"></i> Logout</a></div>
    </div>
    <div class="content">
      <h2>Jenis Disabilitas <button class="btn btn-tambah" onclick="openModalTambah()">+ Tambah</button></h2>
      <table>
        <thead>
          <tr>
            <th>No</th>
            <th>Nama Jenis Disabilitas</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php $no = $start + 1; foreach ($data as $row): ?>
          <tr>
            <td><?php echo $no++; ?></td>
            <td><?php echo htmlspecialchars($row['jenis_disabilitas']); ?></td>
            <td>
              <button class="btn btn-edit" onclick='openModalEdit(<?php echo json_encode($row); ?>)'>Edit</button>
              <a class="btn btn-hapus btn-hapus-swal" href="jenis_disabilitas.php?hapus=<?php echo urlencode($row['jenis_disabilitas']); ?>">Hapus</a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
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

<div class="modal-bg" id="modalBg">
  <div class="modal">
    <span class="close" onclick="closeModal()">&times;</span>
    <div class="form-title" id="modalTitle">Tambah Jenis Disabilitas</div>
    <form method="post" id="formJenis">
      <input type="hidden" name="old_jenis" id="old_jenis">
      <div class="form-group">
        <label>Nama Jenis Disabilitas</label>
        <input type="text" name="jenis_disabilitas" id="jenis_disabilitas" required>
      </div>
      <button type="submit" class="btn" id="submitBtn" name="tambah">Tambah</button>
      <button type="button" class="btn" style="background:#888; color:#fff; margin-left:8px;" onclick="closeModal()">Batal</button>
    </form>
  </div>
</div>
<div class="notif" id="notif"></div>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
const modalBg = document.getElementById('modalBg');
const modalTitle = document.getElementById('modalTitle');
const formJenis = document.getElementById('formJenis');
const submitBtn = document.getElementById('submitBtn');

function openModalTambah() {
  modalBg.style.display = 'flex';
  modalTitle.textContent = 'Tambah Jenis Disabilitas';
  submitBtn.name = 'tambah';
  submitBtn.textContent = 'Tambah';
  formJenis.reset();
  document.getElementById('old_jenis').value = '';
}
function openModalEdit(data) {
  modalBg.style.display = 'flex';
  modalTitle.textContent = 'Edit Jenis Disabilitas';
  submitBtn.name = 'edit';
  submitBtn.textContent = 'Update';
  document.getElementById('old_jenis').value = data.jenis_disabilitas;
  document.getElementById('jenis_disabilitas').value = data.jenis_disabilitas;
}
function closeModal() { modalBg.style.display = 'none'; }
window.onclick = function(e){ if(e.target==modalBg) closeModal(); }

// Notifikasi
<?php if (isset($_SESSION['notif'])): ?>
Swal.fire({ icon:'success', title:'Berhasil', text:"<?php echo addslashes($_SESSION['notif']); ?>", confirmButtonColor:'#27ae60' });
<?php unset($_SESSION['notif']); endif; ?>
<?php if (isset($_SESSION['notif_error'])): ?>
Swal.fire({ icon:'error', title:'Gagal', text:"<?php echo addslashes($_SESSION['notif_error']); ?>", confirmButtonColor:'#e74c3c' });
<?php unset($_SESSION['notif_error']); endif; ?>

// Konfirmasi hapus
const hapusBtns = document.querySelectorAll('.btn-hapus-swal');
hapusBtns.forEach(btn=>{
  btn.addEventListener('click', function(e){
    e.preventDefault();
    const href = this.getAttribute('href');
    Swal.fire({
      title:'Konfirmasi Hapus', text:'Yakin ingin menghapus data ini?', icon:'warning', showCancelButton:true, confirmButtonColor:'#e74c3c', cancelButtonColor:'#888', confirmButtonText:'Hapus', cancelButtonText:'Batal'
    }).then(res=>{ if(res.isConfirmed){ window.location.href = href; } });
  });
});

function confirmLogout() {
  Swal.fire({
    title: 'Konfirmasi Logout', text: 'Yakin ingin keluar dari sistem?', icon: 'question', showCancelButton: true,
    confirmButtonColor: '#e74c3c', cancelButtonColor: '#888', confirmButtonText: 'Ya, Logout', cancelButtonText: 'Batal'
  }).then((result) => { if (result.isConfirmed) { window.location.href = '../../logout.php'; } });
  return false;
}
</script>
</body>
</html>
