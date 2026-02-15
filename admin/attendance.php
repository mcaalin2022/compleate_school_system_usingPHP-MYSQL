<?php
/**
 * Admin Attendance Overview Page
 * Allows verifying attendance stats and viewing filters by teacher.
 * Shows charts for Present vs Absent vs Late.
 */

require_once '../includes/auth.php';
require_once '../config/db_connect.php';

// Verify Admin Logic
checkAdmin();

// ------------------------------------------------------------------
// Fetch Statistics for Charts
// ------------------------------------------------------------------
$filter_sql = "";
$filter_params = [];

// Apply Teacher Filter if selected
if (isset($_GET['teacher_id']) && !empty($_GET['teacher_id'])) {
    $filter_sql = " AND teacher_id = ?";
    $filter_params[] = $_GET['teacher_id'];
}

// 1. Count Present
$stmt = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE status = 'Present' $filter_sql");
$stmt->execute($filter_params);
$present = $stmt->fetchColumn();

// 2. Count Absent
$stmt = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE status = 'Absent' $filter_sql");
$stmt->execute($filter_params);
$absent = $stmt->fetchColumn();

// 3. Count Late
$stmt = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE status = 'Late' $filter_sql");
$stmt->execute($filter_params);
$late = $stmt->fetchColumn();

include '../includes/header.php';
?>

<div class="d-flex">
    <?php include 'sidebar.php'; ?>
    <div class="content flex-grow-1">
        <div class="container-fluid">
            <h2 class="mb-4">Attendance Overview</h2>

            <div class="row mb-4">
                <!-- Class Selection Dropdown (Navigational) -->
                <div class="col-12 mb-3">
                    <form method="GET" class="d-flex gap-2">
                        <select name="class_id" class="form-select w-auto" onchange="this.form.submit()">
                            <option value="">Select Class to View Attendance...</option>
                            <?php
                            // Populate classes
                            $c_stmt = $pdo->query("SELECT * FROM classes ORDER BY name, section");
                            while ($c = $c_stmt->fetch()) {
                                $sel = (isset($_GET['class_id']) && $_GET['class_id'] == $c['class_id']) ? 'selected' : '';
                                echo "<option value='{$c['class_id']}' $sel>{$c['name']} - {$c['section']}</option>";
                            }
                            ?>
                        </select>
                    </form>
                </div>

                <!-- Teacher Filter List -->
                <div class="col-md-3">
                    <div class="card card-custom p-3 h-100">
                        <h6 class="mb-3">Filter by Teacher</h6>
                        <div class="list-group list-group-flush" style="max-height: 400px; overflow-y: auto;">
                            <!-- Option to clear filter -->
                            <a href="attendance.php"
                                class="list-group-item list-group-item-action <?php echo !isset($_GET['teacher_id']) ? 'active' : ''; ?>">
                                All Teachers
                            </a>
                            <?php
                            // List Teachers
                            $teachers = $pdo->query("SELECT * FROM teachers ORDER BY full_name ASC");
                            while ($t = $teachers->fetch()) {
                                $active = (isset($_GET['teacher_id']) && $_GET['teacher_id'] == $t['id']) ? 'active' : '';
                                echo "<a href='attendance.php?teacher_id={$t['id']}' class='list-group-item list-group-item-action $active'>{$t['full_name']}</a>";
                            }
                            ?>
                        </div>
                    </div>
                </div>

                <!-- Chart Area -->
                <div class="<?php echo isset($_GET['teacher_id']) ? 'col-md-5' : 'col-md-9'; ?>">
                    <div class="card card-custom p-4 h-100">
                        <h5 class="mb-3">Overall Statistics</h5>
                        <div style="height: 250px; width: 100%; display: flex; justify-content: center;">
                            <canvas id="attendanceChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Detailed Records if Teacher Selected -->
                <?php if (isset($_GET['teacher_id'])): ?>
                    <div class="col-md-4">
                        <div class="card card-custom p-4">
                            <h5 class="mb-3">Recent Absences / Records</h5>
                            <div class="table-responsive" style="max-height: 300px; overflow-y:auto;">
                                <table class="table table-sm table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Student</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        // Fetch recent 50 records for selected teacher
                                        $filtered_sql = "SELECT a.*, s.full_name 
                                            FROM attendance a 
                                            JOIN students s ON a.student_id = s.id 
                                            WHERE a.teacher_id = ? 
                                            ORDER BY a.date DESC LIMIT 50";
                                        $stmt = $pdo->prepare($filtered_sql);
                                        $stmt->execute([$_GET['teacher_id']]);

                                        while ($row = $stmt->fetch()) {
                                            $badge = 'success';
                                            if ($row['status'] == 'Absent')
                                                $badge = 'danger';
                                            if ($row['status'] == 'Late')
                                                $badge = 'warning';

                                            echo "<tr>
                                            <td>{$row['date']}</td>
                                            <td>{$row['full_name']}</td>
                                            <td><span class='badge bg-$badge'>{$row['status']}</span></td>
                                        </tr>";
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js Library and Script -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const ctx = document.getElementById('attendanceChart').getContext('2d');
    const attendanceChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Present', 'Absent', 'Late'],
            datasets: [{
                data: [<?php echo $present ?: 0; ?>, <?php echo $absent ?: 0; ?>, <?php echo $late ?: 0; ?>],
                backgroundColor: ['#28a745', '#dc3545', '#ffc107']
            }]
        }
    });
</script>

<?php include '../includes/footer.php'; ?>