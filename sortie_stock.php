<?php
require 'config.php';
$pageTitle = 'Sortie de stock';
include 'includes/header.php';

// Seulement les produits avec stock disponible
$produits = $pdo->query("SELECT id, reference, nom, quantite FROM produits WHERE quantite > 0 ORDER BY nom")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $produit_id = (int) ($_POST['produit_id'] ?? 0);
    $quantite = (int) ($_POST['quantite'] ?? 0);
    $motif = trim($_POST['motif'] ?? 'Sortie de stock');

    if ($produit_id <= 0 || $quantite <= 0) {
        set_flash('danger', 'Produit et quantité invalides.');
    } else {
        try {
            $pdo->beginTransaction();
            // Vérifier le stock disponible
            $stmt = $pdo->prepare("SELECT quantite FROM produits WHERE id = ?");
            $stmt->execute([$produit_id]);
            $stockDispo = (int) $stmt->fetchColumn();

            if ($quantite > $stockDispo) {
                set_flash('danger', 'Stock insuffisant (disponible : ' . $stockDispo . ').');
            } else {
                $pdo->prepare("UPDATE produits SET quantite = quantite - ? WHERE id = ?")->execute([$quantite, $produit_id]);
                $pdo->prepare("
                    INSERT INTO mouvements_stock (produit_id, type, quantite, motif, utilisateur)
                    VALUES (?, 'sortie', ?, ?, ?)
                ")->execute([$produit_id, $quantite, $motif, $_SESSION['user'] ?? 'admin']);
                $pdo->commit();
                set_flash('success', 'Sortie de stock enregistrée.');
                header('Location: mouvements.php');
                exit;
            }
        } catch (PDOException $e) {
            $pdo->rollBack();
            set_flash('danger', 'Erreur : ' . $e->getMessage());
        }
    }
}
?>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-box-arrow-left me-2"></i>Sortie de stock</h5>
    </div>
    <div class="card-body">
        <?php if (empty($produits)): ?>
        <div class="alert alert-warning">Aucun produit en stock disponible.</div>
        <?php else: ?>
        <form method="POST" class="row g-3">
            <div class="col-md-5">
                <label class="form-label">Produit <span class="text-danger">*</span></label>
                <select name="produit_id" class="form-select" required onchange="updateStock(this)">
                    <option value="">Sélectionner...</option>
                    <?php foreach ($produits as $p): ?>
                    <option value="<?= (int) $p['id'] ?>" data-stock="<?= (int) $p['quantite'] ?>">
                        <?= htmlspecialchars($p['reference']) ?> - <?= htmlspecialchars($p['nom']) ?> (stock : <?= (int) $p['quantite'] ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Quantité <span class="text-danger">*</span></label>
                <input type="number" name="quantite" class="form-control" min="1" required id="quantite">
            </div>
            <div class="col-md-4">
                <label class="form-label">Motif</label>
                <input type="text" name="motif" class="form-control" value="Sortie de stock">
            </div>
            <div class="col-12">
                <small id="stockInfo" class="form-text text-muted"></small>
                <button type="submit" class="btn btn-danger"><i class="bi bi-save me-1"></i>Enregistrer la sortie</button>
                <a href="mouvements.php" class="btn btn-outline-secondary">Annuler</a>
            </div>
        </form>
        <?php endif; ?>
    </div>
</div>

<script>
function updateStock(select) {
    const opt = select.options[select.selectedIndex];
    const stock = opt ? opt.getAttribute('data-stock') : 0;
    document.getElementById('stockInfo').textContent = stock ? 'Stock disponible : ' + stock : '';
    const q = document.getElementById('quantite');
    if (stock) q.max = stock;
}
</script>

<?php include 'includes/footer.php'; ?>
