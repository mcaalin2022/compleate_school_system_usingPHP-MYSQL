<?php
/**
 * Finance Management Page
 * Handles Recording of Payments and Viewing Financial Statuses (Paid/Unpaid).
 */

require_once '../includes/auth.php';
require_once '../config/db_connect.php';

// Verify Admin Authentication
checkAdmin();

// ------------------------------------------------------------------
// Handle New Payment Recording
// ------------------------------------------------------------------
if (isset($_POST['add_payment'])) {
    $student_id = $_POST['student_id'];
    $amount = $_POST['amount'];
    $status = $_POST['status'];

    // Insert new record
    $stmt = $pdo->prepare("INSERT INTO payments (student_id, amount, status, due_date) VALUES (?, ?, ?, CURDATE())");
    $stmt->execute([$student_id, $amount, $status]);
}

// ------------------------------------------------------------------
// Handle Mark Existing Payment as Paid
// ------------------------------------------------------------------
if (isset($_POST['mark_paid'])) {
    $pid = $_POST['payment_id'];
    // Update status and set date
    $pdo->prepare("UPDATE payments SET status = 'Paid', paid_date = CURDATE() WHERE payment_id = ?")->execute([$pid]);
    $msg = "Paid successfully";
}
$msg = isset($msg) ? $msg : '';

include '../includes/header.php';
?>

<div class="d-flex">
    <?php include 'sidebar.php'; ?>
    <div class="content flex-grow-1">
        <div class="container-fluid">
            <h2 class="mb-4">Financial Overview</h2>

            <!-- Trigger Payment Modal -->
            <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#paymentModal">
                <i class="fas fa-plus"></i> Record Payment
            </button>

            <!-- Paid Students Section -->
            <div class="card card-custom p-4 mb-4">
                <h4 class="text-success">Paid Students</h4>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Amount</th>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Fetch Paid Records
                        $stmt = $pdo->query("SELECT p.*, s.full_name FROM payments p JOIN students s ON p.student_id = s.id WHERE p.status = 'Paid'");
                        while ($row = $stmt->fetch()) {
                            echo "<tr>
                                    <td>{$row['full_name']}</td>
                                    <td>\${$row['amount']}</td>
                                    <td>{$row['due_date']}</td>
                                    <td><span class='badge bg-success'>Paid</span></td>
                                  </tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>

            <!-- Unpaid Students Section -->
            <div class="card card-custom p-4">
                <h4 class="text-danger">Unpaid Students</h4>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Amount Left</th>
                            <th>Due Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Fetch Unpaid Records
                        $stmt = $pdo->query("SELECT p.*, s.full_name FROM payments p JOIN students s ON p.student_id = s.id WHERE p.status = 'Unpaid'");
                        while ($row = $stmt->fetch()) {
                            $dueDate = date('d, m, y', strtotime($row['due_date']));
                            echo "<tr>
                                    <td>{$row['full_name']}</td>
                                    <td>\${$row['amount']}</td>
                                    <td>{$dueDate}</td>
                                    <td><span class='badge bg-danger'>Unpaid</span></td>
                                    <td>
                                        <!-- Quick Pay Form -->
                                        <form method='POST' style='display:inline;'>
                                            <input type='hidden' name='payment_id' value='{$row['payment_id']}'>
                                            <button type='submit' name='mark_paid' class='btn btn-sm btn-success'>Pay</button>
                                        </form>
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

<!-- Payment Modal -->
<div class="modal fade" id="paymentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Record Payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <!-- Payment Form Fields -->
                <div class="modal-body">
                    <div class="mb-3">
                        <label>Student</label>
                        <select name="student_id" class="form-select" required>
                            <?php
                            $s_stmt = $pdo->query("SELECT id, full_name, st_code FROM students");
                            while ($s = $s_stmt->fetch()) {
                                echo "<option value='{$s['id']}'>{$s['st_code']} - {$s['full_name']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>Amount</label>
                        <input type="number" name="amount" class="form-control" step="0.01" required>
                    </div>
                    <div class="mb-3">
                        <label>Status</label>
                        <select name="status" class="form-select">
                            <option value="Paid">Paid</option>
                            <option value="Unpaid">Unpaid</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="add_payment" class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>