<?php
// add_to_cart.php
session_start();
include 'koneksi.php';

// Set header untuk JSON response
header('Content-Type: application/json');

// Initialize response
$response = array('success' => false, 'message' => '', 'cart_count' => 0);

// Initialize cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = array();
}

// Check if this is an add to cart request
if (isset($_POST['action']) && $_POST['action'] == 'add_to_cart') {
    
    $product_id = $_POST['product_id'];
    $name = mysqli_real_escape_string($koneksi, $_POST['name']);
    $price = (float)$_POST['price'];
    $image = mysqli_real_escape_string($koneksi, $_POST['image']);
    $stock = (int)$_POST['stock'];
    
    // Validate input
    if (empty($product_id) || empty($name) || $price <= 0) {
        $response['message'] = 'Data produk tidak valid!';
        echo json_encode($response);
        exit;
    }
    
    // For database products, verify they exist and are active
    if (!strpos($product_id, 'popular_') === 0) {
        $sql = "SELECT * FROM product WHERE id_produk = ? AND status = 'aktif'";
        $stmt = mysqli_prepare($koneksi, $sql);
        mysqli_stmt_bind_param($stmt, "i", $product_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if (!$product = mysqli_fetch_assoc($result)) {
            $response['message'] = 'Produk tidak ditemukan atau tidak aktif!';
            echo json_encode($response);
            exit;
        }
        
        // Update stock and price from database
        $stock = $product['stok'];
        $price = $product['harga'];
    }
    
    // Check current quantity in cart
    $current_qty = isset($_SESSION['cart'][$product_id]) ? $_SESSION['cart'][$product_id]['quantity'] : 0;
    
    // Check if we can add more (stock limit)
    if ($current_qty >= $stock) {
        $response['message'] = 'Stok tidak mencukupi! Maksimal ' . $stock . ' item.';
        echo json_encode($response);
        exit;
    }
    
    // Add or update item in cart
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id]['quantity']++;
    } else {
        $_SESSION['cart'][$product_id] = array(
            'id' => $product_id,
            'name' => $name,
            'price' => $price,
            'image' => $image,
            'quantity' => 1,
            'stock' => $stock,
            'added_at' => date('Y-m-d H:i:s')
        );
    }
    
    // Calculate total cart count
    $cart_count = 0;
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += $item['quantity'];
    }
    
    $response['success'] = true;
    $response['message'] = 'Pro