<?php

include '../config/connect.php';
include 'includes/user_operations.php';

// Khởi động session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Kiểm tra đăng nhập và quyền admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 1) {
    header("Location: /Case_Study/auth/login.php");
    exit();
}

$error = '';
$success = '';
$errors_add = [];
$errors_edit = [];
$errors_change_pass = [];

// ============== XỬ LÝ THÊM MỚI TÀI KHOẢN ==============
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');
    $role = trim($_POST['role'] ?? '0');

    $result = addUser($name, $username, $password, $confirm_password, $role, $conn);

    if ($result['success']) {
        $success = $result['message'];
        // Lấy lại danh sách
        $sql = "SELECT * FROM users ORDER BY ID DESC";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $users = $stmt->fetchAll();
    } else {
        $error = $result['message'];
    }
}

// ============== XỬ LÝ CHỈNH SỬA TÀI KHOẢN ==============
else if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $user_id = (int)$_POST['user_id'] ?? 0;
    $name = trim($_POST['edit_name'] ?? '');
    $username = trim($_POST['edit_username'] ?? '');
    $role = trim($_POST['edit_role'] ?? '0');

    $result = updateUser($user_id, $name, $username, $role, $conn);

    if ($result['success']) {
        $success = $result['message'];
        // Lấy lại danh sách
        $sql = "SELECT * FROM users ORDER BY ID DESC";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $users = $stmt->fetchAll();
    } else {
        $error = $result['message'];
    }
}

// ============== XỬ LÝ ĐỔI MẬT KHẨU ==============
else if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $user_id = (int)$_POST['user_id'] ?? 0;
    $new_password = trim($_POST['new_password'] ?? '');
    $confirm_new_password = trim($_POST['confirm_new_password'] ?? '');

    $result = changePassword($user_id, $new_password, $confirm_new_password, $conn);

    if ($result['success']) {
        $success = $result['message'];
        // Lấy lại danh sách
        $sql = "SELECT * FROM users ORDER BY ID DESC";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $users = $stmt->fetchAll();
    } else {
        $error = $result['message'];
    }
}

// ============== XỬ LÝ XÓA NGƯỜI DÙNG ==============
else if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $user_id = (int)$_POST['user_id'] ?? 0;

    $result = deleteUser($user_id, $_SESSION['user_id'], $conn);

    if ($result['success']) {
        $success = $result['message'];
        // Lấy lại danh sách
        $sql = "SELECT * FROM users ORDER BY ID DESC";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $users = $stmt->fetchAll();
    } else {
        $error = $result['message'];
    }
}

// ============== LẤY DANH SÁCH NGƯỜI DÙNG ==============
try {
    $sql = "SELECT * FROM users ORDER BY ID DESC";
    $result = $conn->query($sql);
    $users = $result->fetchAll();
} catch (PDOException $e) {
    die("Lỗi: " . $e->getMessage());
}
?>

<?php include '../includes/header.php'; ?>

