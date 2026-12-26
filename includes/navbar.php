<nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="index.php">
            <i class="bi bi-cart me-2"></i>
            <strong>Supermarché - Gestion de Stock</strong>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : '' ?>" href="index.php">
                        <i class="bi bi-speedometer2 me-1"></i>Tableau de bord
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'produits.php' ? 'active' : '' ?>" href="produits.php">
                        <i class="bi bi-box me-1"></i>Produits
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="ajouter_produit.php">
                        <i class="bi bi-plus-lg me-1"></i>Ajouter un produit
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'mouvements.php' ? 'active' : '' ?>" href="mouvements.php">
                        <i class="bi bi-arrow-repeat me-1"></i>Mouvements
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'alertes.php' ? 'active' : '' ?>" href="alertes.php">
                        <i class="bi bi-exclamation-triangle me-1"></i>Alertes stock bas
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'categories.php' ? 'active' : '' ?>" href="categories.php">
                        <i class="bi bi-tag me-1"></i>Catégories
                    </a>
                </li>
            </ul>
            <div class="d-flex">
                <a href="entree_stock.php" class="btn btn-success btn-sm me-2">
                    <i class="bi bi-box-arrow-in-right me-1"></i>Entrée
                </a>
                <a href="sortie_stock.php" class="btn btn-danger btn-sm">
                    <i class="bi bi-box-arrow-left me-1"></i>Sortie
                </a>
            </div>
        </div>
    </div>
</nav>
