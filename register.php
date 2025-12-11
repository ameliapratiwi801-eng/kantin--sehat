<?php
session_start();
include 'koneksi.php';

$sql = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) UNIQUE,
    password VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
mysqli_query($koneksi, $sql);

$error = "";
$success = "";

// Jika tombol register ditekan
if (isset($_POST['register'])) {
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validasi
    if (empty($username) || empty($password)) {
        $error = "❌ Username dan password harus diisi!";
    } elseif ($password !== $confirm_password) {
        $error = "❌ Password tidak sama!";
    } elseif (strlen($password) < 3) {
        $error = "❌ Password minimal 3 karakter!";
    } else {
        // Cek apakah username sudah ada
        $cek = mysqli_query($koneksi, "SELECT * FROM users WHERE username='$username'");
        
        if (mysqli_num_rows($cek) > 0) {
            $error = "❌ Username sudah digunakan!";
        } else {
            // Simpan ke database (password disimpan plain text untuk sederhana)
            $simpan = mysqli_query($koneksi, "INSERT INTO users (username, password) 
                       VALUES ('$username', '$password')");
            
            if ($simpan) {
                $success = "✅ Pendaftaran berhasil! Silakan login.";
            } else {
                $error = "❌ Gagal mendaftar. Coba lagi!";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Daftar Akun - Kantin Sehat</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Arial', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        
        .register-box {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.3);
            width: 400px;
            text-align: center;
        }
        
        .logo {
            font-size: 50px;
            color: #4CAF50;
            margin-bottom: 20px;
        }
        
        h2 {
            color: #333;
            margin-bottom: 10px;
        }
        
        p {
            color: #666;
            margin-bottom: 30px;
        }
        
        .input-group {
            margin-bottom: 20px;
            text-align: left;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-weight: bold;
        }
        
        input {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 10px;
            font-size: 16px;
        }
        
        input:focus {
            border-color: #4CAF50;
            outline: none;
        }
        
        .btn-register {
            background: #4CAF50;
            color: white;
            border: none;
            padding: 15px;
            width: 100%;
            border-radius: 10px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 10px;
        }
        
        .btn-register:hover {
            background: #45a049;
        }
        
        .error-box {
            background: #ffebee;
            color: #c62828;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #ffcdd2;
        }
        
        .success-box {
            background: #d4edda;
            color: #155724;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
        }
        
        .login-link {
            margin-top: 20px;
            padding: 15px;
            background: #e3f2fd;
            border-radius: 10px;
        }
        
        .btn-login {
            background: #2196F3;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            display: inline-block;
            margin-top: 10px;
            cursor: pointer;
        }
        
        .rules {
            margin-top: 20px;
            padding: 10px;
            background: #fff9c4;
            border-radius: 8px;
            font-size: 14px;
            text-align: left;
        }
    </style>
</head>
<body>
    <div class="register-box">
        <div class="logo">📝</div>
        <h2>DAFTAR AKUN BARU</h2>
        <p>Buat akun untuk belanja di Kantin Sehat</p>
        
        <?php if(!empty($error)): ?>
            <div class="error-box">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if(!empty($success)): ?>
            <div class="success-box">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="input-group">
                <label>👤 Username:</label>
                <input type="text" name="username" 
                       placeholder="Masukkan username" required>
            </div>
            
            <div class="input-group">
                <label>🔒 Password:</label>
                <input type="password" name="password" 
                       placeholder="Masukkan password" required>
            </div>
            
            <div class="input-group">
                <label>🔁 Ulangi Password:</label>
                <input type="password" name="confirm_password" 
                       placeholder="Ketik ulang password" required>
            </div>
            
            <button type="submit" name="register" class="btn-register">
                📋 DAFTAR SEKARANG
            </button>
        </form>
        
        <div class="login-link">
            <p>Sudah punya akun?</p>
            <a href="login.php">
                <button class="btn-login">🔑 LOGIN DISINI</button>
            </a>
        </div>
    </div>
</body>
</html>