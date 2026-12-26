<?php
require 'config.php';
$pageTitle = 'Ajouter un produit';
include 'includes/header.php';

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
                INSERT INTO produits (categorie_id, reference, nom, description, quantite, stock_min, prix_unitaire)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$categorie_id, $reference, $nom, $description, $quantite, $stock_min, $prix_unitaire]);

            // Enregistrer le mouvement d'entrée initiale si quantité > 0
            if ($quantite > 0) {
                $produit_id = $pdo->lastInsertId();
                $pdo->prepare("
                    INSERT INTO mouvements_stock (produit_id, type, quantite, motif, utilisateur)
                    VALUES (?, 'entree', ?, ?, ?)
                ")->execute([$produit_id, $quantite, 'Stock initial', $_SESSION['user'] ?? 'admin']);
            }

            set_flash('success', 'Produit ajouté avec succès.');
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
        <h5 class="mb-0"><i class="bi bi-plus-circle me-2"></i>Ajouter un produit</h5>
    </div>
    <div class="card-body">
        <form method="POST" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Référence <span class="text-danger">*</span></label>
                <input type="text" name="reference" class="form-control" value="<?= htmlspecialchars($_POST['reference'] ?? '') ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Nom du produit <span class="text-danger">*</span></label>
                <input type="text" name="nom" class="form-control" value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Catégorie</label>
                <select name="categorie_id" class="form-select">
                    <option value="">Aucune</option>
                    <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= (isset($_POST['categorie_id']) && $_POST['categorie_id'] == $c['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['nom']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="2"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
            </div>
            <div class="col-md-2">
                <label class="form-label">Quantité initiale</label>
                <input type="number" name="quantite" class="form-control" value="0" min="0">
            </div>
            <div class="col-md-2">
                <label class="form-label">Stock min.</label>
                <input type="number" name="stock_min" class="form-control" value="5" min="0">
            </div>
            <div class="col-md-2">
                <label class="form-label">Prix unitaire (DA)</label>
                <input type="text" name="prix_unitaire" class="form-control" value="0.00" data-mask="price">
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Enregistrer</button>
                <a href="produits.php" class="btn btn-outline-secondary">Annuler</a>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
