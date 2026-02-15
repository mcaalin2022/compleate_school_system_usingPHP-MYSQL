<!-- admin/sidebar.php -->
<nav class="sidebar p-3">
        <h4 class="text-white mb-4">Admin Panel</h4>
        <a href="dashboard.php"
                class="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>"><i
                        class="fas fa-tachometer-alt me-2"></i> Dashboard</a>
        <a href="teachers.php"
                class="<?php echo basename($_SERVER['PHP_SELF']) == 'teachers.php' ? 'active' : ''; ?>"><i
                        class="fas fa-chalkboard-teacher me-2"></i> Teachers</a>
        <a href="staff.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'staff.php' ? 'active' : ''; ?>"><i
                        class="fas fa-users-cog me-2"></i> Staff</a>
        <a href="students.php"
                class="<?php echo basename($_SERVER['PHP_SELF']) == 'students.php' ? 'active' : ''; ?>"><i
                        class="fas fa-user-graduate me-2"></i> Students</a>
        <a href="classes.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'classes.php' ? 'active' : ''; ?>"><i
                        class="fas fa-school me-2"></i> Classes</a>
        <a href="attendance.php"
                class="<?php echo basename($_SERVER['PHP_SELF']) == 'attendance.php' ? 'active' : ''; ?>"><i
                        class="fas fa-calendar-check me-2"></i> Attendance</a>
        <a href="finance.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'finance.php' ? 'active' : ''; ?>"><i
                        class="fas fa-dollar-sign me-2"></i> Financial</a>
        <a href="exams.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'exams.php' ? 'active' : ''; ?>"><i
                        class="fas fa-file-alt me-2"></i> Exams</a>
        <a href="subjects.php"
                class="<?php echo basename($_SERVER['PHP_SELF']) == 'subjects.php' ? 'active' : ''; ?>"><i
                        class="fas fa-book me-2"></i> Subjects</a>
        <a href="profile.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : ''; ?>"><i
                        class="fas fa-id-card me-2"></i> Profiles</a>
        <a href="reports.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>"><i
                        class="fas fa-chart-line me-2"></i> Reports</a>
        <hr class="text-white">
        <a href="../logout.php" class="text-danger"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</nav>