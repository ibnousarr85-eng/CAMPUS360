<?php

require_once '../includes/auth.php';
requireRole(['super_admin', 'admin', 'consultation']);

require_once '../includes/academique.php';

function csvSafeCell(?string $val): string
{
    $str = (string)($val ?? '');
    if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $str;
    }
    return $str;
}

$anneeIdParam = filter_input(INPUT_GET, 'annee_id', FILTER_VALIDATE_INT);
$resolvedYear = resolveAnneeId($pdo, $anneeIdParam ?: null);
$anneeInfo = $resolvedYear ? getAnneeAcademiqueById($pdo, $resolvedYear) : null;

$filieres = $pdo->query("SELECT id, nom FROM filieres ORDER BY nom ASC")->fetchAll();
$filiereId = filter_input(INPUT_GET, 'filiere_id', FILTER_VALIDATE_INT);
if (!$filiereId && !empty($filieres)) {
    $filiereId = (int)$filieres[0]['id'];
}

$semestres = getSemestresList($pdo);
$semestre = trim($_GET['semestre'] ?? '');
if ($semestre === '' || !in_array($semestre, $semestres, true)) {
    $semestre = getSemestreActifParDefaut($pdo, $resolvedYear);
}

$classement = $filiereId ? getClassementFiliereSemestre($pdo, (int)$filiereId, $semestre, $resolvedYear) : [];

logActivity(
    $pdo,
    'Export CSV classement',
    'export',
    $filiereId ?: null,
    count($classement) . " étudiant(s) — $semestre"
);

$filename = 'campus360_classement_' . date('Ymd_His') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");

fputcsv($out, [
    'Année académique',
    'Filière',
    'Semestre',
    'Rang',
    'Matricule',
    'Nom',
    'Prénom',
    'Matières évaluées',
    'Moyenne (/20)',
    'Statut',
], ';');

foreach ($classement as $item) {
    $rangTxt = $item['rang'] !== null ? formatRang($item['rang'], $item['is_ex_aequo']) : 'Non classé';
    $moyTxt = $item['moyenne'] !== null ? number_format($item['moyenne'], 2, ',', '') : '';

    fputcsv($out, [
        csvSafeCell($anneeInfo ? $anneeInfo['libelle'] : ''),
        csvSafeCell($item['filiere_nom']),
        csvSafeCell($semestre),
        csvSafeCell($rangTxt),
        csvSafeCell($item['matricule']),
        csvSafeCell($item['nom']),
        csvSafeCell($item['prenom']),
        (int)$item['nb_matieres'],
        $moyTxt,
        csvSafeCell($item['statut']['label']),
    ], ';');
}

fclose($out);
exit;
