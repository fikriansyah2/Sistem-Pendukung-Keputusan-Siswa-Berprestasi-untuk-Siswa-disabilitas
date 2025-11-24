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

// Bobot kriteria
$bobot = [
    'nilai_akademik' => 0.25,
    'nilai_sosial' => 0.30,
    'konversi_lomba' => 0.15,
    'nilai_kehadiran' => 0.30
];

// Ambil data kelas untuk dropdown filter (hanya kelas yang diajar guru)
$daftarKelas = $kelasGuru;
$kelasFilter = isset($_GET['filter_kelas']) ? $_GET['filter_kelas'] : '';

// Validasi filter kelas (pastikan hanya kelas yang diajar guru)
if (!empty($kelasFilter) && !in_array($kelasFilter, $id_kelas_guru)) {
    $kelasFilter = '';
}

// Ambil data kelola_nilai + nama siswa + kelas dengan filter
if ($kelasFilter != '') {
    $placeholders_filter = str_repeat('?,', count($id_kelas_guru) - 1) . '?';
    $stmt = $pdo->prepare("SELECT n.*, s.nama_siswa, k.nama_kelas FROM kelola_nilai n 
        LEFT JOIN siswa s ON n.nisn = s.nisn 
        LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
        WHERE k.id_kelas = ? AND s.id_kelas IN ($placeholders_filter)");
    $stmtParams = array_merge([$kelasFilter], $id_kelas_guru);
    $stmt->execute($stmtParams);
} else {
    $placeholders_all = str_repeat('?,', count($id_kelas_guru) - 1) . '?';
    $stmt = $pdo->prepare("SELECT n.*, s.nama_siswa, k.nama_kelas FROM kelola_nilai n 
        LEFT JOIN siswa s ON n.nisn = s.nisn 
        LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
        WHERE s.id_kelas IN ($placeholders_all)");
    $stmt->execute($id_kelas_guru);
}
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

// Dapatkan nama kelas yang difilter
$namaKelasFilter = '';
if ($kelasFilter != '') {
    foreach ($daftarKelas as $kelas) {
        if ($kelas['id_kelas'] == $kelasFilter) {
            $namaKelasFilter = $kelas['nama_kelas'];
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Perangkingan SAW - SLB C Terate</title>
    <link rel="icon" type="image/jpeg" href="../../asset/img/icon.jpg">
    <style>
        @media print {
            body { 
                margin: 0; 
                padding: 20px; 
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .no-print { display: none !important; }
            .print-header { 
                display: flex !important; 
                align-items: center !important;
                justify-content: center !important;
                gap: 20px !important;
            }
            .logo-container {
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
            }
            .header-text {
                display: flex !important;
                flex-direction: column !important;
                justify-content: center !important;
                text-align: center !important;
            }
            /* Hide page location links and other browser print elements */
            @page {
                margin: 0.5in;
                size: A4;
                /* Remove headers and footers */
                @top-left { content: ""; }
                @top-center { content: ""; }
                @top-right { content: ""; }
                @bottom-left { content: ""; }
                @bottom-center { content: ""; }
                @bottom-right { content: ""; }
            }
            /* Hide any potential footer elements and page info */
            footer, .footer-links, .page-location, 
            .page-info, .url-info, .page-url,
            [class*="page"], [class*="url"], [class*="location"] {
                display: none !important;
                visibility: hidden !important;
                opacity: 0 !important;
            }
            /* Additional techniques to hide page location */
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            /* Force remove any browser-generated content */
            body::after, body::before,
            html::after, html::before {
                display: none !important;
                content: none !important;
            }
        }
        
        body { 
            font-family: Arial, sans-serif; 
            background: #fff; 
            margin: 0; 
            padding: 20px; 
            color: #333;
        }
        
        .print-header {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 20px;
            gap: 20px;
            min-height: 100px;
        }
        
        .logo-container {
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .logo-container img {
            width: 80px;
            height: 80px;
            object-fit: contain;
            display: block;
        }
        
        .header-text {
            text-align: center;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .print-header h1 {
            margin: 0 0 10px 0;
            font-size: 24px;
            color: #2c3e50;
        }
        
        .print-header h2 {
            margin: 0 0 5px 0;
            font-size: 18px;
            color: #34495e;
        }
        
        .print-header p {
            margin: 5px 0;
            font-size: 14px;
            color: #7f8c8d;
        }
        
        .info-section {
            margin-bottom: 20px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 5px;
        }
        
        .info-section h3 {
            margin: 0 0 10px 0;
            font-size: 16px;
            color: #2c3e50;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            margin-bottom: 10px;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
        }
        
        .info-label {
            font-weight: bold;
            color: #34495e;
        }
        
        .info-value {
            color: #2c3e50;
        }
        
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-bottom: 20px; 
            font-size: 12px;
        }
        
        th, td { 
            border: 1px solid #ddd; 
            padding: 8px 6px; 
            text-align: left; 
        }
        
        th { 
            background: #6a11cb; 
            color: #fff; 
            font-weight: bold;
        }
        
        tr:nth-child(even) { 
            background: #f8f8f8; 
        }
        
        .rank-1 { background: #d4edda !important; }
        .rank-2 { background: #d1ecf1 !important; }
        .rank-3 { background: #fff3cd !important; }
        
        .btn-print {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 10px 20px;
            background: #27ae60;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            z-index: 1000;
        }
        
        .btn-print:hover {
            background: #229954;
        }
        
        .footer {
            margin-top: 30px;
            text-align: justify;
            font-size: 12px;
            color: #7f8c8d;
            border-top: 1px solid #ddd;
            padding-top: 20px;
        }
        
        .signature-section {
            margin-top: 40px;
            display: flex;
            justify-content: space-between;
        }
        
        .signature-box {
            text-align: center;
            width: 200px;
        }
        
        .signature-line {
            border-top: 1px solid #333;
            margin-top: 50px;
            padding-top: 10px;
        }
    </style>
</head>
<body>
    <button class="btn-print no-print" onclick="window.print()">
        <i class="fas fa-print"></i> Print PDF
    </button>
    
    <div class="print-header">
        <div class="logo-container">
            <img src="../../asset/img/image.png" alt="Logo SLB C Terate">
        </div>
        <div class="header-text">
            <h1>Sekolah Luar Biasa C TERATE</h1>
            <h2>LAPORAN PERANGKINGAN SISWA</h2>
            <p>Jl. Sadang Serang - Pasirkaliki Barat Telp. (022) 2535338</p>
            <p>Kota Bandung 40133</p>
            <?php if ($namaKelasFilter): ?>
            <p>Kelas: <?php echo htmlspecialchars($namaKelasFilter); ?></p>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="info-section">
        <h3>Informasi Bobot Kriteria:</h3>
        <div class="info-grid">
            <div class="info-item">
                <span class="info-label">Nilai Akademik:</span>
                <span class="info-value"><?php echo ($bobot['nilai_akademik'] * 100); ?>%</span>
            </div>
            <div class="info-item">
                <span class="info-label">Nilai Sosial:</span>
                <span class="info-value"><?php echo ($bobot['nilai_sosial'] * 100); ?>%</span>
            </div>
            <div class="info-item">
                <span class="info-label">Konversi Lomba:</span>
                <span class="info-value"><?php echo ($bobot['konversi_lomba'] * 100); ?>%</span>
            </div>
            <div class="info-item">
                <span class="info-label">Nilai Kehadiran:</span>
                <span class="info-value"><?php echo ($bobot['nilai_kehadiran'] * 100); ?>%</span>
            </div>
        </div>
        <div class="info-item">
            <span class="info-label">Total Siswa:</span>
            <span class="info-value"><?php echo count($hasil); ?> siswa</span>
        </div>
    </div>
    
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
                <th>Skor SAW</th>
                <th>Rangking</th>
            </tr>
        </thead>
        <tbody>
        <?php $no=1; foreach ($hasil as $h): ?>
            <tr class="<?php echo $no <= 3 ? 'rank-' . $no : ''; ?>">
                <td><?php echo $no; ?></td>
                <td><?php echo $h['nama_siswa'] ? htmlspecialchars($h['nama_siswa']) : 'Siswa tidak ditemukan'; ?></td>
                <td><?php echo $h['nama_kelas'] ? htmlspecialchars($h['nama_kelas']) : 'Kelas tidak ditemukan'; ?></td>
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
    
              <div class="footer">
        <p>Laporan ini dibuat secara otomatis oleh sistem SPK SLB C Terate. Metode SAW (Simple Additive Weighting) digunakan untuk perangkingan berdasarkan kriteria yang telah ditentukan.</p>
        <p>Demikian laporan ini dibuat untuk keperluan pengambilan keputusan dan sebagai bukti dengan sebenar-benarnya agar dipergunakan sebagai mestinya.</p>
        <p style="text-align: center; margin-top: 15px; font-style: italic;">Dicetak pada: <?php echo date('d F Y H:i:s'); ?></p>
    </div>
    
    <div class="signature-section">
        <div class="signature-box">
            <div class="signature-line">
                Kepala Sekolah
            </div>
        </div>
        <div class="signature-box">
            <div class="signature-line">
                Guru Kelas
            </div>
        </div>
        
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/js/all.min.js"></script>
    <script>
    // Notifikasi error
    <?php if (isset($_SESSION['notif_error'])): ?>
      alert("<?php echo addslashes($_SESSION['notif_error']); ?>");
      <?php unset($_SESSION['notif_error']); ?>
    <?php endif; ?>
    
    // Function to hide page location elements
    function hidePageLocationElements() {
        // Hide elements with common page location class names
        const selectors = [
            '[class*="page"]',
            '[class*="url"]', 
            '[class*="location"]',
            '[id*="page"]',
            '[id*="url"]',
            '[id*="location"]',
            'footer',
            '.footer-links',
            '.page-info',
            '.url-info'
        ];
        
        selectors.forEach(selector => {
            const elements = document.querySelectorAll(selector);
            elements.forEach(el => {
                el.style.display = 'none';
                el.style.visibility = 'hidden';
                el.style.opacity = '0';
            });
        });
        
        // Remove any browser-generated content
        const style = document.createElement('style');
        style.textContent = `
            @media print {
                body::after, body::before, html::after, html::before {
                    display: none !important;
                    content: none !important;
                }
                *[class*="page"], *[class*="url"], *[class*="location"] {
                    display: none !important;
                    visibility: hidden !important;
                    opacity: 0 !important;
                }
            }
        `;
        document.head.appendChild(style);
    }
    
    // Run on page load
    document.addEventListener('DOMContentLoaded', hidePageLocationElements);
    
    // Run before print
    window.addEventListener('beforeprint', hidePageLocationElements);
    </script>
</body>
</html> 