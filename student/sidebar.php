<?php
// student/sidebar.php
?>
<nav class="sidebar p-3 bg-secondary">
    <h4 class="text-white mb-4">Student Portal</h4>
    <a href="dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>"><i
            class="fas fa-home me-2"></i> Dashboard</a>
    <a href="exams.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'exams.php' ? 'active' : ''; ?>"><i
            class="fas fa-file-alt me-2"></i> My Exams</a>
    <a href="attendance.php"
        class="<?php echo basename($_SERVER['PHP_SELF']) == 'attendance.php' ? 'active' : ''; ?>"><i
            class="fas fa-calendar-check me-2"></i> My Attendance</a>
    <hr class="text-white">
    <a href="../logout.php" class="text-danger"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</nav>