<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

global $mysqli;

$payments = [];
if ($result = $mysqli->query('SELECT p.id, p.amount, p.method, p.status, p.date, u.name AS user_name, s.name AS plan_name
                              FROM payments p
                              JOIN users u ON p.user_id = u.id
                              JOIN subscriptions s ON p.plan_id = s.id
                              ORDER BY p.date DESC')) {
    while ($row = $result->fetch_assoc()) {
        $payments[] = $row;
    }
    $result->free();
}

$page_title = 'Payments – Admin';
include __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <h2 class="mb-0">Payments</h2>
            <a href="<?php echo BASE_URL; ?>admin/index.php" class="btn btn-outline-secondary btn-sm">Dashboard</a>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <?php if ($payments): ?>
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>User</th>
                                <th>Plan</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $p): ?>
                                <tr>
                                    <td><?php echo (int)$p['id']; ?></td>
                                    <td><?php echo e($p['user_name']); ?></td>
                                    <td><?php echo e($p['plan_name']); ?></td>
                                    <td>₹<?php echo (int)$p['amount']; ?></td>
                                    <td><?php echo strtoupper($p['method']); ?></td>
                                    <td>
                                        <?php
                                        $statusClass = 'secondary';
                                        if ($p['status'] === 'success') $statusClass = 'success';
                                        elseif ($p['status'] === 'pending') $statusClass = 'warning';
                                        elseif ($p['status'] === 'failed') $statusClass = 'danger';
                                        ?>
                                        <span class="badge bg-<?php echo $statusClass; ?>"><?php echo ucfirst($p['status']); ?></span>
                                    </td>
                                    <td><?php echo e($p['date']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted m-3 mb-3">No payments found.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
