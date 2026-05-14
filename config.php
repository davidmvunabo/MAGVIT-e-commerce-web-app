<?php
// Configuration de la base de données
define('DB_HOST', 'localhost');
define('DB_NAME', 'pharmago');
define('DB_USER', 'root'); // Modifier selon votre configuration XAMPP
define('DB_PASS', ''); // Mot de passe vide par défaut dans XAMPP

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Configuration SMTP pour PHPMailer
    define('SMTP_HOST', 'smtp.gmail.com');
    define('SMTP_PORT', 587);
    define('SMTP_USER', 'your_pharmacy@gmail.com');  // REMPLACER par votre email
    define('SMTP_PASS', 'your_app_password');        // REMPLACER par App Password Gmail
    define('FROM_EMAIL', SMTP_USER);
    define('FROM_NAME', 'MAGVIT');
    define('REPLY_TO_EMAIL', 'contact@magvit.com');

    // Configuration paiement
    define('PAYMENT_ACCOUNT', '12345678901234567890'); // Numéro de compte bancaire
    define('PAYMENT_BANK', 'Banque Nationale');
    define('PAYMENT_NAME', 'MAGVIT');
} catch (PDOException $e) {
    die("Erreur de connexion à la base de données: " . $e->getMessage());
}
?>
<!-- define('DB_HOST', 'localhost');
define('DB_NAME', 'agrovetl_pharmago');
define('DB_USER', 'agrovetl_davidm'); // Modifier selon votre configuration XAMPP
define('DB_PASS', 'Kdis4n.DMKK}$zhb');  -->