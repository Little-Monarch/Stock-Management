<?php
require 'config.php';
$pageTitle = 'Edit a product';
include 'includes/header.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    set_flash('danger', 'Product not found.');
    header('Location: products.php');
    exit;
}

$product = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$product->execute([$id]);
$product = $product->fetch();

if (!$product) {
    set_flash('danger', 'Product not found.');
    header('Location: products.php');
    exit;
}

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
                UPDATE products
                SET category_id = ?, reference = ?, name = ?, description = ?, quantity = ?, min_stock = ?, unit_price = ?, updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $stmt->execute([$category_id, $reference, $name, $description, $quantity, $min_stock, $unit_price, $id]);

            set_flash('success', 'Product updated successfully.');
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
        <h5 class="mb-0"><i class="bi bi-pencil-square me-2"></i>Edit product</h5>
    </div>
    <div class="card-body">
        <form method="POST" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Reference <span class="text-danger">*</span></label>
                <input type="text" name="reference" class="form-control" value="<?= htmlspecialchars($product['reference']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Product name <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($product['name']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Category</label>
                <select name="category_id" class="form-select">
                    <option value="">None</option>
                    <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= (int) $product['category_id'] === (int) $c['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="2"><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
            </div>
            <div class="col-md-2">
                <label class="form-label">Quantity</label>
                <input type="number" name="quantity" class="form-control" value="<?= (int) $product['quantity'] ?>" min="0">
            </div>
            <div class="col-md-2">
                <label class="form-label">Min. stock</label>
                <input type="number" name="min_stock" class="form-control" value="<?= (int) $product['min_stock'] ?>" min="0">
            </div>
            <div class="col-md-2">
                <label class="form-label">Unit price (DA)</label>
                <input type="text" name="unit_price" class="form-control" value="<?= number_format((float) $product['unit_price'], 2, '.', '') ?>" data-mask="price">
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Save changes</button>
                <a href="products.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
