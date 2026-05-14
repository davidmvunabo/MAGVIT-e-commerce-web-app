<?php
session_start();
require_once 'functions.php';

if (isset($_SESSION['livreur_id'])) {
    header('Location: livreur_dashboard.php');
    exit;
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $telephone = sanitize($_POST['telephone']);
    $password = $_POST['password'];

    if (!empty($telephone) && !empty($password)) {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT * FROM livreurs WHERE telephone = ? AND password IS NOT NULL");
        $stmt->execute([$telephone]);
        $livreur = $stmt->fetch();

        if ($livreur && password_verify($password, $livreur['password'])) {
            if ($livreur['statut'] !== 'indisponible') {
                $_SESSION['livreur_id'] = $livreur['id'];
                $_SESSION['livreur_nom'] = $livreur['prenom'] . ' ' . $livreur['nom'];
                $_SESSION['livreur_telephone'] = $livreur['telephone'];

                header('Location: livreur_dashboard.php');
                exit;
            } else {
                $message = 'Votre compte est actuellement indisponible.';
            }
        } else {
            $message = 'Téléphone ou mot de passe incorrect.';
        }
    } else {
        $message = 'Veuillez remplir tous les champs.';
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion Livreur - MAGVIT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-orange: #FF8C00;
            --secondary-black: #000000;
            --accent-orange: #FFA500;
            --light-bg: #f8fafc;
            --white: #ffffff;
            --border-color: #e2e8f0;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, var(--primary-orange) 0%, var(--accent-orange) 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }

        .login-card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }

        .card-header-custom {
            background: linear-gradient(135deg, var(--primary-orange) 0%, var(--accent-orange) 100%);
            color: var(--white);
            padding: 30px 20px;
            text-align: center;
            border-radius: 16px 16px 0 0;
        }

        .card-header-custom h3 {
            font-weight: 700;
            margin: 0;
            font-size: 1.5rem;
        }

        .card-header-custom i {
            font-size: 3rem;
            margin-bottom: 15px;
        }

        .card-body {
            padding: 40px;
            background: var(--white);
        }

        .form-label {
            font-weight: 600;
            color: var(--secondary-black);
            margin-bottom: 8px;
        }

        .form-control {
            border-radius: 10px;
            border: 2px solid var(--border-color);
            padding: 12px 15px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: var(--primary-orange);
            box-shadow: 0 0 0 3px rgba(255, 140, 0, 0.15);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-orange) 0%, var(--accent-orange) 100%);
            border: none;
            padding: 14px 24px;
            font-weight: 700;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, var(--accent-orange) 0%, var(--primary-orange) 100%);
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(255, 140, 0, 0.3);
        }

        .text-center a {
            color: var(--primary-orange);
            font-weight: 600;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .text-center a:hover {
            color: var(--accent-orange);
        }

        .back-link {
            position: absolute;
            top: 20px;
            left: 20px;
            color: var(--white);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .back-link:hover {
            color: var(--accent-orange);
            text-decoration: none;
        }
    </style>
</head>
<body>
    <a href="index.php" class="back-link">
        <i class="fas fa-arrow-left me-2"></i>Retour à l'accueil
    </a>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card login-card">
                    <div class="card-header-custom">
                        <i class="fas fa-truck d-block"></i>
                        <h3>Connexion Livreur</h3>
                        <p class="mb-0 mt-2 opacity-75">MAGVIT - Service de livraison</p>
                    </div>
                    <div class="card-body">
                        <?php if ($message): ?>
                            <div class="alert alert-danger"><?php echo $message; ?></div>
                        <?php endif; ?>

                        <form method="post">
                            <div class="mb-3">
                                <label for="telephone" class="form-label">
                                    <i class="fas fa-phone me-1"></i>Numéro de téléphone
                                </label>
                                <input type="tel" class="form-control" id="telephone" name="telephone"
                                       placeholder="01 02 03 04 05" required>
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label">
                                    <i class="fas fa-lock me-1"></i>Mot de passe
                                </label>
                                <input type="password" class="form-control" id="password" name="password"
                                       placeholder="Votre mot de passe" required>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-sign-in-alt me-2"></i>Se connecter
                            </button>
                        </form>

                        <div class="text-center mt-3">
                            <small class="text-muted">
                                <i class="fas fa-info-circle me-1"></i>
                                Contactez votre administrateur pour obtenir vos identifiants
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>