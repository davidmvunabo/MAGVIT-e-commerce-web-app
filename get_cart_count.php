<?php
session_start();

$cartCount = isset($_SESSION['panier']) ? count($_SESSION['panier']) : 0;

header('Content-Type: application/json');
echo json_encode(['count' => $cartCount]);
?>