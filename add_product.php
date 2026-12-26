<?php
require 'config.php';
$pageTitle = 'Add a product';
include 'includes/header.php';

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reference = trim($_POST['reference'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category_id = $_POST['category_id'] ?: null;
    $quantity = (int) ($_POST['quantity'] ?? 0);
    $min_stock = (int) ($_POST['min_stock'] ?? 5);
    $unit_price = (float) str_replace(',', '.', $_POST['unit_price'] ?? 0);

    if ($reference === '' || $name === '') {
        set_flash('danger', 'Reference and name are required.');
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO products (category_id, reference, name, description, quantity, min_stock, unit_price)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$category_id, $reference, $name, $description, $quantity, $min_stock, $unit_price]);

            // Record the initial stock-in movement if quantity > 0
            if ($quantity > 0) {
                $product_id = $pdo->lastInsertId();
                $pdo->prepare("
                    INSERT INTO stock_movements (product_id, type, quantity, reason, user)
                    VALUES (?, 'in', ?, ?, ?)
                ")->execute([$product_id, $quantity, 'Initial stock', $_SESSION['user'] ?? 'admin']);
            }

            set_flash('success', 'Product added successfully.');
            header('Location: products.php');
            exit;
        } catch (PDOException $e) {
            set_flash('danger', 'Error: ' . $e->getMessage());
        }
    }
}
?>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-plus-circle me-2"></i>Add a product</h5>
    </div>
    <div class="card-body">
        <form method="POST" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Reference <span class="text-danger">*</span></label>
                <input type="text" name="reference" class="form-control" value="<?= htmlspecialchars($_POST['reference'] ?? '') ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Product name <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Category</label>
                <select name="category_id" class="form-select">
                    <option value="">None</option>
                    <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= (isset($_POST['category_id']) && $_POST['category_id'] == $c['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="2"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
            </div>
            <div class="col-md-2">
                <label class="form-label">Initial quantity</label>
                <input type="number" name="quantity" class="form-control" value="0" min="0">
            </div>
            <div class="col-md-2">
                <label class="form-label">Min. stock</label>
                <input type="number" name="min_stock" class="form-control" value="5" min="0">
            </div>
            <div class="col-md-2">
                <label class="form-label">Unit price (DA)</label>
                <input type="text" name="unit_price" class="form-control" value="0.00" data-mask="price">
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Save</button>
                <a href="products.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
