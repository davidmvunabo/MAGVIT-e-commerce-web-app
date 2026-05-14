<?php
require_once 'functions.php';
requireLogin();
requireAdmin();

$pdo = getDB();
$message = '';
$id_medicament = isset($_GET['id_medicament']) ? intval($_GET['id_medicament']) : null;

// Gérer les actions CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add'])) {
        $id_medicament_add = $id_medicament ?: intval($_POST['id_medicament']);
        $prix_achat = floatval($_POST['prix_achat']);
        
        $stmt = $pdo->prepare("INSERT INTO prix_achat (id_medicament, prix_achat) VALUES (?, ?)");
        $stmt->execute([$id_medicament_add, $prix_achat]);
        $message = 'Prix d\'achat ajouté avec succès.';
    } elseif (isset($_POST['update'])) {
        $id = intval($_POST['id']);
        $prix_achat = floatval($_POST['prix_achat']);
        
        $stmt = $pdo->prepare("UPDATE prix_achat SET prix_achat = ? WHERE id = ?");
        $stmt->execute([$prix_achat, $id]);
        $message = 'Prix d\'achat mis à jour avec succès.';
    } elseif (isset($_POST['delete'])) {
        $id = intval($_POST['id']);
        
        $stmt = $pdo->prepare("DELETE FROM prix_achat WHERE id = ?");
        $stmt->execute([$id]);
        $message = 'Prix d\'achat supprimé avec succès.';
    }
}

// Récupérer tous les médicaments
$stmt = $pdo->query("SELECT * FROM medicaments ORDER BY nom");
$medicaments = $stmt->fetchAll();

// Récupérer les prix d'achat
if ($id_medicament) {
    $stmt = $pdo->prepare("SELECT pa.*, m.nom, m.dosage FROM prix_achat pa LEFT JOIN medicaments m ON pa.id_medicament = m.id WHERE pa.id_medicament = ? ORDER BY pa.date_ajout DESC");
    $stmt->execute([$id_medicament]);
    $prix_achats = $stmt->fetchAll();
    
    // Récupérer le nom du médicament pour le titre
    $stmt = $pdo->prepare("SELECT nom, dosage FROM medicaments WHERE id = ?");
    $stmt->execute([$id_medicament]);
    $medicament = $stmt->fetch();
} else {
    $stmt = $pdo->prepare("SELECT pa.*, m.nom, m.dosage FROM prix_achat pa LEFT JOIN medicaments m ON pa.id_medicament = m.id ORDER BY m.nom, pa.date_ajout DESC");
    $stmt->execute();
    $prix_achats = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Prix d'Achat - MAGVIT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" rel="stylesheet">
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
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-bg);
        }
        .navbar-custom {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-blue) 100%) !important;
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .navbar-brand {
            font-weight: 700;
            font-size: 1.4rem;
            letter-spacing: 0.5px;
        }
        .nav-link {
            font-weight: 500;
            padding: 0.5rem 1rem !important;
            border-radius: 6px;
            transition: all 0.3s ease;
        }
        .nav-link:hover {
            background-color: rgba(255,255,255,0.15);
        }
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-blue) 100%);
            border: none;
            padding: 10px 20px;
            font-weight: 600;
            border-radius: 8px;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-green) 100%);
        }
        .table {
            background: var(--white);
            border-radius: 8px;
            overflow: hidden;
        }
        .table thead {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-blue) 100%);
            color: var(--white);
        }
        .modal-header {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-blue) 100%);
            color: var(--white);
            border-radius: 8px 8px 0 0;
        }
        .modal-header .btn-close {
            filter: invert(1);
        }
        .page-title {
            color: var(--dark-color);
            font-weight: 700;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 3px solid var(--primary-green);
            display: inline-block;
        }
        .alert-success {
            background-color: #d4edda;
            border-color: #c3e6cb;
            border-radius: 8px;
        }
    </style>
