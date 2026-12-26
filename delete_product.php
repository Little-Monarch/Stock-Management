<?php
require 'config.php';

$id = (int) ($_GET['id'] ?? 0);

if ($id > 0) {
    $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$id]);
    set_flash('success', 'Product deleted successfully.');
}

header('Location: products.php');
exit;
