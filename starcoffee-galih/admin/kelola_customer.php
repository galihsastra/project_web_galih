<?php
session_start();
include "../koneksi.php";

// Cek apakah admin sudah login
if (!isset($_SESSION['admin_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    mysqli_query($koneksi, "DELETE FROM customer WHERE id_customer = $id");
    header('Location: kelola_customer.php?success=delete');
    exit;
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id_customer']) ? (int)$_POST['id_customer'] : 0;
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $nama_customer = mysqli_real_escape_string($koneksi, $_POST['nama_customer']);
    $email = mysqli_real_escape_string($koneksi, $_POST['email']);
    $telepon = mysqli_real_escape_string($koneksi, $_POST['telepon']);
    $alamat = mysqli_real_escape_string($koneksi, $_POST['alamat']);
    $password = $_POST['password'];
    
    if ($id > 0) {
        // Update
        if (!empty($password)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $sql = "UPDATE customer SET 
                    username='$username', 
                    nama_customer='$nama_customer',
                    email='$email', 
                    telepon='$telepon', 
                    alamat='$alamat',
                    password='$hashed_password' 
                    WHERE id_customer=$id";
        } else {
            $sql = "UPDATE customer SET 
                    username='$username',
                    nama_customer='$nama_customer', 
                    email='$email', 
                    telepon='$telepon', 
                    alamat='$alamat' 
                    WHERE id_customer=$id";
        }
    } else {
        // Insert - password wajib diisi
        if (empty($password)) {
            header('Location: kelola_customer.php?error=password_required');
            exit;
        }
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $sql = "INSERT INTO customer (username, nama_customer, email, telepon, alamat, password) 
                VALUES ('$username', '$nama_customer', '$email', '$telepon', '$alamat', '$hashed_password')";
    }
    
    if (mysqli_query($koneksi, $sql)) {
        header('Location: kelola_customer.php?success=' . ($id > 0 ? 'update' : 'add'));
        exit;
    } else {
        header('Location: kelola_customer.php?error=query');
        exit;
    }
}

// Get Edit Data
$edit_data = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $result = mysqli_query($koneksi, "SELECT * FROM customer WHERE id_customer = $id");
    $edit_data = mysqli_fetch_assoc($result);
}

// Get All Customers
$customers = mysqli_query($koneksi, "SELECT * FROM customer ORDER BY id_customer DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Customer - SANO'S COFFEE</title>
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
            background: #f5f7fa;
        }
        
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: 260px;
            background: linear-gradient(135deg, hsl(166, 56%, 18%) 0%, hsl(166, 80%, 25%) 100%);
            padding: 20px;
            color: white;
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 20px 0;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 20px;
        }
        
        .sidebar-header h2 {
            font-family: "Saira", sans-serif;
            font-size: 1.5rem;
        }
        
        .sidebar-menu {
            list-style: none;
        }
        
        .sidebar-menu li {
            margin-bottom: 5px;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 15px;
            color: white;
            text-decoration: none;
            border-radius: 10px;
            transition: all 0.3s ease;
        }
        
        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: rgba(255,255,255,0.15);
        }
        
        .main-content {
            margin-left: 260px;
            padding: 30px;
        }
        
        .top-bar {
            background: white;
            padding: 20px 30px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            border: none;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: hsl(166, 80%, 40%);
            color: white;
        }
        
        .btn-primary:hover {
            background: hsl(166, 78%, 35%);
            transform: translateY(-2px);
        }
        
        .btn-danger {
            background: #e74c3c;
            color: white;
        }
        
        .btn-warning {
            background: #f39c12;
            color: white;
        }
        
        .btn-sm {
            padding: 6px 12px;
            font-size: 0.85rem;
        }
        
        .card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            outline: none;
            border-color: hsl(166, 80%, 40%);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        thead {
            background: #f8f9fa;
        }
        
        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #f0f0f0;
        }
        
        th {
            font-weight: 600;
            color: #666;
        }
        
        tbody tr:hover {
            background: #f8f9fa;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .password-note {
            font-size: 0.85rem;
            color: #666;
            font-style: italic;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h2>SANO'S COFFEE</h2>
            <p>Admin Panel</p>
        </div>
        
        <ul class="sidebar-menu">
            <li><a href="dashboard.php"><i class="ri-dashboard-line"></i><span>Dashboard</span></a></li>
            <li><a href="kelola_produk.php"><i class="ri-cup-line"></i><span>Kelola Produk</span></a></li>
            <li><a href="kelola_pesanan.php"><i class="ri-shopping-cart-line"></i><span>Kelola Pesanan</span></a></li>
            <li><a href="kelola_customer.php" class="active"><i class="ri-user-line"></i><span>Kelola Customer</span></a></li>
            <li><a href="laporan.php"><i class="ri-file-chart-line"></i><span>Laporan</span></a></li>
            <li><a href="../index.php" target="_blank"><i class="ri-home-line"></i><span>Lihat Website</span></a></li>
        </ul>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="top-bar">
            <h1>Kelola Customer</h1>
            <a href="logout.php" class="btn btn-danger">
                <i class="ri-logout-box-line"></i> Logout
            </a>
        </div>
        
        <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">
            <i class="ri-checkbox-circle-fill"></i>
            <?php
            if ($_GET['success'] == 'add') echo 'Customer berhasil ditambahkan!';
            if ($_GET['success'] == 'update') echo 'Customer berhasil diupdate!';
            if ($_GET['success'] == 'delete') echo 'Customer berhasil dihapus!';
            ?>
        </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-error">
            <i class="ri-error-warning-fill"></i>
            <?php
            if ($_GET['error'] == 'password_required') echo 'Password wajib diisi untuk customer baru!';
            if ($_GET['error'] == 'query') echo 'Terjadi kesalahan saat menyimpan data!';
            ?>
        </div>
        <?php endif; ?>
        
        <!-- Form Add/Edit -->
        <div class="card">
            <h2 style="margin-bottom: 20px;">
                <i class="ri-user-add-line"></i>
                <?= $edit_data ? 'Edit Customer' : 'Tambah Customer Baru' ?>
            </h2>
            <form method="POST">
                <?php if ($edit_data): ?>
                <input type="hidden" name="id_customer" value="<?= $edit_data['id_customer'] ?>">
                <?php endif; ?>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Username <span style="color:red;">*</span></label>
                        <input type="text" name="username" class="form-control" 
                               value="<?= $edit_data['username'] ?? '' ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Nama Lengkap <span style="color:red;">*</span></label>
                        <input type="text" name="nama_customer" class="form-control" 
                               value="<?= $edit_data['nama_customer'] ?? '' ?>" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control" 
                               value="<?= $edit_data['email'] ?? '' ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>No. Telepon</label>
                        <input type="tel" name="telepon" class="form-control" 
                               value="<?= $edit_data['telepon'] ?? '' ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Alamat</label>
                    <textarea name="alamat" class="form-control" rows="3"><?= $edit_data['alamat'] ?? '' ?></textarea>
                </div>
                
                <div class="form-group">
                    <label>Password <?= $edit_data ? '' : '<span style="color:red;">*</span>' ?></label>
                    <input type="password" name="password" class="form-control" 
                           <?= $edit_data ? '' : 'required' ?>>
                    <?php if ($edit_data): ?>
                    <div class="password-note">* Kosongkan jika tidak ingin mengubah password</div>
                    <?php endif; ?>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="ri-save-line"></i> <?= $edit_data ? 'Update Customer' : 'Tambah Customer' ?>
                </button>
                <?php if ($edit_data): ?>
                <a href="kelola_customer.php" class="btn btn-warning">
                    <i class="ri-close-line"></i> Batal
                </a>
                <?php endif; ?>
            </form>
        </div>
        
        <!-- Table Customers -->
        <div class="card">
            <h2 style="margin-bottom: 20px;">
                <i class="ri-group-line"></i> Daftar Customer
            </h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Nama Lengkap</th>
                        <th>Email</th>
                        <th>No. Telp</th>
                        <th>Alamat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($customers) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($customers)): ?>
                        <tr>
                            <td>#<?= $row['id_customer'] ?></td>
                            <td><?= htmlspecialchars($row['username']) ?></td>
                            <td><?= htmlspecialchars($row['nama_customer'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($row['email'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($row['telepon'] ?? '-') ?></td>
                            <td><?= htmlspecialchars(substr($row['alamat'] ?? '-', 0, 30)) ?><?= strlen($row['alamat'] ?? '') > 30 ? '...' : '' ?></td>
                            <td>
                                <a href="?edit=<?= $row['id_customer'] ?>" class="btn btn-warning btn-sm">
                                    <i class="ri-edit-line"></i> Edit
                                </a>
                                <a href="?delete=<?= $row['id_customer'] ?>" 
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('Yakin hapus customer ini?')">
                                    <i class="ri-delete-bin-line"></i> Hapus
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 30px; color: #999;">
                                <i class="ri-inbox-line" style="font-size: 2rem;"></i><br>
                                Belum ada data customer
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>