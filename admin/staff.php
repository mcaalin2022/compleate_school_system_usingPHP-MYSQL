<?php
/**
 * Staff Management Page
 * Handles non-teaching staff (e.g. Cleaners, Drivers, Clerks).
 * Allows Adding, Editing, Deleting, and Viewing staff lists.
 * Also merges Teacher and Staff lists for a comprehensive view.
 */

require_once '../includes/auth.php';
require_once '../config/db_connect.php';

// Verify Admin Access
checkAdmin();

$msg = '';
$error = '';

// ------------------------------------------------------------------
// Handle Add Request
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_staff'])) {
        $full_name = trim($_POST['full_name']);
        $position = trim($_POST['position']);
        $salary = $_POST['salary'];
        $phone = trim($_POST['phone']);

        if ($full_name && $position && $salary) {
            try {
                $stmt = $pdo->prepare("INSERT INTO staff (full_name, position, salary, phone) VALUES (?, ?, ?, ?)");
                $stmt->execute([$full_name, $position, $salary, $phone]);
                $msg = "Staff member added successfully.";
            } catch (PDOException $e) {
                $error = "Error adding staff: " . $e->getMessage();
            }
        } else {
            $error = "Please fill in all required fields.";
        }


        // ------------------------------------------------------------------
        // Handle Update Request
        // ------------------------------------------------------------------
    } elseif (isset($_POST['update_staff'])) {
        $id = $_POST['staff_id'];
        $full_name = trim($_POST['full_name']);
        $position = trim($_POST['position']);
        $salary = $_POST['salary'];
        $phone = trim($_POST['phone']);

        if ($full_name && $position && $salary) {
            try {
                $stmt = $pdo->prepare("UPDATE staff SET full_name = ?, position = ?, salary = ?, phone = ? WHERE id = ?");
                $stmt->execute([$full_name, $position, $salary, $phone, $id]);
                $msg = "Staff member updated successfully.";
            } catch (PDOException $e) {
                $error = "Error updating staff: " . $e->getMessage();
            }
        }
    }
}

// ------------------------------------------------------------------
// Handle Delete Request
// ------------------------------------------------------------------
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    try {
        $pdo->prepare("DELETE FROM staff WHERE id = ?")->execute([$id]);
        header("Location: staff.php");
        exit();
    } catch (PDOException $e) {
        $error = "Error deleting staff: " . $e->getMessage();
    }
}

include '../includes/header.php';
?>

<div class="d-flex">
    <?php include 'sidebar.php'; ?>

    <div class="content flex-grow-1">
        <div class="container-fluid">
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Manage Staff</h2>
                <a href="dashboard.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to
                    Dashboard</a>
            </div>

            <!-- Notifications -->
            <?php if ($msg): ?>
                <div class="alert alert-success"><?php echo $msg; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Add Staff Trigger -->
            <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#addStaffModal">
                <i class="fas fa-plus"></i> Add New Staff
            </button>

            <!-- Combined Staff List (Teachers + Other Staff) -->
            <div class="card card-custom p-4">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name Teacher/Staff</th>
                            <th>Position</th>
                            <th>Phone</th>
                            <th>Salary ($)</th>
                            <th>Username</th>
                            <th>Password</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        /**
                         * Data Fetching Logic:
                         * Combines Teachers (who have login/user accounts) 
                         * and Staff (who might not have login accounts) into one view.
                         */
                        $sql = "SELECT t.id, t.full_name, t.subject_specialization as position, t.salary, 
                                       u.username, u.password_text, 'Teacher' as type, t.phone as phone
                                FROM teachers t 
                                LEFT JOIN users u ON t.user_id = u.user_id
                                UNION ALL
                                SELECT s.id, s.full_name, s.position, s.salary, 
                                       NULL as username, NULL as password_text, 'Staff' as type, s.phone 
                                FROM staff s
                                ORDER BY full_name ASC";

                        $stmt = $pdo->query($sql);
                        while ($row = $stmt->fetch()) {
                            $phone = $row['phone'] ? $row['phone'] : '-';
                            $user = $row['username'] ? $row['username'] : '-';
                            $pass = $row['password_text'] ? $row['password_text'] : '-';

                            // Teachers are edited in teachers.php, Staff here.
                            if ($row['type'] == 'Teacher') {
                                $action = "<a href='teachers.php?search={$row['full_name']}' class='btn btn-sm btn-primary'>View</a>";
                            } else {
                                $action = "
                                <button class='btn btn-sm btn-info text-white edit-btn' 
                                        data-id='{$row['id']}' 
                                        data-name='{$row['full_name']}' 
                                        data-position='{$row['position']}' 
                                        data-phone='{$row['phone']}' 
                                        data-salary='{$row['salary']}' 
                                        data-bs-toggle='modal' data-bs-target='#editStaffModal'>Edit</button>
                                <a href='?delete={$row['id']}' onclick='return confirm(\"Delete?\")' class='btn btn-sm btn-danger'><i class='fas fa-trash'></i></a>";
                            }

                            echo "<tr>
                                <td>{$row['id']}</td>
                                <td>
                                    {$row['full_name']} 
                                    <span class='badge bg-secondary ms-1'>{$row['type']}</span>
                                </td>
                                <td>{$row['position']}</td>
                                <td>{$phone}</td>
                                <td>" . number_format($row['salary'], 2) . "</td>
                                <td>{$user}</td>
                                <td>{$pass}</td>
                                <td>{$action}</td>
                            </tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Edit Staff Modal -->
<div class="modal fade" id="editStaffModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Staff</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="staff_id" id="edit_staff_id">
                    <div class="mb-3">
                        <label>Full Name</label>
                        <input type="text" name="full_name" id="edit_full_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Position</label>
                        <input type="text" name="position" id="edit_position" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Phone</label>
                        <input type="text" name="phone" id="edit_phone" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label>Salary</label>
                        <input type="number" step="0.01" name="salary" id="edit_salary" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="update_staff" class="btn btn-primary">Update Staff</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // Populate Edit Modal
    document.querySelectorAll('.edit-btn').forEach(button => {
        button.addEventListener('click', function () {
            document.getElementById('edit_staff_id').value = this.getAttribute('data-id');
            document.getElementById('edit_full_name').value = this.getAttribute('data-name');
            document.getElementById('edit_position').value = this.getAttribute('data-position');
            document.getElementById('edit_phone').value = this.getAttribute('data-phone');
            document.getElementById('edit_salary').value = this.getAttribute('data-salary');
        });
    });
</script>

<!-- Add Staff Modal -->
<div class="modal fade" id="addStaffModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Add Staff</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label>Full Name</label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Position</label>
                        <input type="text" name="position" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Phone</label>
                        <input type="text" name="phone" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label>Salary</label>
                        <input type="number" step="0.01" name="salary" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="add_staff" class="btn btn-primary">Save Staff</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>