<?php
require 'config.php';
$pageTitle = 'Modifier un produit';
include 'includes/header.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    set_flash('danger', 'Produit introuvable.');
    header('Location: produits.php');
    exit;
}

$produit = $pdo->prepare("SELECT * FROM produits WHERE id = ?");
$produit->execute([$id]);
$produit = $produit->fetch();

if (!$produit) {
    set_flash('danger', 'Produit introuvable.');
    header('Location: produits.php');
    exit;
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY nom")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reference = trim($_POST['reference'] ?? '');
    $nom = trim($_POST['nom'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $categorie_id = $_POST['categorie_id'] ?: null;
    $quantite = (int) ($_POST['quantite'] ?? 0);
    $stock_min = (int) ($_POST['stock_min'] ?? 5);
    $prix_unitaire = (float) str_replace(',', '.', $_POST['prix_unitaire'] ?? 0);

    if ($reference === '' || $nom === '') {
        set_flash('danger', 'La référence et le nom sont obligatoires.');
    } else {
        try {
            $stmt = $pdo->prepare("
                UPDATE produits 
                SET categorie_id = ?, reference = ?, nom = ?, description = ?, quantite = ?, stock_min = ?, prix_unitaire = ?, updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $stmt->execute([$categorie_id, $reference, $nom, $description, $quantite, $stock_min, $prix_unitaire, $id]);

            set_flash('success', 'Produit modifié avec succès.');
            header('Location: produits.php');
            exit;
        } catch (PDOException $e) {
            set_flash('danger', 'Erreur : ' . $e->getMessage());
        }
    }
}
?>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-pencil-square me-2"></i>Modifier le produit</h5>
    </div>
    <div class="card-body">
        <form method="POST" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Référence <span class="text-danger">*</span></label>
                <input type="text" name="reference" class="form-control" value="<?= htmlspecialchars($produit['reference']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Nom du produit <span class="text-danger">*</span></label>
                <input type="text" name="nom" class="form-control" value="<?= htmlspecialchars($produit['nom']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Catégorie</label>
                <select name="categorie_id" class="form-select">
                    <option value="">Aucune</option>
                    <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= (int) $produit['categorie_id'] === (int) $c['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['nom']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="2"><?= htmlspecialchars($produit['description'] ?? '') ?></textarea>
            </div>
            <div class="col-md-2">
                <label class="form-label">Quantité</label>
                <input type="number" name="quantite" class="form-control" value="<?= (int) $produit['quantite'] ?>" min="0">
            </div>
            <div class="col-md-2">
                <label class="form-label">Stock min.</label>
                <input type="number" name="stock_min" class="form-control" value="<?= (int) $produit['stock_min'] ?>" min="0">
            </div>
            <div class="col-md-2">
                <label class="form-label">Prix unitaire (DA)</label>
                <input type="text" name="prix_unitaire" class="form-control" value="<?= number_format((float) $produit['prix_unitaire'], 2, '.', '') ?>" data-mask="price">
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Enregistrer les modifications</button>
                <a href="produits.php" class="btn btn-outline-secondary">Annuler</a>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
