<?php

require_once '../includes/auth.php';
requireRole(['super_admin', 'admin']);

require_once '../config/database.php';

$pageTitle = "Ajouter une filière";
$erreurs = [];
$nom = '';
$description = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $erreurs[] = "Jeton de sécurité invalide. Veuillez réessayer.";
    }

    $nom = trim($_POST['nom'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($nom === '') {
        $erreurs[] = "Le nom de la filière est obligatoire.";
    }

    if (empty($erreurs)) {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO filieres (nom, description) VALUES (:nom, :description)"
            );
            $stmt->execute([
                'nom' => $nom,
                'description' => $description ?: null
            ]);

            $newFiliereId = (int)$pdo->lastInsertId();
            logActivity($pdo, 'Ajout filière', 'filiere', $newFiliereId, $nom);

            header('Location: liste.php?success=ajout');
            exit;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            if ($e->getCode() === '23000') {
                $erreurs[] = "Une filière portant ce nom existe déjà.";
            } else {
                $erreurs[] = "Une erreur est survenue lors de l'enregistrement.";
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
            <span class="eyebrow">PROGRAMMES ACADÉMIQUES</span>
            <h1>Ajouter une filière</h1>
            <p>Créez une nouvelle filière dans CAMPUS360.</p>
        </div>

        <a href="liste.php" class="btn-reset">Retour à la liste</a>
    </div>

    <section class="content-card form-card">

        <div class="content-card-header">
            <div>
                <h2>Informations de la filière</h2>
                <p>Les champs marqués d'un astérisque sont obligatoires.</p>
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
                <div class="form-group full-width">
                    <label>Nom de la filière *</label>
                    <input type="text" name="nom" required placeholder="Ex: Génie Logiciel"
                           value="<?= htmlspecialchars($nom) ?>">
                </div>

                <div class="form-group full-width">
                    <label>Description</label>
                    <textarea name="description" rows="4" placeholder="Présentation du programme..."><?= htmlspecialchars($description) ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                <a href="liste.php" class="btn-reset">Annuler</a>
                <button type="submit" class="btn-primary">Enregistrer la filière</button>
            </div>
        </form>

    </section>

</main>

<?php include '../includes/footer.php'; ?>
