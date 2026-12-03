<?php

require_once 'includes/auth.php';

if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if (($_GET['error'] ?? '') === 'desactive') {
    $error = "Votre session a été fermée car ce compte est désactivé.";
}

$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $mot_de_passe = $_POST['mot_de_passe'] ?? '';

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = "Jeton de sécurité invalide. Veuillez réessayer.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Adresse email invalide.";
    } else {
        $sql = "SELECT id, nom, email, mot_de_passe, role, actif FROM administrateurs WHERE email = :email LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'email' => $email,
        ]);

        $admin = $stmt->fetch();

        if ($admin && password_verify($mot_de_passe, $admin['mot_de_passe'])) {
            if ((int)$admin['actif'] !== 1) {
                $error = "Ce compte est désactivé. Contactez un super administrateur.";
                logActivity(
                    $pdo,
                    'Tentative de connexion refusée (compte désactivé)',
                    'utilisateur',
                    (int)$admin['id'],
                    'Email: ' . $admin['email'],
                    (int)$admin['id'],
                    $admin['nom'],
                    $admin['role']
                );
            } else {
                session_regenerate_id(true);

                $_SESSION['admin_id'] = (int)$admin['id'];
                $_SESSION['admin_nom'] = $admin['nom'];
                $_SESSION['admin_email'] = $admin['email'];
                $_SESSION['admin_role'] = $admin['role'];

                $pdo->prepare("UPDATE administrateurs SET derniere_connexion = NOW() WHERE id = ?")
                    ->execute([(int)$admin['id']]);

                logActivity($pdo, 'Connexion', 'utilisateur', (int)$admin['id'], 'Connexion à la plateforme');

                header('Location: dashboard.php');
                exit;
            }
        } else {
            $error = "Email ou mot de passe incorrect.";
        }
    }
}

?>
<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Connexion | CAMPUS360</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="/gestion-etudiants/assets/css/style.css">

    <style>

        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: linear-gradient(135deg, #0B1020, #172D56);
            padding: 20px;
        }

        .login-container {
            width: 100%;
            max-width: 430px;
            background: white;
            border-radius: 18px;
            padding: 40px;
            box-shadow: 0 25px 70px #00000040;
        }

        .login-brand {
            text-align: center;
            margin-bottom: 35px;
        }

        .login-logo {
            width: 60px;
            height: 60px;
            margin: auto;
            display: grid;
            place-items: center;
            border-radius: 17px;
            background: linear-gradient(135deg, #2563EB, #7C3AED);
            color: white;
            font-size: 30px;
            font-weight: 800;
        }

        .login-brand h1 {
            font-family: Manrope;
            margin-top: 15px;
            font-size: 25px;
        }

        .login-brand h1 span {
            color: #2563EB;
        }

        .login-brand p {
            color: #8992A5;
            font-size: 12px;
            margin-top: 7px;
        }

        .login-form h2 {
            font-size: 21px;
            margin-bottom: 8px;
        }

        .login-subtitle {
            color: #8992A5;
            font-size: 12px;
            margin-bottom: 27px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 9px;
        }

        .form-group input {
            width: 100%;
            padding: 14px;
            border: 1px solid #E5E7EB;
            border-radius: 9px;
            outline: none;
            font-family: inherit;
            transition: .2s;
        }

        .form-group input:focus {
            border-color: #2563EB;
            box-shadow: 0 0 0 3px #2563EB15;
        }

        .login-button {
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 9px;
            background: linear-gradient(90deg, #2563EB, #7C3AED);
            color: white;
            font-weight: 700;
            cursor: pointer;
            transition: .3s;
        }

        .login-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px #2563EB40;
        }

        .login-error {
            background: #FEF2F2;
            color: #DC2626;
            padding: 12px;
            border-radius: 8px;
            font-size: 12px;
            margin-bottom: 20px;
        }

        .login-footer {
            text-align: center;
            color: #8992A5;
            font-size: 10px;
            margin-top: 30px;
        }

    </style>

</head>

<body>

<div class="login-container">

    <div class="login-brand">

        <div class="login-logo">C</div>

        <h1>CAMPUS<span>360</span></h1>

        <p>ACADEMIC MANAGEMENT SYSTEM</p>

    </div>

    <div class="login-form">

        <h2>Bienvenue !</h2>

        <p class="login-subtitle">
            Connectez-vous à votre espace administrateur.
        </p>

        <?php if ($error): ?>

            <div class="login-error">

                <?= e($error) ?>

            </div>

        <?php endif; ?>

        <form method="POST">

            <?= csrfInput() ?>

            <div class="form-group">

                <label for="email">Adresse email</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="admin@campus360.com"
                    value="<?= e($email) ?>"
                    required
                    autocomplete="username"
                >

            </div>

            <div class="form-group">

                <label for="mot_de_passe">Mot de passe</label>

                <input
                    type="password"
                    id="mot_de_passe"
                    name="mot_de_passe"
                    placeholder="Votre mot de passe"
                    required
                    autocomplete="current-password"
                >

            </div>

            <button type="submit" class="login-button">

                Se connecter →

            </button>

        </form>

    </div>

    <div class="login-footer">

        © <?= date('Y') ?> CAMPUS360. Tous droits réservés.

    </div>

</div>

</body>

</html>
