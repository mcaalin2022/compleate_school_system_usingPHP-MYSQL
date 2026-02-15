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
            <h2 class="mb-4">Take Attendance</h2>

            <form method="GET" class="mb-4">
                <select name="class_id" class="form-select" onchange="this.form.submit()">
                    <option value="">Select Class to Mark Attendance...</option>
                    <?php
                    // Fetch Teachers Logic (Repeated - should be in auth/header or helper, but inline for safety)
                    $tid_stmt = $pdo->prepare("SELECT id FROM teachers WHERE user_id = ?");
                    $tid_stmt->execute([$_SESSION['user_id']]);
                    $tid = $tid_stmt->fetchColumn();

                    $stmt = $pdo->prepare("SELECT DISTINCT c.class_id, c.name, c.section FROM teacher_classes tc JOIN classes c ON tc.class_id = c.class_id WHERE tc.teacher_id = ?");
                    $stmt->execute([$tid]);
                    while ($c = $stmt->fetch()) {
                        $sel = (isset($_GET['class_id']) && $_GET['class_id'] == $c['class_id']) ? 'selected' : '';
                        echo "<option value='{$c['class_id']}' $sel>{$c['name']} {$c['section']}</option>";
                    }
                    ?>
                </select>
            </form>

            <?php
            // Handle Submission
            if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_attendance'])) {
                $date = $_POST['date'];
                $class_id = $_POST['class_id'];
                $statuses = isset($_POST['status']) ? $_POST['status'] : [];

                // Fetch Teacher ID
                $t_stmt = $pdo->prepare("SELECT id FROM teachers WHERE user_id = ?");
                $t_stmt->execute([$_SESSION['user_id']]);
                $teacher_id = $t_stmt->fetchColumn();

                // Determine Subject ID for this Class+Teacher
                // Since our dropdown logic earlier inferred class, we find the subject mapping
                $sub_stmt = $pdo->prepare("SELECT subject_id FROM teacher_classes WHERE teacher_id = ? AND class_id = ?");
                $sub_stmt->execute([$teacher_id, $class_id]);
                $subject_id = $sub_stmt->fetchColumn();

                $pdo->beginTransaction();
                try {
                    foreach ($statuses as $sid => $status) {
                        // Check if exists for date AND subject (Since now we track by subject too?)
                        // User requirement: "see subjects they were absent from". This implies per-subject attendance.
                        // If we only check date, we overwrite other subjects on same day?
                        // FIX: check date AND subject_id.
            
                        $check = $pdo->prepare("SELECT attendance_id FROM attendance WHERE student_id=? AND date=? AND subject_id=?");
                        $check->execute([$sid, $date, $subject_id]);

                        if ($aid = $check->fetchColumn()) {
                            $pdo->prepare("UPDATE attendance SET status=?, teacher_id=? WHERE attendance_id=?")->execute([$status, $teacher_id, $aid]);
                        } else {
                            $pdo->prepare("INSERT INTO attendance (student_id, date, status, subject_id, teacher_id) VALUES (?, ?, ?, ?, ?)")->execute([$sid, $date, $status, $subject_id, $teacher_id]);
                        }
                    }
                    $pdo->commit();
                    echo "<div class='alert alert-success'>Attendance saved for $date</div>";
                } catch (Exception $e) {
                    $pdo->rollBack();
                    echo "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
                }
            }

            if (isset($_GET['class_id']) && !empty($_GET['class_id'])) {
                $class_id = $_GET['class_id'];
                $date = date('Y-m-d'); // Default to today
            
                echo "<form method='POST' class='card card-custom p-4'>
                        <input type='hidden' name='class_id' value='$class_id'>
                        <div class='mb-3 row'>
                            <label class='col-sm-2 col-form-label'>Date</label>
                            <div class='col-sm-4'>
                                <input type='date' name='date' class='form-control' value='$date' required>
                            </div>
                        </div>
                        <table class='table'>
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>";
                $students = $pdo->prepare("SELECT * FROM students WHERE class_id = ? ORDER BY full_name");
                $students->execute([$class_id]);
                while ($s = $students->fetch()) {
                    echo "<tr>
                                            <td>{$s['st_code']} - {$s['full_name']}</td>
                                            <td>
                                                <div class='btn-group' role='group'>
                                                    <input type='radio' class='btn-check' name='status[{$s['id']}]' id='p_{$s['id']}' value='Present' checked>
                                                    <label class='btn btn-outline-success' for='p_{$s['id']}'>✔ Present</label>

                                                    <input type='radio' class='btn-check' name='status[{$s['id']}]' id='a_{$s['id']}' value='Absent'>
                                                    <label class='btn btn-outline-danger' for='a_{$s['id']}'>X Absent</label>
                                                </div>
                                            </td>
                                          </tr>";
                }
                echo "</tbody>
                        </table>
                        <button type='submit' name='save_attendance' class='btn btn-primary mt-3'>Save Attendance</button>
                      </form>";
            }
            ?>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>