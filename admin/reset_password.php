<?php
/**
 * Password Reset Utility
 * Allows administrators to reset user passwords manually.
 * Updates both the MD5 hash (for login) and the plain text reference (for display).
 */

require_once '../includes/auth.php';
require_once '../config/db_connect.php';

// Verify Admin Access
checkAdmin();

$msg = '';

// Check if a User ID is provided
if (isset($_GET['user_id'])) {
    $user_id = $_GET['user_id'];
} else {
    // Redirect if no ID provided in URL
    header("Location: dashboard.php");
    exit();
}

// ------------------------------------------------------------------
// Handle Password Reset Submission
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reset_pwd'])) {
    $new_pass = $_POST['new_password'];

    if (!empty($new_pass)) {
        // Update credentials
        // Note: Using MD5 for legacy reason/demo. Production should use password_hash().
        $stmt = $pdo->prepare("UPDATE users SET password = MD5(?), password_text = ? WHERE user_id = ?");
        $stmt->execute([$new_pass, $new_pass, $user_id]);
        $msg = "Password reset successfully.";
    } else {
        $msg = "Password cannot be empty.";
    }
}

include '../includes/header.php';
?>

<div class="d-flex">
    <?php include 'sidebar.php'; ?>
    <div class="content flex-grow-1">
        <div class="container-fluid">
            <!-- Header -->
            <h2 class="mb-4">Reset Password</h2>

            <?php if ($msg): ?>
                <div class="alert alert-info"><?php echo $msg; ?></div>
            <?php endif; ?>

            <!-- Reset Form -->
            <div class="card card-custom p-4" style="max-width: 500px">
                <form method="POST">
                    <div class="mb-3">
                        <label>New Password</label>
                        <input type="password" name="new_password" class="form-control" required
                            placeholder="Enter new password">
                    </div>
                    <button type="submit" name="reset_pwd" class="btn btn-warning text-white">Reset Password</button>
                    <a href="javascript:history.back()" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>