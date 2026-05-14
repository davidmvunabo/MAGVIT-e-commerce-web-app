<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Images des Produits - PharmaGO</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background-color: #f5f5f5;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            text-align: center;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #555;
        }
        select, input[type="text"], input[type="file"] {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        button {
            background-color: #007bff;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin-right: 10px;
        }
        button:hover {
            background-color: #0056b3;
        }
        .btn-danger {
            background-color: #dc3545;
        }
        .btn-danger:hover {
            background-color: #c82333;
        }
        .btn-secondary {
            background-color: #6c757d;
        }
        .btn-secondary:hover {
            background-color: #545b62;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        table, th, td {
            border: 1px solid #ddd;
        }
        th, td {
            padding: 12px;
            text-align: left;
        }
        th {
            background-color: #007bff;
            color: white;
        }
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        .success-message {
            background-color: #d4edda;
            color: #155724;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
        }
        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📸 Gestion des Images des Produits</h1>
        
        <?php if (isset($_GET['success'])): ?>
            <div class="success-message">
                <?php echo htmlspecialchars($_GET['success']); ?>
            </div>
        <?php elseif (isset($_GET['error'])): ?>
            <div class="error-message">
                <?php echo htmlspecialchars($_GET['error']); ?>
            </div>
        <?php endif; ?>

        <h2>Ajouter/Mettre à jour une Image de Produit</h2>
        <form action="save_product_image.php" method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label for="product_id">Produit :</label>
                <select name="product_id" id="product_id" required>
                    <option value="">Sélectionner un produit</option>
                    <!-- Options dynamiques chargées via PHP -->
                    <?php
                    // Connexion à la base de données
                    require_once 'config.php';
                    $pdo = getDB();
                    $stmt = $pdo->query("SELECT id, nom FROM medicaments ORDER BY nom ASC");
                    while ($row = $stmt->fetch()):
                    ?>
                        <option value="<?php echo $row['id']; ?>">
                            <?php echo htmlspecialchars($row['nom']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="image_file">Image :</label>
                <input type="file" name="image_file" id="image_file" accept="image/*" required>
            </div>
            
            <button type="submit">Enregistrer l'image</button>
        </form>

        <h2>📋 Liste des Images de Produits</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Produit</th>
                    <th>Image</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                require_once 'config.php';
                $pdo = getDB();
                $stmt = $pdo->query("SELECT m.id, m.nom, mi.image_path 
                                     FROM medicaments m 
                                     LEFT JOIN medicaments_images mi ON m.id = mi.medicament_id 
                                     WHERE mi.image_path IS NOT NULL 
                                     ORDER BY m.nom ASC");
                while ($row = $stmt->fetch()):
                ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td><?php echo htmlspecialchars($row['nom']); ?></td>
                    <td>
                        <img src="<?php echo htmlspecialchars($row['image_path']); ?>" 
                             alt="Image du produit" 
                             style="max-width: 100px; max-height: 100px;">
                    </td>
                    <td class="action-buttons">
                        <a href="delete_product_image.php?id=<?php echo $row['id']; ?>" 
                           class="btn-danger" 
                           onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette image ?')"><span class="action-buttons">Supprimer</span></a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</body>
</html>