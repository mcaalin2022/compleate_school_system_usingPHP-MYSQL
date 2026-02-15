<?php
/**
 * Admin Dashboard
 * Primary landing page for administrators.
 * Displays high-level statistics:
 * - Student Counts
 * - Teacher Counts
 * - Financial Status
 * - Attendance Overview
 */

require_once '../includes/auth.php';
require_once '../config/db_connect.php';

// Verify Admin
checkAdmin();

include '../includes/header.php';
?>

<div class="d-flex">
    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content -->
    <div class="content flex-grow-1">
        <div class="container">
            <h2 class="mb-4">Dashboard Overview</h2>

            <!-- 1. Top Row: Quick Stats Cards -->
            <div class="row g-4 mb-4">
                <div class="col-md-3">
                    <div class="card card-custom bg-primary text-white p-3">
                        <h5>Total Students</h5>
                        <h3>
                            <?php
                            $stmt = $pdo->query("SELECT COUNT(*) FROM students");
                            echo $stmt->fetchColumn();
                            ?>
                        </h3>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card card-custom bg-success text-white p-3">
                        <h5>Total Teachers</h5>
                        <h3>
                            <?php
                            $stmt = $pdo->query("SELECT COUNT(*) FROM teachers");
                            echo $stmt->fetchColumn();
                            ?>
                        </h3>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card card-custom bg-warning text-dark p-3">
                        <h5>Pending Fees</h5>
                        <h3>
                            <?php
                            $stmt = $pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'Unpaid'");
                            echo $stmt->fetchColumn();
                            ?>
                        </h3>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card card-custom bg-info text-white p-3">
                        <h5>Classes</h5>
                        <h3>
                            <?php
                            $stmt = $pdo->query("SELECT COUNT(*) FROM classes");
                            echo $stmt->fetchColumn();
                            ?>
                        </h3>
                    </div>
                </div>
            </div>

            <hr class="my-4">
            <h4 class="mb-3 text-secondary">Advanced Statistics</h4>

            <!-- 2. Middle Row: Attendance and Finances -->
            <div class="row g-4 mb-4">

                <!-- Attendance Stats Widget -->
                <div class="col-md-6">
                    <div class="card card-custom p-4 h-100">
                        <h5 class="card-title text-primary"><i class="fas fa-calendar-check me-2"></i> Attendance
                            Statistics</h5>
                        <hr>
                        <?php
                        $today = date('Y-m-d');

                        // Daily Stats
                        $present_today = $pdo->query("SELECT COUNT(*) FROM attendance WHERE date = '$today' AND status = 'Present'")->fetchColumn();
                        $absent_today = $pdo->query("SELECT COUNT(*) FROM attendance WHERE date = '$today' AND status = 'Absent'")->fetchColumn();

                        // Monthly/Weekly Stats (for trends)
                        $month_start = date('Y-m-01');
                        $week_start = date('Y-m-d', strtotime('monday this week'));

                        $absent_month = $pdo->query("SELECT COUNT(*) FROM attendance WHERE date >= '$month_start' AND status = 'Absent'")->fetchColumn();
                        $present_month = $pdo->query("SELECT COUNT(*) FROM attendance WHERE date >= '$month_start' AND status = 'Present'")->fetchColumn();

                        $absent_week = $pdo->query("SELECT COUNT(*) FROM attendance WHERE date >= '$week_start' AND status = 'Absent'")->fetchColumn();
                        $present_week = $pdo->query("SELECT COUNT(*) FROM attendance WHERE date >= '$week_start' AND status = 'Present'")->fetchColumn();
                        ?>
                        <div class="row text-center">
                            <!-- Daily -->
                            <div class="col-6 mb-3 border-bottom pb-2">
                                <h4 class="text-success"><?php echo $present_today; ?></h4>
                                <small class="text-muted">Present Today</small>
                            </div>
                            <div class="col-6 mb-3 border-bottom pb-2">
                                <h4 class="text-danger"><?php echo $absent_today; ?></h4>
                                <small class="text-muted">Absent Today</small>
                            </div>

                            <!-- Weekly -->
                            <div class="col-6 mb-3 border-bottom pb-2">
                                <h5 class="text-success"><?php echo $present_week; ?></h5>
                                <small class="text-muted">Present This Week</small>
                            </div>
                            <div class="col-6 mb-3 border-bottom pb-2">
                                <h5 class="text-danger"><?php echo $absent_week; ?></h5>
                                <small class="text-muted">Absent This Week</small>
                            </div>

                            <!-- Monthly -->
                            <div class="col-6">
                                <h5 class="text-success"><?php echo $present_month; ?></h5>
                                <small class="text-muted">Present This Month</small>
                            </div>
                            <div class="col-6">
                                <h5><?php echo $absent_month; ?></h5>
                                <small class="text-muted">Absent This Month</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Financial Stats Widget -->
                <div class="col-md-6">
                    <div class="card card-custom p-4 h-100">
                        <h5 class="card-title text-success"><i class="fas fa-hand-holding-usd me-2"></i> Financial
                            Overview</h5>
                        <hr>
                        <?php
                        // Revenue: Collected this month
                        $collected_month = $pdo->query("SELECT SUM(amount) FROM payments WHERE status = 'Paid' AND paid_date >= '$month_start'")->fetchColumn();

                        // Expenditure: Calculated Salaries (Teachers + Staff)
                        $teacher_salary = $pdo->query("SELECT SUM(salary) FROM teachers")->fetchColumn();
                        $staff_salary = $pdo->query("SELECT SUM(salary) FROM staff")->fetchColumn();
                        $total_salary = $teacher_salary + $staff_salary;
                        ?>
                        <div class="d-flex justify-content-between mb-3 border-bottom pb-2">
                            <span>Collected This Month:</span>
                            <strong
                                class="text-success">$<?php echo number_format($collected_month ?? 0, 2); ?></strong>
                        </div>
                        <h6 class="mt-3">Expenditure (Salaries)</h6>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Teachers:</span>
                            <span>$<?php echo number_format($teacher_salary ?? 0, 2); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Staff:</span>
                            <span>$<?php echo number_format($staff_salary ?? 0, 2); ?></span>
                        </div>
                        <div class="d-flex justify-content-between pt-2 border-top">
                            <strong>Total Salary:</strong>
                            <strong class="text-danger">$<?php echo number_format($total_salary ?? 0, 2); ?></strong>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. Bottom Row: Demographics and Staff -->
            <div class="row g-4 mb-4">
                <div class="col-md-8">
                    <div class="card card-custom p-4">
                        <h5 class="card-title text-info"><i class="fas fa-users me-2"></i> Student Demographics</h5>
                        <hr>
                        <div class="row">
                            <div class="col-md-4">
                                <?php
                                $male_count = $pdo->query("SELECT COUNT(*) FROM students WHERE gender = 'Male'")->fetchColumn();
                                $female_count = $pdo->query("SELECT COUNT(*) FROM students WHERE gender = 'Female'")->fetchColumn();
                                $grad_count = $pdo->query("SELECT COUNT(*) FROM students WHERE status = 'Graduate'")->fetchColumn();
                                ?>

                                <div class="mb-3">
                                    <label class="form-label">Gender Breakdown</label>
                                    <select class="form-select bg-light">
                                        <option>Total Male: <?php echo $male_count; ?></option>
                                        <option>Total Female: <?php echo $female_count; ?></option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4 text-center border-start border-end">
                                <h1 class="display-4 text-primary"><?php echo $male_count + $female_count; ?></h1>
                                <p class="text-muted">Total Active Students</p>
                            </div>
                            <div class="col-md-4 text-center">
                                <h1 class="display-4 text-secondary"><?php echo $grad_count; ?></h1>
                                <p class="text-muted">Graduated Students</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card card-custom bg-secondary text-white p-3">
                        <h5>Total Staff (Non-Teaching)</h5>
                        <div class="d-flex justify-content-between align-items-center">
                            <h3>
                                <?php
                                $stmt = $pdo->query("SELECT COUNT(*) FROM staff");
                                echo $stmt->fetchColumn();
                                ?>
                            </h3>
                            <i class="fas fa-users-cog fa-2x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Welcome Footer -->
            <div class="row">
                <div class="col-md-12">
                    <div class="card card-custom p-4">
                        <h5>Recent Activities</h5>
                        <p class="text-muted">Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>! You can
                            check detailed reports and manage system from the sidebar.</p>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>