<div class="container-fluid py-4" style="max-width: 1400px; margin: 0 auto;">
    <div class="row">
        <!-- Sidebar Menu -->
        <div class="col-lg-3 mb-4">
            <div class="list-group sticky-top" style="top: 100px;">
                <a href="dashboard.php" class="list-group-item list-group-item-action" style="border-radius: 8px; border: none; margin-bottom: 0.5rem; font-weight: 500; transition: all 0.3s; color: #374151;">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </a>
                <a href="manage_motels.php" class="list-group-item list-group-item-action" style="border-radius: 8px; border: none; margin-bottom: 0.5rem; font-weight: 500; transition: all 0.3s; color: #374151;">
                    <i class="bi bi-house"></i> Quản lý phòng trọ
                </a>
                <a href="manage_users.php" class="list-group-item list-group-item-action active" style="background-color: #0066cc; color: white; border-radius: 8px; border: none; margin-bottom: 0.5rem; font-weight: 500; transition: all 0.3s;">
                    <i class="bi bi-people"></i> Quản lý người dùng
                </a>
                <a href="statistics.php" class="list-group-item list-group-item-action" style="border-radius: 8px; border: none; font-weight: 500; transition: all 0.3s; color: #374151;">
                    <i class="bi bi-bar-chart"></i> Thống kê
                </a>
            </div>
        </div>

        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="fw-bold mb-0">
                        <i class="bi bi-people-fill"></i> Quản lý người dùng
                    </h1>
                    <p class="text-muted mb-0 mt-1">Quản lý tài khoản người dùng hệ thống</p>
                </div>
                <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addUserModal">
                    <i class="bi bi-plus-circle"></i> Thêm mới
                </button>
            </div>

            <!-- Thông báo lỗi -->
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <strong>Lỗi:</strong> <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Thông báo thành công -->
            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill"></i>
                    <strong>Thành công:</strong> <?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Bảng danh sách người dùng -->
            <div class="card shadow-sm border-0" style="border-radius: 10px;">
                <div class="card-header bg-light border-bottom">
                    <h5 class="mb-0">
                        <i class="bi bi-list-ul"></i> Danh sách người dùng (<?php echo count($users); ?>)
                    </h5>
                </div>
                <div class="card-body p-0">
                    <?php if (count($users) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 8%;">
                                            <i class="bi bi-hash"></i> ID
                                        </th>
                                        <th style="width: 20%;">
                                            <i class="bi bi-person"></i> Họ tên
                                        </th>
                                        <th style="width: 20%;">
                                            <i class="bi bi-at"></i> Username
                                        </th>
                                        <th style="width: 22%;">
                                            <i class="bi bi-envelope"></i> Email
                                        </th>
                                        <th style="width: 15%;">
                                            <i class="bi bi-shield"></i> Vai trò
                                        </th>
                                        <th style="width: 15%;">
                                            <i class="bi bi-gear"></i> Hành động
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $user): ?>
                                        <tr>
                                            <td class="align-middle">
                                                <span class="badge bg-light text-dark"><?php echo $user['ID']; ?></span>
                                            </td>
                                            <td class="align-middle">
                                                <strong><?php echo htmlspecialchars($user['Name']); ?></strong>
                                            </td>
                                            <td class="align-middle">
                                                <code><?php echo htmlspecialchars($user['Username']); ?></code>
                                            </td>
                                            <td class="align-middle">
                                                <small><?php echo htmlspecialchars($user['Email'] ?? '-'); ?></small>
                                            </td>
                                            <td class="align-middle">
                                                <?php if ($user['Role'] == 1): ?>
                                                    <span class="badge bg-danger">
                                                        <i class="bi bi-shield-lock"></i> Admin
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-info">
                                                        <i class="bi bi-person-check"></i> Người dùng
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="align-middle">
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <!-- Nút Chỉnh sửa -->
                                                    <button type="button" class="btn btn-outline-primary"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#editUserModal"
                                                        onclick="loadUserData(<?php echo $user['ID']; ?>)"
                                                        title="Chỉnh sửa">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>

                                                    <!-- Nút Đổi mật khẩu -->
                                                    <button type="button" class="btn btn-outline-warning"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#changePasswordModal"
                                                        onclick="setChangePasswordUserId(<?php echo $user['ID']; ?>, '<?php echo htmlspecialchars($user['Name']); ?>')"
                                                        title="Đổi mật khẩu">
                                                        <i class="bi bi-lock"></i>
                                                    </button>

                                                    <!-- Nút Xóa (không cho xóa bản thân) -->
                                                    <?php if ($user['ID'] != $_SESSION['user_id']): ?>
                                                        <button type="button" class="btn btn-outline-danger"
                                                            onclick="deleteUserConfirm(<?php echo $user['ID']; ?>, '<?php echo htmlspecialchars($user['Name']); ?>')"
                                                            title="Xóa">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    <?php else: ?>
                                                        <button type="button" class="btn btn-outline-secondary" disabled title="(Bạn)">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info text-center m-4 mb-0">
                            <i class="bi bi-info-circle"></i> Không có người dùng nào trong hệ thống
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ==================== THÊM MỚI TÀI KHOẢN ==================== -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold">
                    <i class="bi bi-plus-circle"></i> Thêm tài khoản mới
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">

                    <!-- Tên người dùng -->
                    <div class="mb-3">
                        <label for="addName" class="form-label fw-bold">
                            <i class="bi bi-person"></i> Tên người dùng
                        </label>
                        <input type="text" class="form-control" id="addName" name="name"
                            placeholder="Nhập tên người dùng" required>
                    </div>

                    <!-- Username -->
                    <div class="mb-3">
                        <label for="addUsername" class="form-label fw-bold">
                            <i class="bi bi-at"></i> Username
                        </label>
                        <input type="text" class="form-control" id="addUsername" name="username"
                            placeholder="Nhập username" required>
                        <small class="text-muted">Không được trùng với username khác</small>
                    </div>

                    <!-- Mật khẩu -->
                    <div class="mb-3">
                        <label for="addPassword" class="form-label fw-bold">
                            <i class="bi bi-key"></i> Mật khẩu
                        </label>
                        <input type="password" class="form-control" id="addPassword" name="password"
                            placeholder="Nhập mật khẩu (tối thiểu 6 ký tự)" required>
                    </div>

                    <!-- Xác nhận mật khẩu -->
                    <div class="mb-3">
                        <label for="addConfirmPassword" class="form-label fw-bold">
                            <i class="bi bi-key-fill"></i> Xác nhận mật khẩu
                        </label>
                        <input type="password" class="form-control" id="addConfirmPassword" name="confirm_password"
                            placeholder="Xác nhận mật khẩu" required>
                    </div>

                    <!-- Vai trò -->
                    <div class="mb-3">
                        <label for="addRole" class="form-label fw-bold">
                            <i class="bi bi-shield"></i> Vai trò
                        </label>
                        <select class="form-select" id="addRole" name="role" required>
                            <option value="0">👤 Người dùng thường</option>
                            <option value="1">🔐 Quản trị viên</option>
                        </select>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check-circle"></i> Thêm mới
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==================== CHỈNH SỬA TÀI KHOẢN ==================== -->
<div class="modal fade" id="editUserModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">
                    <i class="bi bi-pencil-square"></i> Chỉnh sửa tài khoản
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" id="editUserId" name="user_id" value="">

                    <!-- Tên người dùng -->
                    <div class="mb-3">
                        <label for="editName" class="form-label fw-bold">
                            <i class="bi bi-person"></i> Tên người dùng
                        </label>
                        <input type="text" class="form-control" id="editName" name="edit_name" required>
                    </div>

                    <!-- Username -->
                    <div class="mb-3">
                        <label for="editUsername" class="form-label fw-bold">
                            <i class="bi bi-at"></i> Username
                        </label>
                        <input type="text" class="form-control" id="editUsername" name="edit_username" required>
                        <small class="text-muted">Không được trùng với username khác</small>
                    </div>

                    <!-- Vai trò -->
                    <div class="mb-3">
                        <label for="editRole" class="form-label fw-bold">
                            <i class="bi bi-shield"></i> Vai trò
                        </label>
                        <select class="form-select" id="editRole" name="edit_role" required>
                            <option value="0">👤 Người dùng thường</option>
                            <option value="1">🔐 Quản trị viên</option>
                        </select>
                    </div>

                    <div class="alert alert-info" role="alert">
                        <i class="bi bi-info-circle"></i>
                        <strong>Lưu ý:</strong> Để đổi mật khẩu, vui lòng sử dụng nút "Đổi mật khẩu"
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle"></i> Cập nhật
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==================== ĐỔI MẬT KHẨU ==================== -->
<div class="modal fade" id="changePasswordModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title fw-bold">
                    <i class="bi bi-lock"></i> Đổi mật khẩu
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="change_password">
                    <input type="hidden" id="changePasswordUserId" name="user_id" value="">

                    <div class="alert alert-light" role="alert">
                        <strong>Người dùng:</strong> <span id="changePasswordUserName"></span>
                    </div>

                    <!-- Mật khẩu mới -->
                    <div class="mb-3">
                        <label for="newPassword" class="form-label fw-bold">
                            <i class="bi bi-key"></i> Mật khẩu mới
                        </label>
                        <input type="password" class="form-control" id="newPassword" name="new_password"
                            placeholder="Nhập mật khẩu mới (tối thiểu 6 ký tự)" required>
                    </div>

                    <!-- Xác nhận mật khẩu mới -->
                    <div class="mb-3">
                        <label for="confirmNewPassword" class="form-label fw-bold">
                            <i class="bi bi-key-fill"></i> Xác nhận mật khẩu mới
                        </label>
                        <input type="password" class="form-control" id="confirmNewPassword" name="confirm_new_password"
                            placeholder="Xác nhận mật khẩu mới" required>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-check-circle"></i> Đổi mật khẩu
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==================== MODAL XÁC NHẬN XÓA ==================== -->
<div class="modal fade" id="deleteConfirmModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold">
                    <i class="bi bi-exclamation-triangle"></i> Xác nhận xóa
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <div class="alert alert-danger" role="alert">
                    <i class="bi bi-exclamation-circle"></i>
                    <strong>Cảnh báo:</strong> Bạn sắp xóa tài khoản người dùng
                </div>
                <p class="mb-3">
                    <strong>Tên:</strong> <span id="deleteUserName"></span>
                </p>
                <p class="mb-0 text-danger">
                    <i class="bi bi-info-circle"></i>
                    <strong>Tất cả bài đăng phòng trọ của người dùng này cũng sẽ bị xóa!</strong>
                </p>
            </div>

            <form method="POST" action="">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" id="deleteUserId" name="user_id" value="">

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-trash"></i> Xóa vĩnh viễn
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>



