<?php
include '../config/db.php';

// ADMIN ONLY
if(($_SESSION['role'] ?? '') !== 'admin'){
    die("Access Denied");
}

// ADD USER
if(isset($_POST['add'])){
    $username = trim($_POST['username'] ?? '');
    $password = md5($_POST['password'] ?? '');
    $role = $_POST['role'] ?? 'staff';
    
    if($username && strlen($_POST['password'] ?? '') > 0){
        $check = $conn->query("SELECT id FROM users WHERE username='$username'");
        if($check->num_rows == 0){
            $conn->query("INSERT INTO users(username,password,role) VALUES('$username','$password','$role')");
            $success = "✅ User Created Successfully!";
        } else {
            $error = "❌ Username already exists";
        }
    } else {
        $error = "❌ Username and password required";
    }
}

// DELETE USER
if(isset($_GET['delete'])){
    $user_id = (int)$_GET['delete'];
    
    // Don't allow deleting self
    if($user_id != ($_SESSION['user_id'] ?? 0)){
        $conn->query("DELETE FROM users WHERE id=$user_id");
        $success = "✅ User Deleted";
    } else {
        $error = "❌ Cannot delete your own account";
    }
}

// CHANGE PASSWORD
if(isset($_POST['change_password'])){
    $user_id = (int)$_POST['user_id'];
    $new_password = md5($_POST['new_password'] ?? '');
    
    if(strlen($_POST['new_password'] ?? '') > 0){
        $conn->query("UPDATE users SET password='$new_password' WHERE id=$user_id");
        $success = "✅ Password Changed Successfully!";
    } else {
        $error = "❌ Password cannot be empty";
    }
}

// CHANGE ROLE
if(isset($_POST['change_role'])){
    $user_id = (int)$_POST['user_id'];
    $new_role = $_POST['new_role'] ?? 'staff';
    
    $conn->query("UPDATE users SET role='$new_role' WHERE id=$user_id");
    $success = "✅ Role Updated Successfully!";
}
?>

<?php include '../partials/header.php'; ?>

<h2 class="mb-4">👥 User Management</h2>

<?php if(isset($success)): ?>
<div class="alert alert-success alert-dismissible fade show"><?php echo $success; ?></div>
<?php endif; ?>

<?php if(isset($error)): ?>
<div class="alert alert-danger alert-dismissible fade show"><?php echo $error; ?></div>
<?php endif; ?>

<!-- ADD NEW USER -->
<div class="card p-4 mb-4">
    <h4 class="mb-3">➕ Add New User</h4>
    <form method="POST">
        <div class="row g-2">
            <div class="col-md-3">
                <input type="text" name="username" class="form-control" placeholder="Username" required>
            </div>
            <div class="col-md-3">
                <div class="input-group">
                    <input type="password" name="password" class="form-control" 
                    id="addUserPassword" placeholder="Password" required>
                    <button class="btn btn-outline-secondary" type="button" 
                    onclick="togglePassword('addUserPassword')">
                        👁️
                    </button>
                </div>
            </div>
            <div class="col-md-3">
                <select name="role" class="form-control">
                    <option value="staff">👤 Staff</option>
                    <option value="admin">👨‍💼 Admin</option>
                </select>
            </div>
            <div class="col-md-3">
                <button name="add" class="btn btn-success w-100">Create</button>
            </div>
        </div>
    </form>
</div>