</head>
<body>
     <nav class="navbar navbar-expand-lg navbar-dark navbar-custom">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-shopping-bag me-2"></i>MAGVIT
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <div class="navbar-nav ms-auto">
                    <a class="nav-link" href="stock.php"><i class="fas fa-box me-1"></i> Stock</a>
                    <a class="nav-link" href="pos.php"><i class="fas fa-cash-register me-1"></i> Caisse</a>
                    <a class="nav-link" href="ventes.php"><i class="fas fa-shopping-cart me-1"></i> Ventes</a>
                    <a class="nav-link" href="reports.php"><i class="fas fa-chart-bar me-1"></i> Rapports</a>
                    <a class="nav-link" href="credits.php"><i class="fas fa-credit-card me-1"></i> Crédits</a>
                    <a class="nav-link" href="mouvements_stock.php"><i class="fas fa-exchange-alt me-1"></i> Mouvements</a>
                    <?php if (hasRole('admin')): ?>
                        <a class="nav-link" href="admin.php"><i class="fas fa-user-shield me-1"></i> Admin</a>
                        <a class="nav-link active" href="prix_achat.php"><i class="fas fa-dollar-sign me-1"></i> Prix d'Achat</a>
                    <?php endif; ?>
                    <a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt me-1"></i> Déconnexion</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h2 class="page-title">
            <i class="fas fa-dollar-sign me-2"></i>
            <?php if ($id_medicament && $medicament): ?>
                Prix d'Achat - <?php echo htmlspecialchars($medicament['nom'] . ' - ' . $medicament['dosage']); ?>
                <a href="prix_achat.php" class="btn btn-sm btn-secondary ms-3">
                    <i class="fas fa-arrow-left"></i> Retour à la liste
                </a>
            <?php else: ?>
                Gestion des Prix d'Achat
            <?php endif; ?>
        </h2>

        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>

        <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#addModal">
            <i class="fas fa-plus-circle me-2"></i>Ajouter un Prix d'Achat
        </button>

        <table id="prixAchatTable" class="table table-striped">
            <thead>
                <tr>
                    <th>Médicament</th>
                    <th>Dosage</th>
                    <th>Prix d'Achat ($)</th>
                    <th>Date d'Ajout</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($prix_achats as $pa): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($pa['nom']); ?></td>
                        <td><?php echo htmlspecialchars($pa['dosage']); ?></td>
                        <td><?php echo number_format($pa['prix_achat'], 2); ?></td>
                        <td><?php echo $pa['date_ajout']; ?></td>
                        <td>
                            <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#updateModal" 
                                data-id="<?php echo $pa['id']; ?>"
                                data-id-medicament="<?php echo $pa['id_medicament']; ?>"
                                data-prix-achat="<?php echo $pa['prix_achat']; ?>">
                                <i class="fas fa-edit"></i> Modifier
                            </button>
                            <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal" 
                                data-id="<?php echo $pa['id']; ?>">
                                <i class="fas fa-trash"></i> Supprimer
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Modal Ajouter -->
    <div class="modal fade" id="addModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Ajouter un Prix d'Achat</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="post">
                    <div class="modal-body">
                        <?php if ($id_medicament): ?>
                            <input type="hidden" name="id_medicament" value="<?php echo $id_medicament; ?>">
                            <div class="mb-3">
                                <label class="form-label">Médicament</label>
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($medicament['nom'] . ' - ' . $medicament['dosage']); ?>" readonly>
                            </div>
                        <?php else: ?>
                            <div class="mb-3">
                                <label class="form-label">Médicament</label>
                                <select class="form-select" name="id_medicament" required>
                                    <option value="">Sélectionner un médicament</option>
                                    <?php foreach ($medicaments as $med): ?>
                                        <option value="<?php echo $med['id']; ?>">
                                            <?php echo htmlspecialchars($med['nom'] . ' - ' . $med['dosage']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>
                        <div class="mb-3">
                            <label class="form-label">Prix d'Achat ($)</label>
                            <input type="number" step="0.01" class="form-control" name="prix_achat" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" name="add" class="btn btn-primary">Ajouter</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Modifier -->
    <div class="modal fade" id="updateModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Modifier le Prix d'Achat</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="post">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="updateId">
                        <div class="mb-3">
                            <label class="form-label">Médicament</label>
                            <select class="form-select" name="id_medicament" id="updateIdMedicament" required>
                                <option value="">Sélectionner un médicament</option>
                                <?php foreach ($medicaments as $med): ?>
                                    <option value="<?php echo $med['id']; ?>">
                                        <?php echo htmlspecialchars($med['nom'] . ' - ' . $med['dosage']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Prix d'Achat ($)</label>
                            <input type="number" step="0.01" class="form-control" name="prix_achat" id="updatePrixAchat" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" name="update" class="btn btn-primary">Modifier</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Supprimer -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-trash me-2"></i>Supprimer le Prix d'Achat</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="post">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="deleteId">
                        <p>Êtes-vous sûr de vouloir supprimer ce prix d'achat ?</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" name="delete" class="btn btn-danger">Supprimer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#prixAchatTable').DataTable({
                "language": {
                    "url": "//cdn.datatables.net/plug-ins/1.13.4/i18n/fr-FR.json"
                }
            });

            // Modal Modifier
            $('#updateModal').on('show.bs.modal', function (event) {
                var button = $(event.relatedTarget);
                var id = button.data('id');
                var idMedicament = button.data('id-medicament');
                var prixAchat = button.data('prix-achat');
                
                var modal = $(this);
                modal.find('#updateId').val(id);
                modal.find('#updateIdMedicament').val(idMedicament);
                modal.find('#updatePrixAchat').val(prixAchat);
            });

            // Modal Supprimer
            $('#deleteModal').on('show.bs.modal', function (event) {
                var button = $(event.relatedTarget);
                var id = button.data('id');
                
                var modal = $(this);
                modal.find('#deleteId').val(id);
            });
        });
    </script>
</body>
</html>