<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    /**
     * Hàm load dữ liệu user vào form chỉnh sửa
     */
    function loadUserData(userId) {
        // Lấy dữ liệu từ server (có thể thêm AJAX hoặc lấy từ DOM)
        const nameElement = event.target.closest('button').parentElement.parentElement.cells[1];
        const usernameElement = event.target.closest('button').parentElement.parentElement.cells[2];
        const roleElement = event.target.closest('button').parentElement.parentElement.cells[4];

        // Cách đơn giản: lấy từ bảng
        const row = event.target.closest('tr');
        const name = row.cells[1].innerText;
        const username = row.cells[2].innerText;
        const roleText = row.cells[4].innerText;

        // Xác định vai trò từ text
        const role = roleText.includes('Admin') ? '1' : '0';

        // Điền vào form
        document.getElementById('editUserId').value = userId;
        document.getElementById('editName').value = name;
        document.getElementById('editUsername').value = username;
        document.getElementById('editRole').value = role;
    }

    /**
     * Hàm set user ID cho modal đổi mật khẩu
     */
    function setChangePasswordUserId(userId, userName) {
        document.getElementById('changePasswordUserId').value = userId;
        document.getElementById('changePasswordUserName').innerText = userName;
    }

    /**
     * Hàm xác nhận xóa user
     */
    function deleteUserConfirm(userId, userName) {
        document.getElementById('deleteUserId').value = userId;
        document.getElementById('deleteUserName').innerText = userName;

        // Mở modal
        const deleteModal = new bootstrap.Modal(document.getElementById('deleteConfirmModal'));
        deleteModal.show();
    }
</script>

<?php include '../includes/footer.php'; ?>