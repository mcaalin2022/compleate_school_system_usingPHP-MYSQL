<?php
/**
 * Teacher Management Page
 * Handles addition, editing, deletion of teachers.
 * Manages teacher profiles, salaries, and class assignments.
 */

// Authentication and Database Connection
require_once '../includes/auth.php';
require_once '../config/db_connect.php';

// Check if user is Admin
checkAdmin();

$msg = '';

// ------------------------------------------------------------------
// Handle Add Teacher Request
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_teacher'])) {
        // Retrieve and Sanitize Inputs
        $full_name = trim($_POST['full_name']);
        $subject = trim($_POST['subject']);
        $username = trim($_POST['username']);
        $password = $_POST['password'];

        if ($full_name && $subject && $username && $password) {
            $pdo->beginTransaction();
            try {
                // 1. Check if Username Exists
                $stmt = $pdo->prepare("SELECT user_id FROM users WHERE username = ?");
                $stmt->execute([$username]);
                if ($stmt->fetch()) {
                    throw new Exception("Username already exists.");
                }

                // 2. Class Assignment Constraint Check
                // Goal: Ensure only one teacher per subject per class.
                if (isset($_POST['class_id']) && !empty($_POST['class_id'])) {
                    $class_id = $_POST['class_id'];

                    // Resolve Subject ID from Name
                    $chk_sub = $pdo->prepare("SELECT subject_id FROM subjects WHERE name = ?");
                    $chk_sub->execute([$subject]);
                    if ($chk_sub->rowCount() > 0) {
                        $subject_id = $chk_sub->fetchColumn();

                        // Check if a teacher is already assigned this subject for this class
                        $chk_assign = $pdo->prepare("SELECT id FROM teacher_classes WHERE class_id = ? AND subject_id = ?");
                        $chk_assign->execute([$class_id, $subject_id]);
                        if ($chk_assign->rowCount() > 0) {
                            throw new Exception("This class already has a teacher for Subject: $subject.");
                        }
                    }
                }

                // 3. Create User Account
                $stmt = $pdo->prepare("INSERT INTO users (username, password, role, password_text) VALUES (?, ?, 'teacher', ?)");
                $stmt->execute([$username, $password, $password]);
                $user_id = $pdo->lastInsertId();

                // 4. Create Teacher Profile
                $salary = $_POST['salary'];
                $phone = $_POST['phone'];
                $stmt = $pdo->prepare("INSERT INTO teachers (full_name, subject_specialization, user_id, salary, phone) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$full_name, $subject, $user_id, $salary, $phone]);
                $teacher_id = $pdo->lastInsertId();

                // Generate and Update Teacher Code (TH + 00 ID)
                $th_code = "TH" . str_pad($teacher_id, 3, '0', STR_PAD_LEFT);
                $update = $pdo->prepare("UPDATE teachers SET th_code = ? WHERE id = ?");
                $update->execute([$th_code, $teacher_id]);

                // 5. Assign Class and Subject (if selected)
                if (isset($_POST['class_id']) && !empty($_POST['class_id'])) {
                    $class_id = $_POST['class_id'];

                    // Get or Create Subject if it doesn't exist
                    $chk_sub = $pdo->prepare("SELECT subject_id FROM subjects WHERE name = ?");
                    $chk_sub->execute([$subject]);
                    if ($chk_sub->rowCount() > 0) {
                        $subject_id = $chk_sub->fetchColumn();
                    } else {
                        // Auto-create subject if new
                        $pdo->prepare("INSERT INTO subjects (name) VALUES (?)")->execute([$subject]);
                        $subject_id = $pdo->lastInsertId();
                    }

                    // Insert Assignment Record
                    $assign = $pdo->prepare("INSERT INTO teacher_classes (teacher_id, class_id, subject_id) VALUES (?, ?, ?)");
                    $assign->execute([$teacher_id, $class_id, $subject_id]);
                }

                $pdo->commit();
                $msg = "Teacher added successfully: $th_code";
            } catch (Exception $e) {
                // Rollback if any step failed
                $pdo->rollBack();
                $msg = "Error: " . $e->getMessage();
            }
        } else {
            $msg = "Please fill in all details.";
        }


        // ------------------------------------------------------------------
        // Handle Update Teacher
        // ------------------------------------------------------------------
    } elseif (isset($_POST['update_teacher'])) {
        $id = $_POST['teacher_id'];
        $full_name = trim($_POST['full_name']);
        $subject = trim($_POST['subject']); // Note: If subject changes, existing assignments are not automatically updated in this logic
        $salary = $_POST['salary'];
        $phone = $_POST['phone'];

        if ($full_name && $subject) {
            $pdo->prepare("UPDATE teachers SET full_name = ?, subject_specialization = ?, salary = ?, phone = ? WHERE id = ?")
                ->execute([$full_name, $subject, $salary, $phone, $id]);
            $msg = "Teacher updated successfully.";
        }
    }
}

// ------------------------------------------------------------------
// Handle Delete Teacher
// ------------------------------------------------------------------
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    // Find associated user_id to delete login account as well
    $stmt = $pdo->prepare("SELECT user_id FROM teachers WHERE id = ?");
    $stmt->execute([$id]);
    $u_id = $stmt->fetchColumn();

    // Cascading delete will handle some foreign keys, but we manually clean up
    $pdo->prepare("DELETE FROM teachers WHERE id = ?")->execute([$id]);
    if ($u_id)
        $pdo->prepare("DELETE FROM users WHERE user_id = ?")->execute([$u_id]);

    header("Location: teachers.php");
    exit();
}

