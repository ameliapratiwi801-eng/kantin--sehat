<?php
session_start();

// ============================================
// KONFIGURASI DATABASE
// ============================================
$host = "localhost";
$username = "root";
$password = "";
$database = "kantin_sehat";

// Membuat koneksi database
$conn = new mysqli($host, $username, $password);

// Cek koneksi
if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

// Buat database jika belum ada
$sql_create_db = "CREATE DATABASE IF NOT EXISTS $database CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci";
if ($conn->query($sql_create_db) === FALSE) {
    die("Gagal membuat database: " . $conn->error);
}

// Pilih database
$conn->select_db($database);

// Set charset untuk support emoji
$conn->set_charset("utf8mb4");

// Buat tabel user jika belum ada
$sql_user_table = "CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100),
    role ENUM('admin', 'kasir', 'customer') DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
if ($conn->query($sql_user_table) === FALSE) {
    die("Gagal membuat tabel users: " . $conn->error);
}

// Buat tabel transaksi jika belum ada
$sql_transaksi_table = "CREATE TABLE IF NOT EXISTS transaksi (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL,
    tanggal DATETIME NOT NULL,
    total_harga INT NOT NULL,
    status VARCHAR(20) DEFAULT 'selesai',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_tanggal (tanggal)
)";
if ($conn->query($sql_transaksi_table) === FALSE) {
    die("Gagal membuat tabel transaksi: " . $conn->error);
}

// Buat tabel detail transaksi jika belum ada
$sql_detail_table = "CREATE TABLE IF NOT EXISTS detail_transaksi (
    id INT PRIMARY KEY AUTO_INCREMENT,
    transaksi_id INT NOT NULL,
    produk_id INT NOT NULL,
    nama_produk VARCHAR(100) NOT NULL,
    harga INT NOT NULL,
    jumlah INT NOT NULL,
    subtotal INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (transaksi_id) REFERENCES transaksi(id) ON DELETE CASCADE,
    INDEX idx_transaksi_id (transaksi_id),
    INDEX idx_produk_id (produk_id)
)";
if ($conn->query($sql_detail_table) === FALSE) {
    die("Gagal membuat tabel detail_transaksi: " . $conn->error);
}

// Buat tabel produk jika belum ada (DENGAN KOLOM ICON UNTUK EMOJI)
$sql_produk_table = "CREATE TABLE IF NOT EXISTS produk (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nama_produk VARCHAR(100) NOT NULL,
    harga INT NOT NULL,
    ukuran VARCHAR(50),
    stok INT DEFAULT 50,
    icon VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_nama (nama_produk)
)";
if ($conn->query($sql_produk_table) === FALSE) {
    die("Gagal membuat tabel produk: " . $conn->error);
}

// Cek dan tambah data produk jika tabel kosong (DENGAN EMOJI)
$sql_check_produk = "SELECT COUNT(*) as total FROM produk";
$result = $conn->query($sql_check_produk);
$row = $result->fetch_assoc();
if ($row['total'] == 0) {
    // Data produk dengan icon emoji
    $produk_data = [
        "('Aqua', 4000, '600 ml', 50, '💧')",
        "('Milo UHT', 6000, '180 ml', 50, '🥛')",
        "('Sari Roti Tawar Kupas', 12000, '200 g', 50, '🍞')",
        "('Beng-Beng Wafer', 3500, '20 g', 50, '🍫')",
        "('Pop Mie Mini', 7000, '75 g', 50, '🍜')"
    ];
    
    $sql_insert_produk = "INSERT INTO produk (nama_produk, harga, ukuran, stok, icon) VALUES " . implode(", ", $produk_data);
    if ($conn->query($sql_insert_produk) === FALSE) {
        die("Gagal menambah data produk: " . $conn->error);
    }
}

// ============================================
// CEK APAKAH SUDAH LOGIN
// ============================================
if (!isset($_SESSION['is_login']) || $_SESSION['is_login'] !== true) {
    header("Location: login.php");
    exit();
}

// ============================================
// AMBIL DATA PRODUK DARI DATABASE (DENGAN EMOJI)
// ============================================
$sql_get_produk = "SELECT * FROM produk ORDER BY id";
$result_produk = $conn->query($sql_get_produk);

