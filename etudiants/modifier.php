<?php
require_once '../includes/auth.php';
requireRole(['super_admin', 'admin']);

require_once '../config/database.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header('Location: liste.php?error=introuvable');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM etudiants WHERE id = ?");
$stmt->execute([$id]);
$etudiant = $stmt->fetch();

if (!$etudiant) {
    header('Location: liste.php?error=introuvable');
    exit;
}

$pageTitle = "Modifier un étudiant";
$erreurs = [];

$filieres = $pdo->query(
    "SELECT id, nom FROM filieres ORDER BY nom"
)->fetchAll();

$nom = $etudiant['nom'];
$prenom = $etudiant['prenom'];
$sexe = $etudiant['sexe'];
$date_naissance = $etudiant['date_naissance'] ?? '';
$email = $etudiant['email'] ?? '';
$telephone = $etudiant['telephone'] ?? '';
$adresse = $etudiant['adresse'] ?? '';
$filiere_id = (string)$etudiant['filiere_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $erreurs[] = "Jeton de sécurité invalide. Veuillez réessayer.";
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
        $checkFiliere = $pdo->prepare("SELECT id FROM filieres WHERE id = ?");
        $checkFiliere->execute([$filiere_id]);

        if (!$checkFiliere->fetch()) {
            $erreurs[] = "La filière sélectionnée n'existe pas.";
        }
    }

    if (empty($erreurs)) {
        try {
            $sql = "
                UPDATE etudiants
                SET
                    nom = :nom,
                    prenom = :prenom,
                    sexe = :sexe,
                    date_naissance = :date_naissance,
                    email = :email,
                    telephone = :telephone,
                    adresse = :adresse,
                    filiere_id = :filiere_id
                WHERE id = :id
            ";

            $updateStmt = $pdo->prepare($sql);
            $updateStmt->execute([
                'nom' => $nom,
                'prenom' => $prenom,
                'sexe' => $sexe,
                'date_naissance' => $date_naissance ?: null,
                'email' => $email ?: null,
                'telephone' => $telephone ?: null,
                'adresse' => $adresse ?: null,
                'filiere_id' => (int)$filiere_id,
                'id' => $id
            ]);

            logActivity($pdo, 'Modification étudiant', 'etudiant', $id, "$prenom $nom ({$etudiant['matricule']})");

            header('Location: liste.php?success=modification');
            exit;
        } catch (PDOException $e) {
            error_log($e->getMessage());

            if ($e->getCode() === '23000') {
                $erreurs[] = "Cette adresse email est déjà utilisée par un autre étudiant.";
            } else {
                $erreurs[] = "Une erreur est survenue pendant la mise à jour.";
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
            <h1>Modifier un étudiant</h1>
            <p>Mettez à jour le dossier de <?= htmlspecialchars($etudiant['prenom'] . ' ' . $etudiant['nom']) ?>.</p>
        </div>

        <a href="liste.php" class="btn-reset">Retour à la liste</a>
    </div>

    <section class="content-card form-card">

        <div class="content-card-header">
            <div>
                <h2>Informations personnelles</h2>
                <p>Matricule : <span class="matricule"><?= htmlspecialchars($etudiant['matricule']) ?></span></p>
            </div>
        </div>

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
                            <option value="<?= (int)$f['id'] ?>"
                                <?= (string)$filiere_id === (string)$f['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($f['nom']) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

            </div>

            <div class="form-actions">
                <a href="liste.php" class="btn-reset">Annuler</a>
                <button type="submit" class="btn-primary">
                    Enregistrer les modifications
                </button>
            </div>

        </form>

    </section>

</main>

<?php include '../includes/footer.php'; ?>
