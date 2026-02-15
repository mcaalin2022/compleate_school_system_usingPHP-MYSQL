<?php
/**
 * Exam Management Page
 * Allows administrator to view exam records for a specific class.
 * Displays results pivoted by Term 1, Term 2, and Final, along with the Calculated Average.
 */

// Include authentication check to ensure only logged-in users access this page
require_once '../includes/auth.php';

// Include database connection configuration
require_once '../config/db_connect.php';

// Enforce Admin-only access - redirects if not admin
checkAdmin();

// Include the standard header layout (HTML head, nav etc)
include '../includes/header.php';
?>

<div class="d-flex">
    <?php
    // Include sidebar navigation menu
    include 'sidebar.php';
    ?>

    <div class="content flex-grow-1">
        <div class="container-fluid">
            <!-- Page Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Exam Records</h2>
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <!-- Class Selection Dropdown -->
            <div class="card card-custom p-4 mb-4">
                <form method="GET" class="row align-items-end">
                    <div class="col-md-4">
                        <label for="class_id" class="form-label fw-bold">Select Class to View Results</label>
                        <select name="class_id" id="class_id" class="form-select" onchange="this.form.submit()">
                            <option value="">-- Choose a Class --</option>
                            <?php
                            // Fetch all classes from database to populate dropdown list
                            $class_stmt = $pdo->query("SELECT * FROM classes ORDER BY name, section");
                            while ($row = $class_stmt->fetch()) {
                                // Mark the currently selected class as 'selected' in the HTML
                                $selected = (isset($_GET['class_id']) && $_GET['class_id'] == $row['class_id']) ? 'selected' : '';
                                echo "<option value='{$row['class_id']}' $selected>{$row['name']} - {$row['section']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                </form>
            </div>

            <?php
            // Main Content: Only display if a class is selected
            if (isset($_GET['class_id']) && !empty($_GET['class_id'])):
                $class_id = $_GET['class_id'];

                /**
                 * Data Fetching Logic
                 * 1. Get List of Subjects.
                 * 2. Get List of Students in Class.
                 * 3. Get All Scores and map them.
                 */

                // 1. Fetch Subjects
                $subjects = $pdo->query("SELECT * FROM subjects ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

                // 2. Fetch Students (Ordered by Name)
                $students = $pdo->prepare("SELECT * FROM students WHERE class_id = ? ORDER BY full_name");
                $students->execute([$class_id]);
                $student_list = $students->fetchAll(PDO::FETCH_ASSOC);

                // 3. Fetch Exam Scores
                // We fetch all exam records for students in this class.
                // This allows us to build a comprehensive map of scores [student][subject][term].
                $score_sql = "
                    SELECT e.* 
                    FROM exams e
                    JOIN students s ON e.student_id = s.id
                    WHERE s.class_id = ?
                ";
                $score_stmt = $pdo->prepare($score_sql);
                $score_stmt->execute([$class_id]);
                $all_scores = $score_stmt->fetchAll(PDO::FETCH_ASSOC);

                // Map scores for O(1) access inside loops
                // Structure: $score_map[student_id][subject_id][term_key] = score
                $score_map = [];
                foreach ($all_scores as $s) {
                    // Normalize term name to lowercase keys (term1, term2, final)
                    $term_key = strtolower(str_replace(' ', '', $s['term']));
                    $score_map[$s['student_id']][$s['subject_id']][$term_key] = $s['score'];
                }
                ?>

                <!-- Results Data Table -->
                <div class="card card-custom p-4">
                    <h4 class="mb-3">Detailed Result Sheet</h4>

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>Student</th>
                                    <th>Class</th>
                                    <th>Subject</th>
                                    <th class="text-center">Term 1</th>
                                    <th class="text-center">Term 2</th>
                                    <th class="text-center">Final</th>
                                    <th class="text-center">Total</th>
                                    <th class="text-center">Average</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                /**
                                 * Render Logic
                                 * We iterate over every Student, and for each Student, we iterate over every Subject.
                                 * This ensures we display a complete grid, even if some scores are missing.
                                 */
                                // Get Class Name for display
                                $class_name_display = "";
                                $cn_stmt = $pdo->prepare("SELECT name, section FROM classes WHERE class_id = ?");
                                $cn_stmt->execute([$class_id]);
                                $cn_res = $cn_stmt->fetch(PDO::FETCH_ASSOC);
                                if ($cn_res) {
                                    $class_name_display = $cn_res['name'] . ' ' . $cn_res['section'];
                                }

                                if (count($student_list) > 0) {
                                    foreach ($student_list as $student) {
                                        foreach ($subjects as $sub) {
                                            $stu_id = $student['id'];
                                            $sub_id = $sub['subject_id'];

                                            // Access scores from map using normalized keys
                                            $t1 = isset($score_map[$stu_id][$sub_id]['term1']) ? floatval($score_map[$stu_id][$sub_id]['term1']) : 0;
                                            $t2 = isset($score_map[$stu_id][$sub_id]['term2']) ? floatval($score_map[$stu_id][$sub_id]['term2']) : 0;
                                            $fn = isset($score_map[$stu_id][$sub_id]['final']) ? floatval($score_map[$stu_id][$sub_id]['final']) : 0;

                                            // Determine display values (show '-' if not set in map, but logic above used 0 for floatval if missing... wait. 
                                            // The map check logic needs to distinguish 0 from missing to show '-'.
                                            // Let's refine the retrieval:
                                            $raw_t1 = isset($score_map[$stu_id][$sub_id]['term1']) ? $score_map[$stu_id][$sub_id]['term1'] : null;
                                            $raw_t2 = isset($score_map[$stu_id][$sub_id]['term2']) ? $score_map[$stu_id][$sub_id]['term2'] : null;
                                            $raw_fn = isset($score_map[$stu_id][$sub_id]['final']) ? $score_map[$stu_id][$sub_id]['final'] : null;

                                            $d_t1 = ($raw_t1 !== null) ? $raw_t1 : '-';
                                            $d_t2 = ($raw_t2 !== null) ? $raw_t2 : '-';
                                            $d_fn = ($raw_fn !== null) ? $raw_fn : '-';

                                            // Calculate Total and Average
                                            // Total = Sum of what exists (treating missing as 0 for Total? Or Sum of present?)
                                            // Image shows Total 80 (10+20+50). If one was missing, say 10+20, it would be 30.
                                            // Usage of 0 for sum calculation:
                                            $val_t1 = ($raw_t1 !== null) ? floatval($raw_t1) : 0;
                                            $val_t2 = ($raw_t2 !== null) ? floatval($raw_t2) : 0;
                                            $val_fn = ($raw_fn !== null) ? floatval($raw_fn) : 0;

                                            $total = $val_t1 + $val_t2 + $val_fn;

                                            // Count available scores for Average divisor
                                            $count = 0;
                                            if ($raw_t1 !== null)
                                                $count++;
                                            if ($raw_t2 !== null)
                                                $count++;
                                            if ($raw_fn !== null)
                                                $count++;

                                            // Calculate Average
                                            // If no scores, Average is '-'.
                                            // If user implies "Divide by 3 always", that would be different, but standard is /count.
                                            // Based on image 26.7 (80/3), I will stick to /count (assuming all 3 present).
                                            $average = ($count > 0) ? number_format($total / $count, 1) : '-';

                                            // Output Row
                                            echo "<tr>";
                                            echo "<td>{$student['full_name']}</td>";
                                            echo "<td>{$class_name_display}</td>";
                                            echo "<td>{$sub['name']}</td>";
                                            echo "<td class='text-center'>{$d_t1}</td>";
                                            echo "<td class='text-center'>{$d_t2}</td>";
                                            echo "<td class='text-center'>{$d_fn}</td>";
                                            echo "<td class='text-center fw-bold'>{$total}</td>";

                                            // Apply conditional styling for failing average (< 50)
                                            $avg_style = ($average !== '-' && $average < 50) ? 'text-danger fw-bold' : 'fw-bold';
                                            echo "<td class='text-center $avg_style'>{$average}</td>";
                                            echo "</tr>";
                                        }
                                    }
                                } else {
                                    echo "<tr><td colspan='8' class='text-center p-4'>No students found in this class.</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php endif; ?>

        </div>
    </div>
</div>

<?php
// Include standard footer
include '../includes/footer.php';
?>