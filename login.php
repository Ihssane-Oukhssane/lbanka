<?php
session_start();
require 'config.php'; // connexion PDO

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $mot_de_passe = $_POST['mot_de_passe'] ?? '';

    // Vérifier si l'utilisateur existe
    $stmt = $pdo->prepare("SELECT * FROM utilisateur WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($mot_de_passe, $user['mot_de_passe'])) {
        // Stocker en session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_nom'] = $user['nom'];
        $_SESSION['user_prenom'] = $user['prenom'];

        // Redirection vers profil
        header("Location: profil.php");
        exit;
    } else {
        $error = "Email ou mot de passe incorrect.";
    }
}
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion - Lbanka</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="container">
    <nav class="sidebar">
        <ul>
            <li><a href="index.html"><i class="fas fa-home"></i><span>Accueil</span></a></li>
            <li><a href="register.php"><i class="fas fa-user-plus"></i><span>Inscription</span></a></li>
            <li><a href="login.php" class="active"><i class="fas fa-sign-in-alt"></i><span>Connexion</span></a></li>
           
           
        </ul>
    </nav>

    <main class="content">
        <div class="form-container">
            <h2>Connexion à Lbanka</h2>
            <?php if (!empty($erreur)): ?>
                <div class="form-errors"><?= htmlspecialchars($erreur) ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="email" name="email" placeholder="Adresse e-mail" required>
                <input type="password" name="mot_de_passe" placeholder="Mot de passe" required>
                <button type="submit">Se connecter</button>
            </form>

            <p style="text-align:center; margin-top:12px;">
                Pas encore de compte ? <a href="register.php">S'inscrire</a>
            </p>
        </div>
    </main>
</div>
</body>
</html>
