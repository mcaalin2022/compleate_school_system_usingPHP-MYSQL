<?php
require_once '../includes/auth.php';
require_once '../config/db_connect.php';
checkStudent();

// Get Student ID
$stmt = $pdo->prepare("SELECT id FROM students WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$student_id = $stmt->fetchColumn();

include '../includes/header.php';
?>

<div class="d-flex">
    <?php include 'sidebar.php'; ?>
    <div class="content flex-grow-1">
        <div class="container-fluid">
            <h2 class="mb-4">My Exam Records</h2>
            <div class="card card-custom p-4">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Subject</th>
                            <th>Score</th>
                            <th>Term</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $stmt = $pdo->prepare("SELECT e.*, s.name as subject_name 
                                               FROM exams e 
                                               JOIN subjects s ON e.subject_id = s.subject_id 
                                               WHERE e.student_id = ? ORDER BY e.exam_date DESC");
                        $stmt->execute([$student_id]);
                        while ($row = $stmt->fetch()) {
                            echo "<tr>
                                    <td>{$row['subject_name']}</td>
                                    <td>{$row['score']}</td>
                                    <td>{$row['term']}</td>
                                    <td>{$row['exam_date']}</td>
                                  </tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>