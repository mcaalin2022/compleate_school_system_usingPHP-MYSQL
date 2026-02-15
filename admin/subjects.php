<?php
/**
 * Subjects Management Page
 * Handles CRUD operations for Subjects.
 */

require_once '../includes/auth.php';
require_once '../config/db_connect.php';

// Verify Admin Access
checkAdmin();

// ------------------------------------------------------------------
// Handle Add Subject
// ------------------------------------------------------------------
if (isset($_POST['add_subject'])) {
    $name = trim($_POST['name']);
    if ($name) {
        // Duplicate Check
        $check = $pdo->prepare("SELECT COUNT(*) FROM subjects WHERE name = ?");
        $check->execute([$name]);
        if ($check->fetchColumn() == 0) {
            $stmt = $pdo->prepare("INSERT INTO subjects (name) VALUES (?)");
            $stmt->execute([$name]);
        }
    }
}

// ------------------------------------------------------------------
// Handle Delete Subject
// ------------------------------------------------------------------
if (isset($_GET['delete'])) {
    // Note: Foreign keys should handle cascading or restrict depending on DB setup. 
    // Usually exams/teacher_classes cascade.
    $pdo->prepare("DELETE FROM subjects WHERE subject_id = ?")->execute([$_GET['delete']]);
    header("Location: subjects.php");
    exit();
}

// ------------------------------------------------------------------
// Handle Edit Subject
// ------------------------------------------------------------------
if (isset($_POST['edit_subject'])) {
    $id = $_POST['subject_id'];
    $name = trim($_POST['name']);
    if ($name) {
        $pdo->prepare("UPDATE subjects SET name = ? WHERE subject_id = ?")->execute([$name, $id]);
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
                <h2>Manage Subjects</h2>
                <a href="dashboard.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to
                    Dashboard</a>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="card card-custom p-4">
                        <h4>Add New Subject</h4>
                        <!-- Add Form -->
                        <form method="POST" class="mb-4 d-flex gap-2">
                            <input type="text" name="name" class="form-control"
                                placeholder="Subject Name (e.g. Mathematics)" required>
                            <button type="submit" name="add_subject" class="btn btn-success">Add</button>
                        </form>

                        <!-- Search Form -->
                        <form method="GET" class="mb-3">
                            <div class="input-group">
                                <input type="text" name="search" class="form-control" placeholder="Search Subjects..."
                                    value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                                <button class="btn btn-outline-secondary" type="submit">Search</button>
                            </div>
                        </form>

                        <!-- Subject List -->
                        <ul class="list-group">
                            <?php
                            $search = isset($_GET['search']) ? trim($_GET['search']) : '';
                            $sql = "SELECT * FROM subjects";
                            $params = [];
                            if ($search) {
                                $sql .= " WHERE name LIKE ?";
                                $params = ["%$search%"];
                            }
                            $sql .= " ORDER BY name ASC";
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute($params);

                            while ($row = $stmt->fetch()) {
                                echo "<li class='list-group-item d-flex justify-content-between align-items-center'>
                                        {$row['name']}
                                        <div>
                                            <button class='btn btn-sm btn-info text-white me-2 edit-btn'
                                                data-id='{$row['subject_id']}'
                                                data-name='{$row['name']}'
                                                data-bs-toggle='modal' data-bs-target='#editSubjectModal'>Edit</button>
                                            <a href='?delete={$row['subject_id']}' class='btn btn-sm btn-danger' onclick='return confirm(\"Delete?\")'>Delete</a>
                                        </div>
                                      </li>";
                            }
                            ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit Subject Modal -->
<div class="modal fade" id="editSubjectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Subject</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="subject_id" id="edit_subject_id">
                    <div class="mb-3">
                        <label>Subject Name</label>
                        <input type="text" name="name" id="edit_name" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="edit_subject" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // JS for Edit Modal
    document.querySelectorAll('.edit-btn').forEach(button => {
        button.addEventListener('click', function () {
            document.getElementById('edit_subject_id').value = this.getAttribute('data-id');
            document.getElementById('edit_name').value = this.getAttribute('data-name');
        });
    });
</script>

<?php include '../includes/footer.php'; ?>