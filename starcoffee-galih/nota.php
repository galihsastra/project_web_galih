<?php
session_start();
include 'koneksi.php';

$order_id = isset($_GET['order_id']) ? $_GET['order_id'] : null;
$id_ringkas = isset($_GET['id_ringkas']) ? $_GET['id_ringkas'] : null;

if (!$order_id && !$id_ringkas) {
    header('Location: index.php');
    exit;
}

$order_data = [];
$items = [];

try {
    // Check if connection exists
    if (!$koneksi) {
        throw new Exception("Database connection failed");
    }
    
    if ($id_ringkas) {
        // Query ringkas pesanan dengan field member dan diskon
        $sql_ringkas = "SELECT 
            r.id_ringkas,
            r.nama_customer,
            r.alamat_customer,
            r.metode_pembayaran,
            r.waktu_pesan,
            r.catatan,
            r.total_harga,
            r.gmail_customer,
            COALESCE(r.is_member, 0) as is_member,
            COALESCE(r.diskon_persen, 0) as diskon_persen,
            COALESCE(r.diskon_nominal, 0) as diskon_nominal,
            COALESCE(r.subtotal_awal, 0) as subtotal_awal,
            COALESCE(r.pajak, 0) as pajak
        FROM ringkas_pesanan r
        WHERE r.id_ringkas = ?";
        
        $stmt_ringkas = mysqli_prepare($koneksi, $sql_ringkas);
        
        if (!$stmt_ringkas) {
            throw new Exception("Prepare failed: " . mysqli_error($koneksi));
        }
        
        if (!mysqli_stmt_bind_param($stmt_ringkas, "i", $id_ringkas)) {
            throw new Exception("Bind param failed: " . mysqli_stmt_error($stmt_ringkas));
        }
        
        if (!mysqli_stmt_execute($stmt_ringkas)) {
            throw new Exception("Execute failed: " . mysqli_stmt_error($stmt_ringkas));
        }
        
        $result_ringkas = mysqli_stmt_get_result($stmt_ringkas);
        $ringkas_data = mysqli_fetch_assoc($result_ringkas);
        mysqli_stmt_close($stmt_ringkas);
        
        if ($ringkas_data) {
            // Query detail pesanan
            $sql_detail = "SELECT 
                d.id_detail,
                d.id_produk,
                d.jumlah_beli,
                d.total_harga as total_item,
                d.harga_satuan,
                COALESCE(p.nama_produk, 'Produk tidak ditemukan') as nama_produk
            FROM detail_pesanan d
            LEFT JOIN product p ON d.id_produk = p.id_produk
            WHERE d.id_ringkas = ?
            ORDER BY d.id_detail";
            
            $stmt_detail = mysqli_prepare($koneksi, $sql_detail);
            
            if (!$stmt_detail) {
                throw new Exception("Detail prepare failed: " . mysqli_error($koneksi));
            }
            
            if (!mysqli_stmt_bind_param($stmt_detail, "i", $id_ringkas)) {
                throw new Exception("Detail bind param failed: " . mysqli_stmt_error($stmt_detail));
            }
            
            if (!mysqli_stmt_execute($stmt_detail)) {
                throw new Exception("Detail execute failed: " . mysqli_stmt_error($stmt_detail));
            }
            
            $result_detail = mysqli_stmt_get_result($stmt_detail);
            
            while ($row = mysqli_fetch_assoc($result_detail)) {
                $items[] = [
                    'nama' => $row['nama_produk'],
                    'qty' => $row['jumlah_beli'],
                    'harga' => $row['harga_satuan'],
                    'total' => $row['total_item']
                ];
            }
            
            mysqli_stmt_close($stmt_detail);
            
            // Hitung subtotal dari items
            $subtotal = 0;
            foreach ($items as $item) {
                $subtotal += $item['total'];
            }
            
            // Gunakan data dari database jika ada, jika tidak hitung ulang
            $subtotal_awal = $ringkas_data['subtotal_awal'] > 0 ? $ringkas_data['subtotal_awal'] : $subtotal;
            $diskon_nominal = $ringkas_data['diskon_nominal'];
            $subtotal_setelah_diskon = $subtotal_awal - $diskon_nominal;
            $pajak = $ringkas_data['pajak'] > 0 ? $ringkas_data['pajak'] : ($subtotal_setelah_diskon * 0.11);
            
            $order_data = [
                'order_id' => $order_id ?: ('ORD-' . $ringkas_data['id_ringkas']),
                'id_ringkas' => $ringkas_data['id_ringkas'],
                'tanggal' => date('d/m/Y H:i:s', strtotime($ringkas_data['waktu_pesan'])),
                'nama_customer' => $ringkas_data['nama_customer'],
                'alamat' => $ringkas_data['alamat_customer'],
                'metode_bayar' => $ringkas_data['metode_pembayaran'],
                'gmail' => $ringkas_data['gmail_customer'],
                'catatan' => $ringkas_data['catatan'],
                'items' => $items,
                'is_member' => $ringkas_data['is_member'],
                'subtotal_awal' => $subtotal_awal,
                'diskon_persen' => $ringkas_data['diskon_persen'],
                'diskon_nominal' => $diskon_nominal,
                'subtotal_setelah_diskon' => $subtotal_setelah_diskon,
                'tax' => $pajak,
                'total' => $ringkas_data['total_harga'],
                'kasir' => 'System',
                'no_meja' => rand(1, 20)
            ];
        } else {
            throw new Exception("Data pesanan tidak ditemukan");
        }
    }
} catch (Exception $e) {
    error_log("Error in nota.php: " . $e->getMessage());
    
    if (isset($_SESSION['checkout_data'])) {
        $session_data = $_SESSION['checkout_data'];
        $order_data = [
            'order_id' => $order_id ?: $session_data['order_id'],
            'id_ringkas' => $session_data['id_ringkas'] ?? 0,
            'tanggal' => date('d/m/Y H:i:s', strtotime($session_data['tanggal'])),
            'nama_customer' => $session_data['nama'],
            'alamat' => $session_data['alamat'],
            'metode_bayar' => $session_data['metode_bayar'],
            'gmail' => $session_data['gmail'] ?? '',
            'catatan' => $session_data['catatan'] ?? '',
            'items' => $session_data['items'],
            'is_member' => $session_data['is_member'] ?? false,
            'subtotal_awal' => $session_data['subtotal'],
            'diskon_persen' => $session_data['diskon_persen'] ?? 0,
            'diskon_nominal' => $session_data['diskon_nominal'] ?? 0,
            'subtotal_setelah_diskon' => $session_data['subtotal_setelah_diskon'],
            'tax' => $session_data['tax'],
            'total' => $session_data['total'],
            'kasir' => 'System',
            'no_meja' => rand(1, 20)
        ];
    }
}

