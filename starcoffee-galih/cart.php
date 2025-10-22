<?php
// ==================== cart.php ====================
session_start();
include 'koneksi.php';

// Initialize cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = array();
}

$message = '';
$error = '';

// Handle add to cart
if (isset($_GET['id']) && isset($_GET['action']) && $_GET['action'] == 'add') {
    $product_id = (int)$_GET['id'];
    
    // Get product details
    $sql = "SELECT * FROM product WHERE id_produk = ? AND status = 'aktif'";
    $stmt = mysqli_prepare($koneksi, $sql);
    mysqli_stmt_bind_param($stmt, "i", $product_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($product = mysqli_fetch_assoc($result)) {
        // Check stock
        $current_qty = isset($_SESSION['cart'][$product_id]) ? $_SESSION['cart'][$product_id]['quantity'] : 0;
        if ($current_qty < $product['stok']) {
            if (isset($_SESSION['cart'][$product_id])) {
                $_SESSION['cart'][$product_id]['quantity']++;
            } else {
                $_SESSION['cart'][$product_id] = array(
                    'id' => $product['id_produk'],
                    'name' => $product['namaproduk'],
                    'price' => $product['harga'],
                    'image' => $product['gambar'],
                    'quantity' => 1,
                    'stock' => $product['stok']
                );
            }
            $message = "Produk berhasil ditambahkan ke keranjang!";
        } else {
            $error = "Stok tidak mencukupi!";
        }
    } else {
        $error = "Produk tidak ditemukan!";
    }
}

// Handle update quantity
if (isset($_POST['update_cart'])) {
    foreach ($_POST['quantity'] as $id => $qty) {
        $qty = (int)$qty;
        if ($qty <= 0) {
            unset($_SESSION['cart'][$id]);
        } else {
            if (isset($_SESSION['cart'][$id])) {
                $_SESSION['cart'][$id]['quantity'] = min($qty, $_SESSION['cart'][$id]['stock']);
            }
        }
    }
    $message = "Keranjang berhasil diupdate!";
}

// Handle remove item
if (isset($_GET['remove'])) {
    $remove_id = (int)$_GET['remove'];
    unset($_SESSION['cart'][$remove_id]);
    $message = "Item berhasil dihapus dari keranjang!";
}

// Handle clear cart
if (isset($_GET['clear'])) {
    $_SESSION['cart'] = array();
    $message = "Keranjang berhasil dikosongkan!";
}

// Calculate totals
$subtotal = 0;
$total_items = 0;
$discount_percent = 0;
$discount_amount = 0;

foreach ($_SESSION['cart'] as $item) {
    $subtotal += $item['price'] * $item['quantity'];
    $total_items += $item['quantity'];
}

// Apply discount based on total items or amount
if (isset($_SESSION['member_logged_in']) && $_SESSION['member_logged_in']) {
    if ($total_items >= 5) {
        $discount_percent = 15; // 15% discount for 5+ items
    } elseif ($subtotal >= 100000) {
        $discount_percent = 10; // 10% discount for 100k+
    } else {
        $discount_percent = 5; // 5% member discount
    }
} elseif ($subtotal >= 150000) {
    $discount_percent = 5; // 5% discount for non-members spending 150k+
}

$discount_amount = ($subtotal * $discount_percent) / 100;
$total = $subtotal - $discount_amount;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - StarCoffee</title>
    <link rel="shortcut icon" href="assets/img/favicon.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicons/4.6.0/remixicon.min.css">
    <link rel="stylesheet" href="assets/css/styles.css">
    <style>
        :root {
            --first-color: #2d5738;
            --title-color: #1a1a1a;
            --text-color: #666;
        }
        
        .cart-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
        }
        
        .cart-header {
            text-align: center;
            margin-bottom: 2rem;
            padding-top: 6rem;
        }
        
        .cart-header h1 {
            color: var(--first-color);
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
        }
        
        .cart-nav {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .cart-nav a {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            margin: 0 0.5rem;
            background: var(--first-color);
            color: white;
            text-decoration: none;
            border-radius: 25px;
            transition: all 0.3s;
        }
        
        .cart-nav a:hover {
            background: #1e3d26;
            transform: translateY(-2px);
        }
        
        .alert {
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 8px;
            text-align: center;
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
        
        .cart-table {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .cart-table table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .cart-table th {
            background: var(--first-color);
            color: white;
            padding: 1rem;
            text-align: left;
            font-weight: 600;
        }
        
        .cart-table td {
            padding: 1rem;
            border-bottom: 1px solid #eee;
            vertical-align: middle;
        }
        
        .cart-item-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }
        
        .cart-item-name {
            font-weight: 600;
            color: var(--title-color);
            margin-bottom: 0.25rem;
        }
        
        .cart-item-price {
            color: var(--first-color);
            font-weight: 600;
        }
        
        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .quantity-btn {
            background: var(--first-color);
            color: white;
            border: none;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.3s;
        }
        
        .quantity-btn:hover {
            background: #1e3d26;
        }
        
        .quantity-input {
            width: 60px;
            text-align: center;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        
        .remove-btn {
            background: #ff4757;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s;
        }
        
        .remove-btn:hover {
            background: #ff3742;
        }
        
        .cart-summary {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
        }
        
        .summary-row.total {
            border-top: 2px solid var(--first-color);
            padding-top: 1rem;
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--first-color);
        }
        
        .discount-info {
            background: #e8f5e8;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            color: var(--first-color);
        }
        
        .cart-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 2rem;
        }
        
        .btn {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 25px;
            text-decoration: none;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
        }
        
        .btn-primary {
            background: var(--first-color);
            color: white;
        }
        
        .btn-primary:hover {
            background: #1e3d26;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .empty-cart {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
        }
        
        .empty-cart i {
            font-size: 4rem;
            color: #ddd;
            margin-bottom: 1rem;
        }
        
        @media (max-width: 768px) {
            .cart-table {
                overflow-x: auto;
            }
            
            .cart-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="cart-container">
        <div class="cart-header">
            <h1><i class="ri-shopping-cart-line"></i> Keranjang Belanja</h1>
            <p>Kelola produk pilihan Anda</p>
        </div>
        
        <div class="cart-nav">
            <a href="index.php"><i class="ri-home-line"></i> Beranda</a>
            <a href="login_member.php"><i class="ri-user-line"></i> Login Member</a>
            <a href="admin/login.php"><i class="ri-admin-line"></i> Login Admin</a>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($_SESSION['cart'])): ?>
            <form method="POST">
                <div class="cart-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Harga</th>
                                <th>Jumlah</th>
                                <th>Subtotal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($_SESSION['cart'] as $id => $item): ?>
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 1rem;">
                                            <img src="<?php echo htmlspecialchars($item['image']); ?>" 
                                                 alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                                 class="cart-item-image">
                                            <div>
                                                <div class="cart-item-name"><?php echo htmlspecialchars($item['name']); ?></div>
                                                <small>Stok: <?php echo $item['stock']; ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="cart-item-price">
                                            Rp <?php echo number_format($item['price'], 0, ',', '.'); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="quantity-controls">
                                            <button type="button" class="quantity-btn" onclick="changeQuantity(<?php echo $id; ?>, -1)">
                                                <i class="ri-subtract-line"></i>
                                            </button>
                                            <input type="number" 
                                                   name="quantity[<?php echo $id; ?>]" 
                                                   value="<?php echo $item['quantity']; ?>" 
                                                   min="1" 
                                                   max="<?php echo $item['stock']; ?>"
                                                   class="quantity-input"
                                                   id="qty-<?php echo $id; ?>">
                                            <button type="button" class="quantity-btn" onclick="changeQuantity(<?php echo $id; ?>, 1)">
                                                <i class="ri-add-line"></i>
                                            </button>
                                        </div>
                                    </td>
                                    <td>
                                        <strong>Rp <?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?></strong>
                                    </td>
                                    <td>
                                        <a href="?remove=<?php echo $id; ?>" class="remove-btn" 
                                           onclick="return confirm('Hapus item ini dari keranjang?')">
                                            <i class="ri-delete-bin-line"></i> Hapus
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="cart-summary">
                    <h3 style="color: var(--first-color); margin-bottom: 1rem;">
                        <i class="ri-calculator-line"></i> Ringkasan Pesanan
                    </h3>
                    
                    <?php if (isset($_SESSION['member_logged_in']) && $_SESSION['member_logged_in']): ?>
                        <div class="discount-info">
                            <i class="ri-vip-crown-line"></i> 
                            <strong>Member Bonus:</strong> Anda mendapat diskon khusus member!
                        </div>
                    <?php endif; ?>
                    
                    <div class="summary-row">
                        <span>Subtotal (<?php echo $total_items; ?> item):</span>
                        <span>Rp <?php echo number_format($subtotal, 0, ',', '.'); ?></span>
                    </div>
                    
                    <?php if ($discount_percent > 0): ?>
                        <div class="summary-row" style="color: green;">
                            <span>Diskon (<?php echo $discount_percent; ?>%):</span>
                            <span>-Rp <?php echo number_format($discount_amount, 0, ',', '.'); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <div class="summary-row total">
                        <span>Total Pembayaran:</span>
                        <span>Rp <?php echo number_format($total, 0, ',', '.'); ?></span>
                    </div>
                    
                    <div class="cart-actions">
                        <button type="submit" name="update_cart" class="btn btn-secondary">
                            <i class="ri-refresh-line"></i> Update Keranjang
                        </button>
                        <a href="checkout.php" class="btn btn-primary">
                            <i class="ri-secure-payment-line"></i> Checkout
                        </a>
                        <a href="?clear=1" class="btn btn-danger" 
                           onclick="return confirm('Kosongkan semua keranjang?')">
                            <i class="ri-delete-bin-line"></i> Kosongkan
                        </a>
                    </div>
                </div>
            </form>
        <?php else: ?>
            <div class="empty-cart">
                <i class="ri-shopping-cart-line"></i>
                <h2>Keranjang Anda Kosong</h2>
                <p>Tambahkan produk favorit Anda ke keranjang</p>
                <a href="index.php#products" class="btn btn-primary">
                    <i class="ri-store-line"></i> Mulai Belanja
                </a>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function changeQuantity(productId, change) {
            const input = document.getElementById('qty-' + productId);
            let currentValue = parseInt(input.value);
            let newValue = currentValue + change;
            
            if (newValue < 1) newValue = 1;
            if (newValue > parseInt(input.max)) newValue = parseInt(input.max);
            
            input.value = newValue;
        }
    </script>
</body>
</html>

<?php