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
    <title>Dashboard - User Management System</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- DataTables -->
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #eef1f5;
        }

        /* Navbar */
        .top-navbar {
            background: #3b6fa0;
            padding: 0 20px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .top-navbar a, .top-navbar span {
            color: #fff;
            text-decoration: none;
            font-size: 14px;
        }

        .navbar-brand-text {
            font-weight: bold;
            font-size: 15px;
            color: #fff;
            text-decoration: none;
        }

        .navbar-right {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .navbar-right a {
            color: #fff;
            text-decoration: none;
            font-size: 13px;
            padding: 4px 10px;
            border: 1px solid rgba(255,255,255,0.35);
            border-radius: 4px;
        }

        .navbar-right a:hover {
            background: rgba(255,255,255,0.15);
        }

        .user-badge {
            color: rgba(255,255,255,0.9);
            font-size: 13px;
        }

        /* Page Body */
        .page-body {
            padding: 20px 25px;
            max-width: 1300px;
            margin: 0 auto;
        }

        .page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 18px;
        }

        .page-header h1 {
            font-size: 20px;
            font-weight: bold;
            margin: 0;
        }

        .page-header .breadcrumb-text {
            font-size: 12px;
            color: #888;
        }

        /* Stat Cards */
        .stat-card {
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 6px;
            padding: 14px 16px;
        }

        .stat-value {
            font-size: 22px;
            font-weight: bold;
        }

        .stat-label {
            font-size: 12px;
            color: #777;
        }

        /* Main Card */
        .main-card {
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 6px;
            overflow: hidden;
        }

        .card-head {
            padding: 12px 16px;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #fafafa;
        }

        .card-head h5 {
            font-size: 15px;
            font-weight: bold;
            margin: 0;
        }

        .card-body-inner { padding: 16px; }

        /* Table */
        #usersTable thead th {
            background: #f5f5f5;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            color: #555;
            padding: 8px 10px;
            border-bottom: 2px solid #ddd;
        }

        #usersTable tbody td {
            font-size: 13px;
            padding: 8px 10px;
            vertical-align: middle;
        }

        #usersTable tbody tr:hover { background: #f8f9fb; }

        .user-name-cell {
            font-weight: 600;
        }

        /* Action Buttons */
        .btn-edit {
            background: #3b6fa0;
            color: #fff;
            border: none;
            padding: 4px 10px;
            font-size: 12px;
            border-radius: 3px;
            cursor: pointer;
        }

        .btn-delete {
            background: #cc3333;
            color: #fff;
            border: none;
            padding: 4px 10px;
            font-size: 12px;
            border-radius: 3px;
            cursor: pointer;
        }

        .btn-edit:hover { opacity: 0.85; }
        .btn-delete:hover { opacity: 0.85; }

        /* Add User Button */
        .btn-add-user {
            background: #3b6fa0;
            color: #fff;
            border: none;
            border-radius: 4px;
            padding: 7px 14px;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
        }

        .btn-add-user:hover { opacity: 0.88; color: #fff; }

        /* Modal overrides */
        .modal-header {
            background: #f5f5f5;
            padding: 12px 16px;
        }

        .modal-title {
            font-size: 15px;
            font-weight: bold;
        }

        .form-label {
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 3px;
        }

        .form-control, .form-select {
            font-size: 13px;
        }

        .required-star { color: red; }

        /* Custom modal buttons */
        .btn-primary-custom {
            background: #3b6fa0;
            border: none;
            color: #fff;
            font-size: 13px;
            padding: 6px 14px;
            border-radius: 4px;
        }
        .btn-primary-custom:hover { opacity: 0.88; color: #fff; }

        .btn-cancel {
            background: #eee;
            border: none;
            color: #555;
            font-size: 13px;
            padding: 6px 14px;
            border-radius: 4px;
        }
        .btn-cancel:hover { background: #ddd; }

        .btn-danger-custom {
            background: #cc3333;
            border: none;
            color: #fff;
            font-size: 13px;
            padding: 6px 14px;
            border-radius: 4px;
        }
        .btn-danger-custom:hover { opacity: 0.88; color: #fff; }

        /* Toast */
        .toast-container { z-index: 9999; }
        .toast { min-width: 260px; }
        .toast-success { border-left: 4px solid #28a745; }
        .toast-error   { border-left: 4px solid #cc3333; }
        .toast-body { font-size: 13px; padding: 10px 14px; }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav class="top-navbar">
        <a href="dashboard.php" class="navbar-brand-text">
            User Management System
        </a>

        <div class="navbar-right">
            <a href="products.php">Products</a>
            <span class="user-badge d-none d-sm-inline">
                <?php echo htmlspecialchars($_SESSION['full_name']); ?>
            </span>
            <a href="logout.php">Logout</a>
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
                <h1>Dashboard</h1>
                <p class="breadcrumb-text mb-0">Manage all registered users</p>
            </div>
            <button class="btn-add-user" data-bs-toggle="modal" data-bs-target="#addUserModal">
                + Add New User
            </button>
        </div>

        <!-- Stat Cards -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-4">
                <div class="stat-card">
                    <div class="stat-value"><?php echo $total_users; ?></div>
                    <div class="stat-label">Total Users</div>
                </div>
            </div>
            <div class="col-6 col-md-4">
                <div class="stat-card">
                    <div class="stat-value"><?php echo $new_this_month; ?></div>
                    <div class="stat-label">Added This Month</div>
                </div>
            </div>
            <div class="col-6 col-md-4">
                <div class="stat-card">
                    <div class="stat-value">1</div>
                    <div class="stat-label">Admin Users</div>
                </div>
            </div>
        </div>

        <!-- Users Table Card -->
        <div class="main-card">
            <div class="card-head">
                <h5>Registered Users (<?php echo $total_users; ?>)</h5>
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
                                    <td><?php echo $row_num++; ?></td>
                                    <td>
                                        <span class="user-name-cell">
                                            <?php echo htmlspecialchars($user['full_name']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td style="max-width:160px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="<?php echo htmlspecialchars($user['address']); ?>">
                                        <?php echo htmlspecialchars($user['address']); ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($user['age']); ?></td>
                                    <td><?php echo htmlspecialchars($user['date_of_birth']); ?></td>
                                    <td><?php echo htmlspecialchars($user['contact_number']); ?></td>
                                    <td style="font-size:12px;color:#888;">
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
                                            >Edit</button>
                                            <button
                                                class="btn-delete"
                                                onclick="openDeleteModal(<?php echo $user['id']; ?>, '<?php echo addslashes($user['full_name']); ?>')"
                                            >Delete</button>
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
            <div class="modal-content">
                <form method="POST" action="register_user.php" id="addUserForm" novalidate>

                    <div class="modal-header">
                        <h5 class="modal-title" id="addUserModalLabel">Add New User</h5>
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
                                <input
                                    type="password"
                                    class="form-control"
                                    id="add_password"
                                    name="password"
                                    placeholder="At least 8 characters"
                                    required
                                >
                            </div>

                            <!-- Confirm Password -->
                            <div class="col-md-6">
                                <label for="add_confirm_password" class="form-label">
                                    Confirm Password <span class="required-star">*</span>
                                </label>
                                <input
                                    type="password"
                                    class="form-control"
                                    id="add_confirm_password"
                                    name="confirm_password"
                                    placeholder="Re-enter password"
                                    required
                                >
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
                        <button type="button" class="btn-cancel" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn-primary-custom">Register User</button>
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
            <div class="modal-content">
                <form method="POST" action="edit_user.php" id="editUserForm">

                    <div class="modal-header">
                        <h5 class="modal-title" id="editUserModalLabel">Edit User</h5>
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
                        <button type="button" class="btn-cancel" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn-primary-custom">Save Changes</button>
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
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title" id="deleteModalLabel">Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body text-center">
                    <p>Are you sure you want to delete</p>
                    <p><strong id="delete_user_name"></strong></p>
                    <p style="font-size:12px;color:#999;">This action cannot be undone.</p>
                </div>

                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn-cancel" data-bs-dismiss="modal">Cancel</button>
                    <a href="#" id="confirmDeleteBtn" class="btn btn-danger-custom">Yes, Delete</a>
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

        // Toast helper
        function showToast(message, type) {
            const el   = document.getElementById('toastEl');
            const body = document.getElementById('toastBody');
            el.classList.remove('toast-success', 'toast-error');
            el.classList.add(type === 'success' ? 'toast-success' : 'toast-error');
            body.textContent = message;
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
