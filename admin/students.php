<?php
/**
 * Student Management Page
 * Handles registration, editing, deletion, and searching of students.
 * Also manages password resets and initial fee record generation.
 */

require_once '../includes/auth.php';
require_once '../config/db_connect.php';

// Ensure the user is an administrator
checkAdmin();

$msg = '';

// ------------------------------------------------------------------
// Handle Add Student Request
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_student'])) {
    // Sanitize and Retrieve Input
    $full_name = trim($_POST['full_name']);
    $address = trim($_POST['address']); // Note: Address variable assigned twice in original, cleaned up here
    $age = $_POST['age']; // Numeric
    $parent_phone = trim($_POST['parent_phone']);
    $phone = $_POST['parent_phone'];
    $class_id = $_POST['class_id'];

    // 1. Check for Duplicate Phone Number
    // Uses Prepared Statement for security
    $dupCheck = $pdo->prepare("SELECT id FROM students WHERE parent_phone = ?");
    $dupCheck->execute([$phone]);
    if ($dupCheck->rowCount() > 0) {
        $error = "Student with this Phone Number already exists!";
    } else {
        // Start Transaction to ensure User and Student records are created together
        $pdo->beginTransaction();
        try {
            // 2. Create User Account (Login Credentials)
            // Generate distinct username (s + random digits) and password
            $username = "st_" . substr(str_shuffle("0123456789"), 0, 4);
            $password = substr(str_shuffle("abcdefghjkmnpqrstuvwxyz23456789"), 0, 6);

            // Insert into users table
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role, password_text) VALUES (?, MD5(?), 'student', ?)");
            $stmt->execute([$username, $password, $password]);
            $user_id = $pdo->lastInsertId();

            // 3. Create Student Profile
            // Generate Student Code (ST + Year + Incremental Number)
            $year = date("Y");
            $last_st = $pdo->query("SELECT st_code FROM students WHERE st_code LIKE 'ST$year%' ORDER BY id DESC LIMIT 1")->fetchColumn();

            if ($last_st) {
                // Increment last found number
                $last_num = intval(substr($last_st, 6));
                $new_num = $last_num + 1;
            } else {
                // Initialize sequence if no student found for this year
                $new_num = 250;
            }
            $st_code = "ST" . $year . $new_num;
            $gender = $_POST['gender'];

            // Insert into students table linked to users table via user_id
            $stmt = $pdo->prepare("INSERT INTO students (user_id, st_code, full_name, age, gender, address, parent_phone, class_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $st_code, $full_name, $age, $gender, $address, $phone, $class_id]);
            $student_id = $pdo->lastInsertId();

            // 4. Create Initial Finance Record
            // Calculate fees based on discount checkboxes
            $base_fee = 100.00; // Standard Fee

            // Allow custom override
            if (isset($_POST['custom_fee']) && is_numeric($_POST['custom_fee']) && $_POST['custom_fee'] > 0) {
                $base_fee = floatval($_POST['custom_fee']);
            }

            // Apply Discounts
            $discount = 0;
            if (isset($_POST['has_sibling']))
                $discount += 20; // 20% Discount
            if (isset($_POST['has_complaint']))
                $discount += 10; // 10% Discount

            $final_amount = $base_fee * ((100 - $discount) / 100);

            // Insert Payment Record
            $stmt = $pdo->prepare("INSERT INTO payments (student_id, amount, status, due_date) VALUES (?, ?, 'Unpaid', CURDATE())");
            $stmt->execute([$student_id, $final_amount]);

            // Commit Transaction
            $pdo->commit();
            $msg = "Student registered successfully! <br> <strong>Username: $username</strong> <br> <strong>Password: $password</strong>";
        } catch (Exception $e) {
            // Rollback on error
            $pdo->rollBack();
            $error = "Error: " . $e->getMessage();
        }
    }
}

// ------------------------------------------------------------------
// Handle Edit Student
// ------------------------------------------------------------------
if (isset($_POST['edit_student'])) {
    $id = $_POST['id'];
    $name = $_POST['full_name'];
    $ph = $_POST['phone']; // Parent phone
    $gender = $_POST['gender'];
    $status = $_POST['status']; // Active/Graduate

    // Perform Update
    $pdo->prepare("UPDATE students SET full_name=?, parent_phone=?, gender=?, status=? WHERE id=?")->execute([$name, $ph, $gender, $status, $id]);
    $msg = "Student updated.";
}

// ------------------------------------------------------------------
// Handle Password Reset
// ------------------------------------------------------------------
if (isset($_POST['reset_password'])) {
    $uid = $_POST['user_id'];
    $new_pass = $_POST['new_password'];
    if (!empty($new_pass)) {
        // Update both hashed password and plain text reference
        $pdo->prepare("UPDATE users SET password=MD5(?), password_text=? WHERE user_id=?")->execute([$new_pass, $new_pass, $uid]);
        $msg = "Password updated successfully.";
    }
}

include '../includes/header.php';
?>

