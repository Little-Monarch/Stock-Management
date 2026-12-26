<nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="index.php">
            <i class="bi bi-cart me-2"></i>
            <strong>Supermarket - Stock Management</strong>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : '' ?>" href="index.php">
                        <i class="bi bi-speedometer2 me-1"></i>Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'products.php' ? 'active' : '' ?>" href="products.php">
                        <i class="bi bi-box me-1"></i>Products
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'add_product.php' ? 'active' : '' ?>" href="add_product.php">
                        <i class="bi bi-plus-lg me-1"></i>Add a product
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'movements.php' ? 'active' : '' ?>" href="movements.php">
                        <i class="bi bi-arrow-repeat me-1"></i>Movements
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'alerts.php' ? 'active' : '' ?>" href="alerts.php">
                        <i class="bi bi-exclamation-triangle me-1"></i>Low stock alerts
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'categories.php' ? 'active' : '' ?>" href="categories.php">
                        <i class="bi bi-tag me-1"></i>Categories
                    </a>
                </li>
            </ul>
            <div class="d-flex">
                <a href="stock_in.php" class="btn btn-success btn-sm me-2">
                    <i class="bi bi-box-arrow-in-right me-1"></i>Stock In
                </a>
                <a href="stock_out.php" class="btn btn-danger btn-sm">
                    <i class="bi bi-box-arrow-left me-1"></i>Stock Out
                </a>
            </div>
        </div>
    </div>
</nav>
