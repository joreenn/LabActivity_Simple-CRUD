<?php
require_once 'db.php';

$full_name = 'Admin User';
$email = 'admin@admin.com';
$password = password_hash('admin123', PASSWORD_DEFAULT);
$address = '123 Main St';
$age = 25;
$dob = '2000-01-01';
$contact = '09000000000';

$stmt = mysqli_prepare($conn, "INSERT INTO users (full_name, email, password, address, age, date_of_birth, contact_number) VALUES (?, ?, ?, ?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, "ssssiss", $full_name, $email, $password, $address, $age, $dob, $contact);

if (mysqli_stmt_execute($stmt)) {
    echo "<h2 style='color:green'>Default user created successfully!</h2>";
    echo "<p><strong>Email:</strong> admin@admin.com</p>";
    echo "<p><strong>Password:</strong> admin123</p>";
    echo "<p><a href='login.php'>Go to Login</a></p>";
    echo "<p style='color:red'><strong>Delete setup.php after use!</strong></p>";
} else {
    echo "<h2 style='color:red'>Error: " . mysqli_error($conn) . "</h2>";
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>
