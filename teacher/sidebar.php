<?php
// teacher/sidebar.php
?>
<nav class="sidebar p-3 bg-dark">
    <h4 class="text-white mb-4">Teacher Panel</h4>
    <a href="dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>"><i
            class="fas fa-home me-2"></i> Dashboard</a>
    <a href="classes.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'classes.php' ? 'active' : ''; ?>"><i
            class="fas fa-chalkboard me-2"></i> My Classes</a>
    <a href="exams.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'exams.php' ? 'active' : ''; ?>"><i
            class="fas fa-file-alt me-2"></i> Exams</a>
    <a href="attendance.php"
        class="<?php echo basename($_SERVER['PHP_SELF']) == 'attendance.php' ? 'active' : ''; ?>"><i
            class="fas fa-calendar-check me-2"></i> Attendance</a>
    <hr class="text-white">
    <a href="../logout.php" class="text-danger"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</nav>