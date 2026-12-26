<?php
require 'config.php';
$pageTitle = 'Alertes stock';
include 'includes/header.php';

// Stock bas (quantite <= stock_min et > 0)
$basStock = $pdo->query("
    SELECT p.*, c.nom AS categorie_nom 
    FROM produits p 
    LEFT JOIN categories c ON p.categorie_id = c.id 
    WHERE p.quantite <= p.stock_min AND p.quantite > 0 
    ORDER BY p.quantite ASC
")->fetchAll();

// Rupture (quantite = 0)
$rupture = $pdo->query("
    SELECT p.*, c.nom AS categorie_nom 
    FROM produits p 
    LEFT JOIN categories c ON p.categorie_id = c.id 
    WHERE p.quantite = 0 
    ORDER BY p.nom ASC
")->fetchAll();
?>

<div class="row mb-4">
    <div class="col-md-6">
        <div class="card bg-warning border-warning">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0"><i class="bi bi-exclamation-triangle me-2"></i>Stock bas (<?= count($basStock) ?>)</h5>
            </div>
            <div class="card-body">
                <?php if (empty($basStock)): ?>
                <p class="text-muted text-center">Aucun produit en stock bas.</p>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead>
                            <tr><th>Produit</th><th>Stock</th><th>Minimum</th><th class="text-end">Action</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($basStock as $p): ?>
                            <tr>
                                <td><?= htmlspecialchars($p['reference']) ?> - <?= htmlspecialchars($p['nom']) ?></td>
                                <td><strong><?= (int) $p['quantite'] ?></strong></td>
                                <td><?= (int) $p['stock_min'] ?></td>
                                <td class="text-end">
                                    <a href="modifier_produit.php?id=<?= (int) $p['id'] ?>" class="btn btn-sm btn-primary">Réapprovisionner</a>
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
                <h5 class="mb-0"><i class="bi bi-x-circle me-2"></i>Rupture de stock (<?= count($rupture) ?>)</h5>
            </div>
            <div class="card-body">
                <?php if (empty($rupture)): ?>
                <p class="text-muted text-center">Aucun produit en rupture.</p>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead>
                            <tr><th>Produit</th><th>Stock</th><th class="text-end">Action</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rupture as $p): ?>
                            <tr class="table-danger">
                                <td><?= htmlspecialchars($p['reference']) ?> - <?= htmlspecialchars($p['nom']) ?></td>
                                <td><strong class="text-danger">0</strong></td>
                                <td class="text-end">
                                    <a href="entree_stock.php" class="btn btn-sm btn-success">Entrée de stock</a>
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
