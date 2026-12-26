<?php
require 'config.php';
$pageTitle = 'Stock alerts';
include 'includes/header.php';

// Low stock (quantity <= min_stock and > 0)
$lowStock = $pdo->query("
    SELECT p.*, c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.quantity <= p.min_stock AND p.quantity > 0
    ORDER BY p.quantity ASC
")->fetchAll();

// Out of stock (quantity = 0)
$outOfStock = $pdo->query("
    SELECT p.*, c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.quantity = 0
    ORDER BY p.name ASC
")->fetchAll();
?>

<div class="row mb-4">
    <div class="col-md-6">
        <div class="card bg-warning border-warning">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0"><i class="bi bi-exclamation-triangle me-2"></i>Low stock (<?= count($lowStock) ?>)</h5>
            </div>
            <div class="card-body">
                <?php if (empty($lowStock)): ?>
                <p class="text-muted text-center">No products with low stock.</p>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead>
                            <tr><th>Product</th><th>Stock</th><th>Minimum</th><th class="text-end">Action</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lowStock as $p): ?>
                            <tr>
                                <td><?= htmlspecialchars($p['reference']) ?> - <?= htmlspecialchars($p['name']) ?></td>
                                <td><strong><?= (int) $p['quantity'] ?></strong></td>
                                <td><?= (int) $p['min_stock'] ?></td>
                                <td class="text-end">
                                    <a href="edit_product.php?id=<?= (int) $p['id'] ?>" class="btn btn-sm btn-primary">Restock</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card bg-danger border-danger">
            <div class="card-header bg-danger text-white">
                <h5 class="mb-0"><i class="bi bi-x-circle me-2"></i>Out of stock (<?= count($outOfStock) ?>)</h5>
            </div>
            <div class="card-body">
                <?php if (empty($outOfStock)): ?>
                <p class="text-muted text-center">No products out of stock.</p>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead>
                            <tr><th>Product</th><th>Stock</th><th class="text-end">Action</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($outOfStock as $p): ?>
                            <tr class="table-danger">
                                <td><?= htmlspecialchars($p['reference']) ?> - <?= htmlspecialchars($p['name']) ?></td>
                                <td><strong class="text-danger">0</strong></td>
                                <td class="text-end">
                                    <a href="stock_in.php" class="btn btn-sm btn-success">Stock In</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
