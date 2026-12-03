<?php

require_once '../includes/auth.php';
requireRole(['super_admin', 'admin', 'consultation']);

function csvSafeCell(?string $val): string
{
    $str = (string)($val ?? '');
    if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $str;
    }
    return $str;
}

$search = trim($_GET['search'] ?? '');
$filiereFilter = $_GET['filiere_id'] ?? '';
$sexeFilter = $_GET['sexe'] ?? '';

$where = [];
$params = [];

if ($search !== '') {
    $where[] = "(e.matricule LIKE :search OR e.nom LIKE :search OR e.prenom LIKE :search OR e.email LIKE :search)";
    $params['search'] = '%' . $search . '%';
}

if ($filiereFilter !== '' && ctype_digit((string)$filiereFilter)) {
    $where[] = "e.filiere_id = :filiere_id";
    $params['filiere_id'] = (int)$filiereFilter;
}

if (in_array($sexeFilter, ['Masculin', 'Feminin'], true)) {
    $where[] = "e.sexe = :sexe";
    $params['sexe'] = $sexeFilter;
}

$sql = "
    SELECT
        e.matricule,
        e.nom,
        e.prenom,
        e.sexe,
        e.date_naissance,
        e.email,
        e.telephone,
        e.adresse,
        f.nom AS filiere_nom,
        e.created_at
    FROM etudiants e
    INNER JOIN filieres f ON f.id = e.filiere_id
";

if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' ORDER BY e.nom ASC, e.prenom ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

logActivity($pdo, 'Export CSV étudiants', 'export', null, count($rows) . ' étudiant(s) exporté(s)');

$filename = 'campus360_etudiants_' . date('Ymd_His') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");

fputcsv($out, [
    'Matricule',
    'Nom',
    'Prénom',
    'Sexe',
    'Date de naissance',
    'Email',
    'Téléphone',
    'Adresse',
    'Filière',
    'Date d\'inscription',
], ';');

foreach ($rows as $row) {
    fputcsv($out, [
        csvSafeCell($row['matricule']),
        csvSafeCell($row['nom']),
        csvSafeCell($row['prenom']),
        $row['sexe'] === 'Feminin' ? 'Féminin' : 'Masculin',
        csvSafeCell($row['date_naissance'] ?: ''),
        csvSafeCell($row['email'] ?: ''),
        csvSafeCell($row['telephone'] ?: ''),
        csvSafeCell($row['adresse'] ?: ''),
        csvSafeCell($row['filiere_nom']),
        csvSafeCell($row['created_at']),
    ], ';');
}

fclose($out);
exit;
