
<?php

session_start();

require_once 'connexion.php';

$message = "";
$name = "";
$phone = "";
$mail = "";

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $mail = trim($_POST['mail'] ?? '');
    $passwd = $_POST['passwd'] ?? '';
    $confirm = $_POST['confirm_passwd'] ?? '';
    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {

        $message = "Requête invalide.";

    } elseif (
        empty($name) ||
        empty($phone) ||
        empty($mail) ||
        empty($passwd) ||
        empty($confirm)
    ) {

        $message = "Veuillez remplir tous les champs.";

    } elseif (!filter_var($mail, FILTER_VALIDATE_EMAIL)) {

        $message = "Adresse électronique invalide.";

    } elseif (
        mb_strlen($name) > 100 ||
        strlen($mail) > 150
    ) {

        $message = "Certaines informations sont trop longues.";

    } elseif (!preg_match('/^\+?[0-9]{8,15}$/', $phone)) {

        $message = "Numéro de téléphone invalide.";

    } elseif ($passwd !== $confirm) {

        $message = "Les mots de passe ne correspondent pas.";

    } elseif (strlen($passwd) < 8 || strlen($passwd) > 72) {

        $message = "Le mot de passe doit contenir entre 8 et 72 octets.";

    } else {

        $sql = "SELECT id FROM member WHERE phone = ?";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$phone]);

        if ($stmt->fetch()) {

            $message = "Ce numéro est déjà enregistré.";

        } else {

            $hashedPassword = password_hash(
                $passwd,
                PASSWORD_DEFAULT
            );

            $sql = "INSERT INTO member
                    (name, phone, mail, passwd)
                    VALUES (?, ?, ?, ?)";

            try {

                $stmt = $pdo->prepare($sql);

                $stmt->execute([
                    $name,
                    $phone,
                    $mail,
                    $hashedPassword
                ]);

                $_SESSION['success'] =
                    "Inscription réussie. Vous pouvez vous connecter.";

                header("Location: login.php");
                exit();

            } catch (PDOException $e) {

                $message = "Impossible d'enregistrer le membre.";

            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Inscription - Gestion des membres</title>
    <link rel="icon" type="logo_bleu.png" href="logo_bleu.png">
    <link rel="apple-touch-icon" href="logo_bleu.png">

    <link rel="stylesheet" href="style.css">
</head>

<body class="auth-page">

    <main class="auth-container">

        <div class="card">

            <div class="brand">
                <img src="logo.png" alt="Logo">
            </div>

            <h1>Formulaire d'inscription</h1>

            <p class="subtitle">
                Créez votre compte pour accéder à votre espace membre.
            </p>

            <?php if (!empty($message)): ?>

                <div class="alert error">
                    <?= htmlspecialchars($message) ?>
                </div>

            <?php endif; ?>

            <form method="POST">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                <div class="form-group">

                    <label for="name">Nom et prénom</label>

                    <input type="text"
                           id="name"
                           name="name"
                           maxlength="100"
                           placeholder="Votre nom complet"
                           value="<?= htmlspecialchars($name) ?>"
                           required>

                </div>

                <div class="form-row">

                    <div class="form-group">

                        <label for="phone">Téléphone</label>

                        <input type="tel"
                               id="phone"
                               name="phone"
                               placeholder="+229..."
                               value="<?= htmlspecialchars($phone) ?>"
                               required>

                    </div>

                    <div class="form-group">

                        <label for="mail">Courriel</label>

                        <input type="email"
                               id="mail"
                               name="mail"
                               maxlength="150"
                               placeholder="exemple@mail.com"
                               value="<?= htmlspecialchars($mail) ?>"
                               required>

                    </div>

                </div>

                <div class="form-row">

                    <div class="form-group">

                        <label for="passwd">Mot de passe</label>

                        <input type="password"
                               id="passwd"
                               name="passwd"
                               minlength="8"
                               autocomplete="new-password"
                               placeholder="8 caractères minimum"
                               required>

                    </div>

                    <div class="form-group">

                        <label for="confirm_passwd">
                            Confirmer le mot de passe
                        </label>

                        <input type="password"
                               id="confirm_passwd"
                               name="confirm_passwd"
                               autocomplete="new-password"
                               placeholder="Confirmation"
                               required>

                    </div>

                </div>

                <button type="submit" class="btn btn-primary">
                    Inscription
                </button>

            </form>

            <p class="auth-footer">

                Vous avez déjà un compte ?

                <a href="login.php">Se connecter</a>

            </p>

        </div>

    </main>

</body>

</html>