<!-- ALL USERS TABLE -->
<div class="card p-4">
    <h4 class="mb-3">📋 All Users</h4>
    
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Username</th>
                <th>Role</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $users = $conn->query("SELECT * FROM users");
            while($user = $users->fetch_assoc()){
                $is_current = ($user['id'] == $_SESSION['user_id']);
                $role_badge = ($user['role'] === 'admin') ? '<span class="badge bg-danger">👨‍💼 Admin</span>' : '<span class="badge bg-info">👤 Staff</span>';
            ?>
            <tr>
                <td>
                    <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                    <?php if($is_current): ?>
                    <span class="badge bg-success">Current</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php echo $role_badge; ?>
                </td>
                <td>
                    <small class="text-muted">ID: <?php echo $user['id']; ?></small>
                </td>
                <td>
                    <!-- Change Role Button -->
                    <button class="btn btn-sm btn-warning" onclick="openPopup('rolePopup<?php echo $user['id']; ?>')" 
                    <?php if($is_current) echo 'disabled'; ?>>
                        🔄 Role
                    </button>
                    
                    <!-- Change Password Button -->
                    <button class="btn btn-sm btn-primary" onclick="openPopup('passwordPopup<?php echo $user['id']; ?>')">
                        🔐 Password
                    </button>
                    
                    <!-- Delete Button -->
                    <a href="?delete=<?php echo $user['id']; ?>" class="btn btn-sm btn-danger" 
                    onclick="return confirm('Delete this user?')" <?php if($is_current) echo 'style="pointer-events:none; opacity:0.5;"'; ?>>
                        🗑️ Delete
                    </a>
                </td>
            </tr>

            <!-- ROLE CHANGE POPUP -->
            <div class="custom-popup" id="rolePopup<?php echo $user['id']; ?>">
                <div class="popup-content">
                    <div class="popup-header">
                        <h5>🔄 Change Role - <?php echo htmlspecialchars($user['username']); ?></h5>
                        <button class="popup-close" onclick="closePopup('rolePopup<?php echo $user['id']; ?>')">✕</button>
                    </div>
                    <form method="POST">
                        <div class="popup-body">
                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                            <label>Select Role:</label>
                            <select name="new_role" class="form-control" style="margin-top: 0.5rem;">
                                <option value="staff" <?php echo ($user['role'] === 'staff') ? 'selected' : ''; ?>>👤 Staff</option>
                                <option value="admin" <?php echo ($user['role'] === 'admin') ? 'selected' : ''; ?>>👨‍💼 Admin</option>
                            </select>
                        </div>
                        <div class="popup-footer">
                            <button type="button" class="btn btn-secondary" onclick="closePopup('rolePopup<?php echo $user['id']; ?>')">Cancel</button>
                            <button type="submit" name="change_role" class="btn btn-warning">Update Role</button>
                        </div>
                    </form>
                </div>
            </div>

<!-- PASSWORD CHANGE POPUP -->
            <div class="custom-popup" id="passwordPopup<?php echo $user['id']; ?>">
                <div class="popup-content">
                    <div class="popup-header">
                        <h5>🔐 Change Password - <?php echo htmlspecialchars($user['username']); ?></h5>
                        <button class="popup-close" onclick="closePopup('passwordPopup<?php echo $user['id']; ?>')">✕</button>
                    </div>
                    <form method="POST">
                        <div class="popup-body">
                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                            <label>New Password:</label>
                            <div class="input-group">
                                <input type="password" name="new_password" class="form-control" 
                                id="pwd<?php echo $user['id']; ?>" placeholder="Enter new password" required>
                                <button class="btn-eye" type="button" onclick="togglePassword('pwd<?php echo $user['id']; ?>')">👁️</button>
                            </div>
                        </div>
                        <div class="popup-footer">
                            <button type="button" class="btn btn-secondary" onclick="closePopup('passwordPopup<?php echo $user['id']; ?>')">Cancel</button>
                            <button type="submit" name="change_password" class="btn btn-primary">Change Password</button>
                        </div>
                    </form>
                </div>
            </div>

            <?php } ?>
        </tbody>
    </table>
</div>

<!-- Add Bootstrap JS for modals -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- Custom Popup Styling and JavaScript -->
<style>
    .custom-popup {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
        z-index: 1070;
        align-items: center;
        justify-content: center;
    }
    
    .custom-popup.show {
        display: flex;
    }
    
    .popup-content {
        background: white;
        border-radius: 12px;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
        width: 100%;
        max-width: 450px;
        z-index: 1071;
    }
    
    .popup-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1.5rem;
        border-bottom: 1px solid #e9ecef;
    }
    
    .popup-header h5 {
        margin: 0;
        font-weight: 600;
        font-size: 1.1rem;
    }
    
    .popup-close {
        background: none;
        border: none;
        font-size: 1.5rem;
        cursor: pointer;
        color: #666;
        padding: 0;
        width: 30px;
        height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .popup-close:hover {
        color: #000;
    }
    
    .popup-body {
        padding: 1.5rem;
    }
    
    .popup-body label {
        display: block;
        font-weight: 600;
        margin-bottom: 0.5rem;
        color: #2c3e50;
    }
    
    .popup-body .form-control {
        width: 100%;
        padding: 0.55rem 0.75rem;
        border: 1px solid #ced4da;
        border-radius: 6px;
        font-size: 1rem;
    }
    
    .popup-body .input-group {
        display: flex;
        gap: 0;
        margin-top: 0.5rem;
    }
    
    .popup-body .input-group .form-control {
        flex: 1;
        border-radius: 6px 0 0 6px;
    }
    
    .btn-eye {
        background: white;
        border: 1px solid #ced4da;
        border-left: none;
        border-radius: 0 6px 6px 0;
        padding: 0.55rem 0.75rem;
        cursor: pointer;
        font-size: 1.1rem;
    }
    
    .btn-eye:hover {
        background: #f8f9fa;
    }
    
    .popup-footer {
        display: flex;
        gap: 1rem;
        padding: 1.5rem;
        border-top: 1px solid #e9ecef;
        justify-content: flex-end;
    }
    
    .popup-footer .btn {
        padding: 0.5rem 1rem;
        font-weight: 600;
    }
</style>

<script>
function openPopup(popupId) {
    const popup = document.getElementById(popupId);
    if (popup) {
        popup.classList.add('show');
        document.body.style.overflow = 'hidden';
    }
}

function closePopup(popupId) {
    const popup = document.getElementById(popupId);
    if (popup) {
        popup.classList.remove('show');
        document.body.style.overflow = 'auto';
    }
}

// Close popup when clicking outside
document.addEventListener('click', function(event) {
    if (event.target.classList.contains('custom-popup')) {
        event.target.classList.remove('show');
        document.body.style.overflow = 'auto';
    }
});

function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    if (input.type === 'password') {
        input.type = 'text';
    } else {
        input.type = 'password';
    }
}
</script>

<?php include '../partials/footer.php'; ?>