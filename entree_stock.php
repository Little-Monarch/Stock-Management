<?php
require 'config.php';
$pageTitle = 'Entrée de stock';
include 'includes/header.php';

$produits = $pdo->query("SELECT id, reference, nom, quantite FROM produits ORDER BY nom")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $produit_id = (int) ($_POST['produit_id'] ?? 0);
    $quantite = (int) ($_POST['quantite'] ?? 0);
    $motif = trim($_POST['motif'] ?? 'Entrée de stock');

    if ($produit_id <= 0 || $quantite <= 0) {
        set_flash('danger', 'Produit et quantité invalides.');
    } else {
        try {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE produits SET quantite = quantite + ? WHERE id = ?")->execute([$quantite, $produit_id]);
            $pdo->prepare("
                INSERT INTO mouvements_stock (produit_id, type, quantite, motif, utilisateur)
                VALUES (?, 'entree', ?, ?, ?)
            ")->execute([$produit_id, $quantite, $motif, $_SESSION['user'] ?? 'admin']);
            $pdo->commit();
            set_flash('success', 'Entrée de stock enregistrée.');
            header('Location: mouvements.php');
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            set_flash('danger', 'Erreur : ' . $e->getMessage());
        }
    }
}
?>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-box-arrow-in-right me-2"></i>Entrée de stock</h5>
    </div>
    <div class="card-body">
        <form method="POST" class="row g-3">
            <div class="col-md-5">
                <label class="form-label">Produit <span class="text-danger">*</span></label>
                <select name="produit_id" class="form-select" required>
                    <option value="">Sélectionner...</option>
                    <?php foreach ($produits as $p): ?>
                    <option value="<?= (int) $p['id'] ?>">
                        <?= htmlspecialchars($p['reference']) ?> - <?= htmlspecialchars($p['nom']) ?> (stock : <?= (int) $p['quantite'] ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Quantité <span class="text-danger">*</span></label>
                <input type="number" name="quantite" class="form-control" min="1" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Motif</label>
                <input type="text" name="motif" class="form-control" value="Entrée de stock">
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-success"><i class="bi bi-save me-1"></i>Enregistrer l'entrée</button>
                <a href="mouvements.php" class="btn btn-outline-secondary">Annuler</a>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