<div class="d-flex">
    <?php include 'sidebar.php'; ?>
    <div class="content flex-grow-1">
        <div class="container-fluid">
            <h2 class="mb-4">Manage Students</h2>

            <!-- Notification Messages -->
            <?php if ($msg): ?>
                <div class="alert alert-info"><?php echo $msg; ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Trigger Modal for Registration -->
            <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#addStudentModal">
                <i class="fas fa-plus"></i> Register Student
            </button>

            <div class="card card-custom p-4">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>ST Code</th>
                            <th>Name</th>
                            <th>Gender</th>
                            <th>Status</th>
                            <th>Class</th>
                            <th>Parent Phone</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // ------------------------------------------------------------------
                        // List Students
                        // ------------------------------------------------------------------
                        $search = isset($_GET['search']) ? $_GET['search'] : '';

                        // Join classes and users to get all info in one query
                        $sql = "SELECT s.*, c.name as class_name, c.section, u.username, u.password_text 
                                FROM students s 
                                JOIN classes c ON s.class_id = c.class_id 
                                JOIN users u ON s.user_id = u.user_id
                                WHERE s.full_name LIKE ? OR s.st_code LIKE ? OR s.parent_phone LIKE ? 
                                ORDER BY s.id ASC";

                        $stmt = $pdo->prepare($sql);
                        $stmt->execute(["%$search%", "%$search%", "%$search%"]);
                        while ($row = $stmt->fetch()) {
                            echo "<tr>
                                    <td>{$row['st_code']}</td>
                                    <td>{$row['full_name']}</td>
                                    <td>{$row['gender']}</td>
                                    <td><span class='badge bg-" . ($row['status'] == 'Active' ? 'success' : 'secondary') . "'>{$row['status']}</span></td>
                                    <td>{$row['class_name']} {$row['section']}</td>
                                    <td>{$row['parent_phone']}</td>
                                    <td>
                                        <div class='dropdown'>
                                            <button class='btn btn-sm btn-secondary dropdown-toggle' type='button' data-bs-toggle='dropdown'>
                                                Action
                                            </button>
                                            <ul class='dropdown-menu'>
                                                <li><a class='dropdown-item' href='#' data-bs-toggle='modal' data-bs-target='#editModal{$row['id']}'>Edit</a></li>
                                                <li><a class='dropdown-item text-danger' href='students.php?delete={$row['id']}' onclick='return confirm(\"Are you sure?\")'>Delete</a></li>
                                                <li><hr class='dropdown-divider'></li>
                                                <li><a class='dropdown-item' href='#' data-bs-toggle='modal' data-bs-target='#passModal{$row['id']}'>Reset Password</a></li>
                                            </ul>
                                        </div>
                                        
                                        <!-- Edit Modal (Per Row) -->
                                        <div class='modal fade' id='editModal{$row['id']}' tabindex='-1'>
                                            <div class='modal-dialog'>
                                                <form method='POST' class='modal-content'>
                                                    <div class='modal-header'><h5 class='modal-title'>Edit Student</h5></div>
                                                    <div class='modal-body'>
                                                        <input type='hidden' name='id' value='{$row['id']}'>
                                                        <label>Name</label> <input type='text' name='full_name' value='{$row['full_name']}' class='form-control mb-2' required>
                                                        <label>Phone</label> <input type='text' name='phone' value='{$row['parent_phone']}' class='form-control mb-2' required>
                                                        <label>Gender</label>
                                                        <select name='gender' class='form-select mb-2'>
                                                            <option value='Male' " . ($row['gender'] == 'Male' ? 'selected' : '') . ">Male</option>
                                                            <option value='Female' " . ($row['gender'] == 'Female' ? 'selected' : '') . ">Female</option>
                                                        </select>
                                                        <label>Status</label>
                                                        <select name='status' class='form-select mb-2'>
                                                            <option value='Active' " . ($row['status'] == 'Active' ? 'selected' : '') . ">Active</option>
                                                            <option value='Graduate' " . ($row['status'] == 'Graduate' ? 'selected' : '') . ">Graduate</option>
                                                        </select>
                                                    </div>
                                                    <div class='modal-footer'><button type='submit' name='edit_student' class='btn btn-primary'>Save</button></div>
                                                </form>
                                            </div>
                                        </div>

                                        <!-- Password View/Reset Modal -->
                                        <div class='modal fade' id='passModal{$row['id']}' tabindex='-1'>
                                            <div class='modal-dialog'>
                                                <div class='modal-content'>
                                                    <div class='modal-header'><h5 class='modal-title'>Credential Management</h5></div>
                                                    <div class='modal-body'>
                                                        <p><strong>Username:</strong> {$row['username']}</p>
                                                        <p><strong>Current Password:</strong> {$row['password_text']}</p>
                                                        <hr>
                                                        <form method='POST'>
                                                             <input type='hidden' name='user_id' value='{$row['user_id']}'>
                                                             <label>New Password</label>
                                                             <input type='text' name='new_password' class='form-control mb-2' placeholder='Enter new password'>
                                                             <button type='submit' name='reset_password' class='btn btn-warning btn-sm'>Update Password</button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                  </tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Student Modal -->
<div class="modal fade" id="addStudentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Register New Student</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label>Full Name</label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Age</label>
                        <input type="number" name="age" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Gender</label>
                        <select name="gender" class="form-select" required>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>Address</label>
                        <input type="text" name="address" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Phone Number</label>
                        <input type="text" name="parent_phone" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Class</label>
                        <select name="class_id" class="form-select" required>
                            <?php
                            $classes = $pdo->query("SELECT * FROM classes");
                            while ($c = $classes->fetch()) {
                                echo "<option value='{$c['class_id']}'>{$c['name']} - {$c['section']}</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <label class="form-label fw-bold mt-2">Registration & Fees</label>
                    <div class="mb-3 p-3 border rounded bg-light">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="has_sibling" id="chkSibling">
                            <label class="form-check-label" for="chkSibling">Has Sibling (20% Off)</label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="has_complaint" id="chkComplaint">
                            <label class="form-check-label" for="chkComplaint">Filed Complaint/Appeal (10% Off)</label>
                        </div>
                        <div class="mb-2">
                            <label>Initial Fee Amount (Leave empty for default calculation)</label>
                            <input type="number" name="custom_fee" class="form-control" placeholder="Default Base: 100">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="add_student" class="btn btn-primary">Register Student</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>