
<?php

session_start();

require_once 'connexion.php';

$message = "";
$phone = "";

$success = $_SESSION['success'] ?? '';

unset($_SESSION['success']);

if (isset($_SESSION['member_id'])) {

    header("Location: member.php");
    exit();

}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $phone = trim($_POST['phone'] ?? '');
    $passwd = $_POST['passwd'] ?? '';
    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {

        $message = "Requête invalide.";

    } elseif (empty($phone) || empty($passwd)) {

        $message = "Veuillez remplir tous les champs.";

    } else {

        $sql = "SELECT * FROM member WHERE phone = ?";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([$phone]);

        $member = $stmt->fetch();

        if (
            $member &&
            password_verify($passwd, $member['passwd'])
        ) {

            session_regenerate_id(true);

            $_SESSION['member_id'] = $member['id'];

            $_SESSION['member_name'] = $member['name'];

            $_SESSION['csrf_token'] =
                bin2hex(random_bytes(32));

            header("Location: member.php");
            exit();

        } else {

            $message = "Téléphone ou mot de passe incorrect.";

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

    <title>Connexion - Gestion des membres</title>
    <link rel="icon" type="logo_bleu.png" href="logo_bleu.png">
    <link rel="apple-touch-icon" href="logo_bleu.png">

    <link rel="stylesheet" href="style.css">

</head>

<body class="auth-page">

    <main class="auth-container login-container">

        <div class="card">

            <div class="brand">
                <img src="logo.png" alt="Logo">
            </div>

            <h1>Connexion</h1>

            <p class="subtitle">
                Connectez-vous à votre espace membre.
            </p>

            <?php if (!empty($success)): ?>

                <div class="alert success">
                    <?= htmlspecialchars($success) ?>
                </div>

            <?php endif; ?>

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

                    <label for="phone">Téléphone</label>

                    <input type="tel"
                           id="phone"
                           name="phone"
                           placeholder="Votre numéro de téléphone"
                           value="<?= htmlspecialchars($phone) ?>"
                           autocomplete="username"
                           required>

                </div>

                <div class="form-group">

                    <label for="passwd">Mot de passe</label>

                    <input type="password"
                           id="passwd"
                           name="passwd"
                           autocomplete="current-password"
                           placeholder="Votre mot de passe"
                           required>

                </div>

                <button type="submit" class="btn btn-primary">
                    Connexion
                </button>

            </form>

            <p class="auth-footer">

                Vous n'avez pas encore de compte ?

                <a href="signup.php">S'inscrire</a>

            </p>

        </div>

    </main>

</body>

</html>
