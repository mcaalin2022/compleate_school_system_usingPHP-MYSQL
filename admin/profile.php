<?php
require_once '../includes/auth.php';
require_once '../config/db_connect.php';
checkAdmin();

include '../includes/header.php';
?>

<div class="d-flex">
    <?php include 'sidebar.php'; ?>
    <div class="content flex-grow-1">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Profile</h2>
                <a href="dashboard.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to
                    Dashboard</a>
            </div>

            <!-- Teachers Profile Section -->
            <div class="card card-custom p-4 mb-4">
                <h4>Teachers</h4>
                <div class="table-responsive">
                    <table class="table table-sm table-hover">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Name</th>
                                <th>Subject</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $t_stmt = $pdo->query("SELECT * FROM teachers LIMIT 10"); // Pagination ideal but limit for now
                            while ($t = $t_stmt->fetch()) {
                                echo "<tr><td>{$t['th_code']}</td><td>{$t['full_name']}</td><td>{$t['subject_specialization']}</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                    <a href="teachers.php" class="btn btn-sm btn-outline-primary">Manage All Teachers</a>
                </div>
            </div>

            <!-- Students Profile Section -->
            <div class="card card-custom p-4">
                <h4>Students</h4>
                <div class="table-responsive">
                    <table class="table table-sm table-hover">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Name</th>
                                <th>Class</th>
                                <th>Contact</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $s_stmt = $pdo->query("SELECT s.*, c.name as classname, c.section FROM students s LEFT JOIN classes c ON s.class_id = c.class_id LIMIT 10");
                            while ($s = $s_stmt->fetch()) {
                                echo "<tr><td>{$s['st_code']}</td><td>{$s['full_name']}</td><td>{$s['classname']} {$s['section']}</td><td>{$s['parent_phone']}</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                    <a href="students.php" class="btn btn-sm btn-outline-primary">Manage All Students</a>
                </div>
            </div>

        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>