<?php
require 'config.php';
$pageTitle = 'Products';
include 'includes/header.php';

// Search / filter
$search = $_GET['search'] ?? '';
$categoryFilter = $_GET['category'] ?? '';

$sql = "SELECT p.*, c.name AS category_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE 1=1";
$params = [];

if ($search !== '') {
    $sql .= " AND (p.reference LIKE ? OR p.name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($categoryFilter !== '') {
    $sql .= " AND p.category_id = ?";
    $params[] = $categoryFilter;
}
$sql .= " ORDER BY p.name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Categories list for the filter
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2><i class="bi bi-box me-2"></i>Product list</h2>
    <a href="add_product.php" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>New product
    </a>
</div>

<form class="row g-3 mb-4" method="GET">
    <div class="col-md-4">
        <input type="text" name="search" class="form-control" placeholder="Reference or name..." value="<?= htmlspecialchars($search) ?>">
    </div>
    <div class="col-md-3">
        <select name="category" class="form-select">
            <option value="">All categories</option>
            <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= $categoryFilter == $c['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($c['name']) ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2 d-grid">
        <button class="btn btn-outline-primary">Filter</button>
    </div>
    <div class="col-md-2 d-grid">
        <a href="products.php" class="btn btn-outline-secondary">Reset</a>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Reference</th>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Stock</th>
                    <th>Unit price</th>
                    <th>Total value</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p):
                $lowStock = (int) $p['quantity'] <= (int) $p['min_stock'];
                $outOfStock = (int) $p['quantity'] === 0;
                ?>
                <tr class="<?= $outOfStock ? 'table-danger' : ($lowStock ? 'table-warning' : '') ?>">
                    <td><?= htmlspecialchars($p['reference']) ?></td>
                    <td>
                        <strong><?= htmlspecialchars($p['name']) ?></strong>
                        <?php if ($p['description']): ?><br><small class="text-muted"><?= htmlspecialchars($p['description']) ?></small><?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($p['category_name'] ?? '-') ?></td>
                    <td>
                        <span class="badge bg-<?= $outOfStock ? 'danger' : ($lowStock ? 'warning' : 'success') ?>">
                            <?= (int) $p['quantity'] ?>
                        </span>
                    </td>
                    <td><?= number_format((float) $p['unit_price'], 2, '.', ',') ?> DA</td>
                    <td><?= number_format((float) $p['quantity'] * (float) $p['unit_price'], 2, '.', ',') ?> DA</td>
                    <td class="text-end">
                        <a href="edit_product.php?id=<?= (int) $p['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                        <a href="delete_product.php?id=<?= (int) $p['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this product?')"><i class="bi bi-trash"></i></a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($products)): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No products found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
