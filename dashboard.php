<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'db.php';

// ── Fetch all users ───────────────────────────────────────────────────────────
$query  = "SELECT id, full_name, email, address, age, date_of_birth, contact_number, created_at
           FROM users
           ORDER BY id ASC";
$result = mysqli_query($conn, $query);

// ── Stats ─────────────────────────────────────────────────────────────────────
$total_users   = mysqli_num_rows($result);
$new_this_month = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM users
                         WHERE MONTH(created_at) = MONTH(CURDATE())
                           AND YEAR(created_at)  = YEAR(CURDATE())")
)['cnt'];

// Reset result pointer
mysqli_data_seek($result, 0);

// ── Flash messages ────────────────────────────────────────────────────────────
$success = $_GET['success'] ?? '';
$error   = $_GET['error']   ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard &mdash; User Management System</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- DataTables -->
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">

    <style>
        /* ── Base ─────────────────────────────────────────────── */
        *, *::before, *::after { box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: #f1f5f9;
            color: #1e293b;
            min-height: 100vh;
        }

        /* ── Navbar ───────────────────────────────────────────── */
        .top-navbar {
            background: linear-gradient(95deg, #4f46e5 0%, #7c3aed 100%);
            padding: 0 1.5rem;
            height: 64px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 12px rgba(79, 70, 229, 0.3);
            position: sticky;
            top: 0;
            z-index: 1030;
        }

        .navbar-brand-text {
            color: #fff;
            font-size: 1.1rem;
            font-weight: 700;
            letter-spacing: -0.01em;
            display: flex;
            align-items: center;
            gap: 0.6rem;
            text-decoration: none;
        }

        .navbar-brand-text i {
            font-size: 1.2rem;
            opacity: 0.9;
        }

        .navbar-right {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .user-badge {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: rgba(255,255,255,0.9);
            font-size: 0.875rem;
            font-weight: 500;
        }

        .avatar-circle {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: rgba(255,255,255,0.25);
            border: 2px solid rgba(255,255,255,0.4);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            font-weight: 700;
            color: #fff;
            text-transform: uppercase;
        }

        .btn-logout {
            background: rgba(255,255,255,0.15);
            border: 1px solid rgba(255,255,255,0.3);
            color: #fff;
            font-size: 0.8rem;
            font-weight: 600;
            padding: 0.35rem 0.9rem;
            border-radius: 8px;
            transition: background 0.2s;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }

        .btn-logout:hover {
            background: rgba(255,255,255,0.28);
            color: #fff;
        }

        /* ── Page Body ────────────────────────────────────────── */
        .page-body {
            padding: 2rem 1.75rem;
            max-width: 1400px;
            margin: 0 auto;
        }

        /* ── Page Header ──────────────────────────────────────── */
        .page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.75rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .page-header h1 {
            font-size: 1.35rem;
            font-weight: 700;
            color: #1e293b;
            margin: 0;
        }

        .page-header .breadcrumb-text {
            font-size: 0.8rem;
            color: #94a3b8;
            margin-top: 0.15rem;
        }

        /* ── Stat Cards ───────────────────────────────────────── */
        .stat-card {
            background: #fff;
            border-radius: 14px;
            padding: 1.4rem 1.6rem;
            display: flex;
            align-items: center;
            gap: 1.1rem;
            box-shadow: 0 1px 4px rgba(0,0,0,0.06), 0 4px 16px rgba(0,0,0,0.04);
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(0,0,0,0.09);
        }

        .stat-icon {
            width: 52px;
            height: 52px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            flex-shrink: 0;
        }

        .stat-icon.purple { background: #ede9fe; color: #7c3aed; }
        .stat-icon.blue   { background: #dbeafe; color: #2563eb; }
        .stat-icon.green  { background: #dcfce7; color: #16a34a; }
        .stat-icon.amber  { background: #fef9c3; color: #ca8a04; }

        .stat-value {
            font-size: 1.75rem;
            font-weight: 700;
            color: #1e293b;
            line-height: 1;
        }

        .stat-label {
            font-size: 0.8rem;
            color: #64748b;
            margin-top: 0.2rem;
            font-weight: 500;
        }

        /* ── Main Card ────────────────────────────────────────── */
        .main-card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 1px 4px rgba(0,0,0,0.06), 0 4px 16px rgba(0,0,0,0.04);
            overflow: hidden;
        }

        .card-head {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 0.75rem;
        }

        .card-head h5 {
            font-size: 1rem;
            font-weight: 700;
            color: #1e293b;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .card-head h5 i { color: #6366f1; }

        .card-body-inner { padding: 1.5rem; }

        /* ── Table ────────────────────────────────────────────── */
        #usersTable thead th {
            background: #f8fafc;
            color: #64748b;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-bottom: 2px solid #e2e8f0;
            padding: 0.85rem 1rem;
        }

        #usersTable tbody td {
            font-size: 0.875rem;
            padding: 0.85rem 1rem;
            vertical-align: middle;
            color: #334155;
            border-bottom: 1px solid #f1f5f9;
        }

        #usersTable tbody tr:hover { background: #f8fafc; }

        .user-name-cell {
            display: flex;
            align-items: center;
            gap: 0.65rem;
        }

        .user-avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            color: #fff;
            font-size: 0.8rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            text-transform: uppercase;
        }

        .user-email-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            font-size: 0.8rem;
            color: #64748b;
        }

        /* ── Action Buttons ───────────────────────────────────── */
        .btn-edit, .btn-delete {
            border: none;
            border-radius: 8px;
            padding: 0.35rem 0.7rem;
            font-size: 0.78rem;
            font-weight: 600;
            cursor: pointer;
            transition: opacity 0.15s, transform 0.15s;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }

        .btn-edit   { background: #ede9fe; color: #6d28d9; }
        .btn-delete { background: #fee2e2; color: #b91c1c; }

        .btn-edit:hover,
        .btn-delete:hover {
            opacity: 0.8;
            transform: translateY(-1px);
        }

        /* ── Add User Button ──────────────────────────────────── */
        .btn-add-user {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            color: #fff;
            border: none;
            border-radius: 10px;
            padding: 0.55rem 1.15rem;
            font-size: 0.875rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            cursor: pointer;
            transition: opacity 0.15s, transform 0.15s, box-shadow 0.15s;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
        }

        .btn-add-user:hover {
            opacity: 0.91;
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(99, 102, 241, 0.4);
            color: #fff;
        }

        /* ── Modals ───────────────────────────────────────────── */
        .modal-header {
            padding: 1.1rem 1.5rem;
            border-bottom: 1px solid #f1f5f9;
        }

        .modal-title {
            font-size: 1rem;
            font-weight: 700;
            color: #1e293b;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .modal-title i { color: #6366f1; }

        .modal-body {
            padding: 1.5rem;
        }

        .modal-footer {
            padding: 1rem 1.5rem;
            border-top: 1px solid #f1f5f9;
            gap: 0.5rem;
        }

        /* ── Form controls inside modals ──────────────────────── */
        .form-label {
            font-size: 0.78rem;
            font-weight: 600;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-bottom: 0.35rem;
        }

        .form-control, .form-select {
            border: 1.5px solid #e2e8f0;
            border-radius: 9px;
            font-size: 0.875rem;
            padding: 0.55rem 0.8rem;
            color: #1e293b;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .form-control:focus, .form-select:focus {
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99,102,241,0.1);
        }

        .required-star { color: #ef4444; }

        /* ── Buttons ──────────────────────────────────────────── */
        .btn-primary-custom {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            border: none;
            border-radius: 9px;
            color: #fff;
            font-size: 0.875rem;
            font-weight: 600;
            padding: 0.55rem 1.25rem;
            transition: opacity 0.15s, transform 0.15s;
        }

        .btn-primary-custom:hover {
            opacity: 0.9;
            transform: translateY(-1px);
            color: #fff;
        }

        .btn-cancel {
            background: #f1f5f9;
            border: none;
            border-radius: 9px;
            color: #64748b;
            font-size: 0.875rem;
            font-weight: 600;
            padding: 0.55rem 1.25rem;
            transition: background 0.15s;
        }

        .btn-cancel:hover { background: #e2e8f0; color: #475569; }

        .btn-danger-custom {
            background: #ef4444;
            border: none;
            border-radius: 9px;
            color: #fff;
            font-size: 0.875rem;
            font-weight: 600;
            padding: 0.55rem 1.25rem;
            transition: opacity 0.15s;
        }

        .btn-danger-custom:hover { opacity: 0.88; color: #fff; }

        /* ── Password strength ────────────────────────────────── */
        .strength-bar {
            height: 4px;
            border-radius: 2px;
            background: #e2e8f0;
            margin-top: 0.4rem;
            overflow: hidden;
        }

        .strength-fill {
            height: 100%;
            border-radius: 2px;
            transition: width 0.3s, background 0.3s;
            width: 0%;
        }

        .strength-text { font-size: 0.75rem; color: #94a3b8; margin-top: 0.2rem; }

        /* ── Toast ────────────────────────────────────────────── */
        .toast-container { z-index: 9999; }

        .toast {
            border-radius: 12px;
            border: none;
            box-shadow: 0 8px 30px rgba(0,0,0,0.12);
            min-width: 280px;
        }

        .toast-success { background: #fff; border-left: 4px solid #22c55e; }
        .toast-error   { background: #fff; border-left: 4px solid #ef4444; }

        .toast-body {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            font-size: 0.875rem;
            font-weight: 500;
            color: #1e293b;
            padding: 0.85rem 1rem;
        }

        /* ── DataTables overrides ─────────────────────────────── */
        div.dataTables_wrapper div.dataTables_filter input {
            border: 1.5px solid #e2e8f0;
            border-radius: 9px;
            padding: 0.4rem 0.75rem;
            font-size: 0.85rem;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        div.dataTables_wrapper div.dataTables_filter input:focus {
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99,102,241,0.1);
            outline: none;
        }

        div.dataTables_wrapper div.dataTables_length select {
            border: 1.5px solid #e2e8f0;
            border-radius: 9px;
            padding: 0.35rem 0.6rem;
            font-size: 0.85rem;
        }

        div.dataTables_wrapper div.dataTables_info { font-size: 0.8rem; color: #94a3b8; }

        .page-link {
            border-radius: 7px !important;
            font-size: 0.8rem;
            color: #6366f1;
        }

        .page-item.active .page-link {
            background: #6366f1;
            border-color: #6366f1;
        }

        /* ── Responsive ───────────────────────────────────────── */
        @media (max-width: 576px) {
            .page-body { padding: 1.25rem 1rem; }
            .stat-card  { padding: 1rem 1.2rem; }
        }
    </style>
</head>
<body>

    <!-- ── Navbar ─────────────────────────────────────────────── -->
    <nav class="top-navbar">
        <a href="dashboard.php" class="navbar-brand-text">
            <i class="fa-solid fa-users-gear"></i>
            User Management System
        </a>

        <div class="navbar-right">
            <div class="user-badge d-none d-sm-flex">
                <div class="avatar-circle">
                    <?php echo strtoupper(substr($_SESSION['full_name'], 0, 2)); ?>
                </div>
                <span><?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
            </div>
            <a href="logout.php" class="btn-logout">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span class="d-none d-sm-inline">Logout</span>
            </a>
        </div>
    </nav>

    <!-- ── Toast Container ────────────────────────────────────── -->
    <div class="toast-container position-fixed top-0 end-0 p-3">
        <div id="toastEl" class="toast align-items-center" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="toast-body" id="toastBody"></div>
        </div>
    </div>

    <!-- ── Page Body ──────────────────────────────────────────── -->
    <div class="page-body">

        <!-- Page Header -->
        <div class="page-header">
            <div>
                <h1><i class="fa-solid fa-table-columns me-2" style="color:#6366f1;font-size:1.1rem;"></i>Dashboard</h1>
                <p class="breadcrumb-text mb-0">
                    Home &rsaquo; Dashboard &mdash; Manage all registered users
                </p>
            </div>
            <button class="btn-add-user" data-bs-toggle="modal" data-bs-target="#addUserModal">
                <i class="fa-solid fa-user-plus"></i>
                Add New User
            </button>
        </div>

        <!-- Stat Cards -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <div class="stat-icon purple">
                        <i class="fa-solid fa-users"></i>
                    </div>
                    <div>
                        <div class="stat-value"><?php echo $total_users; ?></div>
                        <div class="stat-label">Total Users</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <div class="stat-icon green">
                        <i class="fa-solid fa-user-plus"></i>
                    </div>
                    <div>
                        <div class="stat-value"><?php echo $new_this_month; ?></div>
                        <div class="stat-label">Added This Month</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <div class="stat-icon blue">
                        <i class="fa-solid fa-user-shield"></i>
                    </div>
                    <div>
                        <div class="stat-value">1</div>
                        <div class="stat-label">Admin Users</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <div class="stat-icon amber">
                        <i class="fa-solid fa-calendar-day"></i>
                    </div>
                    <div>
                        <div class="stat-value"><?php echo date('M d'); ?></div>
                        <div class="stat-label">Today</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Users Table Card -->
        <div class="main-card">
            <div class="card-head">
                <h5>
                    <i class="fa-solid fa-list-ul"></i>
                    Registered Users
                    <span class="badge ms-1" style="background:#ede9fe;color:#7c3aed;font-size:0.7rem;border-radius:6px;padding:0.2rem 0.5rem;">
                        <?php echo $total_users; ?>
                    </span>
                </h5>
            </div>
            <div class="card-body-inner">
                <div class="table-responsive">
                    <table id="usersTable" class="table table-hover mb-0" style="width:100%">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Full Name</th>
                                <th>Email</th>
                                <th>Address</th>
                                <th>Age</th>
                                <th>Date of Birth</th>
                                <th>Contact</th>
                                <th>Registered</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $row_num = 1; while ($user = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td style="color:#94a3b8;font-weight:500;"><?php echo $row_num++; ?></td>
                                    <td>
                                        <div class="user-name-cell">
                                            <div class="user-avatar">
                                                <?php echo strtoupper(substr($user['full_name'], 0, 2)); ?>
                                            </div>
                                            <span style="font-weight:600;">
                                                <?php echo htmlspecialchars($user['full_name']); ?>
                                            </span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="user-email-badge">
                                            <i class="fa-solid fa-envelope fa-xs" style="color:#c4b5fd;"></i>
                                            <?php echo htmlspecialchars($user['email']); ?>
                                        </span>
                                    </td>
                                    <td style="max-width:160px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="<?php echo htmlspecialchars($user['address']); ?>">
                                        <?php echo htmlspecialchars($user['address']); ?>
                                    </td>
                                    <td>
                                        <span class="badge" style="background:#f0fdf4;color:#16a34a;border-radius:6px;font-size:0.78rem;font-weight:600;padding:0.25rem 0.55rem;">
                                            <?php echo htmlspecialchars($user['age']); ?>
                                        </span>
                                    </td>
                                    <td style="color:#64748b;"><?php echo htmlspecialchars($user['date_of_birth']); ?></td>
                                    <td style="color:#64748b;">
                                        <i class="fa-solid fa-phone fa-xs me-1" style="color:#c4b5fd;"></i>
                                        <?php echo htmlspecialchars($user['contact_number']); ?>
                                    </td>
                                    <td style="color:#94a3b8;font-size:0.8rem;">
                                        <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <button
                                                class="btn-edit"
                                                onclick="openEditModal(
                                                    <?php echo $user['id']; ?>,
                                                    '<?php echo addslashes($user['full_name']); ?>',
                                                    '<?php echo addslashes($user['email']); ?>',
                                                    '<?php echo addslashes($user['address']); ?>',
                                                    <?php echo $user['age']; ?>,
                                                    '<?php echo $user['date_of_birth']; ?>',
                                                    '<?php echo addslashes($user['contact_number']); ?>'
                                                )"
                                                title="Edit user"
                                            >
                                                <i class="fa-solid fa-pen-to-square"></i> Edit
                                            </button>
                                            <button
                                                class="btn-delete"
                                                onclick="openDeleteModal(<?php echo $user['id']; ?>, '<?php echo addslashes($user['full_name']); ?>')"
                                                title="Delete user"
                                            >
                                                <i class="fa-solid fa-trash"></i> Delete
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div><!-- /.page-body -->


    <!-- ════════════════════════════════════════════════════════ -->
    <!--  ADD USER MODAL                                         -->
    <!-- ════════════════════════════════════════════════════════ -->
    <div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content" style="border:none;border-radius:16px;overflow:hidden;">
                <form method="POST" action="register_user.php" id="addUserForm" novalidate>

                    <div class="modal-header">
                        <h5 class="modal-title" id="addUserModalLabel">
                            <i class="fa-solid fa-user-plus"></i>
                            Add New User
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body">
                        <div class="row g-3">

                            <!-- Full Name -->
                            <div class="col-md-6">
                                <label for="add_full_name" class="form-label">
                                    Full Name <span class="required-star">*</span>
                                </label>
                                <input
                                    type="text"
                                    class="form-control"
                                    id="add_full_name"
                                    name="full_name"
                                    placeholder="e.g. Juan dela Cruz"
                                    required
                                >
                            </div>

                            <!-- Email -->
                            <div class="col-md-6">
                                <label for="add_email" class="form-label">
                                    Email Address <span class="required-star">*</span>
                                </label>
                                <input
                                    type="email"
                                    class="form-control"
                                    id="add_email"
                                    name="email"
                                    placeholder="user@example.com"
                                    required
                                >
                            </div>

                            <!-- Password -->
                            <div class="col-md-6">
                                <label for="add_password" class="form-label">
                                    Password <span class="required-star">*</span>
                                </label>
                                <div style="position:relative;">
                                    <input
                                        type="password"
                                        class="form-control"
                                        id="add_password"
                                        name="password"
                                        placeholder="At least 8 characters"
                                        required
                                        oninput="checkPasswordStrength(this.value)"
                                    >
                                    <span
                                        style="position:absolute;right:.75rem;top:50%;transform:translateY(-50%);cursor:pointer;color:#94a3b8;"
                                        onclick="togglePwField('add_password', 'addPwIcon')"
                                    >
                                        <i class="fa-solid fa-eye" id="addPwIcon"></i>
                                    </span>
                                </div>
                                <div class="strength-bar mt-1">
                                    <div class="strength-fill" id="strengthFill"></div>
                                </div>
                                <div class="strength-text" id="strengthText"></div>
                            </div>

                            <!-- Confirm Password -->
                            <div class="col-md-6">
                                <label for="add_confirm_password" class="form-label">
                                    Confirm Password <span class="required-star">*</span>
                                </label>
                                <div style="position:relative;">
                                    <input
                                        type="password"
                                        class="form-control"
                                        id="add_confirm_password"
                                        name="confirm_password"
                                        placeholder="Re-enter password"
                                        required
                                    >
                                    <span
                                        style="position:absolute;right:.75rem;top:50%;transform:translateY(-50%);cursor:pointer;color:#94a3b8;"
                                        onclick="togglePwField('add_confirm_password', 'addCPwIcon')"
                                    >
                                        <i class="fa-solid fa-eye" id="addCPwIcon"></i>
                                    </span>
                                </div>
                            </div>

                            <!-- Address -->
                            <div class="col-12">
                                <label for="add_address" class="form-label">
                                    Address <span class="required-star">*</span>
                                </label>
                                <textarea
                                    class="form-control"
                                    id="add_address"
                                    name="address"
                                    rows="2"
                                    placeholder="Street, City, Province"
                                    required
                                ></textarea>
                            </div>

                            <!-- Age -->
                            <div class="col-md-4">
                                <label for="add_age" class="form-label">
                                    Age <span class="required-star">*</span>
                                </label>
                                <input
                                    type="number"
                                    class="form-control"
                                    id="add_age"
                                    name="age"
                                    min="1"
                                    max="120"
                                    placeholder="18"
                                    required
                                >
                            </div>

                            <!-- Date of Birth -->
                            <div class="col-md-4">
                                <label for="add_dob" class="form-label">
                                    Date of Birth <span class="required-star">*</span>
                                </label>
                                <input
                                    type="date"
                                    class="form-control"
                                    id="add_dob"
                                    name="date_of_birth"
                                    required
                                >
                            </div>

                            <!-- Contact -->
                            <div class="col-md-4">
                                <label for="add_contact" class="form-label">
                                    Contact Number <span class="required-star">*</span>
                                </label>
                                <input
                                    type="text"
                                    class="form-control"
                                    id="add_contact"
                                    name="contact_number"
                                    placeholder="09XXXXXXXXX"
                                    required
                                >
                            </div>

                        </div><!-- /.row -->
                    </div><!-- /.modal-body -->

                    <div class="modal-footer">
                        <button type="button" class="btn-cancel" data-bs-dismiss="modal">
                            <i class="fa-solid fa-xmark me-1"></i>Cancel
                        </button>
                        <button type="submit" class="btn-primary-custom">
                            <i class="fa-solid fa-user-plus me-1"></i>Register User
                        </button>
                    </div>

                </form>
            </div>
        </div>
    </div>


    <!-- ════════════════════════════════════════════════════════ -->
    <!--  EDIT USER MODAL                                        -->
    <!-- ════════════════════════════════════════════════════════ -->
    <div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content" style="border:none;border-radius:16px;overflow:hidden;">
                <form method="POST" action="edit_user.php" id="editUserForm">

                    <div class="modal-header">
                        <h5 class="modal-title" id="editUserModalLabel">
                            <i class="fa-solid fa-pen-to-square"></i>
                            Edit User
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body">
                        <input type="hidden" name="id" id="edit_id">

                        <div class="row g-3">

                            <!-- Full Name -->
                            <div class="col-md-6">
                                <label for="edit_full_name" class="form-label">
                                    Full Name <span class="required-star">*</span>
                                </label>
                                <input
                                    type="text"
                                    class="form-control"
                                    id="edit_full_name"
                                    name="full_name"
                                    required
                                >
                            </div>

                            <!-- Email (read-only) -->
                            <div class="col-md-6">
                                <label for="edit_email" class="form-label">Email Address</label>
                                <input
                                    type="email"
                                    class="form-control"
                                    id="edit_email"
                                    name="email"
                                    readonly
                                    style="background:#f8fafc;color:#94a3b8;"
                                >
                                <div class="form-text" style="font-size:0.75rem;">Email address cannot be changed.</div>
                            </div>

                            <!-- Address -->
                            <div class="col-12">
                                <label for="edit_address" class="form-label">
                                    Address <span class="required-star">*</span>
                                </label>
                                <textarea
                                    class="form-control"
                                    id="edit_address"
                                    name="address"
                                    rows="2"
                                    required
                                ></textarea>
                            </div>

                            <!-- Age -->
                            <div class="col-md-4">
                                <label for="edit_age" class="form-label">
                                    Age <span class="required-star">*</span>
                                </label>
                                <input
                                    type="number"
                                    class="form-control"
                                    id="edit_age"
                                    name="age"
                                    min="1"
                                    max="120"
                                    required
                                >
                            </div>

                            <!-- Date of Birth -->
                            <div class="col-md-4">
                                <label for="edit_date_of_birth" class="form-label">
                                    Date of Birth <span class="required-star">*</span>
                                </label>
                                <input
                                    type="date"
                                    class="form-control"
                                    id="edit_date_of_birth"
                                    name="date_of_birth"
                                    required
                                >
                            </div>

                            <!-- Contact -->
                            <div class="col-md-4">
                                <label for="edit_contact_number" class="form-label">
                                    Contact Number <span class="required-star">*</span>
                                </label>
                                <input
                                    type="text"
                                    class="form-control"
                                    id="edit_contact_number"
                                    name="contact_number"
                                    required
                                >
                            </div>

                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn-cancel" data-bs-dismiss="modal">
                            <i class="fa-solid fa-xmark me-1"></i>Cancel
                        </button>
                        <button type="submit" class="btn-primary-custom">
                            <i class="fa-solid fa-floppy-disk me-1"></i>Save Changes
                        </button>
                    </div>

                </form>
            </div>
        </div>
    </div>


    <!-- ════════════════════════════════════════════════════════ -->
    <!--  DELETE CONFIRMATION MODAL                              -->
    <!-- ════════════════════════════════════════════════════════ -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content" style="border:none;border-radius:16px;overflow:hidden;">

                <div class="modal-header" style="border-bottom:1px solid #fee2e2;background:#fff5f5;">
                    <h5 class="modal-title" id="deleteModalLabel" style="color:#b91c1c;">
                        <i class="fa-solid fa-triangle-exclamation me-1"></i>
                        Confirm Delete
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body text-center" style="padding:1.75rem 1.5rem;">
                    <div style="width:56px;height:56px;background:#fee2e2;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;font-size:1.4rem;color:#b91c1c;">
                        <i class="fa-solid fa-trash"></i>
                    </div>
                    <p style="font-size:0.9rem;color:#374151;font-weight:500;margin-bottom:0.25rem;">
                        Are you sure you want to delete
                    </p>
                    <p style="font-size:1rem;font-weight:700;color:#1e293b;" id="delete_user_name"></p>
                    <p style="font-size:0.8rem;color:#94a3b8;margin:0;">This action cannot be undone.</p>
                </div>

                <div class="modal-footer justify-content-center" style="gap:0.6rem;">
                    <button type="button" class="btn-cancel" data-bs-dismiss="modal">Keep User</button>
                    <a href="#" id="confirmDeleteBtn" class="btn btn-danger-custom">
                        <i class="fa-solid fa-trash me-1"></i>Yes, Delete
                    </a>
                </div>

            </div>
        </div>
    </div>


    <!-- ── Scripts ────────────────────────────────────────────── -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    <script>
        // ── DataTable ─────────────────────────────────────────
        $(document).ready(function () {
            $('#usersTable').DataTable({
                pageLength: 10,
                order: [[0, 'asc']],
                columnDefs: [{ orderable: false, targets: 8 }],
                language: {
                    search: '',
                    searchPlaceholder: 'Search users...',
                    lengthMenu: 'Show _MENU_ users',
                    info: 'Showing _START_ to _END_ of _TOTAL_ users',
                    emptyTable: 'No users found.'
                }
            });
        });

        // ── Open Edit Modal ───────────────────────────────────
        function openEditModal(id, name, email, address, age, dob, contact) {
            document.getElementById('edit_id').value            = id;
            document.getElementById('edit_full_name').value     = name;
            document.getElementById('edit_email').value         = email;
            document.getElementById('edit_address').value       = address;
            document.getElementById('edit_age').value           = age;
            document.getElementById('edit_date_of_birth').value = dob;
            document.getElementById('edit_contact_number').value = contact;
            new bootstrap.Modal(document.getElementById('editUserModal')).show();
        }

        // ── Open Delete Modal ─────────────────────────────────
        function openDeleteModal(id, name) {
            document.getElementById('delete_user_name').textContent = name;
            document.getElementById('confirmDeleteBtn').href = 'delete_user.php?id=' + id;
            new bootstrap.Modal(document.getElementById('deleteModal')).show();
        }

        // ── Toggle password visibility ────────────────────────
        function togglePwField(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon  = document.getElementById(iconId);
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        // ── Password strength meter ───────────────────────────
        function checkPasswordStrength(value) {
            const fill = document.getElementById('strengthFill');
            const text = document.getElementById('strengthText');
            let score = 0;
            if (value.length >= 8)               score++;
            if (/[A-Z]/.test(value))             score++;
            if (/[0-9]/.test(value))             score++;
            if (/[^A-Za-z0-9]/.test(value))     score++;

            const levels = [
                { w: '0%',   bg: '#e2e8f0', label: '' },
                { w: '25%',  bg: '#ef4444', label: 'Weak' },
                { w: '50%',  bg: '#f97316', label: 'Fair' },
                { w: '75%',  bg: '#eab308', label: 'Good' },
                { w: '100%', bg: '#22c55e', label: 'Strong' }
            ];
            const lv = levels[score] || levels[0];
            fill.style.width      = lv.w;
            fill.style.background = lv.bg;
            text.textContent      = lv.label;
            text.style.color      = lv.bg;
        }

        // ── Client-side validation for Add User form ──────────
        document.getElementById('addUserForm').addEventListener('submit', function (e) {
            const pw  = document.getElementById('add_password').value;
            const cpw = document.getElementById('add_confirm_password').value;

            if (pw !== cpw) {
                e.preventDefault();
                showToast('Passwords do not match.', 'error');
                return;
            }

            if (pw.length < 8) {
                e.preventDefault();
                showToast('Password must be at least 8 characters.', 'error');
                return;
            }
        });

        // ── Toast helper ──────────────────────────────────────
        function showToast(message, type) {
            const el   = document.getElementById('toastEl');
            const body = document.getElementById('toastBody');

            el.classList.remove('toast-success', 'toast-error');
            el.classList.add(type === 'success' ? 'toast-success' : 'toast-error');

            const icon = type === 'success'
                ? '<i class="fa-solid fa-circle-check" style="color:#22c55e;font-size:1.1rem;"></i>'
                : '<i class="fa-solid fa-circle-exclamation" style="color:#ef4444;font-size:1.1rem;"></i>';

            body.innerHTML = icon + ' ' + message;

            const toast = new bootstrap.Toast(el, { delay: 4000 });
            toast.show();
        }

        // ── Show flash toast on page load ─────────────────────
        (function () {
            const success = '<?php echo addslashes($success); ?>';
            const error   = '<?php echo addslashes(urldecode($error)); ?>';

            if (success === 'updated') {
                showToast('User updated successfully!', 'success');
            } else if (success === 'deleted') {
                showToast('User deleted successfully!', 'success');
            } else if (success === 'created') {
                showToast('New user registered successfully!', 'success');
            }

            if (error) {
                showToast(error, 'error');
            }
        })();
    </script>

</body>
</html>
