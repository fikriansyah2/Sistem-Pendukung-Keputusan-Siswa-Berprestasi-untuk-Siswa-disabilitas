<?php
session_start();
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin','guru'])) {
    header('Location: ../../index.php');
    exit;
}
require_once '../../config/config.php';

// Ambil daftar jenis disabilitas untuk dropdown
$jenisList = $pdo->query("SELECT jenis_disabilitas FROM jenis_disabilitas ORDER BY jenis_disabilitas")->fetchAll(PDO::FETCH_COLUMN);

// Tambah data
if (isset($_POST['tambah'])) {
    $jenis = trim($_POST['jenis_disabilitas']);
    $wA = (float)$_POST['bobot_akademik'];
    $wS = (float)$_POST['bobot_sosial'];
    $wL = (float)$_POST['bobot_lomba'];
    $wK = (float)$_POST['bobot_kehadiran'];
    if ($jenis === '' || !in_array($jenis, $jenisList)) {
        $_SESSION['notif_error'] = 'Jenis disabilitas tidak valid!';
        header('Location: bobot.php');
        exit;
    }
    if (abs(($wA + $wS + $wL + $wK) - 1) > 0.0001) {
        $_SESSION['notif_error'] = 'Total bobot harus = 1.00';
        header('Location: bobot.php');
        exit;
    }
    $cek = $pdo->prepare("SELECT COUNT(*) FROM bobot WHERE jenis_disabilitas=?");
    $cek->execute([$jenis]);
    if ($cek->fetchColumn() > 0) {
        $_SESSION['notif_error'] = 'Bobot untuk jenis ini sudah ada!';
        header('Location: bobot.php');
        exit;
    }
    $stmt = $pdo->prepare("INSERT INTO bobot (jenis_disabilitas, bobot_akademik, bobot_sosial, bobot_lomba, bobot_kehadiran) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$jenis, $wA, $wS, $wL, $wK]);
    $_SESSION['notif'] = 'Bobot berhasil ditambahkan!';
    header('Location: bobot.php');
    exit;
}

// Hapus data
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $stmt = $pdo->prepare("DELETE FROM bobot WHERE id = ?");
    $stmt->execute([$id]);
    $_SESSION['notif'] = 'Bobot berhasil dihapus!';
    header('Location: bobot.php');
    exit;
}

// Edit data
if (isset($_POST['edit'])) {
    $id = (int)$_POST['id'];
    $jenis = trim($_POST['jenis_disabilitas']);
    $wA = (float)$_POST['bobot_akademik'];
    $wS = (float)$_POST['bobot_sosial'];
    $wL = (float)$_POST['bobot_lomba'];
    $wK = (float)$_POST['bobot_kehadiran'];
    if ($jenis === '' || !in_array($jenis, $jenisList)) {
        $_SESSION['notif_error'] = 'Jenis disabilitas tidak valid!';
        header('Location: bobot.php');
        exit;
    }
    if (abs(($wA + $wS + $wL + $wK) - 1) > 0.0001) {
        $_SESSION['notif_error'] = 'Total bobot harus = 1.00';
        header('Location: bobot.php');
        exit;
    }
    // Pastikan jenis unik (selain record ini)
    $cek = $pdo->prepare("SELECT COUNT(*) FROM bobot WHERE jenis_disabilitas=? AND id<>?");
    $cek->execute([$jenis, $id]);
    if ($cek->fetchColumn() > 0) {
        $_SESSION['notif_error'] = 'Bobot untuk jenis ini sudah ada!';
        header('Location: bobot.php');
        exit;
    }
    $stmt = $pdo->prepare("UPDATE bobot SET jenis_disabilitas=?, bobot_akademik=?, bobot_sosial=?, bobot_lomba=?, bobot_kehadiran=? WHERE id=?");
    $stmt->execute([$jenis, $wA, $wS, $wL, $wK, $id]);
    $_SESSION['notif'] = 'Bobot berhasil diupdate!';
    header('Location: bobot.php');
    exit;
}

