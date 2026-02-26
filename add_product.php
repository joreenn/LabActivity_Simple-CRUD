<?php
/**
 * add_product.php
 * Handles the creation of a new product with optional image upload.
 */
session_start();

// ── Auth check ────────────────────────────────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: products.php");
    exit();
}

require_once 'db.php';

// ── Get form data ─────────────────────────────────────────────────────────────
$product_name = trim($_POST['product_name'] ?? '');
$description  = trim($_POST['description']  ?? '');
$price        = floatval($_POST['price']    ?? 0);

$errors = [];

// ── Validation ────────────────────────────────────────────────────────────────
if (empty($product_name)) {
    $errors[] = "Product name is required.";
}

if ($price < 0) {
    $errors[] = "Price must be a positive number.";
}

// ── Handle image upload ───────────────────────────────────────────────────────
$image_name = null;

if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $file     = $_FILES['image'];
    $tmp_name = $file['tmp_name'];
    $original = $file['name'];
    $size     = $file['size'];

    // Allowed file types
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $file_type     = mime_content_type($tmp_name);

    // Validate file type
    if (!in_array($file_type, $allowed_types)) {
        $errors[] = "Invalid image type. Allowed: JPG, PNG, GIF, WEBP.";
    }

    // Validate file size (max 5MB)
    if ($size > 5 * 1024 * 1024) {
        $errors[] = "Image size must be under 5MB.";
    }

    // Generate unique filename to avoid conflicts
    if (empty($errors)) {
        $ext        = pathinfo($original, PATHINFO_EXTENSION);
        $image_name = 'product_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
        $upload_dir = __DIR__ . '/uploads/';

        // Create uploads directory if it doesn't exist
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        // Move the uploaded file
        if (!move_uploaded_file($tmp_name, $upload_dir . $image_name)) {
            $errors[] = "Failed to upload image. Please try again.";
            $image_name = null;
        }
    }
}

// ── Return errors ─────────────────────────────────────────────────────────────
if (!empty($errors)) {
    $error_msg = urlencode(implode(' ', $errors));
    header("Location: products.php?error={$error_msg}");
    exit();
}

// ── Insert product into database ──────────────────────────────────────────────
$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO products (product_name, description, price, image) VALUES (?, ?, ?, ?)"
);
mysqli_stmt_bind_param($stmt, "ssds", $product_name, $description, $price, $image_name);

if (mysqli_stmt_execute($stmt)) {
    $msg = urlencode("Product added successfully!");
    header("Location: products.php?success={$msg}");
} else {
    $msg = urlencode("Error adding product: " . mysqli_error($conn));
    header("Location: products.php?error={$msg}");
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
exit();
?>
