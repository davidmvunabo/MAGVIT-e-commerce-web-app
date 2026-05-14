<?php
require_once 'functions.php';
requireLogin();
requireAdmin();

$pdo = getDB();

// Gestion des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_paiement'])) {
        $type = $_POST['type'];
        $nom = trim($_POST['nom']);
        $numero = trim($_POST['numero']);
        $description = trim($_POST['description'] ?? '');

        $stmt = $pdo->prepare("INSERT INTO config_paiement (type, nom, numero, description) VALUES (?, ?, ?, ?)");
        $stmt->execute([$type, $nom, $numero, $description]);
        header('Location: admin_paiement.php?success=add');
        exit;
    }

    if (isset($_POST['update_paiement'])) {
        $id = (int)$_POST['id'];
        $type = $_POST['type'];
        $nom = trim($_POST['nom']);
        $numero = trim($_POST['numero']);
        $description = trim($_POST['description'] ?? '');
        $actif = isset($_POST['actif']) ? 1 : 0;

        $stmt = $pdo->prepare("UPDATE config_paiement SET type = ?, nom = ?, numero = ?, description = ?, actif = ? WHERE id = ?");
        $stmt->execute([$type, $nom, $numero, $description, $actif, $id]);
        header('Location: admin_paiement.php?success=update');
        exit;
    }

    if (isset($_POST['delete_paiement'])) {
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM config_paiement WHERE id = ?");
        $stmt->execute([$id]);
        header('Location: admin_paiement.php?success=delete');
        exit;
    }
}

