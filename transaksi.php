<?php
session_start();

// CEK LOGIN
if (!isset($_SESSION['is_login']) || $_SESSION['is_login'] !== true) {
    header("Location: login.php");
    exit();
}

// CEK KERANJANG
if (!isset($_SESSION['keranjang']) || empty($_SESSION['keranjang'])) {
    header("Location: menu.php");
    exit();
}

// Hitung total
$total = 0;
foreach ($_SESSION['keranjang'] as $item) {
    $total += $item['harga'];
}

// Jika tombol selesai ditekan
if (isset($_POST['selesai'])) {
    $transaksi_berhasil = true;
    
    // Kosongkan keranjang
    unset($_SESSION['keranjang']);
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Transaksi - Kantin Sehat</title>
    <style>
        body {
            font-family: Arial;
            background: #f5f5f5;
            padding: 20px;
        }
        
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .header {
            background: #4CAF50;
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 20px;
        }
        
        .items {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
        }
        
        .item {
            padding: 10px;
            border-bottom: 1px solid #ddd;
            display: flex;
            justify-content: space-between;
        }
        
        .total {
            background: #ff9800;
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            font-size: 24px;
            font-weight: bold;
            margin: 20px 0;
        }
        
        .btn-selesai {
            background: #2196F3;
            color: white;
            border: none;
            padding: 15px;
            width: 100%;
            border-radius: 10px;
            font-size: 18px;
            cursor: pointer;
            margin: 20px 0;
        }
        
        .success {
            background: #4CAF50;
            color: white;
            padding: 30px;
            border-radius: 10px;
            text-align: center;
        }
        
        .btn-kembali {
            background: #9C27B0;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 5px;
            text-decoration: none;
            display: inline-block;
            margin: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if(isset($transaksi_berhasil)): ?>
            <!-- Transaksi Berhasil -->
            <div class="success">
                <h2>✅ TRANSAKSI BERHASIL!</h2>
                <p>Terima kasih telah berbelanja di Kantin Sehat</p>
                <p>Total: Rp <?php echo number_format($total, 0, ',', '.'); ?></p>
                <br>
                <a href="menu.php" class="btn-kembali">🛍️ Belanja Lagi</a>
                <a href="logout.php" class="btn-kembali">🚪 Keluar</a>
            </div>
        <?php else: ?>
            <!-- Form Transaksi -->
            <div class="header">
                <h2>💰 TRANSAKSI</h2>
                <p>Customer: <?php echo $_SESSION['username']; ?></p>
            </div>
            
            <h3>🛒 Barang yang dibeli:</h3>
            <div class="items">
                <?php foreach($_SESSION['keranjang'] as $item): ?>
                    <div class="item">
                        <span><?php echo $item['icon']; ?> <?php echo $item['nama']; ?></span>
                        <span>Rp <?php echo number_format($item['harga'], 0, ',', '.'); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="total">
                💰 TOTAL: Rp <?php echo number_format($total, 0, ',', '.'); ?>
            </div>
            
            <form method="POST">
                <button type="submit" name="selesai" class="btn-selesai">
                    ✅ SELESAI TRANSAKSI
                </button>
            </form>
            
            <a href="menu.php" style="text-align: center; display: block;">
                <button class="btn-kembali">🔙 Kembali ke Menu</button>
            </a>
        <?php endif; ?>
    </div>
</body>
</html>