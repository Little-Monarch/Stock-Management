<?php
require 'config.php';
$pageTitle = 'Tableau de bord';
include 'includes/header.php';

// Statistiques
$totalProduits = (int) $pdo->query("SELECT COUNT(*) FROM produits")->fetchColumn();
$totalValeur = (float) $pdo->query("SELECT SUM(quantite * prix_unitaire) FROM produits")->fetchColumn() ?: 0;
$stockBas = (int) $pdo->query("SELECT COUNT(*) FROM produits WHERE quantite <= stock_min AND quantite > 0")->fetchColumn();
$rupture = (int) $pdo->query("SELECT COUNT(*) FROM produits WHERE quantite = 0")->fetchColumn();

// Mouvements récents
$mouvements = $pdo->query("
    SELECT m.*, p.nom AS produit_nom 
    FROM mouvements_stock m 
    JOIN produits p ON m.produit_id = p.id 
    ORDER BY m.date_mouvement DESC 
    LIMIT 5
")->fetchAll();

// Produits en stock bas
$alertes = $pdo->query("
    SELECT id, reference, nom, quantite, stock_min 
    FROM produits 
    WHERE quantite <= stock_min AND quantite > 0 
    ORDER BY quantite ASC 
    LIMIT 5
")->fetchAll();
?>

<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <h5 class="card-title">Total produits</h5>
                <p class="card-text display-4"><?= $totalProduits ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <h5 class="card-title">Valeur du stock</h5>
                <p class="card-text display-4"><?= number_format($totalValeur, 2, ',', ' ') ?> DA</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-dark">
            <div class="card-body">
                <h5 class="card-title">Stock bas</h5>
                <p class="card-text display-4"><?= $stockBas ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-danger text-white">
            <div class="card-body">
                <h5 class="card-title">Rupture de stock</h5>
                <p class="card-text display-4"><?= $rupture ?></p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Mouvements récents</h5>
                <a href="mouvements.php" class="btn btn-sm btn-outline-secondary">Voir tous</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Produit</th>
                            <th>Type</th>
                            <th>Quantité</th>
                            <th>Motif</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($mouvements as $m): ?>
                        <tr>
                            <td><?= date('d/m/Y H:i', strtotime($m['date_mouvement'])) ?></td>
                            <td><?= htmlspecialchars($m['produit_nom']) ?></td>
                            <td>
                                <span class="badge bg-<?= $m['type'] === 'entree' ? 'success' : 'danger' ?>">
                                    <?= ucfirst($m['type']) ?>
                                </span>
                            </td>
                            <td><?= $m['type'] === 'entree' ? '+' : '-' ?><?= (int) $m['quantite'] ?></td>
                            <td><?= htmlspecialchars($m['motif'] ?? '-') ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($mouvements)): ?>
                        <tr><td colspan="5" class="text-center text-muted">Aucun mouvement enregistré.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-exclamation-triangle me-2"></i>Alertes stock bas</h5>
            </div>
            <div class="list-group list-group-flush">
                <?php foreach ($alertes as $a): ?>
                <div class="list-group-item d-flex justify-content-between align-items-center">
                    <div>
                        <div><?= htmlspecialchars($a['reference']) ?> - <?= htmlspecialchars($a['nom']) ?></div>
                        <small class="text-muted">Stock : <?= (int) $a['quantite'] ?> / min : <?= (int) $a['stock_min'] ?></small>
                    </div>
                    <a href="modifier_produit.php?id=<?= (int) $a['id'] ?>" class="btn btn-sm btn-outline-primary">Réapprovisionner</a>
                </div>
                <?php endforeach; ?>
                <?php if (empty($alertes)): ?>
                <div class="list-group-item text-center text-muted py-3">Aucune alerte. Tout va bien !</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
