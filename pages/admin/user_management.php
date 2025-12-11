<?php
// pages/admin/user_management.php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    header('Location: ../../auth/login.php');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Validation
    $errors = [];
    if (empty($username)) {
        $errors[] = "Username harus diisi";
    }
    if (empty($password)) {
        $errors[] = "Password harus diisi";
    }
    if ($password !== $confirmPassword) {
        $errors[] = "Password tidak cocok";
    }

    if (empty($errors)) {
        try {
            $pdo = getConnection();
            
            // Check if username exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $errors[] = "Username sudah digunakan";
            } else {
                // Create new user
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("
                    INSERT INTO users (username, password, role, full_name, is_active, created_at) 
                    VALUES (?, ?, 'user', ?, 1, NOW())
                ");
                $stmt->execute([$username, $hashedPassword, $username]);

                // Log activity
                $admin_id = $_SESSION['user_id'];
                logActivity($pdo, $admin_id, 'CREATE_USER', "Admin membuat user baru: $username");

                $_SESSION['success'] = "Pengguna baru berhasil ditambahkan";
                header('Location: dashboard.php');
                exit();
            }
        } catch (PDOException $e) {
            $errors[] = "Error database: " . $e->getMessage();
        }
    }
}

// Get existing users
try {
    $pdo = getConnection();
    $stmt = $pdo->query("
        SELECT id, username, role, full_name, is_active, created_at, last_login 
        FROM users 
        WHERE role = 'user' 
        ORDER BY created_at DESC
    ");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Error mengambil data pengguna: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pengguna - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .modal-header { background-color: #f8f9fa; }
        .user-table th { background-color: #f8f9fa; }
        .btn-action { width: 38px; }
    </style>
</head>
<body>
    <?php include '../../templates/admin-header.php'; ?>

    <div class="container mt-4">
        <!-- Notifikasi Toast -->
        <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 11">
            <div id="successToast" class="toast align-items-center text-white bg-success border-0" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body">
                        <i class="fas fa-check-circle me-2"></i>
                        <span id="successToastMessage"></span>
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            </div>
        </div>
        <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 11">
            <div id="errorToast" class="toast align-items-center text-white bg-danger border-0" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <span id="errorToastMessage"></span>
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            </div>
        </div>
        
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php 
                    echo htmlspecialchars($_SESSION['success_message']); 
                    $successMessage = htmlspecialchars($_SESSION['success_message']);
                    unset($_SESSION['success_message']);
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    document.getElementById('successToastMessage').textContent = '<?php echo $successMessage; ?>';
                    const toast = new bootstrap.Toast(document.getElementById('successToast'));
                    toast.show();
                });
            </script>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php 
                    echo htmlspecialchars($_SESSION['error_message']); 
                    $errorMessage = htmlspecialchars($_SESSION['error_message']);
                    unset($_SESSION['error_message']);
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    document.getElementById('errorToastMessage').textContent = '<?php echo $errorMessage; ?>';
                    const toast = new bootstrap.Toast(document.getElementById('errorToast'));
                    toast.show();
                });
            </script>
        <?php endif; ?>
        
        <div class="row mb-4">
            <div class="col-md-6">
                <h2><i class="fas fa-users"></i> Manajemen Pengguna</h2>
            </div>
            <div class="col-md-6 text-end">
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
                    <i class="fas fa-user-plus"></i> Tambah Pengguna
                </button>
            </div>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?php 
                    echo htmlspecialchars($_SESSION['success']);
                    unset($_SESSION['success']);
                ?>
            </div>
        <?php endif; ?>

        <!-- User Table -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover user-table">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Nama Lengkap</th>
                                <th>Status</th>
                                <th>Dibuat</th>
                                <th>Login Terakhir</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                    <td>
                                        <?php if ($user['is_active']): ?>
                                            <span class="badge bg-success">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Nonaktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <?php 
                                            echo $user['last_login'] 
                                                ? date('d/m/Y H:i', strtotime($user['last_login']))
                                                : '-';
                                        ?>
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-sm btn-info btn-action"
                                                    data-bs-toggle="tooltip" title="Edit" 
                                                    onclick="editUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>', '<?php echo htmlspecialchars($user['full_name']); ?>')">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-warning btn-action"
                                                    data-bs-toggle="tooltip" title="Ganti Password"
                                                    onclick="changePassword(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')">
                                                <i class="fas fa-key"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-secondary btn-action"
                                                    data-bs-toggle="tooltip" title="Reset Password"
                                                    onclick="resetPassword(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')">
                                                <i class="fas fa-undo"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger btn-action"
                                                    data-bs-toggle="tooltip" title="Hapus"
                                                    onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Add User Modal -->
    <div class="modal fade" id="addUserModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Pengguna Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="" class="needs-validation" novalidate>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" class="form-control" id="username" name="username" required>
                            <div class="invalid-feedback">Username harus diisi</div>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                            <div class="invalid-feedback">Password harus diisi</div>
                        </div>
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Konfirmasi Password</label>
                            <input type="password" class="form-control" id="confirm_password" 
                                   name="confirm_password" required>
                            <div class="invalid-feedback">Password tidak cocok</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Tambah Pengguna</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Form validation
        document.addEventListener('DOMContentLoaded', function() {
            const forms = document.querySelectorAll('.needs-validation');
            
            Array.from(forms).forEach(form => {
                form.addEventListener('submit', event => {
                    console.log('Form submission attempted: ', form.id, form.action);
                    
                    if (!form.checkValidity()) {
                        event.preventDefault();
                        event.stopPropagation();
                        console.log('Form validation failed');
                    } else {
                        console.log('Form is valid, submitting...');
                    }

                    // Validasi password untuk form tambah user
                    const password = form.querySelector('#password');
                    const confirmPassword = form.querySelector('#confirm_password');
                    
                    if (password && confirmPassword && password.value !== confirmPassword.value) {
                        event.preventDefault();
                        confirmPassword.setCustomValidity('Password tidak cocok');
                    } else if (confirmPassword) {
                        confirmPassword.setCustomValidity('');
                    }
                    
                    // Validasi password untuk form ganti password
                    const newPassword = form.querySelector('#newPassword');
                    const confirmNewPassword = form.querySelector('#confirmNewPassword');
                    
                    if (newPassword && confirmNewPassword && newPassword.value !== confirmNewPassword.value) {
                        event.preventDefault();
                        confirmNewPassword.setCustomValidity('Password tidak cocok');
                    } else if (confirmNewPassword) {
                        confirmNewPassword.setCustomValidity('');
                    }

                    form.classList.add('was-validated');
                });
            });

            // Initialize tooltips
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });
    
        // Fungsi untuk menampilkan modal ganti password
        function changePassword(userId, username) {
            document.getElementById('changePasswordUserId').value = userId;
            document.getElementById('changePasswordUsername').textContent = username;
            
            // Reset form
            document.getElementById('changePasswordForm').reset();
            document.getElementById('changePasswordForm').classList.remove('was-validated');
            
            // Reset feedback
            const feedback = document.getElementById('changePasswordFeedback');
            feedback.classList.add('d-none');
            feedback.textContent = '';
            
            // Show modal
            const modal = new bootstrap.Modal(document.getElementById('changePasswordModal'));
            modal.show();
            
            // Console log untuk debugging
            console.log('Change password modal shown for user ID: ' + userId);
            
            // Setup manual form handler
            document.getElementById('changePasswordForm').onsubmit = function(e) {
                console.log('Change password form submitted via handler');
                
                const newPassword = document.getElementById('newPassword').value;
                const confirmPassword = document.getElementById('confirmNewPassword').value;
                
                // Validasi
                if (!newPassword) {
                    e.preventDefault();
                    feedback.textContent = 'Password baru harus diisi';
                    feedback.classList.remove('d-none');
                    return false;
                }
                
                if (newPassword !== confirmPassword) {
                    e.preventDefault();
                    feedback.textContent = 'Password baru dan konfirmasi tidak cocok';
                    feedback.classList.remove('d-none');
                    return false;
                }
                
                // Semua valid, tampilkan notifikasi
                alert('Memproses perubahan password untuk ' + username + '...');
                return true;
            };
        }
        
        // Fungsi untuk reset password
        function resetPassword(userId, username) {
            if (confirm(`Apakah Anda yakin ingin mereset password untuk pengguna ${username}?`)) {
                // Submit form untuk reset password
                document.getElementById('resetUserId').value = userId;
                alert('Memproses reset password untuk ' + username + '...');
                document.getElementById('resetPasswordForm').submit();
                
                // Console log untuk debugging
                console.log('Reset password form submitted for user ID: ' + userId);
            }
        }
        
        // Fungsi untuk edit user
        function editUser(userId, username, fullName) {
            // Set nilai form
            document.getElementById('editUserId').value = userId;
            document.getElementById('editUsername').value = username;
            document.getElementById('editFullName').value = fullName;
            
            // Show modal
            const modal = new bootstrap.Modal(document.getElementById('editUserModal'));
            modal.show();
        }
        
        // Fungsi untuk delete user
        function deleteUser(userId, username) {
            if (confirm(`Apakah Anda yakin ingin menghapus pengguna ${username}?`)) {
                // Submit form untuk delete user
                document.getElementById('deleteUserId').value = userId;
                document.getElementById('deleteUserForm').submit();
            }
        }
    </script>
    
    <!-- Modal Ganti Password -->
    <div class="modal fade" id="changePasswordModal" tabindex="-1" aria-labelledby="changePasswordModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="changePasswordModalLabel">Ganti Password</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="changePasswordForm" action="../../api/admin/change_user_password.php" method="post" class="needs-validation" novalidate>
                    <div class="modal-body">
                        <input type="hidden" name="user_id" id="changePasswordUserId">
                        <p>Ganti password untuk pengguna: <strong id="changePasswordUsername"></strong></p>
                        
                        <div class="mb-3">
                            <label for="newPassword" class="form-label">Password Baru</label>
                            <input type="password" class="form-control" id="newPassword" name="new_password" required>
                            <div class="invalid-feedback">Password baru harus diisi</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="confirmNewPassword" class="form-label">Konfirmasi Password Baru</label>
                            <input type="password" class="form-control" id="confirmNewPassword" name="confirm_new_password" required>
                            <div class="invalid-feedback">Konfirmasi password tidak cocok</div>
                        </div>
                        
                        <!-- Feedback status -->
                        <div id="changePasswordFeedback" class="alert alert-danger d-none"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary" id="changePasswordSubmit" onclick="console.log('Change password submit button clicked');">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Modal Edit User -->
    <div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editUserModalLabel">Edit Pengguna</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="../../api/admin/update_user.php" method="post" class="needs-validation" novalidate>
                    <div class="modal-body">
                        <input type="hidden" name="user_id" id="editUserId">
                        
                        <div class="mb-3">
                            <label for="editUsername" class="form-label">Username</label>
                            <input type="text" class="form-control" id="editUsername" name="username" required>
                            <div class="invalid-feedback">Username harus diisi</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="editFullName" class="form-label">Nama Lengkap</label>
                            <input type="text" class="form-control" id="editFullName" name="full_name" required>
                            <div class="invalid-feedback">Nama lengkap harus diisi</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Form Reset Password (Hidden) -->
    <form id="resetPasswordForm" action="../../api/admin/reset_user_password.php" method="post" style="display: none;">
        <input type="hidden" name="user_id" id="resetUserId">
        <!-- Tambahkan tombol submit untuk berjaga-jaga jika JavaScript tidak berfungsi -->
        <noscript>
            <button type="submit" class="btn btn-primary">Reset Password</button>
        </noscript>
    </form>
    
    <!-- Form Delete User (Hidden) -->
    <form id="deleteUserForm" action="../../api/admin/delete_user.php" method="post" style="display: none;">
        <input type="hidden" name="user_id" id="deleteUserId">
        <!-- Tambahkan tombol submit untuk berjaga-jaga jika JavaScript tidak berfungsi -->
        <noscript>
            <button type="submit" class="btn btn-danger">Hapus User</button>
        </noscript>
    </form>
</body>
</html>