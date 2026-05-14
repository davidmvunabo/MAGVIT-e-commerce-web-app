<?php
require_once 'fpdf/fpdf.php';
require_once 'functions.php';
requireLogin();

$date = $_GET['date'] ?? date('Y-m-d');

$pdo = getDB();

// Récupérer tous les médicaments
$stmt = $pdo->query("SELECT * FROM medicaments ORDER BY nom");
$medicaments = $stmt->fetchAll();

class PDF extends FPDF {
    function Header() {
        $this->SetFont('Arial','B',15);
        $this->Cell(0,10,'Rapport Journalier du Stock - PharmaGO',0,1,'C');
        $this->SetFont('Arial','',12);
        $this->Cell(0,10,'Date: ' . date('d/m/Y', strtotime($_GET['date'] ?? date('Y-m-d'))),0,1,'C');
        $this->Ln(10);
    }

    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial','I',8);
        $this->Cell(0,10,'Page '.$this->PageNo().'/{nb}',0,0,'C');
    }
}

$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetFont('Arial','B',12);

$pdf->Cell(50,10,'Nom du Medicament',1);
$pdf->Cell(25,10,'Dosage',1);
$pdf->Cell(25,10,'Prix Détail',1);
$pdf->Cell(25,10,'Prix Gros',1);
$pdf->Cell(15,10,'Stock',1);
$pdf->Cell(20,10,'Seuil',1);
$pdf->Cell(25,10,'Statut',1);
$pdf->Ln();

$pdf->SetFont('Arial','',10);

$total_medicaments = 0;
$stock_faible = 0;
$stock_epuise = 0;
$stock_normal = 0;

foreach ($medicaments as $med) {
    $statut = 'Normal';
    $statut_color = 'Normal';

    if ($med['qte_stock'] <= $med['seuil_alerte'] && $med['qte_stock'] > 0) {
        $statut = 'Stock Faible';
        $statut_color = 'Faible';
        $stock_faible++;
    } elseif ($med['qte_stock'] == 0) {
        $statut = 'Epuisé';
        $statut_color = 'Epuisé';
        $stock_epuise++;
    } else {
        $stock_normal++;
    }

    $total_medicaments++;

    $pdf->Cell(50,8,utf8_decode($med['nom']),1);
    $pdf->Cell(25,8,utf8_decode($med['dosage'] ?: '-'),1);
    $pdf->Cell(25,8,number_format($med['prix_detail'], 2),1);
    $pdf->Cell(25,8,number_format($med['prix_gros'], 2),1);
    $pdf->Cell(15,8,$med['qte_stock'],1);
    $pdf->Cell(20,8,$med['seuil_alerte'],1);
    $pdf->Cell(25,8,utf8_decode($statut),1);
    $pdf->Ln();
}

$pdf->Ln(10);
$pdf->SetFont('Arial','B',12);
$pdf->Cell(0,10,'Résumé du Stock',0,1);
$pdf->SetFont('Arial','',12);
$pdf->Cell(0,8,'Total médicaments: ' . $total_medicaments,0,1);
$pdf->Cell(0,8,'Stock normal: ' . $stock_normal,0,1);
$pdf->Cell(0,8,'Stock faible: ' . $stock_faible,0,1);
$pdf->Cell(0,8,'Stock épuisé: ' . $stock_epuise,0,1);
$pdf->Cell(0,8,'Généré par: ' . htmlspecialchars($_SESSION['username']) . ' le ' . date('d/m/Y H:i'),0,1);

$pdf->Output('rapport_stock_' . $date . '.pdf', 'I');
?>