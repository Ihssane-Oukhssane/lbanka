<?php
session_start();
include 'config.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $required = ['nom', 'prenom', 'email', 'mot_de_passe'];
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            header("Location: register.php?erreur=❌ Tous les champs obligatoires doivent être remplis.");
            exit;
        }
    }

    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $email = trim($_POST['email']);
    $mot_de_passe = password_hash($_POST['mot_de_passe'], PASSWORD_BCRYPT);
    $telephone = $_POST['telephone'] ?? '';
    $adresse = $_POST['adresse'] ?? '';
    $ville = $_POST['ville'] ?? '';
    $code_postal = $_POST['code_postal'] ?? '';
    $pays = $_POST['pays'] ?? 'Maroc';

    try {
        // Vérifier si l'email existe déjà
        $checkEmail = $pdo->prepare("SELECT id_utilisateur FROM Utilisateur WHERE email = ?");
        $checkEmail->execute([$email]);
        if ($checkEmail->fetch()) {
            header("Location: register.php?erreur=❌ Cet email est déjà utilisé.");
            exit;
        }

        // Insérer le nouvel utilisateur
        $stmt = $pdo->prepare("INSERT INTO Utilisateur 
            (nom, prenom, email, mot_de_passe, telephone, adresse, ville, code_postal, pays) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$nom, $prenom, $email, $mot_de_passe, $telephone, $adresse, $ville, $code_postal, $pays]);

        $id_utilisateur = $pdo->lastInsertId();

        // Ajouter les comptes bancaires
        if (!empty($_POST['comptes'])) {
            foreach ($_POST['comptes'] as $compte) {
                if (!empty($compte['numero']) && !empty($compte['banque'])) {
                    $stmt = $pdo->prepare("INSERT INTO CompteBancaire 
                        (numero_compte, id_utilisateur, id_banque, type_compte) 
                        VALUES (?, ?, ?, 'courant')");
                    $stmt->execute([$compte['numero'], $id_utilisateur, $compte['banque']]);
                }
            }
        }

        $user_id = $pdo->lastInsertId(); // récupère l'id AUTO_INCREMENT
        $_SESSION['user_id'] = $user_id;
        $_SESSION['email'] = $email;
        $_SESSION['nom'] = $nom;
        $_SESSION['prenom'] = $prenom;

        // Redirection vers profil
        header("Location: profil.php");
        exit();
    } catch (PDOException $e) {
        header("Location: register.php?erreur=❌ Erreur lors de l'inscription.");
        exit;
    }
} else {
    header("Location: register.php");
    exit;
}
