<?php
session_start();

// Supprimer les variables de session du livreur
unset($_SESSION['livreur_id']);
unset($_SESSION['livreur_nom']);
unset($_SESSION['livreur_telephone']);

// Rediriger vers la page de connexion des livreurs
header('Location: livreur_login.php');
exit;
?>