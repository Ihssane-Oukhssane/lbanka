<?php
session_start();
require 'config.php'; // connexion PDO

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Utiliser $pdo au lieu de $conn
$stmt = $pdo->prepare("SELECT * FROM utilisateur WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Profil utilisateur - Lbanka</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .message { padding:10px; margin:10px 0; border-radius:5px; text-align:center; }
        .message.success { background:#d4edda; color:#155724; }
        .message.error { background:#f8d7da; color:#721c24; }
        .compte-card { background:#f8f9fa; padding:15px; margin:10px 0; border-radius:5px; border-left:4px solid #007bff; }
        .profile-header img { width:150px; height:150px; border-radius:50%; object-fit:cover; }
        .edit-mode input:not([disabled]) { background:#fff; border:1px solid #007bff; }
    </style>
</head>
<body>
<div class="container">
    <nav class="sidebar">
        <ul>
            <li><a href="profil.php" class="active"><i class="fas fa-user"></i><span>Profil</span></a></li>
            <li><a href="cheques.php"><i class="fas fa-money-check"></i><span>Chèques</span></a></li>
            <li><a href="historique.php"><i class="fas fa-history"></i><span>Historique</span></a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i><span>Déconnexion</span></a></li>
        </ul>
    </nav>

    <main class="content">
        <div class="profile-container" id="profileBox">
            <div class="profile-header">
    
                <h1><?= htmlspecialchars($user['nom']) . ' ' . htmlspecialchars($user['prenom']) ?></h1>
                <p>Inscrit depuis le <?= date('d/m/Y', strtotime($user['date_inscription'])) ?></p>
            </div>

            <form method="POST" enctype="multipart/form-data" class="profile-info">
                <label>Email</label>
                <input type="email" value="<?= htmlspecialchars($user['email']) ?>" disabled>

                <label>Téléphone</label>
                <input type="text" name="telephone" value="<?= htmlspecialchars($user['telephone'] ?? '') ?>" disabled>

                <label>Adresse</label>
                <input type="text" name="adresse" value="<?= htmlspecialchars($user['adresse'] ?? '') ?>" disabled>

                <label>Ville</label>
                <input type="text" name="ville" value="<?= htmlspecialchars($user['ville'] ?? '') ?>" disabled>

                <label>Code Postal</label>
                <input type="text" name="code_postal" value="<?= htmlspecialchars($user['code_postal'] ?? '') ?>" disabled>

                <label>Pays</label>
                <input type="text" name="pays" value="<?= htmlspecialchars($user['pays'] ?? 'Maroc') ?>" disabled>


                <input type="hidden" name="update_info" value="1">

                <div class="profile-actions">
                    <button type="button" class="edit-btn" onclick="enableEditing()">
                        <i class="fas fa-edit"></i> Modifier mes informations
                    </button>
                    <button type="submit" class="save-btn" style="display:none;">
                        <i class="fas fa-save"></i> Enregistrer les modifications
                    </button>
                    <a href="changer_mot_de_passe.php" class="password-btn">
                        <i class="fas fa-key"></i> Changer mon mot de passe
                    </a>
                    
                </div>
            </form>

            <?php if (!empty($comptes)): ?>
                <div class="comptes-section">
                    <h3>Mes comptes bancaires</h3>
                    <?php foreach ($comptes as $compte): ?>
                        <div class="compte-card">
                            <strong>Compte:</strong> <?= htmlspecialchars($compte['numero_compte']) ?><br>
                            <strong>Banque:</strong> <?= htmlspecialchars($compte['nom_banque']) ?><br>
                            <strong>Type:</strong> <?= htmlspecialchars($compte['type_compte']) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<script>
function enableEditing() {
  const inputs = document.querySelectorAll('.profile-info input:not([type="file"]):not([type="email"]):not([type="hidden"])');
  const editBtn = document.querySelector('.edit-btn');
  const saveBtn = document.querySelector('.save-btn');
  inputs.forEach(input => {
    input.removeAttribute('disabled');
    input.style.backgroundColor = '#fff';
    input.style.border = '1px solid #007bff';
  });
  editBtn.style.display = 'none';
  saveBtn.style.display = 'inline-block';
}
function toggleDarkMode() {
  document.body.classList.toggle('dark-mode');
  localStorage.setItem('darkMode', document.body.classList.contains('dark-mode'));
}
if (localStorage.getItem('darkMode') === 'true') {
  document.body.classList.add('dark-mode');
}
</script>
</body>
</html>