$produk = [];
if ($result_produk->num_rows > 0) {
    while ($row = $result_produk->fetch_assoc()) {
        $produk[] = [
            "id" => $row['id'],
            "nama" => $row['nama_produk'],
            "harga" => $row['harga'],
            "ukuran" => $row['ukuran'],
            "stok" => $row['stok'],
            "icon" => $row['icon'] ?: $this->getDefaultIcon($row['nama_produk']) // Fallback icon
        ];
    }
} else {
    // Fallback jika tidak ada data produk (DENGAN EMOJI)
    $produk = [
        ["id" => 1, "nama" => "Aqua", "harga" => 4000, "ukuran" => "600 ml", "icon" => "💧", "stok" => 50],
        ["id" => 2, "nama" => "Milo UHT", "harga" => 6000, "ukuran" => "180 ml", "icon" => "🥛", "stok" => 50],
        ["id" => 3, "nama" => "Sari Roti Tawar Kupas", "harga" => 12000, "ukuran" => "200 g", "icon" => "🍞", "stok" => 50],
        ["id" => 4, "nama" => "Beng-Beng Wafer", "harga" => 3500, "ukuran" => "20 g", "icon" => "🍫", "stok" => 50],
        ["id" => 5, "nama" => "Pop Mie Mini", "harga" => 7000, "ukuran" => "75 g", "icon" => "🍜", "stok" => 50]
    ];
}

// ============================================
// INISIALISASI SESSION
// ============================================
if (!isset($_SESSION['stok_temporary'])) {
    $_SESSION['stok_temporary'] = [];
    foreach ($produk as $p) {
        $_SESSION['stok_temporary'][$p['id']] = $p['stok'];
    }
}

