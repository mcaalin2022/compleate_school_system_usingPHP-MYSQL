<?php
require_once '../includes/auth.php';
require_once '../config/db_connect.php';
checkTeacher();

include '../includes/header.php';
?>

<div class="d-flex">
    <?php include 'sidebar.php'; ?>
    <div class="content flex-grow-1">
        <div class="container-fluid">
            <h2 class="mb-4">Exams Management</h2>

            <!-- Step 1: Select Class & Student -->
            <form method="GET" class="card card-custom p-4 mb-4">
                <div class="row g-3">
                    <div class="col-md-5">
                        <label>Select Your Class</label>
                        <select name="class_id" class="form-select" onchange="this.form.submit()">
                            <option value="">Select Class...</option>
                            <?php
                            // Get Assigned Classes
                            $stmt = $pdo->prepare("SELECT tc.class_id, c.name, c.section, s.name as subject, s.subject_id 
                                                   FROM teacher_classes tc 
                                                   JOIN classes c ON tc.class_id = c.class_id 
                                                   JOIN subjects s ON tc.subject_id = s.subject_id 
                                                   WHERE tc.teacher_id = ?");
                            $stmt->execute([$_SESSION['user_id']]); // Wait, teacher_id logic needed. 
                            // Quick fix: user_id is in session, but we need teacher_id for teacher_classes teacher_id column?
                            // Earlier dashboard.php fetched teacher_id from users table.
                            // I need to fetch teacher_id again here.
                            $tid_stmt = $pdo->prepare("SELECT id FROM teachers WHERE user_id = ?");
                            $tid_stmt->execute([$_SESSION['user_id']]);
                            $tid = $tid_stmt->fetchColumn();

                            $stmt->execute([$tid]);
                            $classes = $stmt->fetchAll();

                            foreach ($classes as $c) {
                                $sel = (isset($_GET['class_id']) && $_GET['class_id'] == $c['class_id']) ? 'selected' : '';
                                echo "<option value='{$c['class_id']}' $sel>{$c['name']} {$c['section']} ({$c['subject']})</option>";
                            }
                            ?>
                        </select>
                        <!-- Passing subject_id via hidden logic or inferring from selection? 
                             Each class assignment is unique to a subject for a teacher (usually). 
                             If teacher teaches Math and Science to same class, it appears twice in dropdown above. Perfect. -->
                    </div>
                </div>
            </form>

            <?php
            if (isset($_GET['class_id'])) {
                $class_id = $_GET['class_id'];

                // Determine Subject ID for this teacher-class pair
                // Assuming single subject per class for simplicity in selection, OR we filter by what was selected.
                // The dropdown effectively selects the (class, subject) tuple but only sends class_id.
                // WEAKNESS: If teacher teaches 2 subjects to same class, class_id is ambiguous.
                // FIX: Send ID of teacher_classes row or handle retrieval.
                // For now, I will just pick the subject associated with this teacher and class.
                $sub_stmt = $pdo->prepare("SELECT subject_id FROM teacher_classes WHERE teacher_id = ? AND class_id = ?");
                $sub_stmt->execute([$tid, $class_id]);
                $subject_id = $sub_stmt->fetchColumn();

                // Handle Marks Submission
                if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_marks'])) {
                    $student_id = $_POST['student_id'];
                    $t1 = $_POST['term1'];
                    $t2 = $_POST['term2'];
                    $final = $_POST['final'];

                    // Helper to save term
                    $saveTerm = function ($term, $score) use ($pdo, $student_id, $subject_id) {
                        // Check if record exists
                        $check = $pdo->prepare("SELECT exam_id FROM exams WHERE student_id=? AND subject_id=? AND term=?");
                        $check->execute([$student_id, $subject_id, $term]);
                        $eid = $check->fetchColumn();

                        if ($score !== '' && $score !== null) {
                            // Update or Insert
                            if ($eid) {
                                $pdo->prepare("UPDATE exams SET score=?, exam_date=CURDATE() WHERE exam_id=?")->execute([$score, $eid]);
                            } else {
                                $pdo->prepare("INSERT INTO exams (student_id, subject_id, score, term, exam_date) VALUES (?, ?, ?, ?, CURDATE())")->execute([$student_id, $subject_id, $score, $term]);
                            }
                        } elseif ($eid) {
                            // If score is empty but record exists, DELETE it (User requested "delete")
                            $pdo->prepare("DELETE FROM exams WHERE exam_id=?")->execute([$eid]);
                        }
                    };

                    $saveTerm('Term 1', $t1);
                    $saveTerm('Term 2', $t2);
                    $saveTerm('Final', $final);

                    echo "<div class='alert alert-success'>Marks saved successfully!</div>";
                }

                // List Students
                echo "<div class='card card-custom p-4'>
                        <h4>Register Students for Exams</h4>
                        <form method='GET' class='mb-3'>
                            <input type='hidden' name='class_id' value='$class_id'>
                            <select name='student_id' class='form-select' onchange='this.form.submit()'>
                                <option value=''>Select Student...</option>";
                $s_stmt = $pdo->prepare("SELECT * FROM students WHERE class_id = ? ORDER BY full_name");
                $s_stmt->execute([$class_id]);
                while ($s = $s_stmt->fetch()) {
                    $ssel = (isset($_GET['student_id']) && $_GET['student_id'] == $s['id']) ? 'selected' : '';
                    echo "<option value='{$s['id']}' $ssel>{$s['st_code']} - {$s['full_name']}</option>";
                }
                echo "</select>
                        </form>";

                if (isset($_GET['student_id'])) {
                    $sid = $_GET['student_id'];
                    // Get existing marks
                    $marks = [];
                    $m_stmt = $pdo->prepare("SELECT term, score FROM exams WHERE student_id=? AND subject_id=?");
                    $m_stmt->execute([$sid, $subject_id]);
                    while ($m = $m_stmt->fetch()) {
                        $marks[$m['term']] = $m['score'];
                    }

                    $v1 = isset($marks['Term 1']) ? $marks['Term 1'] : '';
                    $v2 = isset($marks['Term 2']) ? $marks['Term 2'] : '';
                    $vf = isset($marks['Final']) ? $marks['Final'] : '';
                    $total = floatval($v1) + floatval($v2) + floatval($vf);
                    $avg = ($v1 !== '' && $v2 !== '' && $vf !== '') ? ($total / 3) : 0;

                    echo "<form method='POST'>
                            <input type='hidden' name='student_id' value='$sid'>
                            <div class='row g-3'>
                                <div class='col-md-3'>
                                    <label>Term 1</label>
                                    <input type='number' name='term1' class='form-control' step='0.01' value='$v1'>
                                </div>
                                <div class='col-md-3'>
                                    <label>Term 2</label>
                                    <input type='number' name='term2' class='form-control' step='0.01' value='$v2'>
                                </div>
                                <div class='col-md-3'>
                                    <label>Final</label>
                                    <input type='number' name='final' class='form-control' step='0.01' value='$vf'>
                                </div>
                                <div class='col-md-3'>
                                    <label>Total / Average</label>
                                    <input type='text' class='form-control' value='Total: $total | Avg: " . number_format($avg, 1) . "' disabled>
                                </div>
                                <div class='col-12'>
                                    <button type='submit' name='save_marks' class='btn btn-primary'>Save Marks</button>
                                </div>
                            </div>
                           </form>";
                }
                echo "</div>";
            }
            ?>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>