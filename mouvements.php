<?php
require 'config.php';
$pageTitle = 'Mouvements de stock';
include 'includes/header.php';

$sql = "SELECT m.*, p.reference, p.nom AS produit_nom 
        FROM mouvements_stock m 
        JOIN produits p ON m.produit_id = p.id 
        ORDER BY m.date_mouvement DESC";
$mouvements = $pdo->query($sql)->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2><i class="bi bi-arrow-repeat me-2"></i>Historique des mouvements</h2>
    <a href="produits.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Retour aux produits</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Date</th>
                    <th>Référence</th>
                    <th>Produit</th>
                    <th>Type</th>
                    <th>Quantité</th>
                    <th>Motif</th>
                    <th>Utilisateur</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($mouvements as $m): ?>
                <tr>
                    <td><?= date('d/m/Y H:i', strtotime($m['date_mouvement'])) ?></td>
                    <td><?= htmlspecialchars($m['reference']) ?></td>
                    <td><?= htmlspecialchars($m['produit_nom']) ?></td>
                    <td>
                        <span class="badge bg-<?= $m['type'] === 'entree' ? 'success' : 'danger' ?>">
                            <?= $m['type'] === 'entree' ? 'Entrée' : 'Sortie' ?>
                        </span>
                    </td>
                    <td class="<?= $m['type'] === 'entree' ? 'text-success' : 'text-danger' ?> fw-bold">
                        <?= $m['type'] === 'entree' ? '+' : '-' ?><?= (int) $m['quantite'] ?>
                    </td>
                    <td><?= htmlspecialchars($m['motif'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($m['utilisateur']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($mouvements)): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Aucun mouvement enregistré.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