if (!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

// ============================================
// HANDLE FORM SUBMIT
// ============================================

// Tombol reset stok
if (isset($_POST['reset_stok'])) {
    // Reset stok temporary ke stok asli dari database
    foreach ($produk as $p) {
        $_SESSION['stok_temporary'][$p['id']] = $p['stok'];
    }
    $_SESSION['keranjang'] = [];
    $pesan = "🔄 Stok session dan keranjang telah direset ke awal!";
    $pesan_type = "success";
}

// Tombol pilih produk
if (isset($_POST['pilih'])) {
    $produk_id = isset($_POST['produk_id']) ? intval($_POST['produk_id']) : 0;
    $jumlah = isset($_POST['jumlah']) ? max(1, intval($_POST['jumlah'])) : 1;
    
    if ($produk_id > 0) {
        if (isset($_SESSION['stok_temporary'][$produk_id]) && $_SESSION['stok_temporary'][$produk_id] >= $jumlah) {
            foreach ($produk as $p) {
                if ($p['id'] == $produk_id) {
                    $produk_ada = false;
                    foreach ($_SESSION['keranjang'] as &$item) {
                        if (isset($item['id']) && $item['id'] == $produk_id) {
                            $item['jumlah'] += $jumlah;
                            $produk_ada = true;
                            break;
                        }
                    }
                    
                    if (!$produk_ada) {
                        // Tambahkan semua data produk termasuk icon ke keranjang
                        $item_keranjang = $p;
                        $item_keranjang['jumlah'] = $jumlah;
                        $_SESSION['keranjang'][] = $item_keranjang;
                    }
                    
                    $_SESSION['stok_temporary'][$produk_id] -= $jumlah;
                    $pesan = "✅ " . $p['nama'] . " x" . $jumlah . " ditambahkan ke keranjang!";
                    $pesan_type = "success";
                    break;
                }
            }
        } else {
            $nama_produk = "Produk";
            foreach ($produk as $p) {
                if ($p['id'] == $produk_id) {
                    $nama_produk = $p['nama'];
                    break;
                }
            }
            $stok_tersedia = isset($_SESSION['stok_temporary'][$produk_id]) ? $_SESSION['stok_temporary'][$produk_id] : 0;
            $pesan = "❌ Stok " . $nama_produk . " tidak mencukupi! Stok tersisa: " . $stok_tersedia;
            $pesan_type = "error";
        }
    }
}

// Tombol hapus item
if (isset($_POST['hapus_item'])) {
    $index = isset($_POST['index']) ? intval($_POST['index']) : -1;
    
    if ($index >= 0 && isset($_SESSION['keranjang'][$index])) {
        $item = $_SESSION['keranjang'][$index];
        
        if (isset($item['id']) && isset($item['jumlah'])) {
            $_SESSION['stok_temporary'][$item['id']] += $item['jumlah'];
        }
        
        array_splice($_SESSION['keranjang'], $index, 1);
        $pesan = "🗑️ " . (isset($item['nama']) ? $item['nama'] : 'Item') . " dihapus dari keranjang!";
        $pesan_type = "warning";
    }
}

// Tombol checkout
if (isset($_POST['checkout'])) {
    if (!empty($_SESSION['keranjang'])) {
        $username = $_SESSION['username'];
        $total_harga = 0;
        
        foreach ($_SESSION['keranjang'] as $item) {
            if (isset($item['harga']) && isset($item['jumlah'])) {
                $total_harga += ($item['harga'] * $item['jumlah']);
            }
        }
        
        try {
            // Mulai transaksi database
            if ($conn->begin_transaction() === false) {
                throw new Exception("Gagal memulai transaksi database");
            }
            
            // Insert ke tabel transaksi
            $tanggal = date('Y-m-d H:i:s');
            $sql_transaksi = "INSERT INTO transaksi (username, tanggal, total_harga, status) VALUES (?, ?, ?, 'selesai')";
            $stmt_transaksi = $conn->prepare($sql_transaksi);
            
            if (!$stmt_transaksi) {
                throw new Exception("Gagal menyiapkan statement transaksi: " . $conn->error);
            }
            
            $stmt_transaksi->bind_param("ssi", $username, $tanggal, $total_harga);
            
            if (!$stmt_transaksi->execute()) {
                throw new Exception("Gagal mengeksekusi transaksi: " . $stmt_transaksi->error);
            }
            
            $transaksi_id = $conn->insert_id;
            
            // Insert detail transaksi dan update stok produk
            $sql_detail = "INSERT INTO detail_transaksi (transaksi_id, produk_id, nama_produk, harga, jumlah, subtotal) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt_detail = $conn->prepare($sql_detail);
            
            if (!$stmt_detail) {
                throw new Exception("Gagal menyiapkan statement detail: " . $conn->error);
            }
            
            $sql_update_stok = "UPDATE produk SET stok = stok - ? WHERE id = ?";
            $stmt_update_stok = $conn->prepare($sql_update_stok);
            
            if (!$stmt_update_stok) {
                throw new Exception("Gagal menyiapkan statement update stok: " . $conn->error);
            }
            
            foreach ($_SESSION['keranjang'] as $item) {
                if (isset($item['id']) && isset($item['nama']) && isset($item['harga']) && isset($item['jumlah'])) {
                    $subtotal = $item['harga'] * $item['jumlah'];
                    
                    // Insert detail transaksi
                    $stmt_detail->bind_param("iisiii", $transaksi_id, $item['id'], $item['nama'], $item['harga'], $item['jumlah'], $subtotal);
                    if (!$stmt_detail->execute()) {
                        throw new Exception("Gagal mengeksekusi detail: " . $stmt_detail->error);
                    }
                    
                    // Update stok produk di database
                    $stmt_update_stok->bind_param("ii", $item['jumlah'], $item['id']);
                    if (!$stmt_update_stok->execute()) {
                        throw new Exception("Gagal update stok: " . $stmt_update_stok->error);
                    }
                }
            }
            
            // Commit transaksi
            if (!$conn->commit()) {
                throw new Exception("Gagal commit transaksi: " . $conn->error);
            }
            
            // Tutup statement
            $stmt_transaksi->close();
            $stmt_detail->close();
            $stmt_update_stok->close();
            
            // Reset session setelah checkout
            $_SESSION['keranjang'] = [];
            
            // Refresh data produk dari database untuk mendapatkan stok terbaru
            $result_produk = $conn->query($sql_get_produk);
            $produk = [];
            if ($result_produk->num_rows > 0) {
                while ($row = $result_produk->fetch_assoc()) {
                    $produk[] = [
                        "id" => $row['id'],
                        "nama" => $row['nama_produk'],
                        "harga" => $row['harga'],
                        "ukuran" => $row['ukuran'],
                        "stok" => $row['stok'],
                        "icon" => $row['icon'] ?: '📦' // Fallback icon
                    ];
                }
            }
            
            // Reset stok temporary sesuai stok database terbaru
            $_SESSION['stok_temporary'] = [];
            foreach ($produk as $p) {
                $_SESSION['stok_temporary'][$p['id']] = $p['stok'];
            }
            
            $pesan = "✅ Checkout berhasil! Transaksi #$transaksi_id telah disimpan ke database. 🎉";
            $pesan_type = "success";
            
        } catch (Exception $e) {
            if (isset($conn) && method_exists($conn, 'rollback')) {
                $conn->rollback();
            }
            $pesan = "❌ Gagal checkout: " . $e->getMessage();
            $pesan_type = "error";
            
            if (isset($stmt_transaksi)) $stmt_transaksi->close();
            if (isset($stmt_detail)) $stmt_detail->close();
            if (isset($stmt_update_stok)) $stmt_update_stok->close();
        }
    } else {
        $pesan = "❌ Keranjang kosong! Tambahkan produk terlebih dahulu.";
        $pesan_type = "error";
    }
}

// ============================================
// HITUNG TOTAL KERANJANG
// ============================================
$total_keranjang = 0;
if (isset($_SESSION['keranjang']) && is_array($_SESSION['keranjang'])) {
    foreach ($_SESSION['keranjang'] as $item) {
        if (isset($item['harga']) && isset($item['jumlah'])) {
            $total_keranjang += ($item['harga'] * $item['jumlah']);
        }
    }
}

// ============================================
// TAMPILAN HTML (DENGAN SEMUA GAMBAR/ICON)
// ============================================
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu - Kantin Sehat</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            color: #333;
            min-height: 100vh;
        }
        
        .header {
            background: linear-gradient(135deg, #4CAF50, #2E7D32);
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .header-left h1 {
            font-size: 28px;
            margin-bottom: 5px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        
        .header-left p {
            font-size: 16px;
            opacity: 0.9;
        }
        
        .user-info {
            background: rgba(255,255,255,0.2);
            padding: 12px 25px;
            border-radius: 50px;
            font-weight: bold;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.3);
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .btn-logout {
            background: #ff4444;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-logout:hover {
            background: #cc0000;
            transform: translateY(-2px);
        }
        
        .btn-reset {
            background: #ff9800;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-reset:hover {
            background: #f57c00;
            transform: translateY(-2px);
        }
        
        .container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .welcome {
            text-align: center;
            margin: 30px 0;
            color: #333;
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .welcome h2 {
            color: #2E7D32;
            margin-bottom: 10px;
            font-size: 32px;
        }
        
        .success-message {
            background: linear-gradient(135deg, #d1ecf1, #a8e6cf);
            color: #0c5460;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            text-align: center;
            border-left: 5px solid #4CAF50;
            font-size: 18px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        
        .error-message {
            background: linear-gradient(135deg, #f8d7da, #ffaaa5);
            color: #721c24;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            text-align: center;
            border-left: 5px solid #ff4444;
            font-size: 18px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        
        .warning-message {
            background: linear-gradient(135deg, #fff3cd, #ffd3b6);
            color: #856404;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            text-align: center;
            border-left: 5px solid #ff9800;
            font-size: 18px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        
        .cart-summary {
            background: white;
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            margin-bottom: 40px;
            border: 3px solid #4CAF50;
            position: relative;
            overflow: hidden;
        }
        
        .cart-summary::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, #4CAF50, #2E7D32);
        }
        
        .cart-title {
            color: #2E7D32;
            margin-bottom: 25px;
            font-size: 28px;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .cart-items {
            min-height: 100px;
            margin-bottom: 25px;
        }
        
        .cart-item {
            padding: 15px;
            border-bottom: 2px solid #e0e0e0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s;
            border-radius: 10px;
        }
        
        .cart-item:hover {
            background: #f9f9f9;
            transform: translateX(5px);
        }
        
        .item-info {
            display: flex;
            align-items: center;
            gap: 15px;
            font-size: 18px;
        }
        
        .item-info span:first-child {
            font-size: 24px; /* Ukuran emoji lebih besar */
        }
        
        .item-quantity {
            background: linear-gradient(135deg, #4CAF50, #2E7D32);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 16px;
            font-weight: bold;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
        
        .btn-hapus {
            background: #ff4444;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-hapus:hover {
            background: #cc0000;
            transform: scale(1.05);
        }
        
        .total-box {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            padding: 25px;
            border-radius: 15px;
            font-size: 28px;
            font-weight: bold;
            text-align: center;
            color: #e74c3c;
            border: 3px solid #ddd;
            margin: 20px 0;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .btn-checkout {
            background: linear-gradient(135deg, #27ae60, #2E7D32);
            color: white;
            border: none;
            padding: 20px;
            width: 100%;
            border-radius: 12px;
            cursor: pointer;
            font-size: 22px;
            font-weight: bold;
            margin-top: 20px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            box-shadow: 0 5px 15px rgba(39, 174, 96, 0.3);
        }
        
        .btn-checkout:hover {
            background: linear-gradient(135deg, #219653, #1B5E20);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(39, 174, 96, 0.4);
        }
        
        .btn-checkout:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        .products-title {
            text-align: center;
            margin: 40px 0 30px;
            color: #2E7D32;
            font-size: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
        }
        
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 30px;
            margin-top: 20px;
        }
        
        .product-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            text-align: center;
            box-shadow: 0 12px 25px rgba(0,0,0,0.15);
            transition: all 0.3s;
            border: 2px solid #e0e0e0;
            position: relative;
            overflow: hidden;
        }
        
        .product-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            border-color: #4CAF50;
        }
        
        .product-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, #4CAF50, #2196F3);
        }
        
        .product-icon {
            font-size: 80px;
            margin-bottom: 20px;
            display: block;
            transition: transform 0.3s;
        }
        
        .product-card:hover .product-icon {
            transform: scale(1.2) rotate(5deg);
        }
        
        .product-name {
            color: #2c3e50;
            font-size: 24px;
            font-weight: bold;
            margin: 20px 0;
            min-height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .product-price {
            color: #e74c3c;
            font-size: 28px;
            font-weight: bold;
            margin: 20px 0;
            background: #f9f9f9;
            padding: 15px;
            border-radius: 10px;
            border: 2px dashed #e74c3c;
        }
        
        .product-size {
            background: linear-gradient(135deg, #ecf0f1, #dfe6e9);
            padding: 12px;
            border-radius: 10px;
            color: #7f8c8d;
            margin: 20px 0;
            font-size: 16px;
            font-weight: bold;
        }
        
        .product-stock {
            background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
            padding: 10px 15px;
            border-radius: 8px;
            color: #2e7d32;
            font-size: 16px;
            margin: 15px 0;
            font-weight: bold;
            border: 2px solid #a5d6a7;
        }
        
        .product-stock.habis {
            background: linear-gradient(135deg, #ffebee, #ffcdd2);
            color: #c62828;
            border-color: #ef9a9a;
        }
        
        .quantity-control {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            margin: 20px 0;
        }
        
        .qty-btn {
            background: linear-gradient(135deg, #4CAF50, #2E7D32);
            color: white;
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 24px;
            font-weight: bold;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .qty-btn:hover {
            background: linear-gradient(135deg, #388E3C, #1B5E20);
            transform: scale(1.1);
        }
        
        .qty-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
        }
        
        .qty-input {
            width: 70px;
            text-align: center;
            padding: 10px;
            border: 3px solid #4CAF50;
            border-radius: 8px;
            font-size: 20px;
            font-weight: bold;
            background: #f9f9f9;
        }
        
        .btn-pilih {
            background: linear-gradient(135deg, #4CAF50, #2E7D32);
            color: white;
            border: none;
            padding: 18px;
            width: 100%;
            border-radius: 12px;
            cursor: pointer;
            font-size: 20px;
            font-weight: bold;
            margin-top: 20px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            box-shadow: 0 5px 15px rgba(76, 175, 80, 0.3);
        }
        
        .btn-pilih:hover:not(:disabled) {
            background: linear-gradient(135deg, #388E3C, #1B5E20);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(76, 175, 80, 0.4);
        }
        
        .btn-pilih:disabled {
            background: linear-gradient(135deg, #ccc, #999);
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        .empty-cart {
            text-align: center;
            padding: 40px;
            color: #7f8c8d;
            font-size: 20px;
            background: #f9f9f9;
            border-radius: 15px;
            border: 3px dashed #ddd;
        }
        
        .stok-info {
            font-size: 14px;
            color: #666;
            margin-top: 10px;
            font-style: italic;
        }
        
        .reset-section {
            text-align: center;
            margin: 25px 0;
        }
        
        .reset-info {
            background: linear-gradient(135deg, #fff3cd, #ffeaa7);
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 15px;
            color: #856404;
            font-size: 16px;
            border: 2px solid #ffd54f;
        }
        
        .db-status {
            background: linear-gradient(135deg, #e3f2fd, #bbdefb);
            padding: 15px;
            border-radius: 12px;
            margin: 15px 0;
            text-align: center;
            color: #1565c0;
            font-size: 16px;
            font-weight: bold;
            border: 2px solid #90caf9;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                text-align: center;
                gap: 15px;
            }
            
            .user-info {
                flex-direction: column;
                width: 100%;
                gap: 10px;
            }
            
            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            }
            
            .product-icon {
                font-size: 60px;
            }
            
            .product-name {
                font-size: 20px;
            }
            
            .product-price {
                font-size: 24px;
            }
            
            .cart-title, .products-title {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <!-- Header dengan Emoji -->
    <div class="header">
        <div class="header-left">
            <h1>🛒 KANTIN SEHAT 🏪</h1>
            <p>Selamat belanja! 😊 Makan minum sehat untuk hidup sehat! 🥗</p>
        </div>
        <div class="user-info">
            👤 <?php echo htmlspecialchars($_SESSION['username']); ?>
            <form method="POST" style="display: inline;">
                <button type="submit" name="reset_stok" class="btn-reset">🔄 Reset Stok</button>
            </form>
            <a href="logout.php" style="text-decoration: none;">
                <button class="btn-logout">🚪 Keluar</button>
            </a>
        </div>
    </div>
    
    <div class="container">
        <!-- Pesan Selamat Datang dengan Emoji -->
        <div class="welcome">
            <h2>Selamat datang, <?php echo htmlspecialchars($_SESSION['username']); ?>! 👋</h2>
            <p style="font-size: 18px; color: #666;">Pilih produk yang Anda inginkan dari daftar di bawah ini: 👇</p>
        </div>
    
        
        <!-- Pesan dengan Emoji -->
        <?php if(isset($pesan)): ?>
            <div class="<?php echo ($pesan_type == 'error') ? 'error-message' : (($pesan_type == 'warning') ? 'warning-message' : 'success-message'); ?>">
                <?php echo $pesan; ?>
            </div>
        <?php endif; ?>
        
        <!-- Keranjang Belanja dengan Emoji -->
        <div class="cart-summary">
            <h2 class="cart-title">🛍️ KERANJANG BELANJA (<?php echo count($_SESSION['keranjang']); ?> item)</h2>
            
            <div class="cart-items">
                <?php if(count($_SESSION['keranjang']) > 0): ?>
                    <?php foreach($_SESSION['keranjang'] as $index => $item): ?>
                        <?php if(isset($item['nama']) && isset($item['harga']) && isset($item['jumlah'])): ?>
                            <div class="cart-item">
                                <div class="item-info">
                                    <span><?php echo isset($item['icon']) ? $item['icon'] : '📦'; ?></span>
                                    <span style="font-weight: bold;"><?php echo htmlspecialchars($item['nama']); ?></span>
                                    <span class="item-quantity">x<?php echo $item['jumlah']; ?></span>
                                </div>
                                <div>
                                    <span style="margin-right: 20px; font-weight: bold; font-size: 18px;">Rp <?php echo number_format($item['harga'] * $item['jumlah'], 0, ',', '.'); ?></span>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="index" value="<?php echo $index; ?>">
                                        <button type="submit" name="hapus_item" class="btn-hapus">🗑️ Hapus</button>
                                    </form>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-cart">
                        <p>😴 Keranjang belanja kosong</p>
                        <p>📝 Pilih produk dari bawah ya!</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <?php if($total_keranjang > 0): ?>
                <div class="total-box">
                    💰 TOTAL: Rp <?php echo number_format($total_keranjang, 0, ',', '.'); ?>
                </div>
                
                <!-- Tombol Checkout dengan Emoji -->
                <form method="POST">
                    <button type="submit" name="checkout" class="btn-checkout">
                        💾 CHECKOUT & SIMPAN KE DATABASE 
                        <span style="background: white; color: #27ae60; padding: 5px 15px; border-radius: 20px; font-size: 18px;">
                            (<?php 
                                $total_item = 0;
                                foreach($_SESSION['keranjang'] as $item) {
                                    if (isset($item['jumlah'])) {
                                        $total_item += $item['jumlah'];
                                    }
                                }
                                echo $total_item;
                            ?> item)
                        </span>
                    </button>
                </form>
            <?php endif; ?>
        </div>
        
        <!-- Daftar Produk dengan Emoji -->
        <h2 class="products-title">📋 PRODUK TERSEDIA 🛒</h2>
        
        <div class="products-grid">
            <?php foreach($produk as $item): 
                $stok_tersedia = isset($_SESSION['stok_temporary'][$item['id']]) ? $_SESSION['stok_temporary'][$item['id']] : $item['stok'];
                $stok_asli = $item['stok'];
            ?>
                <div class="product-card">
                    <!-- Icon Emoji -->
                    <div class="product-icon"><?php echo $item['icon']; ?></div>
                    
                    <div class="product-name"><?php echo htmlspecialchars($item['nama']); ?></div>
                    
                    <div class="product-price">💰 Rp <?php echo number_format($item['harga'], 0, ',', '.'); ?></div>
                    
                    <div class="product-size">📏 Ukuran: <?php echo htmlspecialchars($item['ukuran']); ?></div>
                    
                    <div class="product-stock <?php echo $stok_tersedia == 0 ? 'habis' : ''; ?>">
                        <?php if($stok_tersedia == 0): ?>
                            ❌ Stok Habis
                        <?php else: ?>
                            📦 Stok tersedia: <?php echo $stok_tersedia; ?>/<?php echo $stok_asli; ?>
                        <?php endif; ?>
                    </div>
                    
                    <form method="POST">
                        <input type="hidden" name="produk_id" value="<?php echo $item['id']; ?>">
                        
                        <div class="quantity-control">
                            <button type="button" class="qty-btn" onclick="ubahJumlah(this, -1)" <?php echo $stok_tersedia == 0 ? 'disabled' : ''; ?>>➖</button>
                            <input type="number" name="jumlah" class="qty-input" value="1" min="1" max="<?php echo $stok_tersedia; ?>" <?php echo $stok_tersedia == 0 ? 'disabled' : ''; ?>>
                            <button type="button" class="qty-btn" onclick="ubahJumlah(this, 1)" <?php echo $stok_tersedia == 0 ? 'disabled' : ''; ?>>➕</button>
                        </div>
                        
                        <button type="submit" name="pilih" class="btn-pilih" <?php echo $stok_tersedia == 0 ? 'disabled' : ''; ?>>
                            <?php if($stok_tersedia == 0): ?>
                                ❌ HABIS
                            <?php else: ?>
                                🛒 TAMBAH KE KERANJANG
                            <?php endif; ?>
                        </button>
                        
                        <?php if($stok_tersedia > 0): ?>
                            <div class="stok-info">
                                📝 Maksimal: <?php echo $stok_tersedia; ?> pcs dari stok total <?php echo $stok_asli; ?> pcs
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script>
        // Fungsi untuk mengubah jumlah dengan animasi
        function ubahJumlah(button, change) {
            let input = button.parentNode.querySelector('.qty-input');
            let currentValue = parseInt(input.value);
            let min = parseInt(input.min);
            let max = parseInt(input.max);
            
            let newValue = currentValue + change;
            if (newValue >= min && newValue <= max) {
                // Efek animasi
                input.style.transform = 'scale(1.1)';
                setTimeout(() => {
                    input.style.transform = 'scale(1)';
                }, 150);
                
                input.value = newValue;
            }
        }
        
        // Validasi input jumlah
        document.querySelectorAll('.qty-input').forEach(input => {
            input.addEventListener('change', function() {
                let max = parseInt(this.max);
                let min = parseInt(this.min);
                let value = parseInt(this.value);
                
                if (value > max) this.value = max;
                if (value < min) this.value = min;
                if (isNaN(value)) this.value = min;
                
                // Efek animasi
                this.style.transform = 'scale(1.1)';
                setTimeout(() => {
                    this.style.transform = 'scale(1)';
                }, 150);
            });
            
            input.addEventListener('focus', function() {
                this.style.borderColor = '#2E7D32';
                this.style.boxShadow = '0 0 10px rgba(46, 125, 50, 0.3)';
            });
            
            input.addEventListener('blur', function() {
                this.style.borderColor = '#4CAF50';
                this.style.boxShadow = 'none';
            });
        });
        
        // Efek hover untuk semua tombol
        document.querySelectorAll('button').forEach(button => {
            button.addEventListener('mouseenter', function() {
                this.style.cursor = 'pointer';
            });
        });
        
        // Animasi saat halaman dimuat
        document.addEventListener('DOMContentLoaded', function() {
            const productCards = document.querySelectorAll('.product-card');
            productCards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
</body>
</html>