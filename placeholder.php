<?php
// Image placeholder moderne pour les produits
header('Content-Type: image/png');

// Créer une image 400x300 avec un design moderne
$width = 400;
$height = 300;
$image = imagecreatetruecolor($width, $height);

// Couleurs modernes
$bg_gradient_start = imagecolorallocate($image, 27, 127, 55); // Vert primaire
$bg_gradient_end = imagecolorallocate($image, 0, 86, 179);    // Bleu primaire
$text_color = imagecolorallocate($image, 255, 255, 255);
$icon_color = imagecolorallocate($image, 255, 255, 255);

// Créer un dégradé
for ($y = 0; $y < $height; $y++) {
    $ratio = $y / $height;
    $r = (int)($bg_gradient_start >> 16 & 0xFF) * (1 - $ratio) + ($bg_gradient_end >> 16 & 0xFF) * $ratio;
    $g = (int)($bg_gradient_start >> 8 & 0xFF) * (1 - $ratio) + ($bg_gradient_end >> 8 & 0xFF) * $ratio;
    $b = (int)($bg_gradient_start & 0xFF) * (1 - $ratio) + ($bg_gradient_end & 0xFF) * $ratio;
    $color = imagecolorallocate($image, $r, $g, $b);
    imageline($image, 0, $y, $width, $y, $color);
}

// Ajouter l'icône de pilule (simplifié)
$pill_center_x = $width / 2;
$pill_center_y = $height / 2 - 20;

// Corps de la pilule
imagefilledellipse($image, $pill_center_x, $pill_center_y, 80, 40, $icon_color);

// Ligne du milieu
imageline($image, $pill_center_x - 25, $pill_center_y, $pill_center_x + 25, $pill_center_y, $bg_gradient_start);

// Ajouter le texte
$text = "Produit";
$font_size = 5; // Police GD built-in
$text_width = imagefontwidth($font_size) * strlen($text);
$text_x = ($width - $text_width) / 2;
$text_y = $pill_center_y + 50;

imagestring($image, $font_size, $text_x, $text_y, $text, $text_color);

// Sous-titre
$subtext = "Image non disponible";
$subtext_width = imagefontwidth(3) * strlen($subtext);
$subtext_x = ($width - $subtext_width) / 2;
$subtext_y = $text_y + 20;

imagestring($image, 3, $subtext_x, $subtext_y, $subtext, $text_color);

// Bordure arrondie (simulée)
imagesetthickness($image, 3);
imagerectangle($image, 2, 2, $width-3, $height-3, $text_color);

imagepng($image);
imagedestroy($image);
?>