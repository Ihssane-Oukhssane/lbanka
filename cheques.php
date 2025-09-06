<?php
session_start();
require_once 'config.php'; // connexion PDO

// Vérifications de base
if (!isset($_SESSION['user_id'])) {
    die("Vous devez être connecté pour émettre un chèque.");
}
$id_utilisateur = (int) $_SESSION['user_id'];

// Liste des banques autorisées
$banques_autorisees_ids = [21,22,23,24,25,26,27,29];
$banques = $pdo->query("
    SELECT id_banque, nom_banque 
    FROM Banque 
    WHERE id_banque IN (" . implode(',', $banques_autorisees_ids) . ")
")->fetchAll(PDO::FETCH_ASSOC);

// ✅ Récupérer les comptes bancaires de l’utilisateur connecté
$stmt = $pdo->prepare("
    SELECT c.id_compte, c.numero_compte, b.nom_banque
    FROM CompteBancaire c
    JOIN Banque b ON c.id_banque = b.id_banque
    WHERE c.id_utilisateur = ?
");
$stmt->execute([$id_utilisateur]);
$comptes_utilisateur = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- TRAITEMENT POST ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_banque = $_POST['id_banque'] ?? null;
    $montant = $_POST['montant'] ?? null;
    $date_emission = $_POST['date_emission'] ?? null;
    $date_encaissement = !empty($_POST['date_encaissement']) ? $_POST['date_encaissement'] : null;
    $etat = $_POST['etat'] ?? 'émis';
    $lieu = $_POST['lieu'] ?? '';
    $beneficiaire_nom = $_POST['beneficiaire'] ?? '';
    $numero_compte = $_POST['numero_compte'] ?? '';

    if (!$id_banque || !$montant || !$date_emission || !$beneficiaire_nom || !$numero_compte) {
        echo "<p style='color:red;'>Veuillez remplir tous les champs requis.</p>";
    } else {
        try {
            // Vérifie si le compte existe
            $stmt = $pdo->prepare("
                SELECT id_compte 
                FROM CompteBancaire 
                WHERE numero_compte = ? AND id_banque = ?
            ");
            $stmt->execute([$numero_compte, $id_banque]);
            $compte = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$compte) {
                echo "<p style='color:red;'>❌ Le compte n'existe pas dans la banque sélectionnée.</p>";
            } else {
                $id_compte = (int)$compte['id_compte'];
                $numero = 'CHQ' . str_pad((string)rand(1, 99999999), 8, '0', STR_PAD_LEFT);

                // Vérifie/crée bénéficiaire
                $stmt = $pdo->prepare("SELECT id_beneficiaire FROM Beneficiaire WHERE nom = ?");
                $stmt->execute([$beneficiaire_nom]);
                $benef = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$benef) {
                    $stmt = $pdo->prepare("
                        INSERT INTO Beneficiaire (nom, type, date_ajout, id_utilisateur, id_banque) 
                        VALUES (?, 'particulier', CURDATE(), ?, ?)
                    ");
                    $stmt->execute([$beneficiaire_nom, $id_utilisateur, $id_banque]);
                }

                // Insère le chèque
                $stmt = $pdo->prepare("
                    INSERT INTO Cheque 
                    (numero_cheque, montant, date_emission, date_encaissement, etat, beneficiaire, id_compte, lieu_redaction, id_utilisateur) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $numero, $montant, $date_emission, $date_encaissement,
                    $etat, $beneficiaire_nom, $id_compte, $lieu, $id_utilisateur
                ]);
                $id_cheque = $pdo->lastInsertId();

                // Génération d'image
                $webDir = 'images';
                $fullDir = __DIR__ . '/' . $webDir;
                if (!is_dir($fullDir)) {
                    @mkdir($fullDir, 0755, true);
                }

                $template = __DIR__ . "/images/cheque_" . intval($id_banque) . ".jpeg";
                $webImagePath = null;

                if (is_file($template) && function_exists('imagecreatefromjpeg')) {
                    $img = @imagecreatefromjpeg($template);
                    if ($img !== false) {
                        $black = imagecolorallocate($img, 0, 0, 0);
                        $font = __DIR__ . '/OpenSans.ttf';
                        imagettftext($img, 14, 0, 450, 50, $black, $font, $montant . ' DH');
                        imagettftext($img, 14, 0, 300, 125, $black, $font, $beneficiaire_nom);
                        imagettftext($img, 14, 0, 500, 150, $black, $font, $date_emission);
                        imagettftext($img, 14, 0, 300, 150, $black, $font, $lieu);
                        imagettftext($img, 14, 0, 300, 200, $black, $font, $numero_compte);

                        $webImagePath = $webDir . "/cheque_{$id_cheque}_" . time() . ".jpeg";
                        $fullImagePath = __DIR__ . '/' . $webImagePath;
                        imagejpeg($img, $fullImagePath, 90);
                        imagedestroy($img);
                    }
                }

                $stmt = $pdo->prepare("UPDATE Cheque SET image_path = ?, date_generation = NOW() WHERE id_cheque = ?");
                $stmt->execute([$webImagePath, $id_cheque]);

                // Popup succès
                $displayPath = $webImagePath ? htmlspecialchars($webImagePath, ENT_QUOTES) : '';
                echo "<div id='popup' style='position:fixed;inset:0;background:rgba(0,0,0,.6);display:flex;align-items:center;justify-content:center;z-index:9999;'>
                        <div style='background:#fff;padding:18px;border-radius:8px;text-align:center;max-width:360px;'>
                           <p>✅ Chèque généré avec succès.</p>";
                if ($displayPath) {
                    echo "<a href='{$displayPath}' target='_blank' style='display:inline-block;margin:6px;padding:8px 12px;background:#007bff;color:#fff;border-radius:6px;text-decoration:none;'>Voir</a>";
                    echo "<button onclick=\"(function(p){let w=window.open(p,'_blank'); w.onload=()=>w.print();})('{$displayPath}')\" style='margin:6px;padding:8px 12px;border:none;border-radius:6px;background:#28a745;color:#fff;cursor:pointer;'>Imprimer</button>";
                } else {
                    echo "<p style='color:orange;'>⚠️ Pas d'image générée — chèque enregistré uniquement.</p>";
                }
                echo "<button onclick=\"document.getElementById('popup').remove();\" style='margin:6px;padding:8px 12px;border:none;border-radius:6px;background:#dc3545;color:#fff;cursor:pointer;'>Fermer</button>
                        </div></div>";
            }
        } catch (PDOException $ex) {
            echo "<p style='color:red;'>Erreur SQL : " . htmlspecialchars($ex->getMessage()) . "</p>";
        }
    }
}
?>

