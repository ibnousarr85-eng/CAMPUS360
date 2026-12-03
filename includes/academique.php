<?php

/**
 * Fonctions métier du système académique CAMPUS360 :
 * - Années académiques et paramètres établissement
 * - Calcul automatique des moyennes pondérées par semestre et année
 * - Statuts et appréciations académiques
 * - Classement par filière, semestre et année avec gestion des ex æquo
 * - Statistiques réelles et séries graphiques du tableau de bord
 */

function getParametresEtablissement(PDO $pdo): array
{
    $defaults = [
        'id' => 1,
        'nom_etablissement' => 'BEM Tech — CAMPUS360',
        'adresse' => 'Dakar, Sénégal',
        'telephone' => '',
        'email' => '',
        'site_web' => '',
        'logo' => '',
        'devise' => 'Academic Management System',
    ];

    try {
        $row = $pdo->query("SELECT * FROM parametres_etablissement WHERE id = 1 LIMIT 1")->fetch();
        if ($row) {
            return array_merge($defaults, $row);
        }
    } catch (Throwable $e) {
        error_log($e->getMessage());
    }

    return $defaults;
}

function getAnneesAcademiques(PDO $pdo): array
{
    return $pdo->query("
        SELECT a.*, COUNT(n.id) AS total_notes
        FROM annees_academiques a
        LEFT JOIN notes n ON n.annee_academique_id = a.id
        GROUP BY a.id
        ORDER BY a.est_active DESC, a.libelle DESC
    ")->fetchAll();
}

function getAnneeAcademiqueActive(PDO $pdo): ?array
{
    $row = $pdo->query("SELECT * FROM annees_academiques WHERE est_active = 1 LIMIT 1")->fetch();
    if ($row) {
        return $row;
    }

    $fallback = $pdo->query("SELECT * FROM annees_academiques ORDER BY id DESC LIMIT 1")->fetch();
    return $fallback ?: null;
}

function getAnneeAcademiqueById(PDO $pdo, int $anneeId): ?array
{
    $stmt = $pdo->prepare("SELECT * FROM annees_academiques WHERE id = ? LIMIT 1");
    $stmt->execute([$anneeId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function resolveAnneeId(PDO $pdo, ?int $anneeId): ?int
{
    if ($anneeId !== null && $anneeId > 0) {
        $found = getAnneeAcademiqueById($pdo, $anneeId);
        if ($found) {
            return (int)$found['id'];
        }
    }

    $active = getAnneeAcademiqueActive($pdo);
    return $active ? (int)$active['id'] : null;
}

function getSemestresList(PDO $pdo): array
{
    $standards = [
        'Semestre 1',
        'Semestre 2',
        'Semestre 3',
        'Semestre 4',
        'Semestre 5',
        'Semestre 6',
    ];

    $existants = $pdo->query("SELECT DISTINCT semestre FROM notes ORDER BY semestre ASC")
        ->fetchAll(PDO::FETCH_COLUMN);

    return array_values(array_unique(array_merge($standards, $existants)));
}

function getSemestreActifParDefaut(PDO $pdo, ?int $anneeId = null): string
{
    $resolvedYear = resolveAnneeId($pdo, $anneeId);
    if ($resolvedYear !== null) {
        $stmt = $pdo->prepare("SELECT semestre FROM notes WHERE annee_academique_id = ? ORDER BY semestre ASC LIMIT 1");
        $stmt->execute([$resolvedYear]);
        $premier = $stmt->fetchColumn();
        if ($premier !== false && $premier !== '') {
            return (string)$premier;
        }
    }

    $premierGlobal = $pdo->query("SELECT semestre FROM notes ORDER BY semestre ASC LIMIT 1")->fetchColumn();
    return $premierGlobal !== false && $premierGlobal !== '' ? (string)$premierGlobal : 'Semestre 1';
}

function getAppreciationMoyenne(?float $moyenne): string
{
    if ($moyenne === null) {
        return 'En attente d\'évaluation';
    }
    if ($moyenne >= 16.0) {
        return 'Très bien — Félicitations';
    }
    if ($moyenne >= 14.0) {
        return 'Bien — Travail sérieux';
    }
    if ($moyenne >= 12.0) {
        return 'Assez bien — Résultats satisfaisants';
    }
    if ($moyenne >= 10.0) {
        return 'Passable — Doit maintenir ses efforts';
    }

    return 'Insuffisant — Travail à approfondir';
}

function getStatutAcademique(?float $moyenne): array
{
    if ($moyenne === null) {
        return [
            'label' => 'Non évalué',
            'class' => 'badge-neutral',
            'appreciation' => getAppreciationMoyenne(null),
        ];
    }

    if ($moyenne >= 10.0) {
        return [
            'label' => 'Admis',
            'class' => 'badge-success',
            'appreciation' => getAppreciationMoyenne($moyenne),
        ];
    }

    return [
        'label' => 'Ajourné',
        'class' => 'badge-danger',
        'appreciation' => getAppreciationMoyenne($moyenne),
    ];
}

function formatRang(int $rang, bool $isExAequo = false): string
{
    $suffixe = $rang === 1 ? 'er' : 'e';
    return $rang . $suffixe . ($isExAequo ? ' ex æquo' : '');
}

/**
 * Calcule la moyenne pondérée d'un étudiant pour un semestre et une année donnés.
 */
function calculerMoyenneEtudiant(PDO $pdo, int $etudiantId, string $semestre, ?int $anneeId = null): array
{
    $resolvedYear = resolveAnneeId($pdo, $anneeId);

    $sql = "
        SELECT
            m.id AS matiere_id,
            m.nom AS matiere_nom,
            m.coefficient,
            n.note,
            n.date_saisie
        FROM notes n
        INNER JOIN matieres m ON m.id = n.matiere_id
        WHERE n.etudiant_id = :etudiant_id
          AND n.semestre = :semestre
    ";
    $params = [
        'etudiant_id' => $etudiantId,
        'semestre' => $semestre,
    ];

    if ($resolvedYear !== null) {
        $sql .= " AND n.annee_academique_id = :annee_id ";
        $params['annee_id'] = $resolvedYear;
    }

    $sql .= " ORDER BY m.nom ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $sommePonderee = 0.0;
    $sommeCoeffs = 0.0;
    $lignes = [];

    foreach ($rows as $row) {
        $note = (float)$row['note'];
        $coeff = (float)$row['coefficient'];
        if ($coeff <= 0) {
            continue;
        }

        $points = $note * $coeff;
        $sommePonderee += $points;
        $sommeCoeffs += $coeff;

        $lignes[] = [
            'matiere_id' => (int)$row['matiere_id'],
            'matiere_nom' => $row['matiere_nom'],
            'coefficient' => $coeff,
            'note' => $note,
            'points_ponderes' => round($points, 2),
            'appreciation' => getAppreciationMoyenne($note),
        ];
    }

    $moyenne = $sommeCoeffs > 0 ? round($sommePonderee / $sommeCoeffs, 2) : null;
    $statut = getStatutAcademique($moyenne);

    return [
        'moyenne' => $moyenne,
        'nb_matieres' => count($lignes),
        'somme_coeffs' => round($sommeCoeffs, 2),
        'somme_ponderee' => round($sommePonderee, 2),
        'statut' => $statut,
        'lignes' => $lignes,
    ];
}

/**
 * Classement officiel d'une filière pour un semestre et une année académique donnés.
 * Ne mélange jamais des étudiants de filières différentes.
 */
function getClassementFiliereSemestre(PDO $pdo, int $filiereId, string $semestre, ?int $anneeId = null): array
{
    $resolvedYear = resolveAnneeId($pdo, $anneeId);

    $yearCondition = $resolvedYear !== null ? " AND n.annee_academique_id = :annee_id " : "";

    $stmt = $pdo->prepare("
        SELECT
            e.id,
            e.matricule,
            e.nom,
            e.prenom,
            e.filiere_id,
            f.nom AS filiere_nom,
            COUNT(n.id) AS nb_matieres,
            SUM(CASE WHEN n.id IS NOT NULL THEN m.coefficient ELSE 0 END) AS somme_coeffs,
            SUM(CASE WHEN n.id IS NOT NULL THEN n.note * m.coefficient ELSE 0 END) AS somme_ponderee
        FROM etudiants e
        INNER JOIN filieres f ON f.id = e.filiere_id
        LEFT JOIN notes n ON n.etudiant_id = e.id AND n.semestre = :semestre $yearCondition
        LEFT JOIN matieres m ON m.id = n.matiere_id
        WHERE e.filiere_id = :filiere_id
        GROUP BY e.id, e.matricule, e.nom, e.prenom, e.filiere_id, f.nom
        ORDER BY
            CASE WHEN SUM(CASE WHEN n.id IS NOT NULL THEN m.coefficient ELSE 0 END) > 0 THEN 0 ELSE 1 END ASC,
            (SUM(CASE WHEN n.id IS NOT NULL THEN n.note * m.coefficient ELSE 0 END) /
             NULLIF(SUM(CASE WHEN n.id IS NOT NULL THEN m.coefficient ELSE 0 END), 0)) DESC,
            e.nom ASC,
            e.prenom ASC
    ");
    $params = [
        'semestre' => $semestre,
        'filiere_id' => $filiereId,
    ];
    if ($resolvedYear !== null) {
        $params['annee_id'] = $resolvedYear;
    }
    $stmt->execute($params);

    $rows = $stmt->fetchAll();

    $resultats = [];
    $compteurEvalues = 0;
    $dernierRang = 0;
    $derniereMoyenne = null;
    $frequencesMoyennes = [];

    foreach ($rows as $row) {
        $coeffs = (float)$row['somme_coeffs'];
        $moyenne = $coeffs > 0 ? round((float)$row['somme_ponderee'] / $coeffs, 2) : null;
        $statut = getStatutAcademique($moyenne);

        $rang = null;
        if ($moyenne !== null) {
            $compteurEvalues++;
            $cleMoy = number_format($moyenne, 2, '.', '');
            $frequencesMoyennes[$cleMoy] = ($frequencesMoyennes[$cleMoy] ?? 0) + 1;

            if ($derniereMoyenne !== null && abs($moyenne - $derniereMoyenne) < 0.0001) {
                $rang = $dernierRang;
            } else {
                $rang = $compteurEvalues;
                $dernierRang = $rang;
                $derniereMoyenne = $moyenne;
            }
        }

        $resultats[] = [
            'id' => (int)$row['id'],
            'matricule' => $row['matricule'],
            'nom' => $row['nom'],
            'prenom' => $row['prenom'],
            'filiere_id' => (int)$row['filiere_id'],
            'filiere_nom' => $row['filiere_nom'],
            'nb_matieres' => (int)$row['nb_matieres'],
            'moyenne' => $moyenne,
            'statut' => $statut,
            'rang' => $rang,
            'is_ex_aequo' => false,
        ];
    }

    foreach ($resultats as &$item) {
        if ($item['moyenne'] !== null) {
            $cleMoy = number_format($item['moyenne'], 2, '.', '');
            $item['is_ex_aequo'] = ($frequencesMoyennes[$cleMoy] ?? 0) > 1;
        }
    }
    unset($item);

    return $resultats;
}

/**
 * Résultats filtrés et triés pour la page Résultats ou l'Historique.
 */
function getResultatsAcademiques(
    PDO $pdo,
    ?int $filiereId,
    string $semestre,
    string $search = '',
    string $statutFilter = '',
    string $sort = 'moyenne_desc',
    ?int $anneeId = null
): array {
    $resolvedYear = resolveAnneeId($pdo, $anneeId);

    if ($filiereId !== null && $filiereId > 0) {
        $rows = getClassementFiliereSemestre($pdo, $filiereId, $semestre, $resolvedYear);
    } else {
        $filiereIds = $pdo->query("SELECT id FROM filieres ORDER BY nom ASC")->fetchAll(PDO::FETCH_COLUMN);
        $rows = [];
        foreach ($filiereIds as $fid) {
            $rows = array_merge($rows, getClassementFiliereSemestre($pdo, (int)$fid, $semestre, $resolvedYear));
        }
    }

    $filtres = array_filter($rows, static function (array $item) use ($search, $statutFilter): bool {
        if ($search !== '') {
            $needle = mb_strtolower($search, 'UTF-8');
            $haystack = mb_strtolower(
                $item['matricule'] . ' ' . $item['nom'] . ' ' . $item['prenom'] . ' ' . $item['filiere_nom'],
                'UTF-8'
            );
            if (!str_contains($haystack, $needle)) {
                return false;
            }
        }

        if ($statutFilter !== '' && $item['statut']['label'] !== $statutFilter) {
            return false;
        }

        return true;
    });

    $filtres = array_values($filtres);

    usort($filtres, static function (array $a, array $b) use ($sort): int {
        if ($sort === 'nom_asc') {
            $cmp = strcasecmp($a['nom'] . ' ' . $a['prenom'], $b['nom'] . ' ' . $b['prenom']);
            return $cmp !== 0 ? $cmp : strcmp($a['matricule'], $b['matricule']);
        }

        if ($a['moyenne'] === null && $b['moyenne'] === null) {
            return strcasecmp($a['nom'] . ' ' . $a['prenom'], $b['nom'] . ' ' . $b['prenom']);
        }
        if ($a['moyenne'] === null) {
            return 1;
        }
        if ($b['moyenne'] === null) {
            return -1;
        }

        $cmp = ($sort === 'moyenne_asc')
            ? ($a['moyenne'] <=> $b['moyenne'])
            : ($b['moyenne'] <=> $a['moyenne']);

        if ($cmp !== 0) {
            return $cmp;
        }

        return strcasecmp($a['nom'] . ' ' . $a['prenom'], $b['nom'] . ' ' . $b['prenom']);
    });

    return $filtres;
}

/**
 * Statistiques complètes et séries graphiques basées sur les données MySQL réelles.
 */
function getDashboardStats(PDO $pdo, ?int $anneeId = null): array
{
    $resolvedYear = resolveAnneeId($pdo, $anneeId);
    $anneeActive = $resolvedYear ? getAnneeAcademiqueById($pdo, $resolvedYear) : null;

    $totalEtudiants = (int)$pdo->query("SELECT COUNT(*) FROM etudiants")->fetchColumn();
    $totalFilieres = (int)$pdo->query("SELECT COUNT(*) FROM filieres")->fetchColumn();
    $totalMatieres = (int)$pdo->query("SELECT COUNT(*) FROM matieres")->fetchColumn();

    if ($resolvedYear !== null) {
        $stmtCountNotes = $pdo->prepare("SELECT COUNT(*) FROM notes WHERE annee_academique_id = ?");
        $stmtCountNotes->execute([$resolvedYear]);
        $totalNotes = (int)$stmtCountNotes->fetchColumn();
    } else {
        $totalNotes = (int)$pdo->query("SELECT COUNT(*) FROM notes")->fetchColumn();
    }

    // Moyennes par étudiant pour l'année active
    $sqlMoyEtu = "
        SELECT
            e.id,
            ROUND(SUM(n.note * m.coefficient) / NULLIF(SUM(m.coefficient), 0), 2) AS moyenne
        FROM etudiants e
        INNER JOIN notes n ON n.etudiant_id = e.id
        INNER JOIN matieres m ON m.id = n.matiere_id
    ";
    $paramsMoy = [];
    if ($resolvedYear !== null) {
        $sqlMoyEtu .= " WHERE n.annee_academique_id = :annee_id ";
        $paramsMoy['annee_id'] = $resolvedYear;
    }
    $sqlMoyEtu .= " GROUP BY e.id ";
    $stmtMoy = $pdo->prepare($sqlMoyEtu);
    $stmtMoy->execute($paramsMoy);
    $moyennesEtudiants = $stmtMoy->fetchAll();

    $etudiantsAdmis = 0;
    $etudiantsAjournes = 0;
    $sommeMoyennes = 0.0;

    foreach ($moyennesEtudiants as $row) {
        if ($row['moyenne'] === null) {
            continue;
        }
        $moy = (float)$row['moyenne'];
        $sommeMoyennes += $moy;
        if ($moy >= 10.0) {
            $etudiantsAdmis++;
        } else {
            $etudiantsAjournes++;
        }
    }

    $nbEvalues = $etudiantsAdmis + $etudiantsAjournes;
    $moyenneEtablissement = $nbEvalues > 0 ? round($sommeMoyennes / $nbEvalues, 2) : null;
    $tauxReussite = $nbEvalues > 0 ? round(($etudiantsAdmis / $nbEvalues) * 100, 1) : null;

    // Performance par semestre (année active)
    $sqlPerfSem = "
        SELECT
            n.semestre,
            ROUND(SUM(n.note * m.coefficient) / NULLIF(SUM(m.coefficient), 0), 2) AS moyenne,
            COUNT(n.id) AS nb_notes
        FROM notes n
        INNER JOIN matieres m ON m.id = n.matiere_id
    ";
    if ($resolvedYear !== null) {
        $sqlPerfSem .= " WHERE n.annee_academique_id = :annee_id ";
    }
    $sqlPerfSem .= " GROUP BY n.semestre ORDER BY n.semestre ASC LIMIT 8";
    $stmtPerfSem = $pdo->prepare($sqlPerfSem);
    $stmtPerfSem->execute($paramsMoy);
    $performanceSemestres = $stmtPerfSem->fetchAll();

    // Répartition des étudiants par filière
    $repartitionFilieres = $pdo->query("
        SELECT f.nom, COUNT(e.id) AS total
        FROM filieres f
        LEFT JOIN etudiants e ON e.filiere_id = f.id
        GROUP BY f.id, f.nom
        ORDER BY total DESC, f.nom ASC
    ")->fetchAll();

    // Répartition par sexe
    $repartitionSexe = $pdo->query("
        SELECT sexe, COUNT(*) AS total
        FROM etudiants
        GROUP BY sexe
    ")->fetchAll();

    // Évolution mensuelle des inscriptions étudiants
    $evolutionEtudiants = $pdo->query("
        SELECT DATE_FORMAT(created_at, '%Y-%m') AS mois, COUNT(*) AS total
        FROM etudiants
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY mois ASC
        LIMIT 12
    ")->fetchAll();

    // Moyennes par filière (année active)
    $sqlMoyFil = "
        SELECT
            f.nom AS filiere_nom,
            ROUND(SUM(n.note * m.coefficient) / NULLIF(SUM(m.coefficient), 0), 2) AS moyenne
        FROM filieres f
        INNER JOIN etudiants e ON e.filiere_id = f.id
        INNER JOIN notes n ON n.etudiant_id = e.id
        INNER JOIN matieres m ON m.id = n.matiere_id
    ";
    if ($resolvedYear !== null) {
        $sqlMoyFil .= " WHERE n.annee_academique_id = :annee_id ";
    }
    $sqlMoyFil .= " GROUP BY f.id, f.nom ORDER BY moyenne DESC";
    $stmtMoyFil = $pdo->prepare($sqlMoyFil);
    $stmtMoyFil->execute($paramsMoy);
    $moyennesParFiliere = $stmtMoyFil->fetchAll();

    // Évolution des effectifs évalués et notes par année académique
    $evolutionAnnees = $pdo->query("
        SELECT
            a.libelle,
            COUNT(DISTINCT n.etudiant_id) AS nb_etudiants,
            COUNT(n.id) AS nb_notes
        FROM annees_academiques a
        LEFT JOIN notes n ON n.annee_academique_id = a.id
        GROUP BY a.id, a.libelle
        ORDER BY a.libelle ASC
    ")->fetchAll();

    // Activité récente (dernières notes de l'année active ou globales)
    $sqlDernieresNotes = "
        SELECT
            n.note,
            n.semestre,
            n.date_saisie,
            e.matricule,
            e.nom,
            e.prenom,
            m.nom AS matiere_nom
        FROM notes n
        INNER JOIN etudiants e ON e.id = n.etudiant_id
        INNER JOIN matieres m ON m.id = n.matiere_id
    ";
    if ($resolvedYear !== null) {
        $sqlDernieresNotes .= " WHERE n.annee_academique_id = :annee_id ";
    }
    $sqlDernieresNotes .= " ORDER BY n.date_saisie DESC, n.id DESC LIMIT 5";
    $stmtDernieresNotes = $pdo->prepare($sqlDernieresNotes);
    $stmtDernieresNotes->execute($paramsMoy);
    $dernieresNotes = $stmtDernieresNotes->fetchAll();

    return [
        'annee_active' => $anneeActive,
        'total_etudiants' => $totalEtudiants,
        'total_filieres' => $totalFilieres,
        'total_matieres' => $totalMatieres,
        'total_notes' => $totalNotes,
        'etudiants_admis' => $etudiantsAdmis,
        'etudiants_ajournes' => $etudiantsAjournes,
        'etudiants_evalues' => $nbEvalues,
        'moyenne_etablissement' => $moyenneEtablissement,
        'taux_reussite' => $tauxReussite,
        'performance_semestres' => $performanceSemestres,
        'repartition_filieres' => $repartitionFilieres,
        'repartition_sexe' => $repartitionSexe,
        'evolution_etudiants' => $evolutionEtudiants,
        'moyennes_par_filiere' => $moyennesParFiliere,
        'evolution_annees' => $evolutionAnnees,
        'dernieres_notes' => $dernieresNotes,
    ];
}
