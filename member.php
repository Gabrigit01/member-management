
<?php

session_start();

require_once 'connexion.php';


if (!isset($_SESSION['member_id'])) {

    header("Location: login.php");
    exit();

}


$stmt = $pdo->prepare(
    "SELECT id, name FROM member WHERE id = ?"
);

$stmt->execute([$_SESSION['member_id']]);

$currentMember = $stmt->fetch();

if (!$currentMember) {

    session_destroy();

    header("Location: login.php");
    exit();

}

$_SESSION['member_name'] = $currentMember['name'];

if (empty($_SESSION['csrf_token'])) {

    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

}

$message = $_SESSION['success'] ?? '';

unset($_SESSION['success']);

$error = "";

$editMember = null;
$deleteMember = null;


if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST['action'] ?? '';

    $token = $_POST['csrf_token'] ?? '';

    $id = filter_var(
        $_POST['id'] ?? '',
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    );

    if (!hash_equals($_SESSION['csrf_token'], $token)) {

        $error = "Requête invalide.";

    } elseif (!$id) {

        $error = "Identifiant invalide.";

    } elseif ($action === "update") {

        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $mail = trim($_POST['mail'] ?? '');

        $editMember = [
            'id' => $id,
            'name' => $name,
            'phone' => $phone,
            'mail' => $mail
        ];

        if (
            empty($name) ||
            empty($phone) ||
            empty($mail)
        ) {

            $error = "Veuillez remplir tous les champs.";

        } elseif (!filter_var($mail, FILTER_VALIDATE_EMAIL)) {

            $error = "Adresse électronique invalide.";

        } elseif (
            mb_strlen($name) > 100 ||
            strlen($mail) > 150
        ) {

            $error = "Certaines informations sont trop longues.";

        } elseif (!preg_match('/^\+?[0-9]{8,15}$/', $phone)) {

            $error = "Numéro de téléphone invalide.";

        } else {

            $sql = "SELECT id FROM member
                    WHERE phone = ? AND id != ?";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([$phone, $id]);

            if ($stmt->fetch()) {

                $error = "Ce téléphone est déjà utilisé.";

            } else {

                $sql = "UPDATE member
                        SET name = ?, phone = ?, mail = ?
                        WHERE id = ?";

                try {

                    $stmt = $pdo->prepare($sql);

                    $stmt->execute([
                        $name,
                        $phone,
                        $mail,
                        $id
                    ]);

                    if ($id === (int) $_SESSION['member_id']) {

                        $_SESSION['member_name'] = $name;

                    }

                    $_SESSION['success'] =
                        "Informations du membre mises à jour.";

                    header("Location: member.php");
                    exit();

                } catch (PDOException $e) {

                    $error = "Impossible de modifier le membre.";

                }
            }
        }

    } elseif ($action === "delete") {

        if ($id === (int) $_SESSION['member_id']) {

            $error = "Vous ne pouvez pas supprimer votre compte connecté.";

        } else {

            $sql = "DELETE FROM member WHERE id = ?";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([$id]);

            $_SESSION['success'] = $stmt->rowCount() > 0
                ? "Membre supprimé avec succès."
                : "Ce membre n'existe plus.";

            header("Location: member.php");
            exit();

        }

    } else {

        $error = "Action inconnue.";

    }
}


if (
    $_SERVER["REQUEST_METHOD"] === "GET" &&
    isset($_GET['edit'])
) {

    $id = filter_var(
        $_GET['edit'],
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    );

    if ($id) {

        $sql = "SELECT id, name, phone, mail
                FROM member WHERE id = ?";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([$id]);

        $editMember = $stmt->fetch();

    }

    if (!$editMember) {

        $error = "Membre introuvable.";

    }
}


if (
    $_SERVER["REQUEST_METHOD"] === "GET" &&
    isset($_GET['delete'])
) {

    $id = filter_var(
        $_GET['delete'],
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    );

    if ($id && $id !== (int) $_SESSION['member_id']) {

        $stmt = $pdo->prepare(
            "SELECT id, name FROM member WHERE id = ?"
        );

        $stmt->execute([$id]);

        $deleteMember = $stmt->fetch();

        if (!$deleteMember) {

            $error = "Membre introuvable.";

        }

    } else {

        $error = "Suppression non autorisée.";

    }
}

$sql = "SELECT id, name, phone, mail
        FROM member
        ORDER BY id DESC";

$stmt = $pdo->query($sql);

$members = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Gestion des membres</title>
    <link rel="icon" type="logo_bleu.png" href="logo_bleu.png">
    <link rel="apple-touch-icon" href="logo_bleu.png">

    <link rel="stylesheet" href="style.css">

</head>

