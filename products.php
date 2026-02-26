<?php
/**
 * products.php
 * Main CRUD page – lists all products with options to add, edit, and delete.
 * Requires user to be logged in (uses existing session auth).
 */
session_start();

// ── Auth check ────────────────────────────────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'db.php';

// ── Fetch all products ────────────────────────────────────────────────────────
$query  = "SELECT id, product_name, description, price, image, created_at 
           FROM products 
           ORDER BY id DESC";
$result = mysqli_query($conn, $query);

// ── Flash messages ────────────────────────────────────────────────────────────
$success = $_GET['success'] ?? '';
$error   = $_GET['error']   ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - CRUD Application</title>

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
            overflow: hidden;
        }

        .navbar a, .navbar span {
            color: #fff;
            text-decoration: none;
            margin-right: 15px;
            font-size: 14px;
        }

        .navbar a:hover { text-decoration: underline; }

        .navbar .brand {
            font-weight: bold;
            font-size: 16px;
        }

        /* Container */
        .container {
            width: 95%;
            max-width: 1050px;
            margin: 20px auto;
        }

        h2 { margin-bottom: 10px; font-size: 20px; }

        /* Alert messages */
        .msg-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
            padding: 8px 12px;
            margin-bottom: 12px;
            font-size: 14px;
            border-radius: 4px;
        }

        .msg-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            padding: 8px 12px;
            margin-bottom: 12px;
            font-size: 14px;
            border-radius: 4px;
        }

        /* Buttons */
        .btn {
            display: inline-block;
            padding: 6px 12px;
            font-size: 13px;
            cursor: pointer;
            border: none;
            color: #fff;
            text-decoration: none;
            border-radius: 4px;
        }

        .btn-blue   { background: #3b6fa0; }
        .btn-green  { background: #28a745; }
        .btn-orange { background: #e07b00; }
        .btn-red    { background: #cc3300; }
        .btn-gray   { background: #666; }
        .btn:hover  { opacity: 0.88; }

        /* Add form box */
        .form-box {
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 6px;
            padding: 15px;
            margin-bottom: 20px;
            display: none;
        }

        .form-box h3 {
            margin: 0 0 12px 0;
            font-size: 16px;
            border-bottom: 1px solid #ddd;
            padding-bottom: 6px;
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

        .form-field.wide { flex: 2; }

        .form-field label {
            font-size: 13px;
            margin-bottom: 4px;
            font-weight: bold;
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

        .form-field textarea {
            height: 60px;
            resize: vertical;
        }

        .form-actions { margin-top: 10px; }

        /* Table */
        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            font-size: 14px;
            border: 1px solid #ddd;
            border-radius: 6px;
            overflow: hidden;
        }

        table th {
            background: #3b6fa0;
            color: #fff;
            padding: 9px 10px;
            text-align: left;
            font-size: 13px;
        }

        table td {
            padding: 7px 10px;
            border-bottom: 1px solid #eee;
            vertical-align: middle;
        }

        table tr:nth-child(even) { background: #f9f9f9; }

        .product-img {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border: 1px solid #ccc;
            border-radius: 4px;
        }

        .no-img {
            width: 50px;
            height: 50px;
            background: #eee;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 11px;
            color: #999;
            text-align: center;
            line-height: 50px;
        }

        .page-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }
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

    <!-- Page Header -->
    <div class="page-top">
        <h2>Product List</h2>
        <a href="#" class="btn btn-blue" onclick="toggleForm(); return false;">+ Add New Product</a>
    </div>

    <!-- Flash Messages -->
    <?php if ($success): ?>
        <div class="msg-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="msg-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Add Product Form (hidden by default) -->
    <div id="add-form" class="form-box">
        <h3>Add New Product</h3>
        <form action="add_product.php" method="POST" enctype="multipart/form-data">
            <div class="form-row">
                <!-- Product Name -->
                <div class="form-field">
                    <label for="product_name">Product Name *</label>
                    <input type="text" id="product_name" name="product_name" required placeholder="Enter product name">
                </div>

                <!-- Price -->
                <div class="form-field">
                    <label for="price">Price (PHP) *</label>
                    <input type="number" id="price" name="price" step="0.01" min="0" required placeholder="0.00">
                </div>
            </div>

            <div class="form-row">
                <!-- Description -->
                <div class="form-field wide">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" placeholder="Enter product description"></textarea>
                </div>

                <!-- Image Upload -->
                <div class="form-field">
                    <label for="image">Product Image</label>
                    <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/gif,image/webp">
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-green">Save Product</button>
                <button type="button" class="btn btn-gray" onclick="toggleForm()">Cancel</button>
            </div>
        </form>
    </div>

    <!-- Products Table -->
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Image</th>
                <th>Product Name</th>
                <th>Description</th>
                <th>Price</th>
                <th>Date Added</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (mysqli_num_rows($result) > 0): ?>
            <?php $num = 1; while ($row = mysqli_fetch_assoc($result)): ?>
            <tr>
                <td><?= $num++ ?></td>
                <td>
                    <?php if (!empty($row['image']) && file_exists('uploads/' . $row['image'])): ?>
                        <img src="uploads/<?= htmlspecialchars($row['image']) ?>" alt="Product" class="product-img">
                    <?php else: ?>
                        <div class="no-img">No Img</div>
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($row['product_name']) ?></td>
                <td><?= htmlspecialchars(mb_strimwidth($row['description'] ?? '', 0, 60, '...')) ?></td>
                <td>&#8369;<?= number_format($row['price'], 2) ?></td>
                <td><?= date('M d, Y', strtotime($row['created_at'])) ?></td>
                <td>
                    <a href="edit_product.php?id=<?= $row['id'] ?>" class="btn btn-orange">Edit</a>
                    <a href="delete_product.php?id=<?= $row['id'] ?>" class="btn btn-red" onclick="return confirm('Delete this product?');">Delete</a>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php else: ?>
            <tr><td colspan="7" style="text-align:center; padding: 20px; color: #999;">No products found. Click "Add New Product" to get started.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

</div>

<script>
    // Toggle the Add Product form
    function toggleForm() {
        var form = document.getElementById('add-form');
        form.style.display = (form.style.display === 'none' || form.style.display === '') ? 'block' : 'none';
    }

    // Show form automatically if there was an error
    <?php if ($error): ?>
        document.getElementById('add-form').style.display = 'block';
    <?php endif; ?>
</script>

</body>
</html>

<?php mysqli_close($conn); ?>
