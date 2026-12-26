<?php
require 'config.php';
$pageTitle = 'Stock movements';
include 'includes/header.php';

$sql = "SELECT m.*, p.reference, p.name AS product_name
        FROM stock_movements m
        JOIN products p ON m.product_id = p.id
        ORDER BY m.movement_date DESC";
$movements = $pdo->query($sql)->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2><i class="bi bi-arrow-repeat me-2"></i>Movement history</h2>
    <a href="products.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back to products</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Date</th>
                    <th>Reference</th>
                    <th>Product</th>
                    <th>Type</th>
                    <th>Quantity</th>
                    <th>Reason</th>
                    <th>User</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($movements as $m): ?>
                <tr>
                    <td><?= date('d/m/Y H:i', strtotime($m['movement_date'])) ?></td>
                    <td><?= htmlspecialchars($m['reference']) ?></td>
                    <td><?= htmlspecialchars($m['product_name']) ?></td>
                    <td>
                        <span class="badge bg-<?= $m['type'] === 'in' ? 'success' : 'danger' ?>">
                            <?= $m['type'] === 'in' ? 'In' : 'Out' ?>
                        </span>
                    </td>
                    <td class="<?= $m['type'] === 'in' ? 'text-success' : 'text-danger' ?> fw-bold">
                        <?= $m['type'] === 'in' ? '+' : '-' ?><?= (int) $m['quantity'] ?>
                    </td>
                    <td><?= htmlspecialchars($m['reason'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($m['user']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($movements)): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No movements recorded.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
