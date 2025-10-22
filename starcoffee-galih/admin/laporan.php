<?php
session_start();
include "../koneksi.php";

// Cek apakah admin sudah login
if (!isset($_SESSION['admin_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

// Get Statistics
$total_pendapatan = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT SUM(total_harga) as total FROM detail_pesanan"))['total'] ?? 0;
$total_transaksi = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM detail_pesanan"))['total'];
$total_produk_terjual = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT SUM(jumlah_beli) as total FROM detail_pesanan"))['total'];
$total_customer = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM customer"))['total'];

// Get Best Selling Products
$best_products = mysqli_query($koneksi, "
    SELECT p.nama_produk, SUM(dp.jumlah_beli) as total_terjual, SUM(dp.total_harga) as total_pendapatan
    FROM detail_pesanan dp
    JOIN produk p ON dp.id_produk = p.id_produk
    GROUP BY dp.id_produk
    ORDER BY total_terjual DESC
    LIMIT 5
");

// Get Recent Transactions
$recent_transactions = mysqli_query($koneksi, "
    SELECT dp.*, c.username, p.nama_produk
    FROM detail_pesanan dp
    LEFT JOIN customer c ON dp.id_ringkas = c.id_customer
    LEFT JOIN produk p ON dp.id_produk = p.id_produk
    ORDER BY dp.id_detail DESC
    LIMIT 10
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan - SANO'S COFFEE</title>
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
        
        .btn-danger {
            background: #e74c3c;
            color: white;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .stat-card h3 {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 10px;
        }
        
        .stat-card p {
            font-size: 2rem;
            font-weight: 700;
            color: #333;
        }
        
        .stat-card.green p {
            color: #4caf50;
        }
        
        .stat-card.blue p {
            color: #2196f3;
        }
        
        .stat-card.orange p {
            color: #ff9800;
        }
        
        .stat-card.purple p {
            color: #9c27b0;
        }
        
        .card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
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
            <li><a href="kelola_customer.php"><i class="ri-user-line"></i><span>Kelola Customer</span></a></li>
            <li><a href="laporan.php" class="active"><i class="ri-file-chart-line"></i><span>Laporan</span></a></li>
            <li><a href="../index.php" target="_blank"><i class="ri-home-line"></i><span>Lihat Website</span></a></li>
        </ul>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="top-bar">
            <h1>Laporan Penjualan</h1>
            <a href="logout.php" class="btn btn-danger">
                <i class="ri-logout-box-line"></i> Logout
            </a>
        </div>
        
        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card green">
                <h3>Total Pendapatan</h3>
                <p>Rp <?= number_format($total_pendapatan, 0, ',', '.') ?></p>
            </div>
            <div class="stat-card blue">
                <h3>Total Transaksi</h3>
                <p><?= $total_transaksi ?></p>
            </div>
            <div class="stat-card orange">
                <h3>Produk Terjual</h3>
                <p><?= $total_produk_terjual ?> pcs</p>
            </div>
            <div class="stat-card purple">
                <h3>Total Customer</h3>
                <p><?= $total_customer ?></p>
            </div>
        </div>
        
        <!-- Best Selling -->
        <div class="card">
            <h2 style="margin-bottom: 20px;">Produk Terlaris</h2>
            <table>
                <thead>
                    <tr>
                        <th>Nama Produk</th>
                        <th>Total Terjual</th>
                        <th>Total Pendapatan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($best_products)): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['nama_produk']) ?></td>
                        <td><?= $row['total_terjual'] ?> pcs</td>
                        <td>Rp <?= number_format($row['total_pendapatan'], 0, ',', '.') ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Recent Transactions -->
        <div class="card">
            <h2 style="margin-bottom: 20px;">Transaksi Terbaru</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Produk</th>
                        <th>Jumlah</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($recent_transactions)): ?>
                    <tr>
                        <td>#<?= $row['id_detail'] ?></td>
                        <td><?= htmlspecialchars($row['username'] ?? 'Guest') ?></td>
                        <td><?= htmlspecialchars($row['nama_produk']) ?></td>
                        <td><?= $row['jumlah_beli'] ?> pcs</td>
                        <td>Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>