<!-- === FORMULAIRE === -->
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Rédiger un chèque</title>
<link rel="stylesheet" href="css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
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
    
      <?php if (isset($_SESSION['user_id'])): ?>

      <?php endif; ?>
    </ul>
  </nav>

  <main class="content">
    <div class="form-container">
      <h2>Rédiger un chèque</h2>
      <form method="POST">
        <label>Banque :</label>
        <select name="id_banque" required>
          <option value="">-- Sélectionner --</option>
          <?php foreach ($banques as $b): ?>
            <option value="<?= (int)$b['id_banque'] ?>"><?= htmlspecialchars($b['nom_banque']) ?></option>
          <?php endforeach; ?>
        </select>

        <label>Montant :</label>
        <input type="number" name="montant" step="0.01" required>

        <label>Date d’émission :</label>
        <input type="date" name="date_emission" required>

        <label>Date d’encaissement (facultatif) :</label>
        <input type="date" name="date_encaissement">

        <label>Lieu de rédaction :</label>
        <input type="text" name="lieu" required>

        <label>État :</label>
        <select name="etat" required>
          <option value="émis">Émis</option>
          <option value="encaissé">Encaissé</option>
          <option value="annulé">Annulé</option>
          <option value="perdu">Perdu</option>
          <option value="en attente">En attente</option>
        </select>

        <label>Bénéficiaire :</label>
        <input type="text" name="beneficiaire" required>

        <label>Compte bancaire :</label>
        <?php if (!empty($comptes_utilisateur)): ?>
          <select name="numero_compte" required>
            <option value="">-- Choisir un de vos comptes --</option>
            <?php foreach ($comptes_utilisateur as $compte): ?>
              <option value="<?= htmlspecialchars($compte['numero_compte']) ?>">
                <?= htmlspecialchars($compte['numero_compte']) ?> - <?= htmlspecialchars($compte['nom_banque']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        <?php else: ?>
          <input type="text" name="numero_compte" placeholder="Ex : MA64..." required>
        <?php endif; ?>

        <button type="submit" name="submit">Ajouter le chèque</button>
      </form>
    </div>
  </main>
</div>
</body>
</html>
