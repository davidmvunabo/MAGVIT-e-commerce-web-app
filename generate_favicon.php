<?php
// Chemin vers l'image source
$source_image = 'logo.jpeg';
$favicon_file = 'favicon.ico';

// Vérifier si l'image source existe
if (!file_exists($source_image)) {
    die("Erreur: Fichier source $source_image introuvable.");
}

// Créer un script Python pour générer le favicon (utilisant PIL/Pillow)
$python_script = <<<'PYTHON'
from PIL import Image
import sys

def generate_favicon(input_path, output_path):
    try:
        img = Image.open(input_path)
        
        # Convertir en mode RGBA pour la transparence
        img = img.convert("RGBA")
        
        # Redimensionner à 32x32 pixels (taille standard pour favicon)
        img = img.resize((32, 32), Image.Resampling.LANCZOS)
        
        # Enregistrer en favicon.ico
        img.save(output_path, format='ICO', sizes=[(32, 32)])
        
        print("Favicon généré avec succès")
        return True
    except Exception as e:
        print(f"Erreur: {e}")
        return False

if __name__ == "__main__":
    if len(sys.argv) < 3:
        print("Usage: python generate_favicon.py <input_image> <output_favicon>")
        sys.exit(1)
    
    input_path = sys.argv[1]
    output_path = sys.argv[2]
    
    success = generate_favicon(input_path, output_path)
    sys.exit(0 if success else 1)
PYTHON;

// Écrire le script Python dans un fichier temporaire
$python_file = 'generate_favicon.py';
file_put_contents($python_file, $python_script);

// Exécuter le script Python
$command = "python $python_file $source_image $favicon_file 2>&1";
$output = [];
$return_var = 0;
exec($command, $output, $return_var);

// Vérifier le résultat
if ($return_var === 0 && file_exists($favicon_file)) {
    echo "✅ Favicon généré avec succès! Fichier créé: $favicon_file<br>";
    
    // Afficher les informations sur le fichier généré
    echo "📦 Taille du fichier: " . round(filesize($favicon_file) / 1024, 2) . " KB<br>";
    
    // Afficher un aperçu
    echo "<h3>Aperçu du favicon:</h3>";
    echo "<img src='$favicon_file' alt='Favicon' style='border: 1px solid #ccc; padding: 5px;'>";
} else {
    echo "❌ Erreur lors de la génération du favicon.<br>";
    echo "<pre>" . implode("\n", $output) . "</pre><br>";
    
    // Créer un favicon simple avec PHP GD si Pillow n'est pas disponible
    echo "📌 Tentative de création avec PHP GD...<br>";
    
    if (extension_loaded('gd') && function_exists('imagecreatetruecolor')) {
        $src = imagecreatefromjpeg($source_image);
        $dest = imagecreatetruecolor(32, 32);
        
        // Conserver la transparence
        imagesavealpha($dest, true);
        $transparent = imagecolorallocatealpha($dest, 0, 0, 0, 127);
        imagefill($dest, 0, 0, $transparent);
        
        // Redimensionner
        imagecopyresampled($dest, $src, 0, 0, 0, 0, 32, 32, imagesx($src), imagesy($src));
        
        // Enregistrer en PNG d'abord
        imagepng($dest, 'favicon.png');
        
        echo "✅ Favicon PNG généré avec succès! Fichier créé: favicon.png<br>";
        echo "<img src='favicon.png' alt='Favicon PNG' style='border: 1px solid #ccc; padding: 5px;'>";
        
        // Nettoyer
        imagedestroy($src);
        imagedestroy($dest);
    } else {
        echo "❌ GD extension n'est pas disponible.";
    }
}

// Nettoyer le script Python
unlink($python_file);

// Si on a créé un PNG, on peut aussi créer un favicon.ico basique
if (!file_exists($favicon_file) && file_exists('favicon.png')) {
    echo "<br>📌 Création d'un favicon.ico basique depuis le PNG...<br>";
    
    // On peut utiliser la commande convert si disponible
    $convert_command = "convert favicon.png favicon.ico";
    $convert_output = [];
    $convert_return = 0;
    exec($convert_command, $convert_output, $convert_return);
    
    if ($convert_return === 0 && file_exists($favicon_file)) {
        echo "✅ Favicon.ico généré avec succès!<br>";
        echo "<img src='favicon.ico' alt='Favicon ICO' style='border: 1px solid #ccc; padding: 5px;'>";
    } else {
        echo "⚠️ Impossible de créer le favicon.ico. Utilisez favicon.png à la place.";
    }
}

// Afficher des instructions pour utiliser le favicon
echo "<h3>Instructions d'utilisation:</h3>";
echo "<p>Pour ajouter le favicon à votre site, ajoutez ces lignes dans la section <head> de chaque page:</p>";
echo "<pre>";
echo '<link rel="icon" type="image/x-icon" href="favicon.ico">' . "\n";
echo '<link rel="icon" type="image/png" href="favicon.png"> <!-- Fallback pour les navigateurs modernes -->' . "\n";
echo "<link rel=\"apple-touch-icon\" sizes=\"180x180\" href=\"apple-touch-icon.png\">\n";
echo "<link rel=\"manifest\" href=\"site.webmanifest\">\n";
echo "</pre>";

// Créer un fichier site.webmanifest pour les navigateurs modernes
$webmanifest = <<<'JSON'
{
  "name": "Ets. la grace | AGROVET",
  "short_name": "AGROVET",
  "description": "Pharmacie Vétérinaire - Gestion professionnelle de votre pharmacie vétérinaire",
  "start_url": "/",
  "display": "standalone",
  "background_color": "#1B7F37",
  "theme_color": "#1B7F37",
  "icons": [
    {
      "src": "favicon.ico",
      "sizes": "32x32",
      "type": "image/x-icon"
    },
    {
      "src": "favicon.png",
      "sizes": "32x32",
      "type": "image/png"
    }
  ]
}
JSON;

file_put_contents('site.webmanifest', $webmanifest);
echo "✅ Fichier site.webmanifest créé.<br>";

echo "<h3>Favicon créé:</h3>";
if (file_exists($favicon_file)) {
    echo "🖼️  favicon.ico (32x32)<br>";
}
if (file_exists('favicon.png')) {
    echo "🖼️  favicon.png (32x32)<br>";
}
?>