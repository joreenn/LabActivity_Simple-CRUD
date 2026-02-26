<?php
/**
 * delete_product.php
 * Deletes a product and its associated image from the server.
 */
session_start();

// ── Auth check ────────────────────────────────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'db.php';

// ── Get product ID ────────────────────────────────────────────────────────────
$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    header("Location: products.php?error=" . urlencode("Invalid product ID."));
    exit();
}

// ── Fetch product to get the image filename ───────────────────────────────────
$stmt = mysqli_prepare($conn, "SELECT image FROM products WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result  = mysqli_stmt_get_result($stmt);
$product = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$product) {
    header("Location: products.php?error=" . urlencode("Product not found."));
    exit();
}

// ── Delete the image file if it exists ────────────────────────────────────────
if (!empty($product['image'])) {
    $image_path = __DIR__ . '/uploads/' . $product['image'];
    if (file_exists($image_path)) {
        unlink($image_path);
    }
}

// ── Delete the product from the database ──────────────────────────────────────
$stmt = mysqli_prepare($conn, "DELETE FROM products WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);

if (mysqli_stmt_execute($stmt)) {
    $msg = urlencode("Product deleted successfully!");
    header("Location: products.php?success={$msg}");
} else {
    $msg = urlencode("Error deleting product: " . mysqli_error($conn));
    header("Location: products.php?error={$msg}");
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
exit();
?>
