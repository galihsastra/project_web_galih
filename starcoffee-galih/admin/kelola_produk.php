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
    
    // Get foto path before delete
    $get_foto = mysqli_query($koneksi, "SELECT foto_produk FROM produk WHERE id_produk = $id");
    $foto_data = mysqli_fetch_assoc($get_foto);
    
    // Delete foto file if exists
    if (!empty($foto_data['foto_produk']) && file_exists("../uploads/products/" . $foto_data['foto_produk'])) {
        unlink("../uploads/products/" . $foto_data['foto_produk']);
    }
    
    mysqli_query($koneksi, "DELETE FROM produk WHERE id_produk = $id");
    header('Location: kelola_produk.php?success=delete');
    exit;
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id_produk']) ? (int)$_POST['id_produk'] : 0;
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama_produk']);
    $harga = (float)$_POST['harga_produk'];
    $stok = (int)$_POST['jumlah_stok'];
    $identitas = mysqli_real_escape_string($koneksi, $_POST['identitas_produk']);
    
    // Handle foto upload
    $foto_name = '';
    $old_foto = isset($_POST['old_foto']) ? $_POST['old_foto'] : '';
    
    if (isset($_FILES['foto_produk']) && $_FILES['foto_produk']['error'] === 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $filename = $_FILES['foto_produk']['name'];
        $filetype = $_FILES['foto_produk']['type'];
        $filesize = $_FILES['foto_produk']['size'];
        
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (!in_array($ext, $allowed)) {
            header('Location: kelola_produk.php?error=invalid_type');
            exit;
        }
        
        if ($filesize > 5000000) { // 5MB
            header('Location: kelola_produk.php?error=file_size');
            exit;
        }
        
        // Create upload directory if not exists
        $upload_dir = "../uploads/products/";
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        // Generate unique filename
        $foto_name = 'product_' . time() . '_' . uniqid() . '.' . $ext;
        $upload_path = $upload_dir . $foto_name;
        
        if (move_uploaded_file($_FILES['foto_produk']['tmp_name'], $upload_path)) {
            // Delete old foto if exists
            if (!empty($old_foto) && file_exists($upload_dir . $old_foto)) {
                unlink($upload_dir . $old_foto);
            }
        } else {
            header('Location: kelola_produk.php?error=upload_failed');
            exit;
        }
    } else {
        // Keep old foto if no new upload
        $foto_name = $old_foto;
    }
    
    // Check if foto_produk column exists
    $check_column = mysqli_query($koneksi, "SHOW COLUMNS FROM produk LIKE 'foto_produk'");
    if (mysqli_num_rows($check_column) == 0) {
        // Add column if not exists
        mysqli_query($koneksi, "ALTER TABLE produk ADD COLUMN foto_produk VARCHAR(255) NULL AFTER identitas_produk");
    }
    
    if ($id > 0) {
        // Update
        $sql = "UPDATE produk SET 
                nama_produk='$nama', 
                harga_produk=$harga, 
                jumlah_stok=$stok, 
                identitas_produk='$identitas',
                foto_produk='$foto_name'
                WHERE id_produk=$id";
    } else {
        // Insert
        $sql = "INSERT INTO produk (nama_produk, harga_produk, jumlah_stok, identitas_produk, foto_produk) 
                VALUES ('$nama', $harga, $stok, '$identitas', '$foto_name')";
    }
    
    if (mysqli_query($koneksi, $sql)) {
        header('Location: kelola_produk.php?success=' . ($id > 0 ? 'update' : 'add'));
        exit;
    }
}

// Get Edit Data
$edit_data = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $result = mysqli_query($koneksi, "SELECT * FROM produk WHERE id_produk = $id");
    $edit_data = mysqli_fetch_assoc($result);
}

// Check if foto_produk column exists
$check_column = mysqli_query($koneksi, "SHOW COLUMNS FROM produk LIKE 'foto_produk'");
$has_foto_column = mysqli_num_rows($check_column) > 0;

