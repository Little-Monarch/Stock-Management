<?php
require 'config.php';
$pageTitle = 'Stock In';
include 'includes/header.php';

$products = $pdo->query("SELECT id, reference, name, quantity FROM products ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = (int) ($_POST['product_id'] ?? 0);
    $quantity = (int) ($_POST['quantity'] ?? 0);
    $reason = trim($_POST['reason'] ?? 'Stock in');

    if ($product_id <= 0 || $quantity <= 0) {
        set_flash('danger', 'Invalid product or quantity.');
    } else {
        try {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE products SET quantity = quantity + ? WHERE id = ?")->execute([$quantity, $product_id]);
            $pdo->prepare("
                INSERT INTO stock_movements (product_id, type, quantity, reason, user)
                VALUES (?, 'in', ?, ?, ?)
            ")->execute([$product_id, $quantity, $reason, $_SESSION['user'] ?? 'admin']);
            $pdo->commit();
            set_flash('success', 'Stock in recorded.');
            header('Location: movements.php');
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            set_flash('danger', 'Error: ' . $e->getMessage());
        }
    }
}
?>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-box-arrow-in-right me-2"></i>Stock In</h5>
    </div>
    <div class="card-body">
        <form method="POST" class="row g-3">
            <div class="col-md-5">
                <label class="form-label">Product <span class="text-danger">*</span></label>
                <select name="product_id" class="form-select" required>
                    <option value="">Select...</option>
                    <?php foreach ($products as $p): ?>
                    <option value="<?= (int) $p['id'] ?>">
                        <?= htmlspecialchars($p['reference']) ?> - <?= htmlspecialchars($p['name']) ?> (stock: <?= (int) $p['quantity'] ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Quantity <span class="text-danger">*</span></label>
                <input type="number" name="quantity" class="form-control" min="1" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Reason</label>
                <input type="text" name="reason" class="form-control" value="Stock in">
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-success"><i class="bi bi-save me-1"></i>Save stock in</button>
                <a href="movements.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