// Pagination & data
$perPage = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $perPage;
$totalData = $pdo->query("SELECT COUNT(*) FROM bobot")->fetchColumn();
$totalPages = ceil($totalData / $perPage);
$stmt = $pdo->prepare("SELECT * FROM bobot ORDER BY jenis_disabilitas ASC LIMIT :start, :perPage");
$stmt->bindValue(':start', $start, PDO::PARAM_INT);
$stmt->bindValue(':perPage', $perPage, PDO::PARAM_INT);
$stmt->execute();
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Bobot Per Jenis Disabilitas</title>
  <link rel="stylesheet" href="../../asset/css/style.css">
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
    input, select { width:100%; padding:8px; border:1px solid #ccc; border-radius:4px; }
  </style>
</head>
<body>
<div class="container">
  <div class="sidebar">
    <img src="../../asset/img/image.png" alt="Logo SLB C Terate" />
    <h2>SPK C Terate</h2>
    <ul>
      <li><a href="../dashboard_guru.php"><i class="fas fa-home"></i> Dashboard</a></li>
      <li><a href="../siswa/siswa.php"><i class="fas fa-users"></i> Data Siswa</a></li>
      <li><a href="bobot.php"><i class="fas fa-user-tie"></i> Bobot</a></li>
      <li><a href="../kelola_nilai/kelola_nilai.php"><i class="fas fa-chalkboard"></i> Kelola Nilai</a></li>
      <li><a href="../perangkingan/perangkingan.php"><i class="fas fa-trophy"></i> Perangkingan</a></li>
      <?php if ($_SESSION['role'] === 'admin'): ?>
      <li><a href="../../admin/jenis_disabilitas/jenis_disabilitas.php"><i class="fas fa-wheelchair"></i> Jenis Disabilitas</a></li>
      <?php endif; ?>
      <li><a href="../../logout.php" style="color:#e74c3c;" onclick="return confirmLogout()"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
    </ul>
  </div>
  <div class="main-area">
    <div class="navbar">
      <div class="nama"><?php echo isset($_SESSION['nama_guru']) ? $_SESSION['nama_guru'] : 'Pengguna'; ?></div>
      <div><a href="../../logout.php" style="color:#e74c3c; text-decoration:none; font-size:15px;" onclick="return confirmLogout()"><i class="fas fa-sign-out-alt"></i> Logout</a></div>
    </div>
    <div class="content">
      <h2>Bobot Per Jenis Disabilitas <button class="btn btn-tambah" onclick="openModalTambah()">+ Tambah/Atur Bobot</button></h2>
      <table>
        <thead>
          <tr>
            <th>No</th>
            <th>Jenis Disabilitas</th>
            <th>Akademik</th>
            <th>Sosial</th>
            <th>Lomba</th>
            <th>Kehadiran</th>
            <th>Total</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php $no=$start+1; foreach($data as $row): $total = $row['bobot_akademik']+$row['bobot_sosial']+$row['bobot_lomba']+$row['bobot_kehadiran']; ?>
          <tr>
            <td><?php echo $no++; ?></td>
            <td><?php echo htmlspecialchars($row['jenis_disabilitas']); ?></td>
            <td><?php echo number_format($row['bobot_akademik'],4); ?></td>
            <td><?php echo number_format($row['bobot_sosial'],4); ?></td>
            <td><?php echo number_format($row['bobot_lomba'],4); ?></td>
            <td><?php echo number_format($row['bobot_kehadiran'],4); ?></td>
            <td><b><?php echo number_format($total,4); ?></b></td>
            <td>
              <button class="btn btn-edit" onclick='openModalEdit(<?php echo json_encode($row); ?>)'>Edit</button>
              <a class="btn btn-hapus btn-hapus-swal" href="bobot.php?hapus=<?php echo $row['id']; ?>">Hapus</a>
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
    <div class="form-title" id="modalTitle">Tambah/Atur Bobot</div>
    <form method="post" id="formBobot">
      <input type="hidden" name="id" id="id">
      <div class="form-group">
        <label>Jenis Disabilitas</label>
        <select name="jenis_disabilitas" id="jenis_disabilitas" required>
          <option value="">-- Pilih --</option>
          <?php foreach ($jenisList as $j): ?>
            <option value="<?php echo htmlspecialchars($j); ?>"><?php echo htmlspecialchars($j); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Bobot Akademik (0-1)</label>
        <input type="number" step="0.0001" min="0" max="1" name="bobot_akademik" id="bobot_akademik" required>
      </div>
      <div class="form-group">
        <label>Bobot Sosial (0-1)</label>
        <input type="number" step="0.0001" min="0" max="1" name="bobot_sosial" id="bobot_sosial" required>
      </div>
      <div class="form-group">
        <label>Bobot Lomba (0-1)</label>
        <input type="number" step="0.0001" min="0" max="1" name="bobot_lomba" id="bobot_lomba" required>
      </div>
      <div class="form-group">
        <label>Bobot Kehadiran (0-1)</label>
        <input type="number" step="0.0001" min="0" max="1" name="bobot_kehadiran" id="bobot_kehadiran" required>
      </div>
      <button type="submit" class="btn" id="submitBtn" name="tambah">Simpan</button>
      <button type="button" class="btn" style="background:#888; color:#fff; margin-left:8px;" onclick="closeModal()">Batal</button>
    </form>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
const modalBg = document.getElementById('modalBg');
const modalTitle = document.getElementById('modalTitle');
const formBobot = document.getElementById('formBobot');
const submitBtn = document.getElementById('submitBtn');

function openModalTambah(){
  modalBg.style.display='flex';
  modalTitle.textContent='Tambah/Atur Bobot';
  submitBtn.name='tambah';
  submitBtn.textContent='Simpan';
  formBobot.reset();
  document.getElementById('id').value='';
}
function openModalEdit(data){
  modalBg.style.display='flex';
  modalTitle.textContent='Edit Bobot';
  submitBtn.name='edit';
  submitBtn.textContent='Update';
  document.getElementById('id').value=data.id;
  document.getElementById('jenis_disabilitas').value=data.jenis_disabilitas;
  document.getElementById('bobot_akademik').value=data.bobot_akademik;
  document.getElementById('bobot_sosial').value=data.bobot_sosial;
  document.getElementById('bobot_lomba').value=data.bobot_lomba;
  document.getElementById('bobot_kehadiran').value=data.bobot_kehadiran;
}
function closeModal(){ modalBg.style.display='none'; }
window.onclick=function(e){ if(e.target==modalBg) closeModal(); }

// Notifikasi
<?php if (isset($_SESSION['notif'])): ?>
Swal.fire({ icon:'success', title:'Berhasil', text:"<?php echo addslashes($_SESSION['notif']); ?>", confirmButtonColor:'#27ae60' });
<?php unset($_SESSION['notif']); endif; ?>
<?php if (isset($_SESSION['notif_error'])): ?>
Swal.fire({ icon:'error', title:'Gagal', text:"<?php echo addslashes($_SESSION['notif_error']); ?>", confirmButtonColor:'#e74c3c' });
<?php unset($_SESSION['notif_error']); endif; ?>

// Konfirmasi hapus
const hapusBtns=document.querySelectorAll('.btn-hapus-swal');
hapusBtns.forEach(btn=>{
  btn.addEventListener('click', function(e){
    e.preventDefault();
    const href=this.getAttribute('href');
    Swal.fire({title:'Konfirmasi Hapus', text:'Yakin ingin menghapus bobot ini?', icon:'warning', showCancelButton:true, confirmButtonColor:'#e74c3c', cancelButtonColor:'#888', confirmButtonText:'Hapus', cancelButtonText:'Batal'}).then(res=>{ if(res.isConfirmed){ window.location.href=href; }});
  });
});

function confirmLogout(){
  Swal.fire({title:'Konfirmasi Logout', text:'Yakin ingin keluar dari sistem?', icon:'question', showCancelButton:true, confirmButtonColor:'#e74c3c', cancelButtonColor:'#888', confirmButtonText:'Ya, Logout', cancelButtonText:'Batal'}).then((result)=>{ if(result.isConfirmed){ window.location.href='../../logout.php'; }});
  return false;
}
</script>
</body>
</html>