<body class="dashboard-page">

    <header class="navbar">

        <div class="navbar-content">

            <a href="member.php" class="logo">
                <img src="logo.png" alt="Logo">
            </a>

            <div class="user-info">

                <span>
                    <?= htmlspecialchars($_SESSION['member_name']) ?>
                </span>

                <form method="POST" action="logout.php">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                    <button class="btn btn-outline" type="submit">
                        Déconnexion
                    </button>

                </form>

            </div>

        </div>

    </header>

    <main class="dashboard-container">

        <div class="page-heading">

            <div>

                <h1>Gestion des membres</h1>

                <p class="subtitle">
                    Consultez et gérez les membres enregistrés.
                </p>

            </div>

            <a href="signup.php" class="btn btn-primary">
                Nouveau membre
            </a>

        </div>

        <div class="stat-card">

            <span>Nombre de membres</span>

            <strong><?= count($members) ?></strong>

            <small>Total des membres enregistrés</small>

        </div>

        <?php if (!empty($message)): ?>

            <div class="alert success">
                <?= htmlspecialchars($message) ?>
            </div>

        <?php endif; ?>

        <?php if (!empty($error)): ?>

            <div class="alert error">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>

        <?php if ($editMember): ?>

            <section class="card section-card">

                <h2>Formulaire de modification</h2>

                <p class="subtitle">
                    Modifiez les informations du membre.
                </p>

                <form method="POST" action="member.php">

                    <input type="hidden"
                           name="action"
                           value="update">

                    <input type="hidden"
                           name="id"
                           value="<?= (int) $editMember['id'] ?>">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                    <div class="form-group">

                        <label for="name">Nom et prénom</label>

                        <input type="text"
                               id="name"
                               name="name"
                               maxlength="100"
                               value="<?= htmlspecialchars($editMember['name']) ?>"
                               required>

                    </div>

                    <div class="form-row">

                        <div class="form-group">

                            <label for="phone">Téléphone</label>

                            <input type="tel"
                                   id="phone"
                                   name="phone"
                                   value="<?= htmlspecialchars($editMember['phone']) ?>"
                                   required>

                        </div>

                        <div class="form-group">

                            <label for="mail">Courriel</label>

                            <input type="email"
                                   id="mail"
                                   name="mail"
                                   maxlength="150"
                                   value="<?= htmlspecialchars($editMember['mail']) ?>"
                                   required>

                        </div>

                    </div>

                    <div class="form-actions">

                        <a href="member.php" class="btn btn-outline">
                            Annuler
                        </a>

                        <button type="submit" class="btn btn-primary">
                            Modifier
                        </button>

                    </div>

                </form>

            </section>

        <?php endif; ?>

        <?php if ($deleteMember): ?>

            <section class="card section-card danger-card">

                <h2>Confirmer la suppression</h2>

                <p>
                    Voulez-vous vraiment supprimer le membre
                    <strong>
                        <?= htmlspecialchars($deleteMember['name']) ?>
                    </strong> ?
                </p>

                <p class="subtitle">
                    Cette action est irréversible.
                </p>

                <form method="POST" action="member.php">

                    <input type="hidden"
                           name="action"
                           value="delete">

                    <input type="hidden"
                           name="id"
                           value="<?= (int) $deleteMember['id'] ?>">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                    <div class="form-actions">

                        <a href="member.php" class="btn btn-outline">
                            Annuler
                        </a>

                        <button type="submit" class="btn btn-danger">
                            Confirmer la suppression
                        </button>

                    </div>

                </form>

            </section>

        <?php endif; ?>

        <section class="card section-card">

            <h2>Liste des membres</h2>

            <p class="subtitle">
                Tous les comptes enregistrés dans la base de données.
            </p>

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>
                            <th>ID</th>
                            <th>Nom et prénom</th>
                            <th>Téléphone</th>
                            <th>Courriel</th>
                            <th>Actions</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if (empty($members)): ?>

                            <tr>
                                <td colspan="5">
                                    Aucun membre enregistré.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($members as $member): ?>

                                <tr>

                                    <td>
                                        <?= (int) $member['id'] ?>
                                    </td>

                                    <td>

                                        <?= htmlspecialchars($member['name']) ?>

                                        <?php if (
                                            (int) $member['id'] ===
                                            (int) $_SESSION['member_id']
                                        ): ?>

                                            <span class="tag">Vous</span>

                                        <?php endif; ?>

                                    </td>

                                    <td>
                                        <?= htmlspecialchars($member['phone']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($member['mail']) ?>
                                    </td>

                                    <td>

                                        <div class="table-actions">

                                            <a class="edit-link"
                                               href="member.php?edit=<?= (int) $member['id'] ?>">
                                                Modifier
                                            </a>

                                            <?php if (
                                                (int) $member['id'] !==
                                                (int) $_SESSION['member_id']
                                            ): ?>

                                                <a class="delete-link"
                                                   href="member.php?delete=<?= (int) $member['id'] ?>">
                                                    Supprimer
                                                </a>

                                            <?php endif; ?>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <footer class="footer">

            Projet académique — Programmation web

            <br>

            PHP · HTML · CSS · MySQL

        </footer>

    </main>

</body>

</html>
