<?php
require 'config.php';
$pageTitle = 'Dashboard';
include 'includes/header.php';

// Statistics
$totalProducts = (int) $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$totalValue = (float) $pdo->query("SELECT SUM(quantity * unit_price) FROM products")->fetchColumn() ?: 0;
$lowStock = (int) $pdo->query("SELECT COUNT(*) FROM products WHERE quantity <= min_stock AND quantity > 0")->fetchColumn();
$outOfStock = (int) $pdo->query("SELECT COUNT(*) FROM products WHERE quantity = 0")->fetchColumn();

// Recent movements
$movements = $pdo->query("
    SELECT m.*, p.name AS product_name
    FROM stock_movements m
    JOIN products p ON m.product_id = p.id
    ORDER BY m.movement_date DESC
    LIMIT 5
")->fetchAll();

// Low stock products
$alerts = $pdo->query("
    SELECT id, reference, name, quantity, min_stock
    FROM products
    WHERE quantity <= min_stock AND quantity > 0
    ORDER BY quantity ASC
    LIMIT 5
")->fetchAll();
?>

<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <h5 class="card-title">Total products</h5>
                <p class="card-text display-4"><?= $totalProducts ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <h5 class="card-title">Stock value</h5>
                <p class="card-text display-4"><?= number_format($totalValue, 2, '.', ',') ?> DA</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-dark">
            <div class="card-body">
                <h5 class="card-title">Low stock</h5>
                <p class="card-text display-4"><?= $lowStock ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-danger text-white">
            <div class="card-body">
                <h5 class="card-title">Out of stock</h5>
                <p class="card-text display-4"><?= $outOfStock ?></p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Recent movements</h5>
                <a href="movements.php" class="btn btn-sm btn-outline-secondary">View all</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Product</th>
                            <th>Type</th>
                            <th>Quantity</th>
                            <th>Reason</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($movements as $m): ?>
                        <tr>
                            <td><?= date('d/m/Y H:i', strtotime($m['movement_date'])) ?></td>
                            <td><?= htmlspecialchars($m['product_name']) ?></td>
                            <td>
                                <span class="badge bg-<?= $m['type'] === 'in' ? 'success' : 'danger' ?>">
                                    <?= $m['type'] === 'in' ? 'In' : 'Out' ?>
                                </span>
                            </td>
                            <td><?= $m['type'] === 'in' ? '+' : '-' ?><?= (int) $m['quantity'] ?></td>
                            <td><?= htmlspecialchars($m['reason'] ?? '-') ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($movements)): ?>
                        <tr><td colspan="5" class="text-center text-muted">No movements recorded.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-exclamation-triangle me-2"></i>Low stock alerts</h5>
            </div>
            <div class="list-group list-group-flush">
                <?php foreach ($alerts as $a): ?>
                <div class="list-group-item d-flex justify-content-between align-items-center">
                    <div>
                        <div><?= htmlspecialchars($a['reference']) ?> - <?= htmlspecialchars($a['name']) ?></div>
                        <small class="text-muted">Stock: <?= (int) $a['quantity'] ?> / min: <?= (int) $a['min_stock'] ?></small>
                    </div>
                    <a href="edit_product.php?id=<?= (int) $a['id'] ?>" class="btn btn-sm btn-outline-primary">Restock</a>
                </div>
                <?php endforeach; ?>
                <?php if (empty($alerts)): ?>
                <div class="list-group-item text-center text-muted py-3">No alerts. All good!</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
