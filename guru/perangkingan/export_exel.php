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
    header('Location: ../perangkingan.php');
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

// Handle pencarian siswa
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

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

$where_clause = implode(' AND ', $where_conditions);

$stmt = $pdo->prepare("SELECT n.*, s.nama_siswa, s.nisn, s.jenis_disabilitas, k.nama_kelas FROM kelola_nilai n 
    LEFT JOIN siswa s ON n.nisn = s.nisn 
    LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
    WHERE $where_clause 
    ORDER BY n.id_nilai ASC");

foreach ($bindParams as $key => $value) {
    if ($key === ':search') {
        $stmt->bindValue($key, $value, PDO::PARAM_STR);
    } else {
        $stmt->bindValue($key, $value, PDO::PARAM_INT);
    }
}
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
usort($hasil, function ($a, $b) {
    return $b['skor'] <=> $a['skor'];
});

// Output Excel header
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=perangkingan_saw.xls");

echo "<table border='1'>";
echo "<tr>\n";
echo "<th>No</th>\n";
echo "<th>NISN</th>\n";
echo "<th>Nama Siswa</th>\n";
echo "<th>Jenis Disabilitas</th>\n";
echo "<th>Kelas</th>\n";
echo "<th>Akademik</th>\n";
echo "<th>Sosial</th>\n";
echo "<th>Lomba</th>\n";
echo "<th>Kehadiran</th>\n";
echo "<th>Skor SAW</th>\n";
echo "<th>Rangking</th>\n";
echo "</tr>\n";

$no = 1;
foreach ($hasil as $h) {
    echo "<tr>\n";
    echo "<td>" . $no . "</td>\n";
    echo "<td>" . htmlspecialchars($h['nisn'] ?? '-') . "</td>\n";
    echo "<td>" . htmlspecialchars($h['nama_siswa'] ?? '-') . "</td>\n";
    echo "<td>" . htmlspecialchars($h['jenis_disabilitas'] ?? '-') . "</td>\n";
    echo "<td>" . htmlspecialchars($h['nama_kelas'] ?? '-') . "</td>\n";
    echo "<td>" . htmlspecialchars($h['nilai_akademik']) . "</td>\n";
    echo "<td>" . htmlspecialchars($h['nilai_sosial']) . "</td>\n";
    echo "<td>" . htmlspecialchars($h['konversi_lomba']) . "</td>\n";
    echo "<td>" . htmlspecialchars($h['nilai_kehadiran']) . "</td>\n";
    echo "<td><b>" . number_format($h['skor'], 4) . "</b></td>\n";
    echo "<td><b>" . $no . "</b></td>\n";
    echo "</tr>\n";
    $no++;
}
echo "</table>";
exit;
