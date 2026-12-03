<?php
require_once '../includes/auth.php';
requireRole(['super_admin', 'admin']);

require_once '../config/database.php';

$pageTitle = "Ajouter un étudiant";
$erreurs = [];

$filieres = $pdo->query(
    "SELECT id, nom FROM filieres ORDER BY nom"
)->fetchAll();

$nom = '';
$prenom = '';
$sexe = '';
$date_naissance = '';
$email = '';
$telephone = '';
$adresse = '';
$filiere_id = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $erreurs[] = "Jeton de sécurité invalide. Veuillez recharger la page et réessayer.";
    }

    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $sexe = $_POST['sexe'] ?? '';
    $date_naissance = $_POST['date_naissance'] ?? '';
    $email = trim($_POST['email'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $adresse = trim($_POST['adresse'] ?? '');
    $filiere_id = $_POST['filiere_id'] ?? '';

    if ($nom === '') {
        $erreurs[] = "Le nom est obligatoire.";
    }

    if ($prenom === '') {
        $erreurs[] = "Le prénom est obligatoire.";
    }

    if (!in_array($sexe, ['Masculin', 'Feminin'], true)) {
        $erreurs[] = "Veuillez sélectionner un sexe valide.";
    }

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = "L'adresse email est invalide.";
    }

    if ($filiere_id === '' || !ctype_digit((string)$filiere_id)) {
        $erreurs[] = "Veuillez sélectionner une filière.";
    }

    if ($date_naissance !== '') {
        $date = DateTime::createFromFormat('Y-m-d', $date_naissance);

        if (!$date || $date->format('Y-m-d') !== $date_naissance) {
            $erreurs[] = "La date de naissance est invalide.";
        }
    }

    if (empty($erreurs)) {

        $checkFiliere = $pdo->prepare(
            "SELECT id FROM filieres WHERE id = ?"
        );

        $checkFiliere->execute([$filiere_id]);

        if (!$checkFiliere->fetch()) {
            $erreurs[] = "La filière sélectionnée n'existe pas.";
        }
    }

    if (empty($erreurs)) {

        $matricule = 'C360-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4)));

        try {

            $sql = "
                INSERT INTO etudiants
                (
                    matricule,
                    nom,
                    prenom,
                    sexe,
                    date_naissance,
                    email,
                    telephone,
                    adresse,
                    filiere_id
                )
                VALUES
                (
                    :matricule,
                    :nom,
                    :prenom,
                    :sexe,
                    :date_naissance,
                    :email,
                    :telephone,
                    :adresse,
                    :filiere_id
                )
            ";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                'matricule' => $matricule,
                'nom' => $nom,
                'prenom' => $prenom,
                'sexe' => $sexe,
                'date_naissance' => $date_naissance ?: null,
                'email' => $email ?: null,
                'telephone' => $telephone ?: null,
                'adresse' => $adresse ?: null,
                'filiere_id' => $filiere_id
            ]);

            $newStudentId = (int)$pdo->lastInsertId();
            logActivity($pdo, 'Ajout étudiant', 'etudiant', $newStudentId, "$prenom $nom ($matricule)");

            header('Location: liste.php?success=ajout');
            exit;

        } catch (PDOException $e) {

            error_log($e->getMessage());

            if ($e->getCode() === '23000') {
                $erreurs[] = "Cette adresse email est déjà utilisée.";
            } else {
                $erreurs[] = "Une erreur est survenue pendant l'enregistrement.";
            }
        }
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="main-content">

    <div class="page-heading">
        <div>
            <span class="eyebrow">DOSSIER ACADÉMIQUE</span>
            <h1>Ajouter un étudiant</h1>
            <p>Enregistrez un nouvel étudiant dans CAMPUS360.</p>
        </div>

        <a href="liste.php" class="btn-reset">Retour à la liste</a>
    </div>

    <section class="content-card form-card">

        <div class="content-card-header">
            <div>
                <h2>Informations personnelles</h2>
                <p>Les champs marqués d'un astérisque sont obligatoires.</p>
            </div>
        </div>

        <?php if (empty($filieres)): ?>
            <div class="alert-error">
                <p>Aucune filière n'est encore enregistrée. <a href="/gestion-etudiants/filieres/ajouter.php">Créez d'abord une filière</a> avant d'ajouter un étudiant.</p>
            </div>
        <?php endif; ?>

        <?php if (!empty($erreurs)): ?>
            <div class="alert-error">
                <?php foreach ($erreurs as $erreur): ?>
                    <p><?= htmlspecialchars($erreur) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="student-form">

            <?= csrfInput() ?>

            <div class="form-grid">

                <div class="form-group">
                    <label>Nom *</label>
                    <input type="text" name="nom" required
                           value="<?= htmlspecialchars($nom) ?>">
                </div>

                <div class="form-group">
                    <label>Prénom *</label>
                    <input type="text" name="prenom" required
                           value="<?= htmlspecialchars($prenom) ?>">
                </div>

                <div class="form-group">
                    <label>Sexe *</label>
                    <select name="sexe" required>
                        <option value="">Sélectionner</option>
                        <option value="Masculin" <?= $sexe === 'Masculin' ? 'selected' : '' ?>>Masculin</option>
                        <option value="Feminin" <?= $sexe === 'Feminin' ? 'selected' : '' ?>>Féminin</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Date de naissance</label>
                    <input type="date" name="date_naissance"
                           value="<?= htmlspecialchars($date_naissance) ?>">
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email"
                           value="<?= htmlspecialchars($email) ?>">
                </div>

                <div class="form-group">
                    <label>Téléphone</label>
                    <input type="tel" name="telephone"
                           value="<?= htmlspecialchars($telephone) ?>">
                </div>

                <div class="form-group full-width">
                    <label>Adresse</label>
                    <textarea name="adresse" rows="3"><?= htmlspecialchars($adresse) ?></textarea>
                </div>

                <div class="form-group full-width">
                    <label>Filière *</label>
                    <select name="filiere_id" required>
                        <option value="">Sélectionner une filière</option>

                        <?php foreach ($filieres as $f): ?>
                            <option value="<?= $f['id'] ?>"
                                <?= $filiere_id == $f['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($f['nom']) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

            </div>

            <div class="form-actions">
                <a href="liste.php" class="btn-reset">Annuler</a>
                <button type="submit" class="btn-primary">
                    Enregistrer l'étudiant
                </button>
            </div>

        </form>

    </section>

</main>

<?php include '../includes/footer.php'; ?>