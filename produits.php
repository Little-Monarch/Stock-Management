<?php
require 'config.php';
$pageTitle = 'Produits';
include 'includes/header.php';

// Recherche / filtre
$search = $_GET['search'] ?? '';
$catFilter = $_GET['categorie'] ?? '';

$sql = "SELECT p.*, c.nom AS categorie_nom 
        FROM produits p 
        LEFT JOIN categories c ON p.categorie_id = c.id 
        WHERE 1=1";
$params = [];

if ($search !== '') {
    $sql .= " AND (p.reference LIKE ? OR p.nom LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($catFilter !== '') {
    $sql .= " AND p.categorie_id = ?";
    $params[] = $catFilter;
}
$sql .= " ORDER BY p.nom ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$produits = $stmt->fetchAll();

// Liste des catégories pour le filtre
$categories = $pdo->query("SELECT * FROM categories ORDER BY nom")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2><i class="bi bi-box me-2"></i>Liste des produits</h2>
    <a href="ajouter_produit.php" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>Nouveau produit
    </a>
</div>

<form class="row g-3 mb-4" method="GET">
    <div class="col-md-4">
        <input type="text" name="search" class="form-control" placeholder="Référence ou nom..." value="<?= htmlspecialchars($search) ?>">
    </div>
    <div class="col-md-3">
        <select name="categorie" class="form-select">
            <option value="">Toutes catégories</option>
            <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= $catFilter == $c['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($c['nom']) ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2 d-grid">
        <button class="btn btn-outline-primary">Filtrer</button>
    </div>
    <div class="col-md-2 d-grid">
        <a href="produits.php" class="btn btn-outline-secondary">Réinitialiser</a>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Référence</th>
                    <th>Produit</th>
                    <th>Catégorie</th>
                    <th>Stock</th>
                    <th>Prix unitaire</th>
                    <th>Valeur totale</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($produits as $p): 
                $basStock = (int)$p['quantite'] <= (int)$p['stock_min'];
                $rupture = (int)$p['quantite'] === 0;
                ?>
                <tr class="<?= $rupture ? 'table-danger' : ($basStock ? 'table-warning' : '') ?>">
                    <td><?= htmlspecialchars($p['reference']) ?></td>
                    <td>
                        <strong><?= htmlspecialchars($p['nom']) ?></strong>
                        <?php if ($p['description']): ?><br><small class="text-muted"><?= htmlspecialchars($p['description']) ?></small><?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($p['categorie_nom'] ?? '-') ?></td>
                    <td>
                        <span class="badge bg-<?= $rupture ? 'danger' : ($basStock ? 'warning' : 'success') ?>">
                            <?= (int) $p['quantite'] ?>
                        </span>
                    </td>
                    <td><?= number_format((float) $p['prix_unitaire'], 2, ',', ' ') ?> DA</td>
                    <td><?= number_format((float) $p['quantite'] * (float) $p['prix_unitaire'], 2, ',', ' ') ?> DA</td>
                    <td class="text-end">
                        <a href="modifier_produit.php?id=<?= (int) $p['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                        <a href="supprimer_produit.php?id=<?= (int) $p['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Supprimer ce produit ?')"><i class="bi bi-trash"></i></a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($produits)): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Aucun produit trouvé.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
