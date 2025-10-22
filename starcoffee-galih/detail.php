<?php
session_start();
include "koneksi.php";

// Debug mode
$debug = false;

// Redirect jika cart kosong
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    header('Location: index.php');
    exit;
}

// Cek apakah user sudah login
$is_logged_in = isset($_SESSION['customer_id']) || isset($_SESSION['admin_id']);
$is_member = isset($_SESSION['customer_id']); // Hanya customer yang dapat diskon
$form_data = [
    'nama' => '',
    'telepon' => '',
    'gmail' => '',
    'alamat' => ''
];

// Jika user login, ambil data dari database
if ($is_member) {
    $customer_id = $_SESSION['customer_id'];
    
    $sql = "SELECT nama_customer, telepon, email, alamat FROM customer WHERE id_customer = ?";
    $stmt = mysqli_prepare($koneksi, $sql);
    mysqli_stmt_bind_param($stmt, "i", $customer_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($row = mysqli_fetch_assoc($result)) {
        $form_data['nama'] = $row['nama_customer'] ?? '';
        $form_data['telepon'] = $row['telepon'] ?? '';
        $form_data['gmail'] = $row['email'] ?? '';
        $form_data['alamat'] = $row['alamat'] ?? '';
    }
}

// Hitung total
$subtotal = 0;
$total_items = 0;
foreach ($_SESSION['cart'] as $item) {
    $subtotal += $item['harga'] * $item['qty'];
    $total_items += $item['qty'];
}

// Hitung diskon untuk member (10%)
$diskon_persen = 0;
$diskon_nominal = 0;

if ($is_member) {
    $diskon_persen = 10;
    $diskon_nominal = $subtotal * ($diskon_persen / 100);
}

// Hitung subtotal setelah diskon
$subtotal_setelah_diskon = $subtotal - $diskon_nominal;

// Hitung pajak 11% dari subtotal setelah diskon
$tax_rate = 0.11;
$tax_amount = $subtotal_setelah_diskon * $tax_rate;

// Total akhir
$total_harga = $subtotal_setelah_diskon + $tax_amount;

// Proses form checkout
$message = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['checkout'])) {
    
    $nama = trim($_POST['nama'] ?? '');
    $telepon = trim($_POST['telepon'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $metode_bayar = $_POST['metode_bayar'] ?? '';
    $gmail = trim($_POST['gmail'] ?? '');
    $catatan = trim($_POST['catatan'] ?? '');
    
    // Validasi data
    if (empty($nama) || empty($telepon) || empty($alamat) || empty($metode_bayar)) {
        $message = "Mohon lengkapi semua data yang diperlukan!";
    } else {
        // Generate order ID
        $order_id = 'ORD-' . date('YmdHis') . '-' . rand(1000, 9999);
        
        if (!$koneksi) {
            $message = "Koneksi database gagal: " . mysqli_connect_error();
        } else {
            mysqli_autocommit($koneksi, FALSE);
            
            try {
                // Cek apakah kolom member exists
                $check_column = mysqli_query($koneksi, "SHOW COLUMNS FROM ringkas_pesanan LIKE 'is_member'");
                $has_member_columns = mysqli_num_rows($check_column) > 0;
                
                if ($has_member_columns) {
                    // Insert dengan kolom member
                    $sql_ringkas = "INSERT INTO ringkas_pesanan (
                        nama_customer, 
                        alamat_customer, 
                        metode_pembayaran, 
                        waktu_pesan, 
                        catatan, 
                        total_harga, 
                        gmail_customer,
                        is_member,
                        diskon_persen,
                        diskon_nominal,
                        subtotal_awal,
                        pajak
                    ) VALUES (?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?)";
                    
                    $stmt_ringkas = mysqli_prepare($koneksi, $sql_ringkas);
                    if (!$stmt_ringkas) {
                        throw new Exception("Prepare gagal: " . mysqli_error($koneksi));
                    }
                    
                    $is_member_int = $is_member ? 1 : 0;
                    mysqli_stmt_bind_param($stmt_ringkas, "ssssdsidddd", 
                        $nama, $alamat, $metode_bayar, $catatan, $total_harga, $gmail,
                        $is_member_int, $diskon_persen, $diskon_nominal, $subtotal, $tax_amount);
                } else {
                    // Insert tanpa kolom member (backward compatible)
                    $sql_ringkas = "INSERT INTO ringkas_pesanan (
                        nama_customer, 
                        alamat_customer, 
                        metode_pembayaran, 
                        waktu_pesan, 
                        catatan, 
                        total_harga, 
                        gmail_customer
                    ) VALUES (?, ?, ?, NOW(), ?, ?, ?)";
                    
                    $stmt_ringkas = mysqli_prepare($koneksi, $sql_ringkas);
                    if (!$stmt_ringkas) {
                        throw new Exception("Prepare gagal: " . mysqli_error($koneksi));
                    }
                    
                    mysqli_stmt_bind_param($stmt_ringkas, "ssssds", 
                        $nama, $alamat, $metode_bayar, $catatan, $total_harga, $gmail);
                }
                
                if (!mysqli_stmt_execute($stmt_ringkas)) {
                    throw new Exception("Execute gagal: " . mysqli_stmt_error($stmt_ringkas));
                }
                
                $id_ringkas = mysqli_insert_id($koneksi);
                
                // Insert detail_pesanan
                $sql_detail = "INSERT INTO detail_pesanan (
                    id_produk, id_ringkas, jumlah_beli, total_harga, harga_satuan
                ) VALUES (?, ?, ?, ?, ?)";
                
                $stmt_detail = mysqli_prepare($koneksi, $sql_detail);
                if (!$stmt_detail) {
                    throw new Exception("Prepare detail gagal: " . mysqli_error($koneksi));
                }
                
                foreach ($_SESSION['cart'] as $item) {
                    $id_produk = $item['id_produk'];
                    $jumlah = $item['qty'];
                    $harga_satuan = $item['harga'];
                    $total_item = $harga_satuan * $jumlah;
                    
                    mysqli_stmt_bind_param($stmt_detail, "iiidd", 
                        $id_produk, $id_ringkas, $jumlah, $total_item, $harga_satuan);
                    
                    if (!mysqli_stmt_execute($stmt_detail)) {
                        throw new Exception("Execute detail gagal: " . mysqli_stmt_error($stmt_detail));
                    }
                }
                
                mysqli_commit($koneksi);
                mysqli_autocommit($koneksi, TRUE);
                
                // Simpan data untuk nota
                $_SESSION['checkout_data'] = [
                    'order_id' => $order_id,
                    'id_ringkas' => $id_ringkas,
                    'nama' => $nama,
                    'telepon' => $telepon,
                    'alamat' => $alamat,
                    'gmail' => $gmail,
                    'metode_bayar' => $metode_bayar,
                    'catatan' => $catatan,
                    'items' => $_SESSION['cart'],
                    'subtotal' => $subtotal,
                    'is_member' => $is_member,
                    'diskon_persen' => $diskon_persen,
                    'diskon_nominal' => $diskon_nominal,
                    'subtotal_setelah_diskon' => $subtotal_setelah_diskon,
                    'tax' => $tax_amount,
                    'total' => $total_harga,
                    'tanggal' => date('Y-m-d H:i:s')
                ];
                
                $_SESSION['last_order_id'] = $order_id;
                $_SESSION['cart'] = [];
                
                header('Location: nota.php?order_id=' . $order_id . '&id_ringkas=' . $id_ringkas);
                exit;
                
            } catch (Exception $e) {
                mysqli_rollback($koneksi);
                mysqli_autocommit($koneksi, TRUE);
                $message = "Error: " . $e->getMessage();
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
    <title>Checkout - Been Coffee</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicons/4.6.0/remixicon.min.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #2c3e50;
            color: white;
            padding: 20px;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
        }
        .member-badge {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }
        .member-badge i {
            font-size: 2.5rem;
        }
        .member-info h3 {
            margin: 0 0 5px 0;
            font-size: 1.3rem;
        }
        .member-info p {
            margin: 0;
            opacity: 0.9;
        }
        .login-status {
            background: #f39c12;
            color: white;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .form-section {
            background: white;
            color: #333;
            padding: 30px;
            border-radius: 10px;
            margin: 20px 0;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
            color: #333;
        }
        .form-control {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
            box-sizing: border-box;
        }
        .form-control:focus {
            border-color: #27ae60;
            outline: none;
        }
        .payment-methods {
            margin: 15px 0;
        }
        .payment-option {
            display: block;
            margin: 10px 0;
            padding: 15px;
            border: 2px solid #ddd;
            border-radius: 5px;
            cursor: pointer;
            background: #f9f9f9;
        }
        .payment-option:hover {
            border-color: #27ae60;
            background: #e8f5e8;
        }
        .payment-option input[type="radio"] {
            margin-right: 10px;
        }
        .btn-submit {
            width: 100%;
            padding: 15px;
            background: #27ae60;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 20px;
        }
        .btn-submit:hover {
            background: #219a52;
        }
        .alert {
            padding: 15px;
            margin: 15px 0;
            border-radius: 5px;
            text-align: center;
            font-weight: bold;
        }
        .alert-error {
            background: #e74c3c;
            color: white;
        }
        .order-summary {
            background: #34495e;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
        }
        .order-item {
            display: flex;
            justify-content: space-between;
            margin: 10px 0;
            padding: 10px 0;
            border-bottom: 1px solid #555;
        }
        .discount-row {
            color: #2ecc71;
            font-weight: bold;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            font-weight: bold;
            font-size: 18px;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 2px solid #27ae60;
        }
        .required {
            color: #e74c3c;
        }
        .savings-highlight {
            background: #2ecc71;
            color: white;
            padding: 15px;
            border-radius: 5px;
            text-align: center;
            margin: 15px 0;
            font-size: 1.1rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1 style="text-align: center; margin-bottom: 30px;">
            <i class="ri-shopping-cart-line"></i> Checkout Pesanan
        </h1>
        
        <?php if ($is_member): ?>
        <div class="member-badge">
            <i class="ri-vip-crown-fill"></i>
            <div class="member-info">
                <h3>✨ Member Privilege</h3>
                <p>Selamat! Anda mendapat diskon 10% untuk pembelian ini</p>
            </div>
        </div>
        <?php else: ?>
        <div class="login-status">
            <i class="ri-information-line"></i>
            <span><a href="login.php" style="color: white; font-weight: bold; text-decoration: none;">Login sekarang</a> untuk mendapat diskon member 10%!</span>
        </div>
        <?php endif; ?>
        
        <?php if ($message): ?>
            <div class="alert alert-error"><?= $message ?></div>
        <?php endif; ?>
        
        <!-- Order Summary -->
        <div class="order-summary">
            <h3><i class="ri-file-list-line"></i> Ringkasan Pesanan</h3>
            <?php foreach ($_SESSION['cart'] as $item): ?>
                <div class="order-item">
                    <span><?= htmlspecialchars($item['nama']) ?> (<?= $item['qty'] ?>x)</span>
                    <span>Rp <?= number_format($item['harga'] * $item['qty'], 0, ',', '.') ?></span>
                </div>
            <?php endforeach; ?>
            
            <div class="order-item">
                <span>Subtotal</span>
                <span>Rp <?= number_format($subtotal, 0, ',', '.') ?></span>
            </div>
            
            <?php if ($is_member && $diskon_persen > 0): ?>
            <div class="order-item discount-row">
                <span><i class="ri-gift-line"></i> Diskon Member (<?= $diskon_persen ?>%)</span>
                <span>-Rp <?= number_format($diskon_nominal, 0, ',', '.') ?></span>
            </div>
            <div class="order-item">
                <span>Subtotal Setelah Diskon</span>
                <span>Rp <?= number_format($subtotal_setelah_diskon, 0, ',', '.') ?></span>
            </div>
            <?php endif; ?>
            
            <div class="order-item">
                <span>Pajak (11%)</span>
                <span>Rp <?= number_format($tax_amount, 0, ',', '.') ?></span>
            </div>
            
            <div class="total-row">
                <span>TOTAL PEMBAYARAN</span>
                <span>Rp <?= number_format($total_harga, 0, ',', '.') ?></span>
            </div>
        </div>
        
        <?php if ($is_member && $diskon_nominal > 0): ?>
        <div class="savings-highlight">
            <i class="ri-money-dollar-circle-line"></i>
            Anda hemat Rp <?= number_format($diskon_nominal, 0, ',', '.') ?> dengan member privilege!
        </div>
        <?php endif; ?>
        
        <!-- Form Checkout -->
        <div class="form-section">
            <h3><i class="ri-user-line"></i> Data Pembeli</h3>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="nama">Nama Lengkap <span class="required">*</span></label>
                    <input type="text" id="nama" name="nama" class="form-control" required 
                           value="<?= htmlspecialchars($_POST['nama'] ?? $form_data['nama']) ?>" 
                           placeholder="Masukkan nama lengkap">
                </div>
                
                <div class="form-group">
                    <label for="telepon">No. Telepon <span class="required">*</span></label>
                    <input type="tel" id="telepon" name="telepon" class="form-control" required 
                           value="<?= htmlspecialchars($_POST['telepon'] ?? $form_data['telepon']) ?>" 
                           placeholder="081234567890">
                </div>
                
                <div class="form-group">
                    <label for="gmail">Email (Opsional)</label>
                    <input type="email" id="gmail" name="gmail" class="form-control" 
                           value="<?= htmlspecialchars($_POST['gmail'] ?? $form_data['gmail']) ?>" 
                           placeholder="email@example.com">
                </div>
                
                <div class="form-group">
                    <label for="alamat">Alamat Lengkap <span class="required">*</span></label>
                    <textarea id="alamat" name="alamat" class="form-control" required rows="3" 
                              placeholder="Masukkan alamat lengkap untuk pengiriman"><?= htmlspecialchars($_POST['alamat'] ?? $form_data['alamat']) ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="catatan">Catatan Pesanan (Opsional)</label>
                    <textarea id="catatan" name="catatan" class="form-control" rows="2" 
                              placeholder="Catatan khusus untuk pesanan"><?= htmlspecialchars($_POST['catatan'] ?? '') ?></textarea>
                </div>
                
                <div class="form-group">
                    <label>Metode Pembayaran <span class="required">*</span></label>
                    <div class="payment-methods">
                        <label class="payment-option">
                            <input type="radio" name="metode_bayar" value="tunai" required 
                                   <?= (($_POST['metode_bayar'] ?? '') == 'tunai') ? 'checked' : '' ?>>
                            <strong><i class="ri-money-dollar-circle-line"></i> Tunai/COD</strong><br>
                            <small>Bayar tunai saat barang diterima</small>
                        </label>
                        
                        <label class="payment-option">
                            <input type="radio" name="metode_bayar" value="transfer" required
                                   <?= (($_POST['metode_bayar'] ?? '') == 'transfer') ? 'checked' : '' ?>>
                            <strong><i class="ri-bank-card-line"></i> Transfer Bank</strong><br>
                            <small>Transfer ke rekening kami</small>
                        </label>
                        
                        <label class="payment-option">
                            <input type="radio" name="metode_bayar" value="qris" required
                                   <?= (($_POST['metode_bayar'] ?? '') == 'qris') ? 'checked' : '' ?>>
                            <strong><i class="ri-qr-code-line"></i> E-Wallet/QRIS</strong><br>
                            <small>GoPay, OVO, DANA, ShopeePay</small>
                        </label>
                    </div>
                </div>
                
                <button type="submit" name="checkout" value="1" class="btn-submit">
                    <i class="ri-secure-payment-line"></i>
                    Konfirmasi Pesanan - Rp <?= number_format($total_harga, 0, ',', '.') ?>
                </button>
            </form>
        </div>
        
        <div style="text-align: center; margin-top: 30px;">
            <a href="index.php" style="color: #3498db; text-decoration: none;">
                <i class="ri-arrow-left-line"></i> Kembali ke Menu
            </a>
        </div>
    </div>

    <script>
        document.querySelectorAll('input[name="metode_bayar"]').forEach(radio => {
            radio.addEventListener('change', function() {
                document.querySelectorAll('.payment-option').forEach(opt => {
                    opt.style.borderColor = '#ddd';
                    opt.style.background = '#f9f9f9';
                });
                this.closest('.payment-option').style.borderColor = '#27ae60';
                this.closest('.payment-option').style.background = '#e8f5e8';
            });
        });
        
        const checkedRadio = document.querySelector('input[name="metode_bayar"]:checked');
        if (checkedRadio) {
            checkedRadio.closest('.payment-option').style.borderColor = '#27ae60';
            checkedRadio.closest('.payment-option').style.background = '#e8f5e8';
        }
    </script>
</body>
</html>