<?php
include 'config.php';
$banques = $pdo->query("SELECT id_banque, nom_banque FROM Banque WHERE id_banque IN (21,22,23,24,25,26,27,29)")->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Inscription - Lbanka</title>
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="container">
  <nav class="sidebar">
    <ul>
      <li><a href="index.html"><i class="fas fa-home"></i><span>Accueil</span></a></li>
      <li><a href="register.php"><i class="fas fa-user-plus"></i><span>Inscription</span></a></li>
      <li><a href="login.php"><i class="fas fa-sign-in-alt"></i><span>Connexion</span></a></li>
    </ul>
  </nav>

  <main class="content">
    <div class="form-container">
      <h2>Créer un compte</h2>
      <?php if (isset($_GET['erreur'])): ?>
        <div class="form-errors"><?= htmlspecialchars($_GET['erreur']) ?></div>
      <?php endif; ?>

      <form action="register_handler.php" method="POST" id="registerForm">
        <input type="text" name="nom" placeholder="Nom" required>
        <input type="text" name="prenom" placeholder="Prénom" required>
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="mot_de_passe" placeholder="Mot de passe" required>
        <input type="text" name="telephone" placeholder="Téléphone">
        <input type="text" name="adresse" placeholder="Adresse">
        <input type="text" name="ville" placeholder="Ville">
        <input type="text" name="code_postal" placeholder="Code Postal">
        <input type="text" name="pays" placeholder="Pays" value="Maroc">

        <div id="comptes-container">
          <div class="compte-group" id="compte-0">
            <span class="close-btn" onclick="supprimerCompte(0)">&times;</span>
            <label>Numéro de compte :</label>
            <input type="text" name="comptes[0][numero]" placeholder="Ex : MA64..." required>

            <label>Banque :</label>
            <select name="comptes[0][banque]" required>
              <option value="">-- Sélectionner une banque --</option>
              <?php foreach ($banques as $b): ?>
                <option value="<?= $b['id_banque'] ?>"><?= htmlspecialchars($b['nom_banque']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <button type="button" class="add-compte-btn" onclick="ajouterCompte()">+ Ajouter un autre compte</button>
        <button type="submit">S'inscrire</button>
      </form>
    </div>
  </main>
</div>

<script>
let compteIndex = 1;

function ajouterCompte() {
  const container = document.getElementById('comptes-container');
  const div = document.createElement('div');
  div.className = 'compte-group';
  div.id = `compte-${compteIndex}`;
  div.innerHTML = `
    <span class="close-btn" onclick="supprimerCompte(${compteIndex})">&times;</span>
    <label>Numéro de compte :</label>
    <input type="text" name="comptes[${compteIndex}][numero]" placeholder="Ex : MA64..." required>
    <label>Banque :</label>
    <select name="comptes[${compteIndex}][banque]" required>
      <option value="">-- Sélectionner une banque --</option>
      <?php foreach ($banques as $b): ?>
        <option value="<?= $b['id_banque'] ?>"><?= htmlspecialchars($b['nom_banque']) ?></option>
      <?php endforeach; ?>
    </select>
  `;
  container.appendChild(div);
  compteIndex++;
}

function supprimerCompte(index) {
  const element = document.getElementById(`compte-${index}`);
  if (element) element.remove();
}
</script>
</body>
</html>
