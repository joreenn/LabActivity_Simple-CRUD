<?php
/**
 * edit_product.php
 * Displays an edit form for a product and handles the update (including image).
 */
session_start();

// ── Auth check ────────────────────────────────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'db.php';

// ── Get product ID ────────────────────────────────────────────────────────────
$id = intval($_GET['id'] ?? $_POST['id'] ?? 0);

if ($id <= 0) {
    header("Location: products.php?error=" . urlencode("Invalid product ID."));
    exit();
}

// ── Handle POST (Update) ─────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $product_name = trim($_POST['product_name'] ?? '');
    $description  = trim($_POST['description']  ?? '');
    $price        = floatval($_POST['price']    ?? 0);

    $errors = [];

    // Validation
    if (empty($product_name)) {
        $errors[] = "Product name is required.";
    }

    if ($price < 0) {
        $errors[] = "Price must be a positive number.";
    }

    // Check if a new image was uploaded
    $new_image = null;

    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $file          = $_FILES['image'];
        $tmp_name      = $file['tmp_name'];
        $original      = $file['name'];
        $size          = $file['size'];
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $file_type     = mime_content_type($tmp_name);

        if (!in_array($file_type, $allowed_types)) {
            $errors[] = "Invalid image type. Allowed: JPG, PNG, GIF, WEBP.";
        }

        if ($size > 5 * 1024 * 1024) {
            $errors[] = "Image size must be under 5MB.";
        }

        if (empty($errors)) {
            $ext       = pathinfo($original, PATHINFO_EXTENSION);
            $new_image = 'product_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            $upload_dir = __DIR__ . '/uploads/';

            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            if (!move_uploaded_file($tmp_name, $upload_dir . $new_image)) {
                $errors[] = "Failed to upload image.";
                $new_image = null;
            }
        }
    }

    // Return errors
    if (!empty($errors)) {
        $error_msg = urlencode(implode(' ', $errors));
        header("Location: edit_product.php?id={$id}&error={$error_msg}");
        exit();
    }

    // Build update query
    if ($new_image) {
        // Delete old image file if it exists
        $old = mysqli_fetch_assoc(mysqli_query($conn, "SELECT image FROM products WHERE id = {$id}"));
        if ($old && !empty($old['image']) && file_exists('uploads/' . $old['image'])) {
            unlink('uploads/' . $old['image']);
        }

        $stmt = mysqli_prepare($conn, "UPDATE products SET product_name = ?, description = ?, price = ?, image = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "ssdsi", $product_name, $description, $price, $new_image, $id);
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE products SET product_name = ?, description = ?, price = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "ssdi", $product_name, $description, $price, $id);
    }

    if (mysqli_stmt_execute($stmt)) {
        $msg = urlencode("Product updated successfully!");
        header("Location: products.php?success={$msg}");
    } else {
        $msg = urlencode("Error updating product: " . mysqli_error($conn));
        header("Location: edit_product.php?id={$id}&error={$msg}");
    }

    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    exit();
}

// ── GET – Fetch product and show edit form ────────────────────────────────────
$stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result  = mysqli_stmt_get_result($stmt);
$product = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$product) {
    header("Location: products.php?error=" . urlencode("Product not found."));
    exit();
}

$error = $_GET['error'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product - CRUD Application</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #eef1f5;
            margin: 0;
            padding: 0;
        }

        /* Navbar */
        .navbar {
            background-color: #3b6fa0;
            padding: 10px 20px;
        }

        .navbar a, .navbar span {
            color: #fff;
            text-decoration: none;
            margin-right: 15px;
            font-size: 14px;
        }

        .navbar a:hover { text-decoration: underline; }

        .navbar .brand { font-weight: bold; font-size: 16px; }

        /* Container */
        .container {
            width: 95%;
            max-width: 650px;
            margin: 25px auto;
        }

        h2 { margin-bottom: 12px; font-size: 20px; }

        /* Alert */
        .msg-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            padding: 8px 12px;
            margin-bottom: 12px;
            font-size: 14px;
            border-radius: 4px;
        }

        /* Form box */
        .form-box {
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 6px;
            padding: 18px;
        }

        .form-row {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 10px;
        }

        .form-field {
            display: flex;
            flex-direction: column;
            flex: 1;
            min-width: 180px;
        }

        .form-field label {
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 4px;
        }

        .form-field input,
        .form-field textarea {
            padding: 6px 8px;
            border: 1px solid #bbb;
            border-radius: 4px;
            font-size: 13px;
            font-family: Arial, sans-serif;
        }

        .form-field input:focus,
        .form-field textarea:focus {
            outline: none;
            border-color: #3b6fa0;
        }

        .form-field textarea { height: 65px; resize: vertical; }

        /* Current image preview */
        .img-preview { margin-top: 6px; }

        .img-preview img {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border: 1px solid #ccc;
            border-radius: 4px;
            display: block;
        }

        .img-preview small { color: #888; font-size: 11px; }

        /* Buttons */
        .btn {
            display: inline-block;
            padding: 6px 14px;
            font-size: 13px;
            cursor: pointer;
            border: none;
            color: #fff;
            text-decoration: none;
            border-radius: 4px;
        }

        .btn-green  { background: #28a745; }
        .btn-gray   { background: #666; }
        .btn:hover  { opacity: 0.88; }

        .form-actions { margin-top: 12px; }
    </style>
</head>
<body>

<!-- Navbar -->
<div class="navbar">
    <span class="brand">Product Management</span>
    <a href="dashboard.php">Dashboard</a>
    <a href="products.php">Products</a>
    <a href="logout.php">Logout</a>
</div>

<!-- Main Container -->
<div class="container">

    <?php if ($error): ?>
        <div class="msg-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <h2>Edit Product #<?= $product['id'] ?></h2>

    <div class="form-box">
        <form action="edit_product.php" method="POST" enctype="multipart/form-data">
            <!-- Hidden product ID -->
            <input type="hidden" name="id" value="<?= $product['id'] ?>">

            <div class="form-row">
                <!-- Product Name -->
                <div class="form-field">
                    <label for="product_name">Product Name *</label>
                    <input type="text" id="product_name" name="product_name"
                           value="<?= htmlspecialchars($product['product_name']) ?>" required>
                </div>

                <!-- Price -->
                <div class="form-field">
                    <label for="price">Price (PHP) *</label>
                    <input type="number" id="price" name="price" step="0.01" min="0"
                           value="<?= htmlspecialchars($product['price']) ?>" required>
                </div>
            </div>

            <div class="form-row">
                <!-- Description -->
                <div class="form-field">
                    <label for="description">Description</label>
                    <textarea id="description" name="description"><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
                </div>

                <!-- Image Upload -->
                <div class="form-field">
                    <label for="image">Product Image (leave blank to keep current)</label>
                    <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/gif,image/webp">

                    <!-- Show current image -->
                    <?php if (!empty($product['image']) && file_exists('uploads/' . $product['image'])): ?>
                        <div class="img-preview">
                            <img src="uploads/<?= htmlspecialchars($product['image']) ?>" alt="Current Image">
                            <small>Current image</small>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-green">Update Product</button>
                <a href="products.php" class="btn btn-gray">Cancel</a>
            </div>
        </form>
    </div>
</div>

</body>
</html>

<?php mysqli_close($conn); ?>
