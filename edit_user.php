<?php
session_start();


if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $id = intval($_POST['id']);
    $full_name = trim($_POST['full_name']);
    $address = trim($_POST['address']);
    $age = intval($_POST['age']);
    $date_of_birth = $_POST['date_of_birth'];
    $contact_number = trim($_POST['contact_number']);
    
    
    $errors = [];
    
    if (empty($full_name)) {
        $errors[] = "Full name is required.";
    }
    
    if (empty($address)) {
        $errors[] = "Address is required.";
    }
    
    if ($age <= 0 || $age > 120) {
        $errors[] = "Age must be a valid number between 1 and 120.";
    }
    
    if (empty($date_of_birth)) {
        $errors[] = "Date of birth is required.";
    } else {
        
        $date = DateTime::createFromFormat('Y-m-d', $date_of_birth);
        if (!$date || $date->format('Y-m-d') !== $date_of_birth) {
            $errors[] = "Date of birth must be a valid date.";
        }
    }
    
    if (empty($contact_number)) {
        $errors[] = "Contact number is required.";
    }
    
    
    if (empty($errors)) {
       
        $stmt = mysqli_prepare($conn, "UPDATE users SET full_name = ?, address = ?, age = ?, date_of_birth = ?, contact_number = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "ssissi", $full_name, $address, $age, $date_of_birth, $contact_number, $id);
        
        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            mysqli_close($conn);
            
            
            header("Location: dashboard.php?success=updated");
            exit();
        } else {
            $errors[] = "Error updating user: " . mysqli_error($conn);
        }
        
        mysqli_stmt_close($stmt);
    }
    
    
    if (!empty($errors)) {
        mysqli_close($conn);
        $error_message = urlencode(implode(" ", $errors));
        header("Location: dashboard.php?error=" . $error_message);
        exit();
    }
} else {
   
    header("Location: dashboard.php");
    exit();
}
?>
