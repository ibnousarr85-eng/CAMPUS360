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

$semestres = getSemestresList($pdo);
$semestreFilter = trim($_GET['semestre'] ?? '');
if ($semestreFilter === '' || !in_array($semestreFilter, $semestres, true)) {
    $semestreFilter = getSemestreActifParDefaut($pdo, $resolvedYear);
}

$filiereFilter = $_GET['filiere_id'] ?? '';
$filiereId = ($filiereFilter !== '' && ctype_digit((string)$filiereFilter)) ? (int)$filiereFilter : null;
$search = trim($_GET['search'] ?? '');
$statutFilter = trim($_GET['statut'] ?? '');
$sort = $_GET['sort'] ?? 'moyenne_desc';

$resultats = getResultatsAcademiques($pdo, $filiereId, $semestreFilter, $search, $statutFilter, $sort, $resolvedYear);

logActivity(
    $pdo,
    'Export CSV résultats',
    'export',
    $resolvedYear,
    count($resultats) . " résultat(s) — $semestreFilter"
);

$filename = 'campus360_resultats_' . date('Ymd_His') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");

fputcsv($out, [
    'Année académique',
    'Semestre',
    'Rang (Filière)',
    'Matricule',
    'Nom',
    'Prénom',
    'Filière',
    'Matières évaluées',
    'Moyenne (/20)',
    'Statut',
], ';');

foreach ($resultats as $res) {
    $rangTxt = $res['rang'] !== null ? formatRang($res['rang'], $res['is_ex_aequo']) : 'Non classé';
    $moyTxt = $res['moyenne'] !== null ? number_format($res['moyenne'], 2, ',', '') : '';

    fputcsv($out, [
        csvSafeCell($anneeInfo ? $anneeInfo['libelle'] : ''),
        csvSafeCell($semestreFilter),
        csvSafeCell($rangTxt),
        csvSafeCell($res['matricule']),
        csvSafeCell($res['nom']),
        csvSafeCell($res['prenom']),
        csvSafeCell($res['filiere_nom']),
        (int)$res['nb_matieres'],
        $moyTxt,
        csvSafeCell($res['statut']['label']),
    ], ';');
}

fclose($out);
exit;
