<?php
session_start();

// Must be logged in to register new users
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard.php");
    exit();
}

// ── Sanitise input ────────────────────────────────────────────────────────────
$full_name      = trim($_POST['full_name']      ?? '');
$email          = trim($_POST['email']          ?? '');
$password       = $_POST['password']            ?? '';
$confirm_pw     = $_POST['confirm_password']    ?? '';
$address        = trim($_POST['address']        ?? '');
$age            = intval($_POST['age']          ?? 0);
$date_of_birth  = $_POST['date_of_birth']       ?? '';
$contact_number = trim($_POST['contact_number'] ?? '');

$errors = [];

// ── Validation ────────────────────────────────────────────────────────────────
if (empty($full_name)) {
    $errors[] = "Full name is required.";
}

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "A valid email address is required.";
}

if (strlen($password) < 8) {
    $errors[] = "Password must be at least 8 characters.";
}

if ($password !== $confirm_pw) {
    $errors[] = "Passwords do not match.";
}

if (empty($address)) {
    $errors[] = "Address is required.";
}

if ($age < 1 || $age > 120) {
    $errors[] = "Age must be between 1 and 120.";
}

if (empty($date_of_birth)) {
    $errors[] = "Date of birth is required.";
} else {
    $dob_check = DateTime::createFromFormat('Y-m-d', $date_of_birth);
    if (!$dob_check || $dob_check->format('Y-m-d') !== $date_of_birth) {
        $errors[] = "Date of birth is not a valid date.";
    }
}

if (empty($contact_number)) {
    $errors[] = "Contact number is required.";
}

// ── Check for duplicate email ─────────────────────────────────────────────────
if (empty($errors)) {
    $check = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
    mysqli_stmt_bind_param($check, "s", $email);
    mysqli_stmt_execute($check);
    mysqli_stmt_store_result($check);

    if (mysqli_stmt_num_rows($check) > 0) {
        $errors[] = "A user with that email address already exists.";
    }

    mysqli_stmt_close($check);
}

// ── Return errors to dashboard ────────────────────────────────────────────────
if (!empty($errors)) {
    $error_msg = urlencode(implode(' ', $errors));
    mysqli_close($conn);
    header("Location: dashboard.php?error={$error_msg}");
    exit();
}

// ── Insert new user ───────────────────────────────────────────────────────────
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO users (full_name, email, password, address, age, date_of_birth, contact_number)
     VALUES (?, ?, ?, ?, ?, ?, ?)"
);

// Types: s s s s i s s
mysqli_stmt_bind_param($stmt, "ssssiss",
    $full_name, $email, $hashed_password, $address, $age, $date_of_birth, $contact_number
);

if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    header("Location: dashboard.php?success=created");
    exit();
} else {
    $err = urlencode("Error creating user: " . mysqli_error($conn));
    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    header("Location: dashboard.php?error={$err}");
    exit();
}
?>
