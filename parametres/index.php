<?php

require_once '../includes/auth.php';
requireRole(['super_admin']);

require_once '../includes/academique.php';

$pageTitle = "Paramètres de l'établissement";
$erreurs = [];
$successMsg = ($_GET['success'] ?? '') === 'maj'
    ? "Les paramètres de l'établissement ont été enregistrés avec succès."
    : '';

$params = getParametresEtablissement($pdo);
$annees = getAnneesAcademiques($pdo);
$anneeActive = getAnneeAcademiqueActive($pdo);

$nom_etablissement = $params['nom_etablissement'];
$adresse = $params['adresse'] ?? '';
$telephone = $params['telephone'] ?? '';
$email = $params['email'] ?? '';
$site_web = $params['site_web'] ?? '';
$devise = $params['devise'] ?? '';
$logoPath = $params['logo'] ?? '';
$selectedAnneeId = $anneeActive ? (string)$anneeActive['id'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $erreurs[] = "Jeton de sécurité invalide.";
    }

    $nom_etablissement = trim($_POST['nom_etablissement'] ?? '');
    $adresse = trim($_POST['adresse'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $site_web = trim($_POST['site_web'] ?? '');
    $devise = trim($_POST['devise'] ?? '');
    $selectedAnneeId = $_POST['annee_active_id'] ?? '';

    if ($nom_etablissement === '') {
        $erreurs[] = "Le nom de l'établissement est obligatoire.";
    }

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = "L'adresse email de l'établissement est invalide.";
    }

    if ($site_web !== '' && !filter_var($site_web, FILTER_VALIDATE_URL)) {
        $erreurs[] = "L'URL du site web est invalide (ex: https://campus360.edu).";
    }

    if ($selectedAnneeId !== '' && !ctype_digit((string)$selectedAnneeId)) {
        $erreurs[] = "Année académique sélectionnée invalide.";
    }

    $nouveauLogo = $logoPath;

    if (empty($erreurs) && isset($_FILES['logo']) && $_FILES['logo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['logo'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $erreurs[] = "Erreur lors du téléversement du logo.";
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $erreurs[] = "Le logo ne doit pas dépasser 2 Mo.";
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);
            $allowedMimes = [
                'image/png' => 'png',
                'image/jpeg' => 'jpg',
                'image/webp' => 'webp',
            ];

            if (!isset($allowedMimes[$mime])) {
                $erreurs[] = "Format de logo non autorisé. Formats acceptés : PNG, JPG, WEBP.";
            } else {
                $imgInfo = @getimagesize($file['tmp_name']);
                if ($imgInfo === false) {
                    $erreurs[] = "Le fichier téléversé n'est pas une image valide.";
                } else {
                    $uploadDir = dirname(__DIR__) . '/assets/images/uploads';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }

                    $safeFilename = 'logo_' . bin2hex(random_bytes(8)) . '.' . $allowedMimes[$mime];
                    $destination = $uploadDir . '/' . $safeFilename;

                    if (!move_uploaded_file($file['tmp_name'], $destination)) {
                        $erreurs[] = "Impossible d'enregistrer le logo sur le serveur.";
                    } else {
                        // Supprimer l'ancien logo sécuritairement s'il se trouve dans uploads/
                        if ($logoPath !== '' && str_starts_with($logoPath, '/gestion-etudiants/assets/images/uploads/')) {
                            $oldFile = $uploadDir . '/' . basename($logoPath);
                            if (is_file($oldFile)) {
                                @unlink($oldFile);
                            }
                        }
                        $nouveauLogo = '/gestion-etudiants/assets/images/uploads/' . $safeFilename;
                    }
                }
            }
        }
    }

    if (empty($erreurs)) {
        $pdo->beginTransaction();
        try {
            $upd = $pdo->prepare("
                INSERT INTO parametres_etablissement
                    (id, nom_etablissement, adresse, telephone, email, site_web, logo, devise)
                VALUES
                    (1, :nom, :adresse, :telephone, :email, :site_web, :logo, :devise)
                ON DUPLICATE KEY UPDATE
                    nom_etablissement = VALUES(nom_etablissement),
                    adresse = VALUES(adresse),
                    telephone = VALUES(telephone),
                    email = VALUES(email),
                    site_web = VALUES(site_web),
                    logo = VALUES(logo),
                    devise = VALUES(devise)
            ");
            $upd->execute([
                'nom' => $nom_etablissement,
                'adresse' => $adresse ?: null,
                'telephone' => $telephone ?: null,
                'email' => $email ?: null,
                'site_web' => $site_web ?: null,
                'logo' => $nouveauLogo ?: null,
                'devise' => $devise ?: null,
            ]);

            if ($selectedAnneeId !== '') {
                $targetYearId = (int)$selectedAnneeId;
                $checkYear = $pdo->prepare("SELECT id FROM annees_academiques WHERE id = ?");
                $checkYear->execute([$targetYearId]);
                if ($checkYear->fetch()) {
                    $pdo->exec("
                        UPDATE annees_academiques
                        SET est_active = 0,
                            statut = CASE WHEN statut = 'active' THEN 'inactive' ELSE statut END
                    ");
                    $pdo->prepare("UPDATE annees_academiques SET est_active = 1, statut = 'active' WHERE id = ?")
                        ->execute([$targetYearId]);
                }
            }

            $pdo->commit();
            logActivity($pdo, 'Modification des paramètres', 'parametres', 1, "Établissement : $nom_etablissement");

            header('Location: index.php?success=maj');
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log($e->getMessage());
            $erreurs[] = "Une erreur est survenue lors de l'enregistrement des paramètres.";
        }
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="main-content">

    <div class="page-heading">
        <div>
            <span class="eyebrow">ADMINISTRATION</span>
            <h1>Paramètres de l'établissement</h1>
            <p>Configurez l'identité officielle affichée sur les bulletins et documents CAMPUS360.</p>
        </div>
    </div>

    <?php if ($successMsg): ?>
        <div class="alert-success"><p><?= e($successMsg) ?></p></div>
    <?php endif; ?>

    <?php if (!empty($erreurs)): ?>
        <div class="alert-error">
            <?php foreach ($erreurs as $err): ?>
                <p><?= e($err) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <section class="content-card form-card">

        <div class="content-card-header">
            <div>
                <h2>Identité de l'établissement</h2>
                <p>Ces informations apparaissent automatiquement sur les bulletins officiels.</p>
            </div>

            <?php if ($logoPath !== ''): ?>
                <img src="<?= e($logoPath) ?>" alt="Logo établissement" class="bulletin-logo-img">
            <?php endif; ?>
        </div>

        <form method="POST" enctype="multipart/form-data" class="student-form">
            <?= csrfInput() ?>

            <div class="form-grid">
                <div class="form-group">
                    <label>Nom de l'établissement *</label>
                    <input type="text" name="nom_etablissement" required value="<?= e($nom_etablissement) ?>">
                </div>

                <div class="form-group">
                    <label>Devise / Slogan</label>
                    <input type="text" name="devise" value="<?= e($devise) ?>">
                </div>

                <div class="form-group">
                    <label>Adresse</label>
                    <input type="text" name="adresse" value="<?= e($adresse) ?>">
                </div>

                <div class="form-group">
                    <label>Téléphone</label>
                    <input type="text" name="telephone" value="<?= e($telephone) ?>">
                </div>

                <div class="form-group">
                    <label>Adresse e-mail</label>
                    <input type="email" name="email" value="<?= e($email) ?>">
                </div>

                <div class="form-group">
                    <label>Site web</label>
                    <input type="url" name="site_web" placeholder="https://..." value="<?= e($site_web) ?>">
                </div>

                <div class="form-group">
                    <label>Année académique active</label>
                    <select name="annee_active_id">
                        <?php foreach ($annees as $an): ?>
                            <option value="<?= (int)$an['id'] ?>"
                                <?= (string)$selectedAnneeId === (string)$an['id'] ? 'selected' : '' ?>>
                                <?= e($an['libelle']) ?><?= (int)$an['est_active'] === 1 ? ' (Active)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Logo de l'établissement (PNG, JPG, WEBP — max 2 Mo)</label>
                    <input type="file" name="logo" accept="image/png,image/jpeg,image/webp">
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-primary">Enregistrer les paramètres</button>
            </div>
        </form>

    </section>

</main>

<?php include '../includes/footer.php'; ?>
