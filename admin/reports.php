<?php
/**
 * Reports Management Page
 * Provides comprehensive reports for:
 * 1. Student Rosters (Class Lists)
 * 2. Registration Statistics (Monthly trends)
 * 3. Financial Reports (Daily collection, Pending fees)
 * 4. Master Exam Sheets (Aggregated student results)
 */

require_once '../includes/auth.php';
require_once '../config/db_connect.php';

// Verify Admin Access
checkAdmin();

include '../includes/header.php';
?>

<div class="d-flex">
    <?php include 'sidebar.php'; ?>
    <div class="content flex-grow-1">
        <div class="container-fluid">
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Reports</h2>
                <a href="dashboard.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to
                    Dashboard</a>
            </div>

            <!-- Tabs for Report Categories -->
            <ul class="nav nav-tabs" id="myTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="students-tab" data-bs-toggle="tab" data-bs-target="#students"
                        type="button">Student Reports</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="finance-tab" data-bs-toggle="tab" data-bs-target="#finance"
                        type="button">Finance Reports</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="exams-tab" data-bs-toggle="tab" data-bs-target="#exams"
                        type="button">Exam Reports</button>
                </li>
            </ul>

            <div class="tab-content card card-custom p-4 mt-2" id="myTabContent">

                <!-- ========================================================== -->
                <!-- 1. Student Reports Section -->
                <!-- ========================================================== -->
                <div class="tab-pane fade show active" id="students" role="tabpanel">
                    <h4>Reports</h4>

                    <!-- Class Roster Report -->
                    <div class="card p-3 mb-3 border-secondary">
                        <h5>Class List / Roster</h5>
                        <form method="GET" class="d-flex gap-2">
                            <select name="report_class_id" class="form-select" required>
                                <option value="">Select Class...</option>
                                <?php
                                $css = $pdo->query("SELECT * FROM classes");
                                while ($c = $css->fetch()) {
                                    $sel = (isset($_GET['report_class_id']) && $_GET['report_class_id'] == $c['class_id']) ? 'selected' : '';
                                    echo "<option value='{$c['class_id']}' $sel>{$c['name']} {$c['section']}</option>";
                                }
                                ?>
                            </select>
                            <button type="submit" class="btn btn-info">View Class</button>
                            <button type="button" class="btn btn-secondary" onclick="printDiv('printableClass')"><i
                                    class="fas fa-print"></i> Print</button>
                        </form>

                        <?php if (isset($_GET['report_class_id'])):
                            $rcid = $_GET['report_class_id'];
                            $cname = $pdo->query("SELECT CONCAT(name, ' ', section) FROM classes WHERE class_id=$rcid")->fetchColumn();
                            ?>
                            <div id="printableClass" class="mt-3">
                                <h3 class="text-center">Class Roster: <?php echo $cname; ?></h3>
                                <table class="table table-bordered table-sm">
                                    <thead>
                                        <tr>
                                            <th>ST Code</th>
                                            <th>Full Name</th>
                                            <th>Phone</th>
                                            <th>Address</th>
                                            <th>Ref No (ID)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        // Fetch students for selected class
                                        $r_list = $pdo->prepare("SELECT * FROM students WHERE class_id = ? ORDER BY full_name");
                                        $r_list->execute([$rcid]);
                                        while ($st = $r_list->fetch()) {
                                            echo "<tr>
                                                <td>{$st['st_code']}</td>
                                                <td>{$st['full_name']}</td>
                                                <td>{$st['parent_phone']}</td>
                                                <td>{$st['address']}</td>
                                                <td>{$st['id']}</td>
                                              </tr>";
                                        }
                                        ?>
                                    </tbody>
                                </table>
                                <div class="text-end text-muted small">Generated on <?php echo date('Y-m-d H:i'); ?></div>
                            </div>
                        <?php endif; ?>
                    </div>


                    <!-- Registration Statistics -->
                    <h4>Student Registration Stats</h4>
                    <form method="GET" class="row g-3 mb-3">
                        <div class="col-auto">
                            <label>Filter by Year</label>
                            <input type="number" name="year" class="form-control" value="<?php echo date('Y'); ?>">
                        </div>
                        <div class="col-auto align-self-end">
                            <button type="submit" class="btn btn-primary">Filter</button>
                        </div>
                    </form>
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Month</th>
                                <th>New Students</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Aggregate registrations by month for the selected year
                            // Uses the 'users' table created_at timestamp joined with 'students'
                            $year = isset($_GET['year']) ? $_GET['year'] : date('Y');

                            $stmt = $pdo->prepare("SELECT MONTH(u.created_at) as m, COUNT(*) as c 
                                                   FROM students s 
                                                   JOIN users u ON s.user_id = u.user_id 
                                                   WHERE YEAR(u.created_at) = ? 
                                                   GROUP BY MONTH(u.created_at)");
                            $stmt->execute([$year]);

                            while ($row = $stmt->fetch()) {
                                $dateObj = DateTime::createFromFormat('!m', $row['m']);
                                $monthName = $dateObj->format('F');
                                echo "<tr><td>$monthName</td><td>{$row['c']}</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>

                <!-- ========================================================== -->
                <!-- 2. Finance Reports Section -->
                <!-- ========================================================== -->
                <div class="tab-pane fade" id="finance" role="tabpanel">
                    <h4>Financial Report</h4>
                    <form method="GET" class="row g-3 mb-3">
                        <div class="col-auto">
                            <label>Date</label>
                            <input type="date" name="fin_date" class="form-control">
                        </div>
                        <div class="col-auto align-self-end">
                            <button type="submit" class="btn btn-primary">Filter</button>
                        </div>
                    </form>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="card p-3 bg-success text-white">
                                <h5>Total Collected (Selected Date/Today)</h5>
                                <?php
                                $date = isset($_GET['fin_date']) && !empty($_GET['fin_date']) ? $_GET['fin_date'] : date('Y-m-d');
                                $daily = $pdo->prepare("SELECT SUM(amount) FROM payments WHERE status='Paid' AND paid_date = ?");
                                $daily->execute([$date]);
                                echo "<h3>$" . number_format($daily->fetchColumn(), 2) . "</h3>";
                                ?>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card p-3 bg-danger text-white">
                                <h5>Total Pending Payments</h5>
                                <?php
                                // Total unpaid amount across all time
                                $pending = $pdo->query("SELECT SUM(amount) FROM payments WHERE status='Unpaid'")->fetchColumn();
                                echo "<h3>$" . number_format($pending, 2) . "</h3>";
                                ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ========================================================== -->
                <!-- 3. Exam Reports Section -->
                <!-- ========================================================== -->
                <div class="tab-pane fade" id="exams" role="tabpanel">
                    <div class="d-flex justify-content-between align-items-center">
                        <h4>Master Exam Sheet</h4>
                        <button class="btn btn-secondary" onclick="printDiv('printableExams')"><i
                                class="fas fa-print"></i> Print All</button>
                    </div>

                    <div id="printableExams" class="mt-3" style="overflow-x:auto;">
                        <table class="table table-bordered table-striped table-sm" style="font-size: 0.85rem;">
                            <thead class="table-dark">
                                <tr>
                                    <th>Student</th>
                                    <th>Class</th>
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
                                /**
                                 * Master Exam Aggregation
                                 * Fetches all exam records (unpivoted) and pivots them in PHP
                                 * to display one row per Student-Subject combination.
                                 */
                                $sql = "SELECT e.*, st.full_name, c.name as class_name, c.section, s.name as subject_name 
                                        FROM exams e 
                                        JOIN students st ON e.student_id = st.id 
                                        JOIN classes c ON st.class_id = c.class_id
                                        JOIN subjects s ON e.subject_id = s.subject_id
                                        ORDER BY c.class_id, st.full_name, s.name";
                                $all_exams = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

                                $data = [];
                                // Pivot Data
                                foreach ($all_exams as $row) {
                                    $key = $row['student_id'] . '_' . $row['subject_id'];

                                    // Initialize row if not exists
                                    if (!isset($data[$key])) {
                                        $data[$key] = [
                                            'name' => $row['full_name'],
                                            'class' => $row['class_name'] . ' ' . $row['section'],
                                            'subject' => $row['subject_name'],
                                            't1' => '-',
                                            't2' => '-',
                                            'final' => '-'
                                        ];
                                    }

                                    // Map Terms
                                    // Make sure term strings match exactly those stored in DB
                                    if ($row['term'] == 'Term 1')
                                        $data[$key]['t1'] = $row['score'];
                                    if ($row['term'] == 'Term 2')
                                        $data[$key]['t2'] = $row['score'];
                                    if ($row['term'] == 'Final')
                                        $data[$key]['final'] = $row['score'];
                                }

                                // Render Pivoted Data
                                foreach ($data as $d) {
                                    $s1 = is_numeric($d['t1']) ? $d['t1'] : 0;
                                    $s2 = is_numeric($d['t2']) ? $d['t2'] : 0;
                                    $sf = is_numeric($d['final']) ? $d['final'] : 0;

                                    // Calculate Stats
                                    $total = $s1 + $s2 + $sf;
                                    $count = 0;
                                    if (is_numeric($d['t1']))
                                        $count++;
                                    if (is_numeric($d['t2']))
                                        $count++;
                                    if (is_numeric($d['final']))
                                        $count++;

                                    $avg = $count > 0 ? number_format($total / $count, 1) : 0;

                                    echo "<tr>
                                            <td>{$d['name']}</td>
                                            <td>{$d['class']}</td>
                                            <td>{$d['subject']}</td>
                                            <td>{$d['t1']}</td>
                                            <td>{$d['t2']}</td>
                                            <td>{$d['final']}</td>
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

<script>
    // Generic Print Function for specific divs
    function printDiv(divName) {
        var printContents = document.getElementById(divName).innerHTML;
        var originalContents = document.body.innerHTML;

        document.body.innerHTML = printContents;
        window.print();
        document.body.innerHTML = originalContents;
    }
</script>

<?php include '../includes/footer.php'; ?>