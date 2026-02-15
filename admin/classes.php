<?php
/**
 * Classes Management Page
 * Handles creation, editing, and deletion of classes/sections.
 * Also allows quick addition of subjects (though subjects.php is main).
 */

require_once '../includes/auth.php';
require_once '../config/db_connect.php';

// Verify Admin Status
checkAdmin();

// ------------------------------------------------------------------
// Handle Form Submissions
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // 1. Add New Class
    if (isset($_POST['add_class'])) {
        $name = trim($_POST['name']); // e.g., Form One
        $section = trim($_POST['section']); // e.g., A
        if ($name && $section) {
            // Note: Could add duplicate check here (Name + Section)
            $stmt = $pdo->prepare("INSERT INTO classes (name, section) VALUES (?, ?)");
            $stmt->execute([$name, $section]);
        }
    }

    // 2. Add New Subject (Quick Add)
    if (isset($_POST['add_subject'])) {
        $sub_name = trim($_POST['subject_name']);
        if ($sub_name) {
            // Check existence
            $check = $pdo->prepare("SELECT COUNT(*) FROM subjects WHERE name = ?");
            $check->execute([$sub_name]);
            if ($check->fetchColumn() == 0) {
                // Insert if not exists
                $stmt = $pdo->prepare("INSERT INTO subjects (name) VALUES (?)");
                $stmt->execute([$sub_name]);
            }
        }
    }

    // 3. Edit Class Logic
    if (isset($_POST['edit_class'])) {
        $id = $_POST['class_id'];
        $name = trim($_POST['name']);
        $section = trim($_POST['section']);
        if ($name && $section) {
            $pdo->prepare("UPDATE classes SET name = ?, section = ? WHERE class_id = ?")->execute([$name, $section, $id]);
        }
    }
}

// ------------------------------------------------------------------
// Handle Deletion
// ------------------------------------------------------------------
if (isset($_GET['del_class'])) {
    // Delete class by ID
    $pdo->prepare("DELETE FROM classes WHERE class_id = ?")->execute([$_GET['del_class']]);
    header("Location: classes.php");
    exit();
}
if (isset($_GET['del_sub'])) {
    // Delete subject by ID via convenient link if present
    $pdo->prepare("DELETE FROM subjects WHERE subject_id = ?")->execute([$_GET['del_sub']]);
    header("Location: subjects.php");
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
                <h2>Manage Classes</h2>
                <a href="dashboard.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to
                    Dashboard</a>
            </div>

            <div class="row">
                <!-- Classes Section -->
                <div class="col-md-8">
                    <div class="card card-custom p-4 mb-4">
                        <h4>Add New Class</h4>
                        <!-- Add Class Form -->
                        <form method="POST" class="d-flex gap-2 mb-4">
                            <select name="name" class="form-select" required>
                                <option value="" disabled selected>Select Form...</option>
                                <option value="Form One">Form One</option>
                                <option value="Form Two">Form Two</option>
                                <option value="Form Three">Form Three</option>
                                <option value="Form Four">Form Four</option>
                            </select>
                            <input type="text" name="section" class="form-control" placeholder="Section (A, B...)"
                                required>
                            <button type="submit" name="add_class" class="btn btn-primary">Add</button>
                        </form>

                        <!-- Search Classes -->
                        <form method="GET" class="mb-3">
                            <div class="input-group">
                                <input type="text" name="search" class="form-control" placeholder="Search Classes..."
                                    value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                                <button class="btn btn-outline-secondary" type="submit">Search</button>
                            </div>
                        </form>

                        <!-- Classes List -->
                        <div class="list-group">
                            <?php
                            $search = isset($_GET['search']) ? trim($_GET['search']) : '';
                            $sql = "SELECT * FROM classes";
                            $params = [];
                            if ($search) {
                                $sql .= " WHERE name LIKE ? OR section LIKE ?";
                                $params = ["%$search%", "%$search%"];
                            }
                            $sql .= " ORDER BY name ASC, section ASC";
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute($params);

                            while ($row = $stmt->fetch()) {
                                echo "<div class='list-group-item d-flex justify-content-between align-items-center'>
                                        <span>{$row['name']} - {$row['section']}</span>
                                        <div>
                                            <button class='btn btn-sm btn-info text-white me-2 edit-btn'
                                                data-id='{$row['class_id']}'
                                                data-name='{$row['name']}'
                                                data-section='{$row['section']}'
                                                data-bs-toggle='modal' data-bs-target='#editClassModal'>Edit</button>
                                            <a href='?del_class={$row['class_id']}' class='btn btn-sm btn-danger' onclick='return confirm(\"Delete?\")'><i class='fas fa-trash'></i></a>
                                        </div>
                                      </div>";
                            }
                            ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit Class Modal -->
<div class="modal fade" id="editClassModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Class</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="class_id" id="edit_class_id">
                    <div class="mb-3">
                        <label>Form Name</label>
                        <select name="name" id="edit_name" class="form-select" required>
                            <option value="Form One">Form One</option>
                            <option value="Form Two">Form Two</option>
                            <option value="Form Three">Form Three</option>
                            <option value="Form Four">Form Four</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>Section</label>
                        <input type="text" name="section" id="edit_section" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="edit_class" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // JS to populate Edit Modal with current row data
    document.querySelectorAll('.edit-btn').forEach(button => {
        button.addEventListener('click', function () {
            document.getElementById('edit_class_id').value = this.getAttribute('data-id');
            document.getElementById('edit_name').value = this.getAttribute('data-name');
            document.getElementById('edit_section').value = this.getAttribute('data-section');
        });
    });
</script>

<?php include '../includes/footer.php'; ?>