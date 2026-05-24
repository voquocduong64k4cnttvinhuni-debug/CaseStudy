<?php
/**
 * File xử lý các thao tác với tài khoản người dùng
 * - Thêm mới
 * - Chỉnh sửa
 * - Đổi mật khẩu
 */

// Hàm thêm mới tài khoản
function addUser($name, $username, $password, $confirm_password, $role, $conn) {
    $errors = [];
    
    // Kiểm tra dữ liệu không rỗng
    if (empty($name)) {
        $errors[] = 'Vui lòng nhập tên người dùng';
    }
    if (empty($username)) {
        $errors[] = 'Vui lòng nhập username';
    }
    if (empty($password)) {
        $errors[] = 'Vui lòng nhập mật khẩu';
    }
    if (empty($confirm_password)) {
        $errors[] = 'Vui lòng xác nhận mật khẩu';
    }
    
    // Kiểm tra password khớp
    if (!empty($password) && !empty($confirm_password) && $password !== $confirm_password) {
        $errors[] = 'Mật khẩu xác nhận không khớp';
    }
    
    // Kiểm tra password tối thiểu 6 ký tự
    if (!empty($password) && strlen($password) < 6) {
        $errors[] = 'Mật khẩu phải ít nhất 6 ký tự';
    }
    
    // Kiểm tra username đã tồn tại
    if (!empty($username)) {
        try {
            $sql = "SELECT ID FROM users WHERE Username = ?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$username]);
            if ($stmt->rowCount() > 0) {
                $errors[] = 'Username đã tồn tại trong hệ thống';
            }
        } catch (PDOException $e) {
            $errors[] = 'Lỗi kiểm tra username: ' . $e->getMessage();
        }
    }
    
    // Nếu có lỗi, return kết quả
    if (!empty($errors)) {
        return [
            'success' => false,
            'message' => implode('<br>', $errors)
        ];
    }
    
    // Thêm tài khoản mới
    try {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        $sql = "INSERT INTO users (Name, Username, Password, Role, Email, Phone) 
                VALUES (?, ?, ?, ?, '', '')";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$name, $username, $hashed_password, (int)$role]);
        
        return [
            'success' => true,
            'message' => 'Tài khoản mới đã được thêm thành công'
        ];
    } catch (PDOException $e) {
        return [
            'success' => false,
            'message' => 'Lỗi thêm tài khoản: ' . $e->getMessage()
        ];
    }
}

// Hàm cập nhật thông tin tài khoản
function updateUser($user_id, $name, $username, $role, $conn) {
    $errors = [];
    
    // Kiểm tra dữ liệu không rỗng
    if (empty($name)) {
        $errors[] = 'Vui lòng nhập tên người dùng';
    }
    if (empty($username)) {
        $errors[] = 'Vui lòng nhập username';
    }
    
    if (!empty($errors)) {
        return [
            'success' => false,
            'message' => implode('<br>', $errors)
        ];
    }
    
    // Kiểm tra username tồn tại (của user khác)
    try {
        $sql = "SELECT ID FROM users WHERE Username = ? AND ID != ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$username, $user_id]);
        if ($stmt->rowCount() > 0) {
            return [
                'success' => false,
                'message' => 'Username này đã được sử dụng bởi người dùng khác'
            ];
        }
    } catch (PDOException $e) {
        return [
            'success' => false,
            'message' => 'Lỗi kiểm tra username: ' . $e->getMessage()
        ];
    }
    
    // Cập nhật thông tin
    try {
        $sql = "UPDATE users SET Name = ?, Username = ?, Role = ? WHERE ID = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$name, $username, (int)$role, $user_id]);
        
        return [
            'success' => true,
            'message' => 'Cập nhật tài khoản thành công'
        ];
    } catch (PDOException $e) {
        return [
            'success' => false,
            'message' => 'Lỗi cập nhật tài khoản: ' . $e->getMessage()
        ];
    }
}

// Hàm đổi mật khẩu
function changePassword($user_id, $new_password, $confirm_password, $conn) {
    $errors = [];
    
    // Kiểm tra dữ liệu
    if (empty($new_password)) {
        $errors[] = 'Vui lòng nhập mật khẩu mới';
    }
    if (empty($confirm_password)) {
        $errors[] = 'Vui lòng xác nhận mật khẩu mới';
    }
    
    // Kiểm tra password khớp
    if (!empty($new_password) && !empty($confirm_password) && $new_password !== $confirm_password) {
        $errors[] = 'Mật khẩu xác nhận không khớp';
    }
    
    // Kiểm tra password tối thiểu 6 ký tự
    if (!empty($new_password) && strlen($new_password) < 6) {
        $errors[] = 'Mật khẩu mới phải ít nhất 6 ký tự';
    }
    
    if (!empty($errors)) {
        return [
            'success' => false,
            'message' => implode('<br>', $errors)
        ];
    }
    
    // Cập nhật mật khẩu
    try {
        $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
        $sql = "UPDATE users SET Password = ? WHERE ID = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$hashed_password, $user_id]);
        
        return [
            'success' => true,
            'message' => 'Mật khẩu đã được thay đổi thành công'
        ];
    } catch (PDOException $e) {
        return [
            'success' => false,
            'message' => 'Lỗi thay đổi mật khẩu: ' . $e->getMessage()
        ];
    }
}

// Hàm lấy thông tin một user
function getUserById($user_id, $conn) {
    try {
        $sql = "SELECT * FROM users WHERE ID = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$user_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return null;
    }
}

// Hàm xóa người dùng
function deleteUser($user_id, $current_user_id, $conn) {
    // Không cho xóa chính bạn
    if ($user_id == $current_user_id) {
        return [
            'success' => false,
            'message' => 'Không thể xóa chính bạn'
        ];
    }
    
    try {
        // Xóa các phòng trọ của người dùng
        $sql_delete_motels = "DELETE FROM motel WHERE user_id = ?";
        $stmt_delete_motels = $conn->prepare($sql_delete_motels);
        $stmt_delete_motels->execute([$user_id]);
        
        // Xóa người dùng
        $sql_delete_user = "DELETE FROM users WHERE ID = ?";
        $stmt_delete_user = $conn->prepare($sql_delete_user);
        $stmt_delete_user->execute([$user_id]);
        
        return [
            'success' => true,
            'message' => 'Xóa người dùng thành công'
        ];
    } catch (PDOException $e) {
        return [
            'success' => false,
            'message' => 'Lỗi xóa người dùng: ' . $e->getMessage()
        ];
    }
}
?>
