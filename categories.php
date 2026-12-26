<?php
require 'config.php';
$pageTitle = 'Catégories';
include 'includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $description = trim($_POST['description'] ?? '');
    if ($nom === '') {
        set_flash('danger', 'Le nom de la catégorie est obligatoire.');
    } else {
        try {
            $pdo->prepare("INSERT INTO categories (nom, description) VALUES (?, ?)")->execute([$nom, $description]);
            set_flash('success', 'Catégorie ajoutée.');
            header('Location: categories.php');
            exit;
        } catch (PDOException $e) {
            set_flash('danger', 'Erreur : ' . $e->getMessage());
        }
    }
}

$categories = $pdo->query("SELECT c.*, COUNT(p.id) AS nb_produits FROM categories c LEFT JOIN produits p ON p.categorie_id = c.id GROUP BY c.id ORDER BY c.nom")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2><i class="bi bi-tag me-2"></i>Catégories</h2>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCategorie">
        <i class="bi bi-plus-lg me-1"></i>Nouvelle catégorie
    </button>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Nom</th>
                    <th>Description</th>
                    <th>Nb produits</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $c): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($c['nom']) ?></strong></td>
                    <td><?= htmlspecialchars($c['description'] ?? '-') ?></td>
                    <td><?= (int) $c['nb_produits'] ?></td>
                    <td class="text-end"></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($categories)): ?>
                <tr><td colspan="4" class="text-center text-muted py-4">Aucune catégorie.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal ajout catégorie -->
<div class="modal fade" id="modalCategorie" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Nouvelle catégorie</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nom <span class="text-danger">*</span></label>
                        <input type="text" name="nom" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <input type="text" name="description" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
