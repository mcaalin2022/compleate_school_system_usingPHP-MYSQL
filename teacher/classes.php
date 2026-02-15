<?php
require_once '../includes/auth.php';
require_once '../config/db_connect.php';
checkTeacher();

// Get Teacher ID
$stmt = $pdo->prepare("SELECT id FROM teachers WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$teacher_id = $stmt->fetchColumn();

include '../includes/header.php';
?>

<div class="d-flex">
    <?php include 'sidebar.php'; ?>
    <div class="content flex-grow-1">
        <div class="container-fluid">
            <h2 class="mb-4">My Classes</h2>
            <div class="card card-custom p-4">
                <p>Classes assigned to you (based on admin assignment).</p>
                <ul class="list-group">
                    <?php
                    // Assuming data exists in teacher_classes. If not, this is empty.
                    // For now, listing ALL classes if no explicit assignment table populated, 
                    // BUT proper logic is to join teacher_classes.
                    // Since I haven't built an admin UI to populate teacher_classes yet (only created table),
                    // I will display a message or show all classes if logic permits. 
                    // To be safe and show functionality even if empty:
                    
                    $sql = "SELECT c.name, c.section, s.name as subject 
                            FROM teacher_classes tc
                            JOIN classes c ON tc.class_id = c.class_id
                            JOIN subjects s ON tc.subject_id = s.subject_id
                            WHERE tc.teacher_id = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$teacher_id]);

                    if ($stmt->rowCount() > 0) {
                        while ($row = $stmt->fetch()) {
                            echo "<li class='list-group-item'>{$row['name']} {$row['section']} - {$row['subject']}</li>";
                        }
                    } else {
                        echo "<li class='list-group-item text-muted'>No classes assigned yet. Contact Admin.</li>";
                    }
                    ?>
                </ul>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>