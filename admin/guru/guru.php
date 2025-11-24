<?php
session_start();
require_once '../../config/config.php';

// Handle tambah data
if (isset($_POST['tambah'])) {
    $nama_guru = $_POST['nama_guru'];
    $nip = $_POST['nip'];
    $satuan_pendidikan = $_POST['satuan_pendidikan'];
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];
    // Cek duplikasi NIP
    $cekNip = $pdo->prepare("SELECT COUNT(*) FROM guru WHERE nip = ?");
    $cekNip->execute([$nip]);
    if ($cekNip->fetchColumn() > 0) {
        $_SESSION['notif_error'] = 'NIP sudah terdaftar, silahkan gunakan NIP lain!';
        header('Location: guru.php');
        exit;
    }
    $stmt = $pdo->prepare("INSERT INTO guru (nama_guru, nip, satuan_pendidikan, username, password, role) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$nama_guru, $nip, $satuan_pendidikan, $username, $password, $role]);
    $_SESSION['notif'] = 'Data berhasil ditambahkan!';
    header('Location: guru.php');
    exit;
}

// Handle hapus data
if (isset($_GET['hapus'])) {
    $nipHapus = $_GET['hapus'];
    $stmt = $pdo->prepare("DELETE FROM guru WHERE nip = ?");
    $stmt->execute([$nipHapus]);
    $_SESSION['notif'] = 'Data berhasil dihapus!';
    header('Location: guru.php');
    exit;
}

// Handle edit data
if (isset($_POST['edit'])) {
    $old_nip = $_POST['old_nip'];
    $nama_guru = $_POST['nama_guru'];
    $nip = $_POST['nip'];
    $satuan_pendidikan = $_POST['satuan_pendidikan'];
    $username = $_POST['username'];
    $role = $_POST['role'];
    // Cek duplikasi NIP (kecuali milik sendiri)
    $cekNip = $pdo->prepare("SELECT COUNT(*) FROM guru WHERE nip = ? AND nip != ?");
    $cekNip->execute([$nip, $old_nip]);
    if ($cekNip->fetchColumn() > 0) {
        $_SESSION['notif_error'] = 'NIP telah ditambahkan sebelumnya, silakan gunakan NIP lain!';
        header('Location: guru.php');
        exit;
    }
    if (!empty($_POST['password'])) {
        $password = $_POST['password'];
        $stmt = $pdo->prepare("UPDATE guru SET nama_guru=?, nip=?, satuan_pendidikan=?, username=?, password=?, role=? WHERE nip=?");
        $stmt->execute([$nama_guru, $nip, $satuan_pendidikan, $username, $password, $role, $old_nip]);
    } else {
        $stmt = $pdo->prepare("UPDATE guru SET nama_guru=?, nip=?, satuan_pendidikan=?, username=?, role=? WHERE nip=?");
        $stmt->execute([$nama_guru, $nip, $satuan_pendidikan, $username, $role, $old_nip]);
    }
    $_SESSION['notif'] = 'Data berhasil diupdate!';
    header('Location: guru.php');
    exit;
}

// Pagination
$perPage = 5;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $perPage;
// Hitung total data
$totalData = $pdo->query("SELECT COUNT(*) FROM guru")->fetchColumn();
$totalPages = ceil($totalData / $perPage);
// Ambil data guru dengan limit
$stmt = $pdo->prepare("SELECT * FROM guru ORDER BY nip ASC LIMIT :start, :perPage");
$stmt->bindValue(':start', $start, PDO::PARAM_INT);
$stmt->bindValue(':perPage', $perPage, PDO::PARAM_INT);
$stmt->execute();
$guru = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Jika mode edit
$edit_data = null;
if (isset($_GET['edit'])) {
    $nipEdit = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM guru WHERE nip = ?");
    $stmt->execute([$nipEdit]);
    $edit_data = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Guru</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <link rel="icon" type="image/png" href="../../asset/img/icon.jpg" style="border-radius:50%">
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
            /* width: 100%; */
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
        <li><a href="../dashboard_admin.php"><i class="fas fa-home"></i> Dashboard</a></li>
        <li><a href="guru.php"><i class="fas fa-user-tie"></i> Data Guru</a></li>
        <li><a href="../siswa/siswa.php"><i class="fas fa-users"></i> Data Siswa</a></li>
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
        <h2>Data Guru
            <button class="btn btn-tambah" onclick="openModalTambah()">+ Tambah Guru</button>
        </h2>
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Guru</th>
                    <th>NIP</th>
                    <th>Satuan Pendidikan</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php $no = $start + 1; foreach ($guru as $g): ?>
                <tr>
                    <td><?php echo $no++; ?></td>
                    <td><?php echo htmlspecialchars($g['nama_guru']); ?></td>
                    <td><?php echo htmlspecialchars($g['nip']); ?></td>
                    <td><?php echo htmlspecialchars($g['satuan_pendidikan']); ?></td>
                    <td><?php echo htmlspecialchars($g['username']); ?></td>
                    <td><?php echo htmlspecialchars($g['role']); ?></td>
                    <td>
                        <button class="btn btn-edit" onclick='openModalEdit(<?php echo json_encode($g); ?>)'>Edit</button>
                        <a href="guru.php?hapus=<?php echo $g['nip']; ?>" class="btn btn-hapus btn-hapus-swal" data-id="<?php echo $g['nip']; ?>">Hapus</a>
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
    <div class="form-title" id="modalTitle">Tambah Guru</div>
    <form method="post" id="formGuru">
      <input type="hidden" name="old_nip" id="old_nip">
      <div class="form-group">
        <label>Nama Guru</label>
        <input type="text" name="nama_guru" id="nama_guru" required>
      </div>
      <div class="form-group">
        <label>NIP</label>
        <input type="text" name="nip" id="nip" required>
      </div>
      <div class="form-group">
        <label>Satuan Pendidikan</label>
        <input type="text" name="satuan_pendidikan" id="satuan_pendidikan" required>
      </div>
      <div class="form-group">
        <label>Username</label>
        <input type="text" name="username" id="username" required>
      </div>
      <div class="form-group">
        <label>Password <span id="passNote"></span></label>
        <input type="password" name="password" id="password">
      </div>
      <div class="form-group">
        <label>Role</label>
        <select name="role" id="role" required>
          <option value="admin">Admin</option>
          <option value="guru">Guru</option>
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
const formGuru = document.getElementById('formGuru');
const submitBtn = document.getElementById('submitBtn');
const passNote = document.getElementById('passNote');

function openModalTambah() {
  modalBg.style.display = 'flex';
  modalTitle.textContent = 'Tambah Guru';
  submitBtn.name = 'tambah';
  submitBtn.textContent = 'Tambah';
  passNote.textContent = '';
  formGuru.reset();
  document.getElementById('old_nip').value = '';
  document.getElementById('password').required = true;
}

function openModalEdit(data) {
  modalBg.style.display = 'flex';
  modalTitle.textContent = 'Edit Guru';
  submitBtn.name = 'edit';
  submitBtn.textContent = 'Update';
  passNote.textContent = '(Kosongkan jika tidak diubah)';
  document.getElementById('old_nip').value = data.nip;
  document.getElementById('nama_guru').value = data.nama_guru;
  document.getElementById('nip').value = data.nip;
  document.getElementById('satuan_pendidikan').value = data.satuan_pendidikan;
  document.getElementById('username').value = data.username;
  document.getElementById('role').value = data.role;
  document.getElementById('password').value = '';
  document.getElementById('password').required = false;
}

function closeModal() {
  modalBg.style.display = 'none';
}

// Tutup modal jika klik di luar modal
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