// Récupérer toutes les configurations
$stmt = $pdo->query("SELECT * FROM config_paiement ORDER BY type, nom");
$paiements = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuration Paiements - MAGVIT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="home.php">
                <i class="fas fa-shopping-bag"></i> MAGVIT
            </a>
            <div class="navbar-nav ms-auto">
                <a href="admin.php" class="nav-link">
                    <i class="fas fa-chart-line"></i> Tableau de bord
                </a>
                <a href="admin_commandes.php" class="nav-link">
                    <i class="fas fa-shopping-bag"></i> Commandes Client
                </a>
                <a href="logout.php" class="nav-link">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a>
            </div>
        </div>
    </nav>

    <div class="container my-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1><i class="fas fa-credit-card"></i> Configuration des Paiements</h1>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                <i class="fas fa-plus"></i> Ajouter une méthode
            </button>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <?php
                if ($_GET['success'] === 'add') echo 'Méthode de paiement ajoutée avec succès.';
                if ($_GET['success'] === 'update') echo 'Méthode de paiement mise à jour avec succès.';
                if ($_GET['success'] === 'delete') echo 'Méthode de paiement supprimée avec succès.';
                ?>
            </div>
        <?php endif; ?>

        <div class="row">
            <?php foreach ($paiements as $paiement): ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card <?php echo $paiement['actif'] ? '' : 'border-warning'; ?>">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <i class="fas fa-<?php echo $paiement['type'] === 'mobile' ? 'mobile-alt' : ($paiement['type'] === 'bancaire' ? 'university' : 'money-bill-wave'); ?>"></i>
                                <?php echo htmlspecialchars($paiement['nom']); ?>
                            </h5>
                            <div class="form-check form-switch">
                                <input class="form-check-input status-toggle" type="checkbox"
                                       data-id="<?php echo $paiement['id']; ?>"
                                       <?php echo $paiement['actif'] ? 'checked' : ''; ?>>
                            </div>
                        </div>
                        <div class="card-body">
                            <p class="mb-2">
                                <strong>Type:</strong>
                                <span class="badge bg-<?php echo $paiement['type'] === 'mobile' ? 'success' : ($paiement['type'] === 'bancaire' ? 'primary' : 'info'); ?>">
                                    <?php echo ucfirst($paiement['type']); ?>
                                </span>
                            </p>
                            <p class="mb-2">
                                <strong>Numéro:</strong>
                                <code><?php echo htmlspecialchars($paiement['numero']); ?></code>
                            </p>
                            <?php if ($paiement['description']): ?>
                                <p class="mb-0 small text-muted"><?php echo htmlspecialchars($paiement['description']); ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="card-footer">
                            <button class="btn btn-sm btn-outline-primary edit-btn"
                                    data-id="<?php echo $paiement['id']; ?>"
                                    data-type="<?php echo $paiement['type']; ?>"
                                    data-nom="<?php echo htmlspecialchars($paiement['nom']); ?>"
                                    data-numero="<?php echo htmlspecialchars($paiement['numero']); ?>"
                                    data-description="<?php echo htmlspecialchars($paiement['description'] ?? ''); ?>"
                                    data-bs-toggle="modal" data-bs-target="#editModal">
                                <i class="fas fa-edit"></i> Modifier
                            </button>
                            <button class="btn btn-sm btn-outline-danger delete-btn ms-2"
                                    data-id="<?php echo $paiement['id']; ?>"
                                    data-nom="<?php echo htmlspecialchars($paiement['nom']); ?>">
                                <i class="fas fa-trash"></i> Supprimer
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (empty($paiements)): ?>
            <div class="text-center py-5">
                <i class="fas fa-credit-card fa-3x text-muted mb-3"></i>
                <h3>Aucune méthode de paiement configurée</h3>
                <p>Ajoutez des méthodes de paiement pour permettre aux clients de régler leurs achats.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Modal Ajouter -->
    <div class="modal fade" id="addModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Ajouter une méthode de paiement</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="add_type" class="form-label">Type</label>
                            <select class="form-select" id="add_type" name="type" required>
                                <option value="mobile">Mobile Money</option>
                                <option value="bancaire">Virement bancaire</option>
                                <option value="especes">Espèces</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="add_nom" class="form-label">Nom du service</label>
                            <input type="text" class="form-control" id="add_nom" name="nom" required>
                        </div>
                        <div class="mb-3">
                            <label for="add_numero" class="form-label">Numéro/Compte</label>
                            <input type="text" class="form-control" id="add_numero" name="numero" required>
                        </div>
                        <div class="mb-3">
                            <label for="add_description" class="form-label">Description</label>
                            <textarea class="form-control" id="add_description" name="description" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" name="add_paiement" class="btn btn-primary">Ajouter</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Modifier -->
    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Modifier la méthode de paiement</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="edit_type" class="form-label">Type</label>
                            <select class="form-select" id="edit_type" name="type" required>
                                <option value="mobile">Mobile Money</option>
                                <option value="bancaire">Virement bancaire</option>
                                <option value="especes">Espèces</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="edit_nom" class="form-label">Nom du service</label>
                            <input type="text" class="form-control" id="edit_nom" name="nom" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_numero" class="form-label">Numéro/Compte</label>
                            <input type="text" class="form-control" id="edit_numero" name="numero" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_description" class="form-label">Description</label>
                            <textarea class="form-control" id="edit_description" name="description" rows="2"></textarea>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="edit_actif" name="actif" checked>
                            <label class="form-check-label" for="edit_actif">Actif</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" name="update_paiement" class="btn btn-primary">Modifier</button>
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
                    <h5 class="modal-title">Confirmer la suppression</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    Êtes-vous sûr de vouloir supprimer la méthode "<span id="delete_nom"></span>" ?
                    Cette action est irréversible.
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="id" id="delete_id">
                        <button type="submit" name="delete_paiement" class="btn btn-danger">Supprimer</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Gestion des boutons modifier
        document.querySelectorAll('.edit-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.getElementById('edit_id').value = this.dataset.id;
                document.getElementById('edit_type').value = this.dataset.type;
                document.getElementById('edit_nom').value = this.dataset.nom;
                document.getElementById('edit_numero').value = this.dataset.numero;
                document.getElementById('edit_description').value = this.dataset.description;
            });
        });

        // Gestion des boutons supprimer
        document.querySelectorAll('.delete-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.getElementById('delete_id').value = this.dataset.id;
                document.getElementById('delete_nom').textContent = this.dataset.nom;
                new bootstrap.Modal(document.getElementById('deleteModal')).show();
            });
        });

        // Gestion des toggles actif/inactif
        document.querySelectorAll('.status-toggle').forEach(toggle => {
            toggle.addEventListener('change', function() {
                const id = this.dataset.id;
                const actif = this.checked ? 1 : 0;

                fetch('ajax_toggle_paiement.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'id=' + id + '&actif=' + actif
                })
                .then(response => response.json())
                .then(data => {
                    if (!data.success) {
                        // Revert toggle si erreur
                        this.checked = !this.checked;
                        alert('Erreur lors de la mise à jour');
                    }
                })
                .catch(error => {
                    this.checked = !this.checked;
                    alert('Erreur de connexion');
                });
            });
        });
    </script>
</body>
</html>