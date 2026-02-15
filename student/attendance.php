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
            <h2 class="mb-4">My Attendance</h2>
            <div class="card card-custom p-4">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Enhanced view with filters (dropdown)
                        // User asked for "Dropdown menu to select the subject"
                        $stmt = $pdo->prepare("SELECT DISTINCT s.name, s.subject_id FROM attendance a JOIN subjects s ON a.subject_id = s.subject_id WHERE a.student_id = ?");
                        $stmt->execute([$student_id]);
                        $my_subs = $stmt->fetchAll();
                        ?>

                        <form method="GET" class="mb-3">
                            <select name="subject_filter" class="form-select" onchange="this.form.submit()">
                                <option value="">All Subjects...</option>
                                <?php foreach ($my_subs as $sub):
                                    $sel = (isset($_GET['subject_filter']) && $_GET['subject_filter'] == $sub['subject_id']) ? 'selected' : '';
                                    ?>
                                    <option value="<?php echo $sub['subject_id']; ?>" <?php echo $sel; ?>>
                                        <?php echo $sub['name']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </form>

                        <?php
                        $sub_sql = "";
                        $params = [$student_id];
                        if (isset($_GET['subject_filter']) && !empty($_GET['subject_filter'])) {
                            $sub_sql = " AND a.subject_id = ? ";
                            $params[] = $_GET['subject_filter'];
                        }

                        $sql = "SELECT a.*, s.name as subject_name, t.full_name as teacher_name 
                                FROM attendance a 
                                LEFT JOIN subjects s ON a.subject_id = s.subject_id 
                                LEFT JOIN teachers t ON a.teacher_id = t.id 
                                WHERE a.student_id = ? $sub_sql
                                ORDER BY a.date DESC";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute($params);

                        while ($row = $stmt->fetch()) {
                            $badge = 'success';
                            if ($row['status'] == 'Absent')
                                $badge = 'danger';
                            if ($row['status'] == 'Late')
                                $badge = 'warning';

                            $info = $row['subject_name'] ? "({$row['subject_name']})" : "";
                            $teacher = $row['teacher_name'] ? "<br><small class='text-muted'>Marked by: {$row['teacher_name']}</small>" : "";

                            echo "<tr>
                                    <td>{$row['date']}</td>
                                    <td>
                                        <span class='badge bg-$badge'>{$row['status']}</span> 
                                        $info 
                                        $teacher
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
<?php include '../includes/footer.php'; ?>