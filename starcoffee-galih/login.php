<?php
session_start();
include "koneksi.php";

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $login_type = $_POST['login_type']; // 'member' atau 'admin'
    
    if (empty($username) || empty($password)) {
        $error = "Username dan password harus diisi!";
    } else {
        if ($login_type === 'admin') {
            // Login Admin
            $sql = "SELECT * FROM admin WHERE username = ?";
            $stmt = mysqli_prepare($koneksi, $sql);
            mysqli_stmt_bind_param($stmt, "s", $username);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            if ($row = mysqli_fetch_assoc($result)) {
                // Verifikasi password (gunakan password_verify jika password di-hash)
                if ($password === $row['password']) {
                    $_SESSION['admin_id'] = $row['id'];
                    $_SESSION['admin_username'] = $row['username'];
                    $_SESSION['role'] = 'admin';
                    
                    // Redirect ke dashboard admin
                    header('Location: admin/dashboard.php');
                    exit;
                } else {
                    $error = "Password admin salah!";
                }
            } else {
                $error = "Admin tidak ditemukan!";
            }
        } else {
            // Login Member/Customer
            $sql = "SELECT * FROM customer WHERE username = ?";
            $stmt = mysqli_prepare($koneksi, $sql);
            mysqli_stmt_bind_param($stmt, "s", $username);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            if ($row = mysqli_fetch_assoc($result)) {
                // Verifikasi password
                if ($password === $row['password']) {
                    $_SESSION['customer_id'] = $row['id_customer'];
                    $_SESSION['username'] = $row['username'];
                    $_SESSION['role'] = 'customer';
                    
                    // Redirect ke halaman utama
                    header('Location: index.php');
                    exit;
                } else {
                    $error = "Password member salah!";
                }
            } else {
                $error = "Member tidak ditemukan!";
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
    <title>Login - SASTRA COFFEE</title>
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
        
        .login-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            width: 100%;
            max-width: 450px;
            animation: slideUp 0.5s ease;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .login-header {
            background: linear-gradient(135deg, hsl(166, 80%, 40%) 0%, hsl(166, 78%, 38%) 100%);
            padding: 40px 30px;
            text-align: center;
            color: white;
        }
        
        .login-header h1 {
            font-family: "Saira", sans-serif;
            font-size: 2rem;
            margin-bottom: 10px;
        }
        
        .login-header p {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .login-body {
            padding: 40px 30px;
        }
        
        .login-type-selector {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
        }
        
        .type-btn {
            flex: 1;
            padding: 12px;
            border: 2px solid hsl(166, 80%, 40%);
            background: white;
            color: hsl(166, 80%, 40%);
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .type-btn i {
            font-size: 1.2rem;
        }
        
        .type-btn.active {
            background: hsl(166, 80%, 40%);
            color: white;
        }
        
        .type-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(22, 160, 133, 0.3);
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
            animation: shake 0.5s ease;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-10px); }
            75% { transform: translateX(10px); }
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
        
        .btn-login {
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
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .btn-login:hover {
            background: hsl(166, 78%, 38%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(22, 160, 133, 0.4);
        }
        
        .btn-login:active {
            transform: translateY(0);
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
        
        .back-home {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: #666;
            text-decoration: none;
            margin-top: 15px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }
        
        .back-home:hover {
            color: hsl(166, 80%, 40%);
        }
        
        .admin-note {
            background: #fff9e6;
            border-left: 4px solid #ffa726;
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 0.85rem;
            color: #666;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .admin-note i {
            color: #ffa726;
            font-size: 1.2rem;
        }
        
        @media (max-width: 480px) {
            .login-container {
                max-width: 100%;
            }
            
            .login-header h1 {
                font-size: 1.5rem;
            }
            
            .login-body {
                padding: 30px 20px;
            }
            
            .type-btn {
                font-size: 0.85rem;
                padding: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h1>SASTRA COFFEE</h1>
            <p>Sign in to your account</p>
        </div>
        
        <div class="login-body">
            <!-- Login Type Selector -->
            <div class="login-type-selector">
                <button type="button" class="type-btn active" onclick="selectType('member')" id="btn-member">
                    <i class="ri-user-3-fill"></i> Member
                </button>
                <button type="button" class="type-btn" onclick="selectType('admin')" id="btn-admin">
                    <i class="ri-shield-star-fill"></i> Admin
                </button>
            </div>
            
            <!-- Admin Note (hanya muncul saat mode admin) -->
            <div class="admin-note" id="admin-note" style="display: none;">
                <i class="ri-shield-check-line"></i>
                <div>
                    <strong>Admin Access</strong><br>
                    Masukkan kredensial administrator untuk mengakses dashboard admin.
                </div>
            </div>
            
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
                <input type="hidden" name="login_type" id="login_type" value="member">
                
                <div class="form-group">
                    <label for="username">Username</label>
                    <div class="input-wrapper">
                        <i class="ri-user-line"></i>
                        <input type="text" id="username" name="username" class="form-control" 
                               placeholder="Enter your username" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrapper">
                        <i class="ri-lock-line"></i>
                        <input type="password" id="password" name="password" class="form-control" 
                               placeholder="Enter your password" required>
                    </div>
                </div>
                
                <button type="submit" class="btn-login">
                    <i class="ri-login-box-line"></i> Sign In
                </button>
            </form>
            
            <div class="form-footer" id="member-footer">
                <p>Don't have an account? <a href="register.php">Register here</a></p>
            </div>
            
            <div class="form-footer" id="admin-footer" style="display: none;">
                <p style="color: #999; font-size: 0.85rem;">
                    <i class="ri-information-line"></i> Admin access only
                </p>
            </div>
            
            <div style="text-align: center;">
                <a href="index.php" class="back-home">
                    <i class="ri-arrow-left-line"></i> Back to Home
                </a>
            </div>
        </div>
    </div>
    
    <script>
        function selectType(type) {
            const memberBtn = document.getElementById('btn-member');
            const adminBtn = document.getElementById('btn-admin');
            const loginTypeInput = document.getElementById('login_type');
            const memberFooter = document.getElementById('member-footer');
            const adminFooter = document.getElementById('admin-footer');
            const adminNote = document.getElementById('admin-note');
            
            if (type === 'member') {
                memberBtn.classList.add('active');
                adminBtn.classList.remove('active');
                loginTypeInput.value = 'member';
                memberFooter.style.display = 'block';
                adminFooter.style.display = 'none';
                adminNote.style.display = 'none';
            } else {
                adminBtn.classList.add('active');
                memberBtn.classList.remove('active');
                loginTypeInput.value = 'admin';
                memberFooter.style.display = 'none';
                adminFooter.style.display = 'block';
                adminNote.style.display = 'flex';
            }
        }
    </script>
</body>
</html>