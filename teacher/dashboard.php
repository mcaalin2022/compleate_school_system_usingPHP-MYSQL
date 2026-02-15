<?php
require_once '../includes/auth.php';
require_once '../config/db_connect.php';
checkTeacher();

// Get Teacher ID
$stmt = $pdo->prepare("SELECT * FROM teachers WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$teacher = $stmt->fetch();
$teacher_id = $teacher['id'];

include '../includes/header.php';
?>

<div class="d-flex">
    <?php include 'sidebar.php'; ?>
    <div class="content flex-grow-1">
        <div class="container-fluid">
            <h2 class="mb-4">Welcome, <?php echo htmlspecialchars($teacher['full_name']); ?></h2>
            <div class="row">
                <div class="col-md-4">
                    <div class="card card-custom p-4 bg-primary text-white">
                        <h5>My Classes</h5>
                        <p>Classes you are assigned to:</p>
                        <div class="dropdown">
                            <button class="btn btn-light btn-sm dropdown-toggle" type="button" id="classDropdown"
                                data-bs-toggle="dropdown">
                                Select Class
                            </button>
                            <ul class="dropdown-menu">
                                <?php
                                $c_stmt = $pdo->prepare("SELECT c.name, c.section, s.name as subject FROM teacher_classes tc 
                                                        JOIN classes c ON tc.class_id = c.class_id 
                                                        JOIN subjects s ON tc.subject_id = s.subject_id
                                                        WHERE tc.teacher_id = ?");
                                $c_stmt->execute([$teacher_id]);
                                while ($c = $c_stmt->fetch()) {
                                    echo "<li><a class='dropdown-item' href='#'>{$c['name']} {$c['section']} ({$c['subject']})</a></li>";
                                }
                                ?>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card card-custom p-4 bg-success text-white">
                        <h5>Exams</h5>
                        <p>Register exam marks.</p>
                        <a href="exams.php" class="btn btn-light btn-sm">Go to Exams</a>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card card-custom p-4 bg-info text-white">
                        <h5>Attendance</h5>
                        <p>Mark attendance.</p>
                        <a href="attendance.php" class="btn btn-light btn-sm">Take Attendance</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>