if (empty($order_data['items'])) {
    header('Location: index.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nota Pembelian - SASTRA Coffee</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicons/4.6.0/remixicon.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Courier New', monospace;
            background: #f5f5f5;
            padding: 20px;
        }
        
        .receipt-container {
            max-width: 400px;
            margin: 0 auto;
            background: white;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            border-radius: 10px;
            overflow: hidden;
        }
        
        .receipt {
            padding: 20px;
            background: white;
        }
        
        .receipt-header {
            text-align: center;
            border-bottom: 2px dashed #333;
            padding-bottom: 15px;
            margin-bottom: 15px;
        }
        
        .store-name {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
            letter-spacing: 2px;
        }
        
        .store-info {
            font-size: 12px;
            line-height: 1.4;
            color: #666;
        }
        
        .member-badge-nota {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 10px;
            text-align: center;
            margin: 10px 0;
            border-radius: 5px;
            font-weight: bold;
            font-size: 11px;
        }
        
        .member-badge-nota i {
            font-size: 16px;
            vertical-align: middle;
        }
        
        .order-info {
            margin-bottom: 15px;
            font-size: 12px;
        }
        
        .order-info div {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3px;
        }
        
        .customer-info {
            background: #f8f8f8;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
            font-size: 12px;
        }
        
        .customer-info h4 {
            margin-bottom: 8px;
            color: #333;
        }
        
        .items-header {
            border-top: 1px dashed #333;
            border-bottom: 1px dashed #333;
            padding: 8px 0;
            margin: 15px 0;
            font-weight: bold;
            font-size: 12px;
        }
        
        .items-header div {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr;
            gap: 5px;
        }
        
        .item-row {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr;
            gap: 5px;
            padding: 5px 0;
            font-size: 11px;
            border-bottom: 1px dotted #ddd;
        }
        
        .item-name {
            font-weight: bold;
            font-size: 10px;
            word-wrap: break-word;
        }
        
        .total-section {
            border-top: 2px dashed #333;
            padding-top: 10px;
            margin-top: 15px;
        }
        
        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            font-size: 12px;
        }
        
        .discount-highlight {
            background: #d4edda;
            padding: 5px;
            border-radius: 3px;
            color: #155724;
            font-weight: bold;
        }
        
        .total-row.grand-total {
            font-weight: bold;
            font-size: 14px;
            border-top: 1px solid #333;
            border-bottom: 1px solid #333;
            padding: 8px 0;
            margin: 10px 0;
        }
        
        .savings-box {
            background: #2ecc71;
            color: white;
            padding: 10px;
            text-align: center;
            margin: 10px 0;
            border-radius: 5px;
            font-weight: bold;
            font-size: 12px;
        }
        
        .payment-info {
            text-align: center;
            margin: 15px 0;
            padding: 10px;
            background: #f0f8ff;
            border-radius: 5px;
            font-size: 12px;
        }
        
        .receipt-footer {
            text-align: center;
            font-size: 11px;
            line-height: 1.5;
            color: #666;
            border-top: 2px dashed #333;
            padding-top: 15px;
            margin-top: 15px;
        }
        
        .thank-you {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 10px;
            color: #333;
        }
        
        .actions {
            padding: 20px;
            background: #f8f9fa;
            text-align: center;
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
            transition: all 0.3s;
        }
        
        .btn-print {
            background: #28a745;
            color: white;
        }
        
        .btn-print:hover {
            background: #218838;
        }
        
        .btn-download {
            background: #007bff;
            color: white;
        }
        
        .btn-download:hover {
            background: #0056b3;
        }
        
        .btn-home {
            background: #6c757d;
            color: white;
        }
        
        .btn-home:hover {
            background: #545b62;
        }
        
        .qr-code {
            text-align: center;
            margin: 15px 0;
        }
        
        .qr-placeholder {
            width: 80px;
            height: 80px;
            background: #f0f0f0;
            border: 2px dashed #ccc;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            color: #999;
        }
        
        .catatan-section {
            background: #fff3cd;
            padding: 8px;
            border-radius: 5px;
            margin: 10px 0;
            font-size: 11px;
            border: 1px dashed #856404;
        }
        
        .catatan-section strong {
            color: #856404;
        }
        
        @media print {
            body {
                background: white;
                padding: 0;
            }
            
            .receipt-container {
                box-shadow: none;
                border-radius: 0;
                max-width: none;
            }
            
            .actions {
                display: none !important;
            }
        }
        
        @media (max-width: 480px) {
            .receipt-container {
                margin: 0;
                border-radius: 0;
                max-width: none;
            }
            
            .actions {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>
    <div class="receipt-container">
        <div class="receipt">
            <!-- Header -->
            <div class="receipt-header">
                <div class="store-name">SASTRA COFFEE</div>
                <div class="store-info">
                    Jl. Coffee Street No. 123<br>
                    Kota Kopi, Indonesia 12345<br>
                    Telp: (01230458382)<br>
                    Email: info@sastrascoffee.com
                </div>
            </div>
            
            <?php if ($order_data['is_member']): ?>
            <div class="member-badge-nota">
                <i class="ri-vip-crown-fill"></i> MEMBER TRANSACTION
            </div>
            <?php endif; ?>
            
            <!-- Order Info -->
            <div class="order-info">
                <div><span>No. Pesanan:</span> <span><?= htmlspecialchars($order_data['order_id']) ?></span></div>
                <div><span>ID Transaksi:</span> <span><?= htmlspecialchars($order_data['id_ringkas'] ?? '-') ?></span></div>
                <div><span>Tanggal:</span> <span><?= $order_data['tanggal'] ?></span></div>
                <div><span>Kasir:</span> <span><?= htmlspecialchars($order_data['kasir']) ?></span></div>
                <div><span>No. Meja:</span> <span><?= $order_data['no_meja'] ?></span></div>
            </div>
            
            <!-- Customer Info -->
            <div class="customer-info">
                <h4>INFORMASI PELANGGAN</h4>
                <div>Nama: <?= htmlspecialchars($order_data['nama_customer']) ?></div>
                <div>Alamat: <?= htmlspecialchars($order_data['alamat']) ?></div>
                <?php if (!empty($order_data['gmail'])): ?>
                <div>Email: <?= htmlspecialchars($order_data['gmail']) ?></div>
                <?php endif; ?>
                <?php if ($order_data['is_member']): ?>
                <div style="color: #667eea; font-weight: bold; margin-top: 5px;">
                    <i class="ri-vip-crown-line"></i> Status: MEMBER PREMIUM
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Catatan jika ada -->
            <?php if (!empty($order_data['catatan'])): ?>
            <div class="catatan-section">
                <strong>Catatan Pesanan:</strong><br>
                <?= htmlspecialchars($order_data['catatan']) ?>
            </div>
            <?php endif; ?>
            
            <!-- Items Header -->
            <div class="items-header">
                <div>
                    <span>Item</span>
                    <span>Qty</span>
                    <span>Harga</span>
                    <span>Total</span>
                </div>
            </div>
            
            <!-- Items List -->
            <?php foreach ($order_data['items'] as $item): ?>
            <div class="item-row">
                <span class="item-name"><?= htmlspecialchars($item['nama']) ?></span>
                <span><?= $item['qty'] ?></span>
                <span>Rp <?= number_format($item['harga'], 0, ',', '.') ?></span>
                <span>Rp <?= number_format($item['qty'] * $item['harga'], 0, ',', '.') ?></span>
            </div>
            <?php endforeach; ?>
            
            <!-- Totals -->
            <div class="total-section">
                <div class="total-row">
                    <span>Subtotal:</span>
                    <span>Rp <?= number_format($order_data['subtotal_awal'], 0, ',', '.') ?></span>
                </div>
                
                <?php if ($order_data['is_member'] && $order_data['diskon_nominal'] > 0): ?>
                <div class="total-row discount-highlight">
                    <span><i class="ri-gift-line"></i> Diskon Member (<?= $order_data['diskon_persen'] ?>%):</span>
                    <span>-Rp <?= number_format($order_data['diskon_nominal'], 0, ',', '.') ?></span>
                </div>
                <div class="total-row">
                    <span>Subtotal Setelah Diskon:</span>
                    <span>Rp <?= number_format($order_data['subtotal_setelah_diskon'], 0, ',', '.') ?></span>
                </div>
                <?php endif; ?>
                
                <div class="total-row">
                    <span>Pajak (11%):</span>
                    <span>Rp <?= number_format($order_data['tax'], 0, ',', '.') ?></span>
                </div>
                
                <div class="total-row grand-total">
                    <span>TOTAL PEMBAYARAN:</span>
                    <span>Rp <?= number_format($order_data['total'], 0, ',', '.') ?></span>
                </div>
            </div>
            
            <?php if ($order_data['is_member'] && $order_data['diskon_nominal'] > 0): ?>
            <div class="savings-box">
                <i class="ri-money-dollar-circle-line"></i>
                ANDA HEMAT: Rp <?= number_format($order_data['diskon_nominal'], 0, ',', '.') ?>
            </div>
            <?php endif; ?>
            
            <!-- Payment Info -->
            <div class="payment-info">
                <strong>METODE PEMBAYARAN</strong><br>
                <?= strtoupper(htmlspecialchars($order_data['metode_bayar'])) ?><br>
                <small>Status: <strong style="color: #28a745;">LUNAS</strong></small>
            </div>
            
            <!-- QR Code -->
            <div class="qr-code">
                <div class="qr-placeholder">
                    QR CODE<br>
                    <?= htmlspecialchars($order_data['order_id']) ?>
                </div>
                <div style="font-size: 10px; margin-top: 5px;">
                    Scan untuk verifikasi pesanan
                </div>
            </div>
            
            <!-- Footer -->
            <div class="receipt-footer">
                <div class="thank-you">TERIMA KASIH!</div>
                <?php if ($order_data['is_member']): ?>
                <div style="color: #667eea; font-weight: bold; margin-bottom: 10px;">
                    Terima kasih telah menjadi Member Setia kami! ✨
                </div>
                <?php endif; ?>
                <div>
                    Barang yang sudah dibeli tidak dapat dikembalikan<br>
                    kecuali ada perjanjian khusus sebelumnya.<br><br>
                    
                    Follow us:<br>
                    @Sastra_official<br>
                    www.sastracoffee.com<br><br>
                    
                    <strong>Selamat menikmati kopi Anda!</strong>
                    
                    <?php if (!$order_data['is_member']): ?>
                    <div style="margin-top: 10px; padding: 8px; background: #fff3cd; border-radius: 5px;">
                        <strong>Daftar jadi Member sekarang!</strong><br>
                        <small>Dapatkan diskon 10% untuk setiap pembelian</small>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Action Buttons -->
        <div class="actions">
            <button onclick="window.print()" class="btn btn-print">
                <i class="ri-printer-line"></i> Print
            </button>
            <button onclick="downloadReceipt()" class="btn btn-download">
                <i class="ri-download-line"></i> Download
            </button>
            <a href="index.php" class="btn btn-home">
                <i class="ri-home-line"></i> Beranda
            </a>
        </div>
    </div>
    
    <script>
        function downloadReceipt() {
            document.querySelector('.actions').style.display = 'none';
            window.print();
            setTimeout(() => {
                document.querySelector('.actions').style.display = 'flex';
            }, 1000);
        }
    </script>
</body>
</html>