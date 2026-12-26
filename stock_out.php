<?php
require 'config.php';
$pageTitle = 'Stock Out';
include 'includes/header.php';

// Only products with available stock
$products = $pdo->query("SELECT id, reference, name, quantity FROM products WHERE quantity > 0 ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = (int) ($_POST['product_id'] ?? 0);
    $quantity = (int) ($_POST['quantity'] ?? 0);
    $reason = trim($_POST['reason'] ?? 'Stock out');

    if ($product_id <= 0 || $quantity <= 0) {
        set_flash('danger', 'Invalid product or quantity.');
    } else {
        try {
            $pdo->beginTransaction();
            // Check available stock
            $stmt = $pdo->prepare("SELECT quantity FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            $availableStock = (int) $stmt->fetchColumn();

            if ($quantity > $availableStock) {
                set_flash('danger', 'Insufficient stock (available: ' . $availableStock . ').');
            } else {
                $pdo->prepare("UPDATE products SET quantity = quantity - ? WHERE id = ?")->execute([$quantity, $product_id]);
                $pdo->prepare("
                    INSERT INTO stock_movements (product_id, type, quantity, reason, user)
                    VALUES (?, 'out', ?, ?, ?)
                ")->execute([$product_id, $quantity, $reason, $_SESSION['user'] ?? 'admin']);
                $pdo->commit();
                set_flash('success', 'Stock out recorded.');
                header('Location: movements.php');
                exit;
            }
        } catch (PDOException $e) {
            $pdo->rollBack();
            set_flash('danger', 'Error: ' . $e->getMessage());
        }
    }
}
?>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-box-arrow-left me-2"></i>Stock Out</h5>
    </div>
    <div class="card-body">
        <?php if (empty($products)): ?>
        <div class="alert alert-warning">No products available in stock.</div>
        <?php else: ?>
        <form method="POST" class="row g-3">
            <div class="col-md-5">
                <label class="form-label">Product <span class="text-danger">*</span></label>
                <select name="product_id" class="form-select" required onchange="updateStock(this)">
                    <option value="">Select...</option>
                    <?php foreach ($products as $p): ?>
                    <option value="<?= (int) $p['id'] ?>" data-stock="<?= (int) $p['quantity'] ?>">
                        <?= htmlspecialchars($p['reference']) ?> - <?= htmlspecialchars($p['name']) ?> (stock: <?= (int) $p['quantity'] ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Quantity <span class="text-danger">*</span></label>
                <input type="number" name="quantity" class="form-control" min="1" required id="quantity">
            </div>
            <div class="col-md-4">
                <label class="form-label">Reason</label>
                <input type="text" name="reason" class="form-control" value="Stock out">
            </div>
            <div class="col-12">
                <small id="stockInfo" class="form-text text-muted"></small>
                <button type="submit" class="btn btn-danger"><i class="bi bi-save me-1"></i>Save stock out</button>
                <a href="movements.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
        <?php endif; ?>
    </div>
</div>

<script>
function updateStock(select) {
    const opt = select.options[select.selectedIndex];
    const stock = opt ? opt.getAttribute('data-stock') : 0;
    document.getElementById('stockInfo').textContent = stock ? 'Available stock: ' + stock : '';
    const q = document.getElementById('quantity');
    if (stock) q.max = stock;
}
</script>

<?php include 'includes/footer.php'; ?>