// Get All Products
if ($has_foto_column) {
    $products = mysqli_query($koneksi, "SELECT * FROM produk ORDER BY id_produk DESC");
} else {
    $products = mysqli_query($koneksi, "SELECT *, '' as foto_produk FROM produk ORDER BY id_produk DESC");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Produk - SANO'S COFFEE</title>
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
        
        .file-upload-wrapper {
            position: relative;
            display: inline-block;
            width: 100%;
        }
        
        .file-upload-input {
            display: none;
        }
        
        .file-upload-label {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 15px;
            background: #f8f9fa;
            border: 2px dashed #e0e0e0;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .file-upload-label:hover {
            border-color: hsl(166, 80%, 40%);
            background: #e8f5f3;
        }
        
        .file-upload-label i {
            font-size: 1.5rem;
            color: hsl(166, 80%, 40%);
        }
        
        .file-info {
            display: flex;
            flex-direction: column;
            flex: 1;
        }
        
        .file-info-text {
            font-weight: 600;
            color: #333;
        }
        
        .file-info-hint {
            font-size: 0.85rem;
            color: #666;
            margin-top: 2px;
        }
        
        .image-preview {
            margin-top: 15px;
            position: relative;
            display: inline-block;
        }
        
        .image-preview img {
            max-width: 200px;
            max-height: 200px;
            border-radius: 10px;
            border: 2px solid #e0e0e0;
            object-fit: cover;
        }
        
        .image-preview-remove {
            position: absolute;
            top: -10px;
            right: -10px;
            background: #e74c3c;
            color: white;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .image-preview-remove:hover {
            background: #c0392b;
            transform: scale(1.1);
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
        
        .product-image {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            object-fit: cover;
            border: 2px solid #e0e0e0;
        }
        
        .no-image {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            background: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #999;
            font-size: 1.5rem;
            border: 2px dashed #e0e0e0;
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
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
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
            <li><a href="kelola_produk.php" class="active"><i class="ri-cup-line"></i><span>Kelola Produk</span></a></li>
            <li><a href="kelola_pesanan.php"><i class="ri-shopping-cart-line"></i><span>Kelola Pesanan</span></a></li>
            <li><a href="kelola_customer.php"><i class="ri-user-line"></i><span>Kelola Customer</span></a></li>
            <li><a href="laporan.php"><i class="ri-file-chart-line"></i><span>Laporan</span></a></li>
            <li><a href="../index.php" target="_blank"><i class="ri-home-line"></i><span>Lihat Website</span></a></li>
        </ul>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="top-bar">
            <h1><i class="ri-cup-line"></i> Kelola Produk</h1>
            <a href="logout.php" class="btn btn-danger">
                <i class="ri-logout-box-line"></i> Logout
            </a>
        </div>
        
        <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">
            <i class="ri-checkbox-circle-fill"></i>
            <?php
            if ($_GET['success'] == 'add') echo 'Produk berhasil ditambahkan!';
            if ($_GET['success'] == 'update') echo 'Produk berhasil diupdate!';
            if ($_GET['success'] == 'delete') echo 'Produk berhasil dihapus!';
            ?>
        </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-error">
            <i class="ri-error-warning-fill"></i>
            <?php
            if ($_GET['error'] == 'invalid_type') echo 'Format file tidak valid! Gunakan JPG, PNG, GIF, atau WEBP.';
            if ($_GET['error'] == 'file_size') echo 'Ukuran file terlalu besar! Maksimal 5MB.';
            if ($_GET['error'] == 'upload_failed') echo 'Upload gagal! Coba lagi.';
            ?>
        </div>
        <?php endif; ?>
        
        <!-- Form Add/Edit -->
        <div class="card">
            <h2 style="margin-bottom: 20px;">
                <i class="ri-<?= $edit_data ? 'edit' : 'add' ?>-line"></i> 
                <?= $edit_data ? 'Edit Produk' : 'Tambah Produk Baru' ?>
            </h2>
            <form method="POST" enctype="multipart/form-data">
                <?php if ($edit_data): ?>
                <input type="hidden" name="id_produk" value="<?= $edit_data['id_produk'] ?>">
                <input type="hidden" name="old_foto" value="<?= $edit_data['foto_produk'] ?? '' ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label><i class="ri-text"></i> Nama Produk *</label>
                    <input type="text" name="nama_produk" class="form-control" 
                           value="<?= $edit_data['nama_produk'] ?? '' ?>" 
                           placeholder="Contoh: Americano" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="ri-money-dollar-circle-line"></i> Harga (Rp) *</label>
                        <input type="number" name="harga_produk" class="form-control" 
                               value="<?= $edit_data['harga_produk'] ?? '' ?>" 
                               placeholder="25000" min="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="ri-inbox-line"></i> Stok *</label>
                        <input type="number" name="jumlah_stok" class="form-control" 
                               value="<?= $edit_data['jumlah_stok'] ?? '' ?>" 
                               placeholder="100" min="0" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="ri-file-text-line"></i> Deskripsi</label>
                    <textarea name="identitas_produk" class="form-control" rows="3" 
                              placeholder="Deskripsi produk..."><?= $edit_data['identitas_produk'] ?? '' ?></textarea>
                </div>
                
                <div class="form-group">
                    <label><i class="ri-image-line"></i> Foto Produk</label>
                    <div class="file-upload-wrapper">
                        <input type="file" name="foto_produk" id="foto_produk" 
                               class="file-upload-input" accept="image/*" onchange="previewImage(this)">
                        <label for="foto_produk" class="file-upload-label">
                            <i class="ri-upload-cloud-line"></i>
                            <div class="file-info">
                                <span class="file-info-text" id="file-name">
                                    <?= !empty($edit_data['foto_produk']) ? 'Ubah Foto Produk' : 'Pilih Foto Produk' ?>
                                </span>
                                <span class="file-info-hint">JPG, PNG, GIF, atau WEBP (Maks. 5MB)</span>
                            </div>
                        </label>
                    </div>
                    
                    <!-- Preview -->
                    <div id="image-preview-container">
                        <?php if (!empty($edit_data['foto_produk']) && file_exists("../uploads/products/" . $edit_data['foto_produk'])): ?>
                        <div class="image-preview">
                            <img src="../uploads/products/<?= $edit_data['foto_produk'] ?>" alt="Preview" id="preview-image">
                            <div class="image-preview-remove" onclick="removePreview()" title="Hapus Preview">
                                <i class="ri-close-line"></i>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div style="display: flex; gap: 10px; margin-top: 25px;">
                    <button type="submit" class="btn btn-primary">
                        <i class="ri-save-line"></i> <?= $edit_data ? 'Update Produk' : 'Simpan Produk' ?>
                    </button>
                    <?php if ($edit_data): ?>
                    <a href="kelola_produk.php" class="btn btn-warning">
                        <i class="ri-close-line"></i> Batal
                    </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- Table Products -->
        <div class="card">
            <h2 style="margin-bottom: 20px;"><i class="ri-list-check"></i> Daftar Produk</h2>
            <table>
                <thead>
                    <tr>
                        <th>Foto</th>
                        <th>ID</th>
                        <th>Nama Produk</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($products) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($products)): ?>
                        <tr>
                            <td>
                                <?php if (!empty($row['foto_produk']) && file_exists("../uploads/products/" . $row['foto_produk'])): ?>
                                    <img src="../uploads/products/<?= $row['foto_produk'] ?>" 
                                         alt="<?= htmlspecialchars($row['nama_produk']) ?>" 
                                         class="product-image">
                                <?php else: ?>
                                    <div class="no-image">
                                        <i class="ri-image-line"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><strong>#<?= $row['id_produk'] ?></strong></td>
                            <td>
                                <strong><?= htmlspecialchars($row['nama_produk']) ?></strong>
                                <?php if (!empty($row['identitas_produk'])): ?>
                                <br><small style="color: #666;"><?= htmlspecialchars(substr($row['identitas_produk'], 0, 50)) ?>...</small>
                                <?php endif; ?>
                            </td>
                            <td><strong style="color: #27ae60;">Rp <?= number_format($row['harga_produk'], 0, ',', '.') ?></strong></td>
                            <td>
                                <span style="background: <?= $row['jumlah_stok'] > 10 ? '#d4edda' : ($row['jumlah_stok'] > 0 ? '#fff3cd' : '#f8d7da') ?>; 
                                             padding: 5px 10px; border-radius: 5px; font-weight: 600;
                                             color: <?= $row['jumlah_stok'] > 10 ? '#155724' : ($row['jumlah_stok'] > 0 ? '#856404' : '#721c24') ?>;">
                                    <?= $row['jumlah_stok'] ?> unit
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; gap: 5px;">
                                    <a href="?edit=<?= $row['id_produk'] ?>" class="btn btn-warning btn-sm" title="Edit Produk">
                                        <i class="ri-edit-line"></i>
                                    </a>
                                    <a href="?delete=<?= $row['id_produk'] ?>" 
                                       class="btn btn-danger btn-sm"
                                       title="Hapus Produk"
                                       onclick="return confirm('Yakin hapus produk \'<?= htmlspecialchars($row['nama_produk']) ?>\'?\n\nFoto produk juga akan dihapus.')">
                                        <i class="ri-delete-bin-line"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 50px; color: #999;">
                                <i class="ri-inbox-line" style="font-size: 3rem; display: block; margin-bottom: 10px; opacity: 0.3;"></i>
                                <strong>Belum ada produk</strong><br>
                                <small>Tambahkan produk pertama Anda</small>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script>
        // Preview image before upload
        function previewImage(input) {
            const container = document.getElementById('image-preview-container');
            const fileName = document.getElementById('file-name');
            
            if (input.files && input.files[0]) {
                const file = input.files[0];
                
                // Validate file type
                const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                if (!allowedTypes.includes(file.type)) {
                    alert('Format file tidak valid! Gunakan JPG, PNG, GIF, atau WEBP.');
                    input.value = '';
                    return;
                }
                
                // Validate file size (5MB)
                if (file.size > 5000000) {
                    alert('Ukuran file terlalu besar! Maksimal 5MB.');
                    input.value = '';
                    return;
                }
                
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    container.innerHTML = `
                        <div class="image-preview">
                            <img src="${e.target.result}" alt="Preview" id="preview-image">
                            <div class="image-preview-remove" onclick="removePreview()" title="Hapus Preview">
                                <i class="ri-close-line"></i>
                            </div>
                        </div>
                    `;
                    fileName.textContent = file.name;
                }
                
                reader.readAsDataURL(file);
            }
        }
        
        // Remove preview
        function removePreview() {
            document.getElementById('foto_produk').value = '';
            document.getElementById('image-preview-container').innerHTML = '';
            document.getElementById('file-name').textContent = 'Pilih Foto Produk';
        }
        
        // Auto-hide alert after 3 seconds
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            setTimeout(() => {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            }, 3000);
        });
        
        // Scroll to form when editing
        <?php if ($edit_data): ?>
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
        <?php endif; ?>
    </script>
</body>
</html>