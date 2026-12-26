<?php
require 'config.php';

$id = (int) ($_GET['id'] ?? 0);

if ($id > 0) {
    $pdo->prepare("DELETE FROM produits WHERE id = ?")->execute([$id]);
    set_flash('success', 'Produit supprimé avec succès.');
}

header('Location: produits.php');
exit;
