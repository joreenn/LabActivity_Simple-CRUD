<?php
session_start();

// Session protection - redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'db.php';

// Check if ID is provided
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // Use prepared statement to prevent SQL injection
    $stmt = mysqli_prepare($conn, "DELETE FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    
    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        mysqli_close($conn);
        
        // Redirect with success message
        header("Location: dashboard.php?success=deleted");
        exit();
    } else {
        mysqli_stmt_close($stmt);
        mysqli_close($conn);
        
        // Redirect with error message
        $error_message = urlencode("Error deleting user.");
        header("Location: dashboard.php?error=" . $error_message);
        exit();
    }
} else {
    // Invalid or missing ID
    header("Location: dashboard.php");
    exit();
}
?>
