<?php
session_start();
include "koneksi.php";

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    $nama_lengkap = trim($_POST['nama_lengkap']);
    $no_telp = trim($_POST['no_telp'] ?? '');
    $alamat = trim($_POST['alamat'] ?? ''); // PERBAIKAN: Tambah alamat
    
    // Validasi
    if (empty($username) || empty($email) || empty($password) || empty($nama_lengkap)) {
        $error = "Semua field harus diisi!";
    } elseif ($password !== $confirm_password) {
        $error = "Password dan konfirmasi password tidak cocok!";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter!";
    } else {
        // Cek apakah username sudah ada
        $check_sql = "SELECT id_customer FROM customer WHERE username = ? OR email = ?";
        $stmt = mysqli_prepare($koneksi, $check_sql);
        mysqli_stmt_bind_param($stmt, "ss", $username, $email);
        mysqli_stmt_execute($stmt);
        $check_result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($check_result) > 0) {
            $error = "Username atau email sudah terdaftar!";
        } else {
            // PERBAIKAN: Sesuaikan urutan dan tipe parameter
            // SQL: username, email, password, nama_customer, telepon, alamat
            $insert_sql = "INSERT INTO customer (username, email, password, nama_customer, telepon, alamat, created_at) 
                          VALUES (?, ?, ?, ?, ?, ?, NOW())";
            $stmt = mysqli_prepare($koneksi, $insert_sql);
            
            // PERBAIKAN: Tipe 'ssssss' untuk 6 string
            mysqli_stmt_bind_param($stmt, "ssssss", $username, $email, $password, $nama_lengkap, $no_telp, $alamat);
            
            if (mysqli_stmt_execute($stmt)) {
                $success = "Registrasi berhasil! Silakan login.";
                // Auto redirect setelah 2 detik
                header("refresh:2;url=login.php");
            } else {
                $error = "Registrasi gagal: " . mysqli_error($koneksi);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - SASTRA COFFEE</title>
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.3.0/fonts/remixicon.css" rel="stylesheet">
    <style>
        @import url("https://fonts.googleapis.com/css2?family=Montserrat:wght@100..900&family=Saira:wght@100..900&display=swap");
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: "Montserrat", sans-serif;
            background: linear-gradient(135deg, hsl(166, 56%, 18%) 0%, hsl(166, 80%, 25%) 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .register-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            width: 100%;
            max-width: 500px;
            margin: 20px 0;
        }
        
        .register-header {
            background: linear-gradient(135deg, hsl(166, 80%, 40%) 0%, hsl(166, 78%, 38%) 100%);
            padding: 40px 30px;
            text-align: center;
            color: white;
        }
        
        .register-header h1 {
            font-family: "Saira", sans-serif;
            font-size: 2rem;
            margin-bottom: 10px;
        }
        
        .register-header p {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .register-body {
            padding: 40px 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .input-wrapper {
            position: relative;
        }
        
        .input-wrapper i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
            font-size: 1.1rem;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px 12px 45px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            outline: none;
            border-color: hsl(166, 80%, 40%);
            box-shadow: 0 0 0 3px rgba(22, 160, 133, 0.1);
        }
        
        .alert {
            padding: 12px 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-danger {
            background: #ffe5e5;
            color: #d32f2f;
            border-left: 4px solid #d32f2f;
        }
        
        .alert-success {
            background: #e8f5e9;
            color: #2e7d32;
            border-left: 4px solid #2e7d32;
        }
        
        .btn-register {
            width: 100%;
            padding: 14px;
            background: hsl(166, 80%, 40%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-register:hover {
            background: hsl(166, 78%, 38%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(22, 160, 133, 0.4);
        }
        
        .form-footer {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #e0e0e0;
        }
        
        .form-footer a {
            color: hsl(166, 80%, 40%);
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .form-footer a:hover {
            color: hsl(166, 78%, 38%);
            text-decoration: underline;
        }
        
        @media (max-width: 480px) {
            .register-container {
                max-width: 100%;
            }
            
            .register-header h1 {
                font-size: 1.5rem;
            }
            
            .register-body {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-header">
            <h1>Create Account</h1>
            <p>Join SASTRA COFFEE family</p>
        </div>
        
        <div class="register-body">
            <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="ri-error-warning-fill"></i>
                <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="ri-checkbox-circle-fill"></i>
                <?= htmlspecialchars($success) ?>
            </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="nama_lengkap">Full Name</label>
                    <div class="input-wrapper">
                        <i class="ri-user-3-line"></i>
                        <input type="text" id="nama_lengkap" name="nama_lengkap" class="form-control" 
                               placeholder="Enter your full name" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="username">Username</label>
                    <div class="input-wrapper">
                        <i class="ri-user-line"></i>
                        <input type="text" id="username" name="username" class="form-control" 
                               placeholder="Choose a username" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <div class="input-wrapper">
                        <i class="ri-mail-line"></i>
                        <input type="email" id="email" name="email" class="form-control" 
                               placeholder="Enter your email" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="alamat">Alamat</label>
                    <div class="input-wrapper">
                        <i class="ri-map-2-line"></i>
                        <input type="text" id="alamat" name="alamat" class="form-control" 
                               placeholder="Enter your address">
                    </div>
                </div>

                <div class="form-group">
                    <label for="no_telp">Phone Number</label>
                    <div class="input-wrapper">
                        <i class="ri-phone-line"></i>
                        <input type="tel" id="no_telp" name="no_telp" class="form-control" 
                               placeholder="Enter your phone number">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrapper">
                        <i class="ri-lock-line"></i>
                        <input type="password" id="password" name="password" class="form-control" 
                               placeholder="Create a password (min. 6 characters)" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <div class="input-wrapper">
                        <i class="ri-lock-line"></i>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" 
                               placeholder="Confirm your password" required>
                    </div>
                </div>
                
                <button type="submit" class="btn-register">
                    <i class="ri-user-add-line"></i> Register
                </button>
            </form>
            
            <div class="form-footer">
                <p>Already have an account? <a href="login.php">Login here</a></p>
            </div>
        </div>
    </div>
</body>
</html>