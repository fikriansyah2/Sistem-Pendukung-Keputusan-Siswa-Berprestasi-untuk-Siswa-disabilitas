<?php
session_start();
require_once '../config/config.php';

// Test database connection
try {
    $testStmt = $pdo->query("SELECT 1");
    echo "Database connection: OK<br>";
} catch (Exception $e) {
    echo "Database connection failed: " . $e->getMessage() . "<br>";
    exit;
}

// Test table siswa exists
try {
    $testStmt = $pdo->query("SELECT COUNT(*) FROM siswa");
    $count = $testStmt->fetchColumn();
    echo "Table siswa exists. Total records: $count<br>";
} catch (Exception $e) {
    echo "Table siswa error: " . $e->getMessage() . "<br>";
    exit;
}

// Test table kelas exists
try {
    $testStmt = $pdo->query("SELECT COUNT(*) FROM kelas");
    $count = $testStmt->fetchColumn();
    echo "Table kelas exists. Total records: $count<br>";
} catch (Exception $e) {
    echo "Table kelas error: " . $e->getMessage() . "<br>";
    exit;
}

// Test insert data
if (isset($_POST['test_insert'])) {
    try {
        $nama_siswa = 'Test Siswa ' . date('Y-m-d H:i:s');
        $id_kelas = 1; // Assuming kelas with id 1 exists
        $tahun_ajaran = '2024/2025';
        $nisn = 'TEST' . time();
        $jenis_kelamin = 'Laki-laki';
        $jenis_disabilitas = 'Test Disabilitas';
        $alamat = 'Test Alamat';
        $ayah = 'Test Ayah';
        $ibu = 'Test Ibu';
        
        $stmt = $pdo->prepare("INSERT INTO siswa (nama_siswa, id_kelas, tahun_ajaran, nisn, jenis_kelamin, jenis_disabilitas, alamat, ayah, ibu) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $result = $stmt->execute([$nama_siswa, $id_kelas, $tahun_ajaran, $nisn, $jenis_kelamin, $jenis_disabilitas, $alamat, $ayah, $ibu]);
        
        if ($result) {
            echo "<div style='color: green;'>Test insert successful! New ID: " . $pdo->lastInsertId() . "</div>";
        } else {
            echo "<div style='color: red;'>Test insert failed!</div>";
        }
    } catch (Exception $e) {
        echo "<div style='color: red;'>Test insert error: " . $e->getMessage() . "</div>";
    }
}

// Show current siswa data
echo "<h3>Current Siswa Data:</h3>";
try {
    $stmt = $pdo->query("SELECT s.*, k.nama_kelas FROM siswa s LEFT JOIN kelas k ON s.id_kelas = k.id_kelas ORDER BY s.id_siswa DESC LIMIT 5");
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($data)) {
        echo "No data found<br>";
    } else {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Nama</th><th>Kelas</th><th>NISN</th><th>Created</th></tr>";
        foreach ($data as $row) {
            echo "<tr>";
            echo "<td>" . $row['id_siswa'] . "</td>";
            echo "<td>" . htmlspecialchars($row['nama_siswa']) . "</td>";
            echo "<td>" . htmlspecialchars($row['nama_kelas']) . "</td>";
            echo "<td>" . htmlspecialchars($row['nisn']) . "</td>";
            echo "<td>" . $row['id_siswa'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} catch (Exception $e) {
    echo "Error fetching data: " . $e->getMessage() . "<br>";
}

// Show kelas data
echo "<h3>Available Kelas:</h3>";
try {
    $stmt = $pdo->query("SELECT id_kelas, nama_kelas FROM kelas ORDER BY nama_kelas");
    $kelas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($kelas)) {
        echo "No kelas found<br>";
    } else {
        echo "<ul>";
        foreach ($kelas as $k) {
            echo "<li>" . $k['id_kelas'] . " - " . htmlspecialchars($k['nama_kelas']) . "</li>";
        }
        echo "</ul>";
    }
} catch (Exception $e) {
    echo "Error fetching kelas: " . $e->getMessage() . "<br>";
}
?>

<form method="post" style="margin-top: 20px; padding: 20px; border: 1px solid #ccc;">
    <h3>Test Insert Siswa</h3>
    <button type="submit" name="test_insert">Test Insert Data</button>
</form>

<div style="margin-top: 20px;">
    <h3>Debug Info:</h3>
    <p>PHP Version: <?php echo phpversion(); ?></p>
    <p>PDO Drivers: <?php echo implode(', ', PDO::getAvailableDrivers()); ?></p>
    <p>Session ID: <?php echo session_id(); ?></p>
    <p>Session Data: <?php echo print_r($_SESSION, true); ?></p>
</div> 