include '../includes/header.php';
?>

<div class="d-flex">
    <?php include 'sidebar.php'; ?>

    <div class="content flex-grow-1">
        <div class="container-fluid">
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Manage Teachers</h2>
                <a href="dashboard.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to
                    Dashboard</a>
            </div>

            <?php if ($msg): ?>
                <div class="alert alert-info"><?php echo $msg; ?></div>
            <?php endif; ?>

            <!-- Add Teacher Trigger -->
            <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#addTeacherModal">
                <i class="fas fa-plus"></i> Add New Teacher
            </button>

            <!-- Search Form -->
            <form method="GET" class="mb-3">
                <div class="input-group">
                    <input type="text" name="search" class="form-control" placeholder="Search by ID, Name, Phone..."
                        value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                    <button class="btn btn-outline-secondary" type="submit">Search</button>
                    <?php if (isset($_GET['search'])): ?>
                        <a href="teachers.php" class="btn btn-outline-danger">Clear</a>
                    <?php endif; ?>
                </div>
            </form>

            <!-- Teachers List Table -->
            <div class="card card-custom p-4">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>ID Code</th>
                            <th>Name</th>
                            <th>Subject</th>
                            <th>Phone</th>
                            <th>Classes Taught</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Fetch Teachers Logic with Search
                        $search = isset($_GET['search']) ? trim($_GET['search']) : '';

                        // Subquery to count classes assigned to teacher
                        $sql = "SELECT t.*, (SELECT COUNT(*) FROM teacher_classes tc WHERE tc.teacher_id = t.id) as class_count FROM teachers t";
                        $params = [];

                        if ($search) {
                            $sql .= " WHERE t.th_code LIKE ? OR t.full_name LIKE ? OR EXISTS (SELECT 1 FROM users u WHERE u.user_id = t.user_id AND u.username LIKE ?)";
                            $term = "%$search%";
                            $params = [$term, $term, $term];
                        }

                        $sql .= " ORDER BY t.id ASC";

                        $stmt = $pdo->prepare($sql);
                        $stmt->execute($params);

                        while ($row = $stmt->fetch()) {
                            $phone = !empty($row['phone']) ? $row['phone'] : '-';
                            echo "<tr>
                                <td>{$row['th_code']}</td>
                                <td>{$row['full_name']}</td>
                                <td>{$row['subject_specialization']}</td>
                                <td>{$phone}</td>
                                <td>{$row['class_count']}</td>
                                <td>
                                    <!-- Edit Button (Passes data to JS) -->
                                    <button class='btn btn-sm btn-info text-white edit-btn' 
                                            data-id='{$row['id']}'
                                            data-name='{$row['full_name']}'
                                            data-subject='{$row['subject_specialization']}'
                                            data-salary='{$row['salary']}'
                                            data-phone='{$row['phone']}'
                                            data-bs-toggle='modal' data-bs-target='#editTeacherModal'>Edit</button>
                                    
                                    <a href='?delete={$row['id']}' class='btn btn-sm btn-danger' onclick='return confirm(\"Are you sure?\")'>Delete</a>
                                    
                                    <!-- Link to Rest Password Page -->
                                    <a href='reset_password.php?user_id={$row['user_id']}' class='btn btn-sm btn-warning text-white'>Reset Pwd</a>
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

<!-- Edit Teacher Modal -->
<div class="modal fade" id="editTeacherModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Teacher</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <!-- Hidden ID Field -->
                <div class="modal-body">
                    <input type="hidden" name="teacher_id" id="edit_teacher_id">
                    <div class="mb-3">
                        <label>Full Name</label>
                        <input type="text" name="full_name" id="edit_full_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Specialization (Subject)</label>
                        <input type="text" name="subject" id="edit_subject" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Phone Number</label>
                        <input type="text" name="phone" id="edit_phone" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label>Salary</label>
                        <input type="number" step="0.01" name="salary" id="edit_salary" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="update_teacher" class="btn btn-primary">Update Teacher</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // Populate Edit Modal
    document.querySelectorAll('.edit-btn').forEach(button => {
        button.addEventListener('click', function () {
            document.getElementById('edit_teacher_id').value = this.getAttribute('data-id');
            document.getElementById('edit_full_name').value = this.getAttribute('data-name');
            document.getElementById('edit_subject').value = this.getAttribute('data-subject');
            document.getElementById('edit_phone').value = this.getAttribute('data-phone');
            document.getElementById('edit_salary').value = this.getAttribute('data-salary');
        });
    });
</script>

<!-- Add Teacher Modal -->
<div class="modal fade" id="addTeacherModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Add Teacher</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label>Full Name</label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Specialization (Subject)</label>
                        <input type="text" name="subject" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Phone Number</label>
                        <input type="text" name="phone" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label>Salary</label>
                        <input type="number" step="0.01" name="salary" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label>Assign Class</label>
                        <select name="class_id" class="form-select" required>
                            <option value="">Select Class...</option>
                            <?php
                            $c_stmt = $pdo->query("SELECT * FROM classes ORDER BY name, section");
                            while ($c = $c_stmt->fetch()) {
                                echo "<option value='{$c['class_id']}'>{$c['name']} - {$c['section']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <hr>
                    <h6>Login Credentials</h6>
                    <div class="mb-3">
                        <label>Username</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="add_teacher" class="btn btn-primary">Save Teacher</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>