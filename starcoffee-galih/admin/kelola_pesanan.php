<?php
session_start();
include "../koneksi.php";

// Cek apakah admin sudah login
if (!isset($_SESSION['admin_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

// Handle Delete Single
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    mysqli_query($koneksi, "DELETE FROM detail_pesanan WHERE id_ringkas = $id");
    mysqli_query($koneksi, "DELETE FROM ringkas_pesanan WHERE id_ringkas = $id");
    header('Location: kelola_pesanan.php?success=delete');
    exit;
}

// Handle Delete All
if (isset($_POST['delete_all'])) {
    mysqli_query($koneksi, "DELETE FROM detail_pesanan");
    mysqli_query($koneksi, "DELETE FROM ringkas_pesanan");
    mysqli_query($koneksi, "ALTER TABLE detail_pesanan AUTO_INCREMENT = 1");
    mysqli_query($koneksi, "ALTER TABLE ringkas_pesanan AUTO_INCREMENT = 1");
    header('Location: kelola_pesanan.php?success=delete_all');
    exit;
}

// Handle Update Pesanan (Info Customer + Items)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_pesanan'])) {
    $id = (int)$_POST['id_ringkas'];
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama_customer']);
    $email = mysqli_real_escape_string($koneksi, $_POST['gmail_customer']);
    $alamat = mysqli_real_escape_string($koneksi, $_POST['alamat_customer']);
    $metode = mysqli_real_escape_string($koneksi, $_POST['metode_pembayaran']);
    $catatan = mysqli_real_escape_string($koneksi, $_POST['catatan']);
    $status = mysqli_real_escape_string($koneksi, $_POST['status_pesanan']);
    
    // Update ringkas_pesanan
    $update_ringkas = "UPDATE ringkas_pesanan SET 
        nama_customer = '$nama',
        gmail_customer = '$email',
        alamat_customer = '$alamat',
        metode_pembayaran = '$metode',
        catatan = '$catatan',
        status_pesanan = '$status'
        WHERE id_ringkas = $id";
    
    if (mysqli_query($koneksi, $update_ringkas)) {
        // Update detail items jika ada perubahan qty
        if (isset($_POST['item_qty'])) {
            foreach ($_POST['item_qty'] as $id_detail => $qty) {
                $id_detail = (int)$id_detail;
                $qty = (int)$qty;
                
                if ($qty > 0) {
                    // Get harga satuan
                    $get_item = mysqli_query($koneksi, "SELECT harga_satuan FROM detail_pesanan WHERE id_detail = $id_detail");
                    $item_data = mysqli_fetch_assoc($get_item);
                    $harga_satuan = $item_data['harga_satuan'];
                    $total_harga = $harga_satuan * $qty;
                    
                    // Update qty dan total
                    mysqli_query($koneksi, "UPDATE detail_pesanan SET 
                        jumlah_beli = $qty,
                        total_harga = $total_harga
                        WHERE id_detail = $id_detail");
                }
            }
        }
        
        // Recalculate total pesanan
        $recalc = mysqli_query($koneksi, "
            SELECT SUM(total_harga) as new_total 
            FROM detail_pesanan 
            WHERE id_ringkas = $id
        ");
        $recalc_data = mysqli_fetch_assoc($recalc);
        $new_subtotal = $recalc_data['new_total'];
        
        // Get member status
        $order_info = mysqli_query($koneksi, "SELECT is_member, diskon_persen FROM ringkas_pesanan WHERE id_ringkas = $id");
        $order_data = mysqli_fetch_assoc($order_info);
        $is_member = $order_data['is_member'];
        $diskon_persen = $order_data['diskon_persen'];
        
        // Calculate with discount and tax
        $diskon_nominal = $is_member ? ($new_subtotal * $diskon_persen / 100) : 0;
        $subtotal_after_discount = $new_subtotal - $diskon_nominal;
        $pajak = $subtotal_after_discount * 0.11;
        $grand_total = $subtotal_after_discount + $pajak;
        
        // Update total
        mysqli_query($koneksi, "UPDATE ringkas_pesanan SET 
            subtotal_awal = $new_subtotal,
            diskon_nominal = $diskon_nominal,
            pajak = $pajak,
            total_harga = $grand_total
            WHERE id_ringkas = $id");
        
        header('Location: kelola_pesanan.php?success=update_order&detail=' . $id);
        exit;
    }
}

// Handle Delete Item
if (isset($_GET['delete_item'])) {
    $id_detail = (int)$_GET['delete_item'];
    $id_ringkas = (int)$_GET['id_ringkas'];
    
    // Check if this is the last item
    $count_items = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM detail_pesanan WHERE id_ringkas = $id_ringkas");
    $count_data = mysqli_fetch_assoc($count_items);
    
    if ($count_data['total'] <= 1) {
        // Delete entire order if last item
        mysqli_query($koneksi, "DELETE FROM detail_pesanan WHERE id_ringkas = $id_ringkas");
        mysqli_query($koneksi, "DELETE FROM ringkas_pesanan WHERE id_ringkas = $id_ringkas");
        header('Location: kelola_pesanan.php?success=delete');
        exit;
    } else {
        // Delete item and recalculate
        mysqli_query($koneksi, "DELETE FROM detail_pesanan WHERE id_detail = $id_detail");
        
        // Recalculate
        $recalc = mysqli_query($koneksi, "SELECT SUM(total_harga) as new_total FROM detail_pesanan WHERE id_ringkas = $id_ringkas");
        $recalc_data = mysqli_fetch_assoc($recalc);
        $new_subtotal = $recalc_data['new_total'];
        
        $order_info = mysqli_query($koneksi, "SELECT is_member, diskon_persen FROM ringkas_pesanan WHERE id_ringkas = $id_ringkas");
        $order_data = mysqli_fetch_assoc($order_info);
        $is_member = $order_data['is_member'];
        $diskon_persen = $order_data['diskon_persen'];
        
        $diskon_nominal = $is_member ? ($new_subtotal * $diskon_persen / 100) : 0;
        $subtotal_after_discount = $new_subtotal - $diskon_nominal;
        $pajak = $subtotal_after_discount * 0.11;
        $grand_total = $subtotal_after_discount + $pajak;
        
        mysqli_query($koneksi, "UPDATE ringkas_pesanan SET 
            subtotal_awal = $new_subtotal,
            diskon_nominal = $diskon_nominal,
            pajak = $pajak,
            total_harga = $grand_total
            WHERE id_ringkas = $id_ringkas");
        
        header('Location: kelola_pesanan.php?success=delete_item&detail=' . $id_ringkas);
        exit;
    }
}

// Handle Update Status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $id = (int)$_POST['id_ringkas'];
    $status = mysqli_real_escape_string($koneksi, $_POST['status_pesanan']);
    
    $check_column = mysqli_query($koneksi, "SHOW COLUMNS FROM ringkas_pesanan LIKE 'status_pesanan'");
    
    if (mysqli_num_rows($check_column) > 0) {
        $sql = "UPDATE ringkas_pesanan SET status_pesanan = '$status' WHERE id_ringkas = $id";
    } else {
        mysqli_query($koneksi, "ALTER TABLE ringkas_pesanan ADD COLUMN status_pesanan VARCHAR(20) DEFAULT 'pending'");
        $sql = "UPDATE ringkas_pesanan SET status_pesanan = '$status' WHERE id_ringkas = $id";
    }
    
    if (mysqli_query($koneksi, $sql)) {
        header('Location: kelola_pesanan.php?success=update&detail=' . $id);
        exit;
    }
}

// Get detail pesanan if detail or edit
$edit_data = null;
$items_result = null;
$is_edit_mode = isset($_GET['edit']);

if (isset($_GET['detail']) || isset($_GET['edit'])) {
    $id = isset($_GET['detail']) ? (int)$_GET['detail'] : (int)$_GET['edit'];
    
    $check_column = mysqli_query($koneksi, "SHOW COLUMNS FROM ringkas_pesanan LIKE 'status_pesanan'");
    $has_status = mysqli_num_rows($check_column) > 0;
    
    if ($has_status) {
        $sql_ringkas = "SELECT * FROM ringkas_pesanan WHERE id_ringkas = $id";
    } else {
        $sql_ringkas = "SELECT *, 'pending' as status_pesanan FROM ringkas_pesanan WHERE id_ringkas = $id";
    }
    
    $result = mysqli_query($koneksi, $sql_ringkas);
    $edit_data = mysqli_fetch_assoc($result);
    
    if ($edit_data) {
        $sql_detail = "SELECT dp.*, p.nama_produk 
                       FROM detail_pesanan dp
                       LEFT JOIN produk p ON dp.id_produk = p.id_produk
                       WHERE dp.id_ringkas = $id";
        $items_result = mysqli_query($koneksi, $sql_detail);
    }
}

// Get All Orders
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$total_query = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM ringkas_pesanan");
$total_result = mysqli_fetch_assoc($total_query);
$total_orders = $total_result['total'];
$total_pages = ceil($total_orders / $limit);

$check_column = mysqli_query($koneksi, "SHOW COLUMNS FROM ringkas_pesanan LIKE 'status_pesanan'");
$has_status_column = mysqli_num_rows($check_column) > 0;

if ($has_status_column) {
    $orders = mysqli_query($koneksi, "
        SELECT 
            rp.*,
            COUNT(dp.id_detail) as jumlah_item,
            SUM(dp.jumlah_beli) as total_qty
        FROM ringkas_pesanan rp
        LEFT JOIN detail_pesanan dp ON rp.id_ringkas = dp.id_ringkas
        GROUP BY rp.id_ringkas
        ORDER BY rp.id_ringkas DESC
        LIMIT $limit OFFSET $offset
    ");
} else {
    $orders = mysqli_query($koneksi, "
        SELECT 
            rp.*,
            'pending' as status_pesanan,
            COUNT(dp.id_detail) as jumlah_item,
            SUM(dp.jumlah_beli) as total_qty
        FROM ringkas_pesanan rp
        LEFT JOIN detail_pesanan dp ON rp.id_ringkas = dp.id_ringkas
        GROUP BY rp.id_ringkas
        ORDER BY rp.id_ringkas DESC
        LIMIT $limit OFFSET $offset
    ");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pesanan - SANO'S COFFEE</title>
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
        
        .top-bar-actions {
            display: flex;
            gap: 10px;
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
        }
        
        .btn-danger {
            background: #e74c3c;
            color: white;
        }
        
        .btn-danger:hover {
            background: #c0392b;
        }
        
        .btn-info {
            background: #3498db;
            color: white;
        }
        
        .btn-warning {
            background: #f39c12;
            color: white;
        }
        
        .btn-success {
            background: #27ae60;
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
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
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
        
        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
        }
        
        .badge-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .badge-process {
            background: #cfe2ff;
            color: #084298;
        }
        
        .badge-success {
            background: #d4edda;
            color: #155724;
        }
        
        .badge-cancel {
            background: #f8d7da;
            color: #721c24;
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
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .modal.active {
            display: flex;
        }
        
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 15px;
            max-width: 900px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .close-modal {
            font-size: 1.5rem;
            cursor: pointer;
            color: #999;
            transition: color 0.3s;
        }
        
        .close-modal:hover {
            color: #333;
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }
        
        .form-control {
            width: 100%;
            padding: 10px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
        }
        
        .form-control:focus {
            outline: none;
            border-color: hsl(166, 80%, 40%);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        
        .pagination {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 20px;
        }
        
        .pagination a {
            padding: 8px 15px;
            background: white;
            border: 1px solid #ddd;
            border-radius: 5px;
            text-decoration: none;
            color: #333;
            transition: all 0.3s;
        }
        
        .pagination a:hover {
            background: #f8f9fa;
        }
        
        .pagination a.active {
            background: hsl(166, 80%, 40%);
            color: white;
            border-color: hsl(166, 80%, 40%);
        }
        
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        
        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: #999;
        }
        
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 15px;
            opacity: 0.3;
        }
        
        .item-edit-row {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 10px;
        }
        
        .item-edit-row input {
            width: 80px;
            padding: 8px;
            border: 2px solid #e0e0e0;
            border-radius: 5px;
            text-align: center;
        }
        
        .edit-mode-banner {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            color: white;
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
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
            <li><a href="kelola_pesanan.php" class="active"><i class="ri-shopping-cart-line"></i><span>Kelola Pesanan</span></a></li>
            <li><a href="kelola_customer.php"><i class="ri-user-line"></i><span>Kelola Customer</span></a></li>
            <li><a href="laporan.php"><i class="ri-file-chart-line"></i><span>Laporan</span></a></li>
            <li><a href="../index.php" target="_blank"><i class="ri-home-line"></i><span>Lihat Website</span></a></li>
        </ul>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="top-bar">
            <h1><i class="ri-shopping-bag-line"></i> Kelola Pesanan</h1>
            <div class="top-bar-actions">
                <?php if ($total_orders > 0): ?>
                <form method="POST" style="display: inline;" onsubmit="return confirm('⚠️ PERHATIAN!\n\nAnda akan menghapus SEMUA pesanan (<?= $total_orders ?> pesanan).\nTindakan ini TIDAK DAPAT dibatalkan!\n\nApakah Anda yakin?');">
                    <button type="submit" name="delete_all" class="btn btn-danger">
                        <i class="ri-delete-bin-line"></i> Hapus Semua (<?= $total_orders ?>)
                    </button>
                </form>
                <?php endif; ?>
                <a href="logout.php" class="btn btn-danger">
                    <i class="ri-logout-box-line"></i> Logout
                </a>
            </div>
        </div>
        
        <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">
            <i class="ri-checkbox-circle-fill"></i>
            <?php
            if ($_GET['success'] == 'update') echo 'Status pesanan berhasil diupdate!';
            if ($_GET['success'] == 'update_order') echo 'Pesanan berhasil diupdate!';
            if ($_GET['success'] == 'delete') echo 'Pesanan berhasil dihapus!';
            if ($_GET['success'] == 'delete_all') echo 'Semua pesanan berhasil dihapus!';
            if ($_GET['success'] == 'delete_item') echo 'Item berhasil dihapus!';
            ?>
        </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header">
                <h2><i class="ri-list-check"></i> Daftar Pesanan</h2>
                <div style="color: #666;">
                    Total: <strong><?= $total_orders ?></strong> pesanan
                </div>
            </div>
            
            <?php if (mysqli_num_rows($orders) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Tanggal</th>
                        <th>Items</th>
                        <th>Total</th>
                        <th>Bayar</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($orders)): 
                        $status = $row['status_pesanan'] ?? 'pending';
                        $badge_class = 'badge-pending';
                        if ($status == 'diproses') $badge_class = 'badge-process';
                        if ($status == 'selesai') $badge_class = 'badge-success';
                        if ($status == 'dibatalkan') $badge_class = 'badge-cancel';
                    ?>
                    <tr>
                        <td><strong>#<?= $row['id_ringkas'] ?></strong></td>
                        <td>
                            <strong><?= htmlspecialchars($row['nama_customer']) ?></strong><br>
                            <small style="color: #666;"><?= htmlspecialchars(substr($row['alamat_customer'], 0, 30)) ?>...</small>
                        </td>
                        <td>
                            <?= date('d/m/Y', strtotime($row['waktu_pesan'])) ?><br>
                            <small style="color: #666;"><?= date('H:i', strtotime($row['waktu_pesan'])) ?></small>
                        </td>
                        <td><?= $row['total_qty'] ?? 0 ?> item</td>
                        <td><strong style="color: #27ae60;">Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></strong></td>
                        <td><span class="badge badge-process"><?= strtoupper($row['metode_pembayaran']) ?></span></td>
                        <td><span class="badge <?= $badge_class ?>"><?= ucfirst($status) ?></span></td>
                        <td>
                            <div class="action-buttons">
                                <a href="?detail=<?= $row['id_ringkas'] ?>" class="btn btn-info btn-sm" title="Lihat Detail">
                                    <i class="ri-eye-line"></i>
                                </a>
                                <a href="?edit=<?= $row['id_ringkas'] ?>" class="btn btn-warning btn-sm" title="Edit Pesanan">
                                    <i class="ri-edit-line"></i>
                                </a>
                                <a href="?delete=<?= $row['id_ringkas'] ?>" 
                                   class="btn btn-danger btn-sm"
                                   title="Hapus Pesanan"
                                   onclick="return confirm('Yakin hapus pesanan #<?= $row['id_ringkas'] ?>?')">
                                    <i class="ri-delete-bin-line"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?= $page - 1 ?>"><i class="ri-arrow-left-line"></i> Prev</a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?page=<?= $i ?>" class="<?= $page == $i ? 'active' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?= $page + 1 ?>">Next <i class="ri-arrow-right-line"></i></a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <?php else: ?>
            <div class="empty-state">
                <i class="ri-inbox-line"></i>
                <h3>Belum Ada Pesanan</h3>
                <p>Pesanan akan muncul di sini setelah customer melakukan pembelian</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Modal Detail (View Only) -->
    <?php if ($edit_data && $items_result && !$is_edit_mode): ?>
    <div class="modal active" id="detailModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="ri-file-list-line"></i> Detail Pesanan #<?= $edit_data['id_ringkas'] ?></h2>
                <a href="kelola_pesanan.php" class="close-modal">
                    <i class="ri-close-line"></i>
                </a>
            </div>
            
            <div style="margin-bottom: 20px;">
                <h3 style="margin-bottom: 15px; color: #333;">
                    <i class="ri-user-line"></i> Informasi Customer
                </h3>
                <div class="detail-row">
                    <strong>Nama:</strong>
                    <span><?= htmlspecialchars($edit_data['nama_customer']) ?></span>
                </div>
                <div class="detail-row">
                    <strong>Email:</strong>
                    <span><?= htmlspecialchars($edit_data['gmail_customer'] ?? '-') ?></span>
                </div>
                <div class="detail-row">
                    <strong>Alamat:</strong>
                    <span><?= htmlspecialchars($edit_data['alamat_customer']) ?></span>
                </div>
                <div class="detail-row">
                    <strong>Tanggal Pesan:</strong>
                    <span><?= date('d/m/Y H:i:s', strtotime($edit_data['waktu_pesan'])) ?></span>
                </div>
                <div class="detail-row">
                    <strong>Metode Bayar:</strong>
                    <span><span class="badge badge-process"><?= strtoupper($edit_data['metode_pembayaran']) ?></span></span>
                </div>
                <?php if (!empty($edit_data['catatan'])): ?>
                <div class="detail-row">
                    <strong>Catatan:</strong>
                    <span style="font-style: italic; color: #666;">"<?= htmlspecialchars($edit_data['catatan']) ?>"</span>
                </div>
                <?php endif; ?>
            </div>
            
            <div style="margin-bottom: 20px;">
                <h3 style="margin-bottom: 15px; color: #333;">
                    <i class="ri-shopping-basket-line"></i> Item Pesanan
                </h3>
                <table>
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th>Qty</th>
                            <th>Harga</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $subtotal_items = 0;
                        while ($item = mysqli_fetch_assoc($items_result)): 
                            $subtotal_items += $item['total_harga'];
                        ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($item['nama_produk']) ?></strong></td>
                            <td><?= $item['jumlah_beli'] ?>x</td>
                            <td>Rp <?= number_format($item['harga_satuan'], 0, ',', '.') ?></td>
                            <td><strong>Rp <?= number_format($item['total_harga'], 0, ',', '.') ?></strong></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            
            <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                <?php
                $is_member = $edit_data['is_member'] ?? 0;
                $diskon_nominal = $edit_data['diskon_nominal'] ?? 0;
                $diskon_persen = $edit_data['diskon_persen'] ?? 0;
                $pajak = $edit_data['pajak'] ?? 0;
                $subtotal_awal = $edit_data['subtotal_awal'] ?? $subtotal_items;
                ?>
                
                <div class="detail-row">
                    <strong>Subtotal:</strong>
                    <span>Rp <?= number_format($subtotal_awal, 0, ',', '.') ?></span>
                </div>
                
                <?php if ($is_member && $diskon_nominal > 0): ?>
                <div class="detail-row" style="color: #27ae60; background: #d4edda; padding: 10px; border-radius: 5px; margin: 10px 0;">
                    <strong><i class="ri-vip-crown-fill"></i> Diskon Member (<?= $diskon_persen ?>%):</strong>
                    <strong>-Rp <?= number_format($diskon_nominal, 0, ',', '.') ?></strong>
                </div>
                <div class="detail-row">
                    <strong>Subtotal Setelah Diskon:</strong>
                    <span>Rp <?= number_format($subtotal_awal - $diskon_nominal, 0, ',', '.') ?></span>
                </div>
                <?php endif; ?>
                
                <?php if ($pajak > 0): ?>
                <div class="detail-row">
                    <strong>Pajak (11%):</strong>
                    <span>Rp <?= number_format($pajak, 0, ',', '.') ?></span>
                </div>
                <?php endif; ?>
                
                <div class="detail-row" style="font-size: 1.3rem; border-top: 3px solid #27ae60; padding-top: 15px; margin-top: 15px;">
                    <strong>TOTAL PEMBAYARAN:</strong>
                    <strong style="color: #27ae60;">Rp <?= number_format($edit_data['total_harga'], 0, ',', '.') ?></strong>
                </div>
            </div>
            
            <!-- Form Update Status -->
            <form method="POST" style="background: white; padding: 20px; border-radius: 10px; border: 2px solid #e0e0e0;">
                <input type="hidden" name="id_ringkas" value="<?= $edit_data['id_ringkas'] ?>">
                <div class="form-group">
                    <label><i class="ri-refresh-line"></i> Update Status Pesanan:</label>
                    <select name="status_pesanan" class="form-control" required>
                        <option value="pending" <?= ($edit_data['status_pesanan'] ?? 'pending') == 'pending' ? 'selected' : '' ?>>⏳ Pending</option>
                        <option value="diproses" <?= ($edit_data['status_pesanan'] ?? '') == 'diproses' ? 'selected' : '' ?>>🔄 Diproses</option>
                        <option value="selesai" <?= ($edit_data['status_pesanan'] ?? '') == 'selesai' ? 'selected' : '' ?>>✅ Selesai</option>
                        <option value="dibatalkan" <?= ($edit_data['status_pesanan'] ?? '') == 'dibatalkan' ? 'selected' : '' ?>>❌ Dibatalkan</option>
                    </select>
                </div>
                <div style="display: flex; gap: 10px;">
                    <button type="submit" name="update_status" class="btn btn-primary" style="flex: 1;">
                        <i class="ri-save-line"></i> Update Status
                    </button>
                    <a href="?edit=<?= $edit_data['id_ringkas'] ?>" class="btn btn-warning" style="flex: 1; justify-content: center;">
                        <i class="ri-edit-line"></i> Edit Pesanan
                    </a>
                    <a href="kelola_pesanan.php" class="btn btn-danger" style="flex: 1; justify-content: center;">
                        <i class="ri-close-line"></i> Tutup
                    </a>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Modal Edit (Edit Mode) -->
    <?php if ($edit_data && $items_result && $is_edit_mode): ?>
    <?php
    // Reset pointer for items
    mysqli_data_seek($items_result, 0);
    ?>
    <div class="modal active" id="editModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="ri-edit-line"></i> Edit Pesanan #<?= $edit_data['id_ringkas'] ?></h2>
                <a href="kelola_pesanan.php" class="close-modal">
                    <i class="ri-close-line"></i>
                </a>
            </div>
            
            <div class="edit-mode-banner">
                <i class="ri-alert-line" style="font-size: 1.5rem;"></i>
                <div>
                    <strong>MODE EDIT AKTIF</strong><br>
                    <small>Anda dapat mengubah informasi customer, jumlah item, dan status pesanan</small>
                </div>
            </div>
            
            <form method="POST">
                <input type="hidden" name="id_ringkas" value="<?= $edit_data['id_ringkas'] ?>">
                
                <!-- Customer Information -->
                <div style="margin-bottom: 25px; background: #f8f9fa; padding: 20px; border-radius: 10px;">
                    <h3 style="margin-bottom: 15px; color: #333;">
                        <i class="ri-user-line"></i> Informasi Customer
                    </h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Nama Customer *</label>
                            <input type="text" name="nama_customer" class="form-control" 
                                   value="<?= htmlspecialchars($edit_data['nama_customer']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Email Customer</label>
                            <input type="email" name="gmail_customer" class="form-control" 
                                   value="<?= htmlspecialchars($edit_data['gmail_customer'] ?? '') ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Alamat Customer *</label>
                        <textarea name="alamat_customer" class="form-control" rows="3" required><?= htmlspecialchars($edit_data['alamat_customer']) ?></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Metode Pembayaran *</label>
                            <select name="metode_pembayaran" class="form-control" required>
                                <option value="cod" <?= $edit_data['metode_pembayaran'] == 'cod' ? 'selected' : '' ?>>Cash on Delivery (COD)</option>
                                <option value="transfer" <?= $edit_data['metode_pembayaran'] == 'transfer' ? 'selected' : '' ?>>Transfer Bank</option>
                                <option value="ewallet" <?= $edit_data['metode_pembayaran'] == 'ewallet' ? 'selected' : '' ?>>E-Wallet</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Status Pesanan *</label>
                            <select name="status_pesanan" class="form-control" required>
                                <option value="pending" <?= ($edit_data['status_pesanan'] ?? 'pending') == 'pending' ? 'selected' : '' ?>>⏳ Pending</option>
                                <option value="diproses" <?= ($edit_data['status_pesanan'] ?? '') == 'diproses' ? 'selected' : '' ?>>🔄 Diproses</option>
                                <option value="selesai" <?= ($edit_data['status_pesanan'] ?? '') == 'selesai' ? 'selected' : '' ?>>✅ Selesai</option>
                                <option value="dibatalkan" <?= ($edit_data['status_pesanan'] ?? '') == 'dibatalkan' ? 'selected' : '' ?>>❌ Dibatalkan</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Catatan Customer</label>
                        <textarea name="catatan" class="form-control" rows="2"><?= htmlspecialchars($edit_data['catatan'] ?? '') ?></textarea>
                    </div>
                </div>
                
                <!-- Order Items -->
                <div style="margin-bottom: 25px; background: #fff; padding: 20px; border: 2px solid #e0e0e0; border-radius: 10px;">
                    <h3 style="margin-bottom: 15px; color: #333;">
                        <i class="ri-shopping-basket-line"></i> Item Pesanan
                    </h3>
                    <p style="color: #666; margin-bottom: 15px; font-size: 0.9rem;">
                        <i class="ri-information-line"></i> Ubah jumlah qty untuk setiap item atau hapus item yang tidak diinginkan
                    </p>
                    
                    <?php 
                    $subtotal_items = 0;
                    while ($item = mysqli_fetch_assoc($items_result)): 
                        $subtotal_items += $item['total_harga'];
                    ?>
                    <div class="item-edit-row">
                        <div style="flex: 1;">
                            <strong><?= htmlspecialchars($item['nama_produk']) ?></strong><br>
                            <small style="color: #666;">Rp <?= number_format($item['harga_satuan'], 0, ',', '.') ?> / item</small>
                        </div>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <label style="margin: 0; font-weight: 600; white-space: nowrap;">Qty:</label>
                            <input type="number" name="item_qty[<?= $item['id_detail'] ?>]" 
                                   value="<?= $item['jumlah_beli'] ?>" min="1" max="100"
                                   style="width: 80px; padding: 8px; border: 2px solid #e0e0e0; border-radius: 5px; text-align: center;">
                            <div style="font-weight: 600; color: #27ae60; min-width: 120px; text-align: right;">
                                Rp <?= number_format($item['total_harga'], 0, ',', '.') ?>
                            </div>
                            <a href="?delete_item=<?= $item['id_detail'] ?>&id_ringkas=<?= $edit_data['id_ringkas'] ?>" 
                               class="btn btn-danger btn-sm"
                               onclick="return confirm('Yakin hapus item ini?')"
                               title="Hapus Item">
                                <i class="ri-delete-bin-line"></i>
                            </a>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                
                <!-- Summary -->
                <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                    <?php
                    $is_member = $edit_data['is_member'] ?? 0;
                    $diskon_nominal = $edit_data['diskon_nominal'] ?? 0;
                    $diskon_persen = $edit_data['diskon_persen'] ?? 0;
                    $pajak = $edit_data['pajak'] ?? 0;
                    $subtotal_awal = $edit_data['subtotal_awal'] ?? $subtotal_items;
                    ?>
                    
                    <h4 style="margin-bottom: 15px; color: #333;">
                        <i class="ri-calculator-line"></i> Ringkasan Pembayaran
                    </h4>
                    
                    <div class="detail-row">
                        <strong>Subtotal:</strong>
                        <span>Rp <?= number_format($subtotal_awal, 0, ',', '.') ?></span>
                    </div>
                    
                    <?php if ($is_member && $diskon_nominal > 0): ?>
                    <div class="detail-row" style="color: #27ae60; background: #d4edda; padding: 10px; border-radius: 5px; margin: 10px 0;">
                        <strong><i class="ri-vip-crown-fill"></i> Diskon Member (<?= $diskon_persen ?>%):</strong>
                        <strong>-Rp <?= number_format($diskon_nominal, 0, ',', '.') ?></strong>
                    </div>
                    <div class="detail-row">
                        <strong>Subtotal Setelah Diskon:</strong>
                        <span>Rp <?= number_format($subtotal_awal - $diskon_nominal, 0, ',', '.') ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($pajak > 0): ?>
                    <div class="detail-row">
                        <strong>Pajak (11%):</strong>
                        <span>Rp <?= number_format($pajak, 0, ',', '.') ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <div class="detail-row" style="font-size: 1.3rem; border-top: 3px solid #27ae60; padding-top: 15px; margin-top: 15px;">
                        <strong>TOTAL PEMBAYARAN:</strong>
                        <strong style="color: #27ae60;">Rp <?= number_format($edit_data['total_harga'], 0, ',', '.') ?></strong>
                    </div>
                    
                    <p style="margin-top: 15px; color: #666; font-size: 0.9rem; font-style: italic;">
                        <i class="ri-information-line"></i> Total akan dihitung ulang otomatis setelah menyimpan perubahan
                    </p>
                </div>
                
                <!-- Action Buttons -->
                <div style="display: flex; gap: 10px;">
                    <button type="submit" name="update_pesanan" class="btn btn-success" style="flex: 2;">
                        <i class="ri-save-line"></i> Simpan Perubahan
                    </button>
                    <a href="?detail=<?= $edit_data['id_ringkas'] ?>" class="btn btn-info" style="flex: 1; justify-content: center;">
                        <i class="ri-eye-line"></i> Preview
                    </a>
                    <a href="kelola_pesanan.php" class="btn btn-danger" style="flex: 1; justify-content: center;">
                        <i class="ri-close-line"></i> Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
    
    <script>
        // Close modal when clicking outside
        document.addEventListener('click', function(e) {
            const modal = document.querySelector('.modal.active');
            if (modal && e.target === modal) {
                window.location.href = 'kelola_pesanan.php';
            }
        });
        
        // Keyboard shortcut - ESC to close modal
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                window.location.href = 'kelola_pesanan.php';
            }
        });
        
        // Auto-hide success alert after 3 seconds
        const alert = document.querySelector('.alert-success');
        if (alert) {
            setTimeout(() => {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            }, 3000);
        }
        
        // Confirm before leaving edit page with unsaved changes
        let formChanged = false;
        const editForm = document.querySelector('form[method="POST"]');
        if (editForm && <?= $is_edit_mode ? 'true' : 'false' ?>) {
            const inputs = editForm.querySelectorAll('input, select, textarea');
            inputs.forEach(input => {
                input.addEventListener('change', () => {
                    formChanged = true;
                });
            });
            
            window.addEventListener('beforeunload', (e) => {
                if (formChanged) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            });
            
            editForm.addEventListener('submit', () => {
                formChanged = false;
            });
        }
    </script>
</body>
</html>