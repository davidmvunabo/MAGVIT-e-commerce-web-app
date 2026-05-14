<?php
require_once 'fpdf/fpdf.php';
require_once 'functions.php';
requireLogin();

$type = $_GET['type'] ?? 'daily';
$date = $_GET['date'] ?? date('Y-m-d');
$month = $_GET['month'] ?? date('Y-m');

// Paramètres de recherche depuis ventes.php
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$date_filter = isset($_GET['date']) ? $_GET['date'] : '';

$pdo = getDB();

// Construire la clause WHERE pour les filtres
$where = "1=1";
$params = [];

if ($search) {
    $where .= " AND (v.nom_acheteur LIKE ? OR v.id LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($date_filter) {
    $where .= " AND DATE(v.date_vente) = ?";
    $params[] = $date_filter;
}

if ($type === 'daily') {
    // Rapport journalier
    $filter_date = $date_filter ?: $date;
    
    $stmt = $pdo->prepare("
        SELECT v.*, u.username as operateur,
               COUNT(d.id) as nb_produits
        FROM ventes v
        LEFT JOIN users u ON v.user_id = u.id
        LEFT JOIN details_vente d ON v.id = d.id_vente
        WHERE DATE(v.date_vente) = ?
        GROUP BY v.id
        ORDER BY v.date_vente DESC
    ");
    $stmt->execute([$filter_date]);
    $ventes = $stmt->fetchAll();

    $total_ventes = count($ventes);
    $total_revenus = array_sum(array_column($ventes, 'total_usd'));

    // Calculer le bénéfice total
    $stmt_benefice = $pdo->prepare("
        SELECT SUM((d.prix_au_moment - COALESCE(d.prix_achat, 0)) * d.qte_vendue) as total_benefice
        FROM details_vente d
        JOIN ventes v ON d.id_vente = v.id
        WHERE DATE(v.date_vente) = ?
    ");
    $stmt_benefice->execute([$filter_date]);
    $total_benefice = $stmt_benefice->fetchColumn();

    $title = 'Rapport Journalier des Ventes';
    $subtitle = 'Date: ' . date('d/m/Y', strtotime($filter_date));
    
    // Ajouter info sur les filtres
    if ($search) {
        $subtitle .= ' | Recherche: ' . htmlspecialchars($search);
    }
} else {
    // Rapport mensuel
    $filter_month = $month;
    
    $stmt = $pdo->prepare("
        SELECT v.*, u.username as operateur,
               COUNT(d.id) as nb_produits
        FROM ventes v
        LEFT JOIN users u ON v.user_id = u.id
        LEFT JOIN details_vente d ON v.id = d.id_vente
        WHERE DATE_FORMAT(v.date_vente, '%Y-%m') = ?
        GROUP BY v.id
        ORDER BY v.date_vente DESC
    ");
    $stmt->execute([$filter_month]);
    $ventes = $stmt->fetchAll();

    $total_ventes = count($ventes);
    $total_revenus = array_sum(array_column($ventes, 'total_usd'));

    // Calculer le bénéfice total
    $stmt_benefice = $pdo->prepare("
        SELECT SUM((d.prix_au_moment - COALESCE(d.prix_achat, 0)) * d.qte_vendue) as total_benefice
        FROM details_vente d
        JOIN ventes v ON d.id_vente = v.id
        WHERE DATE_FORMAT(v.date_vente, '%Y-%m') = ?
    ");
    $stmt_benefice->execute([$filter_month]);
    $total_benefice = $stmt_benefice->fetchColumn();

    $title = 'Rapport Mensuel des Ventes';
    $subtitle = 'Mois: ' . date('m/Y', strtotime($filter_month . '-01'));
}

class PDF extends FPDF {
    function Header() {
        // Logo et titre
        $this->SetFont('Arial','B',15);
        $this->Cell(0,10,utf8_decode('Ets. la grace | AGROVET'),0,1,'C');
        $this->SetFont('Arial','',12);
        $this->Cell(0,8,utf8_decode($GLOBALS['title']),0,1,'C');
        $this->SetFont('Arial','',10);
        $this->Cell(0,6,utf8_decode($GLOBALS['subtitle']),0,1,'C');
        $this->Ln(5);
        
        // Ligne de séparation
        $this->SetDrawColor(27, 127, 55);
        $this->SetLineWidth(1);
        $this->Line(10, $this->GetY(), 200, $this->GetY());
        $this->Ln(5);
    }

    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial','I',8);
        $this->Cell(0,10,'Page '.$this->PageNo().'/{nb}',0,0,'C');
        $this->Cell(0,10,'Généré le: ' . date('d/m/Y H:i'),0,1,'R');
    }
}

$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetFont('Arial','B',11);

// En-têtes du tableau
if ($type === 'daily') {
    $pdf->Cell(20,10,'Heure',1);
} else {
    $pdf->Cell(25,10,'Date',1);
}
$pdf->Cell(45,10,'Acheteur',1);
$pdf->Cell(30,10,'Operateur',1);
$pdf->Cell(20,10,'Produits',1);
$pdf->Cell(30,10,'Total ($)',1);
$pdf->Cell(30,10,'Benefice ($)',1);
$pdf->Ln();

$pdf->SetFont('Arial','',9);

foreach ($ventes as $vente) {
    if ($type === 'daily') {
        $date_display = date('H:i', strtotime($vente['date_vente']));
    } else {
        $date_display = date('d/m', strtotime($vente['date_vente']));
    }

    // Calculer le bénéfice pour cette vente
    $stmt_vente_benefice = $pdo->prepare("
        SELECT SUM((d.prix_au_moment - COALESCE(d.prix_achat, 0)) * d.qte_vendue) as vente_benefice
        FROM details_vente d
        WHERE d.id_vente = ?
    ");
    $stmt_vente_benefice->execute([$vente['id']]);
    $vente_benefice = $stmt_vente_benefice->fetchColumn();

    $acheteur = $vente['nom_acheteur'] ?: 'Anonyme';
    if (strlen($acheteur) > 20) {
        $acheteur = substr($acheteur, 0, 17) . '...';
    }
    
    $operateur = $vente['operateur'] ?: 'N/A';
    if (strlen($operateur) > 12) {
        $operateur = substr($operateur, 0, 10) . '...';
    }

    if ($type === 'daily') {
        $pdf->Cell(20,8,$date_display,1);
    } else {
        $pdf->Cell(25,8,$date_display,1);
    }
    $pdf->Cell(45,8,utf8_decode($acheteur),1);
    $pdf->Cell(30,8,utf8_decode($operateur),1);
    $pdf->Cell(20,8,$vente['nb_produits'],1);
    $pdf->Cell(30,8,number_format($vente['total_usd'], 2),1);
    $pdf->Cell(30,8,number_format($vente_benefice ?: 0, 2),1);
    $pdf->Ln();
}

$pdf->Ln(10);
$pdf->SetFont('Arial','B',12);
$pdf->Cell(0,10,'Resume des Ventes',0,1);
$pdf->SetFont('Arial','',11);

// Fond vert pour le résumé
$pdf->SetFillColor(27, 127, 55);
$pdf->SetTextColor(255, 255, 255);
$pdf->Cell(0,8,'Nombre total de ventes: ' . $total_ventes,1,1,'L',true);
$pdf->Cell(0,8,'Revenus totaux: ' . number_format($total_revenus, 2) . ' $',1,1,'L',true);
$pdf->Cell(0,8,'Benefice total: ' . number_format($total_benefice ?: 0, 2) . ' $',1,1,'L',true);

$pdf->SetTextColor(0, 0, 0);
$pdf->Ln(5);
$pdf->SetFont('Arial','I',9);
$pdf->Cell(0,6,'Genere par: ' . htmlspecialchars($_SESSION['username']) . ' le ' . date('d/m/Y H:i'),0,1);

$filename = 'rapport_ventes_' . ($type === 'daily' ? ($date_filter ?: $date) : str_replace('-', '_', $month)) . '.pdf';
$pdf->Output($filename, 'I');
?>
