<?php
require_once '../includes/auth.php';
require_once '../config/db_connect.php';
checkStudent();

// Get Student ID
$stmt = $pdo->prepare("SELECT * FROM students WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$student = $stmt->fetch();
$student_id = $student['id'];

include '../includes/header.php';
?>

<div class="d-flex">
    <?php include 'sidebar.php'; ?>
    <div class="content flex-grow-1">
        <div class="container-fluid">
            <h2 class="mb-4">Welcome, <?php echo htmlspecialchars($student['full_name']); ?></h2>

            <div class="row">
                <!-- Attendance Stats -->
                <div class="col-md-12 mb-4">
                    <div class="card card-custom p-4">
                        <h5>Attendance Summary</h5>
                        <div class="row text-center">
                            <?php
                            $pres = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE student_id = ? AND status='Present'");
                            $pres->execute([$student_id]);
                            $p_count = $pres->fetchColumn();

                            $abs = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE student_id = ? AND status='Absent'");
                            $abs->execute([$student_id]);
                            $a_count = $abs->fetchColumn();
                            ?>
                            <div class="col-md-6">
                                <div class="bg-success text-white p-3 rounded">
                                    <h3><?php echo $p_count; ?></h3>
                                    <span>Days Present (✔)</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="bg-danger text-white p-3 rounded">
                                    <h3><?php echo $a_count; ?></h3>
                                    <span>Days Absent (X)</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Exam Results -->
                <div class="col-md-12">
                    <div class="card card-custom p-4">
                        <h5>My Exam Results</h5>
                        <table class="table table-striped table-bordered">
                            <thead class="table-dark">
                                <tr>
                                    <th>Subject</th>
                                    <th>Term 1</th>
                                    <th>Term 2</th>
                                    <th>Final</th>
                                    <th>Total</th>
                                    <th>Average</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $subjects = $pdo->query("SELECT * FROM subjects")->fetchAll(PDO::FETCH_ASSOC);
                                $e_stmt = $pdo->prepare("SELECT * FROM exams WHERE student_id = ?");
                                $e_stmt->execute([$student_id]);
                                $exams = $e_stmt->fetchAll(PDO::FETCH_ASSOC);

                                // Map exams: [subject_id][term] => score
                                $map = [];
                                foreach ($exams as $e) {
                                    $map[$e['subject_id']][$e['term']] = $e['score'];
                                }

                                foreach ($subjects as $sub) {
                                    $sid = $sub['subject_id'];
                                    // Only show if there is at least one score? Or show all subjects? 
                                    // Showing all subjects is better for "Transcript" feel.
                                
                                    $t1 = isset($map[$sid]['Term 1']) ? $map[$sid]['Term 1'] : '-';
                                    $t2 = isset($map[$sid]['Term 2']) ? $map[$sid]['Term 2'] : '-';
                                    $fin = isset($map[$sid]['Final']) ? $map[$sid]['Final'] : '-';

                                    // Calculate Total/Avg only if values exist
                                    $sum = 0;
                                    $count = 0;
                                    if (is_numeric($t1)) {
                                        $sum += $t1;
                                        $count++;
                                    }
                                    if (is_numeric($t2)) {
                                        $sum += $t2;
                                        $count++;
                                    }
                                    if (is_numeric($fin)) {
                                        $sum += $fin;
                                        $count++;
                                    }

                                    $total = $count > 0 ? $sum : '-';
                                    $avg = $count > 0 ? number_format($sum / 3, 1) : '-'; // Assuming 3 terms always for average? Or count? User said T1+T2+Final.
                                
                                    echo "<tr>
                                            <td>{$sub['name']}</td>
                                            <td>$t1</td>
                                            <td>$t2</td>
                                            <td>$fin</td>
                                            <td><strong>$total</strong></td>
                                            <td><strong>$avg</strong></td>
                                          </tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>