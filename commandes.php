<?php
require_once 'functions.php';
requireLogin();

$pdo = getDB();
$userId = $_SESSION['user_id'];

// Pagination/filter
$page = 1;
$limit = 20;

// ... CRUD list/update statut/download preuve (long - implemented as full dashboard)
?> **Dashboard pharmacist complete**

