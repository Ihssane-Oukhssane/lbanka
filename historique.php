<?php
session_start();
require_once "config.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];

/* --- Handle delete (same page, no extra file) --- */
if (isset($_GET['action'], $_GET['id']) && $_GET['action'] === 'delete') {
    $id = (int)$_GET['id'];

    // Only delete your own cheque
    $stmt = $pdo->prepare("SELECT image_path FROM cheque WHERE id_cheque=? AND id_utilisateur=?");
    $stmt->execute([$id, $user_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $pdo->prepare("DELETE FROM cheque WHERE id_cheque=? AND id_utilisateur=?")->execute([$id, $user_id]);
        // remove image file if exists
        if (!empty($row['image_path']) && is_file($row['image_path'])) { @unlink($row['image_path']); }
    }

    // back to list (preserve sort option if any)
    $tri = isset($_GET['tri']) && $_GET['tri']==='asc' ? 'asc' : 'desc';
    header("Location: historique.php?tri=".$tri);
    exit;
}

/* --- Sorting --- */
$order = "DESC"; // default newest -> oldest
if (isset($_GET['tri']) && $_GET['tri'] === "asc") { $order = "ASC"; }

/* --- Fetch user's cheques --- */
$sql = "SELECT id_cheque, numero_cheque, montant, beneficiaire, lieu_redaction, date_emission, image_path
        FROM cheque
        WHERE id_utilisateur = ?
        ORDER BY date_emission $order";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$cheques = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8" />
<title>Historique des chèques</title>
<link rel="stylesheet" href="css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    h1 { margin:0 0 20px; }
    .triage { margin-bottom:20px; }

    /* Cards */
    .grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(260px, 1fr)); gap:16px; }
    .cheque-card { background:#fff; border-radius:10px; padding:12px; box-shadow:0 2px 6px rgba(0,0,0,.08); }
    .cheque-card h3 { margin:0 0 8px; font-size:18px; }
    .cheque-meta { font-size:14px; color:#555; line-height:1.4; }
    .cheque-actions { margin-top:10px; display:flex; gap:8px; }
    .btn { border:0; border-radius:6px; padding:8px 10px; cursor:pointer; color:#fff; }
    .btn-options { background:#1abc9c; }

    /* Popup */
    .overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.5); z-index:999; }
    .popup { display:none; position:fixed; top:50%; left:50%; transform:translate(-50%,-50%); background:#fff;
             padding:20px; border-radius:10px; box-shadow:0 10px 30px rgba(0,0,0,.2); z-index:1000; width:320px; }
    .popup h4 { margin:0 0 12px; }
    .popup .popup-buttons { display:flex; flex-direction:column; gap:8px; }
    .popup .view { background:#2ecc71; }
    .popup .print { background:#3498db; }
    .popup .delete { background:#e74c3c; }
    .popup .close { background:#7f8c8d; }
</style>

</head>
<body>
<div class="container">
    <!-- Sidebar -->
    <nav class="sidebar">
        <ul>
            <li><a href="profil.php"><i class="fas fa-user"></i><span>Profil</span></a></li>
            <li><a href="cheques.php"><i class="fas fa-money-check"></i><span>Chèques</span></a></li>
            <li><a href="historique.php" class="active"><i class="fas fa-history"></i><span>Historique</span></a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i><span>Déconnexion</span></a></li>
        </ul>
    </nav>

    <!-- Contenu -->
    <div class="content">
        <h1>Historique des chèques</h1>

        <!-- Triage -->
        <div class="triage">
            <form method="get" action="">
                <label>Trier par date :</label>
                <select name="tri" onchange="this.form.submit()">
                    <option value="desc" <?= $order==='DESC'?'selected':'' ?>>Du plus récent au plus ancien</option>
                    <option value="asc"  <?= $order==='ASC' ?'selected':'' ?>>Du plus ancien au plus récent</option>
                </select>
            </form>
        </div>

        <!-- Liste des chèques -->
        <?php if ($cheques): ?>
            <div class="grid">
                <?php foreach ($cheques as $c): ?>
                    <div class="cheque-card"
                         data-id="<?= (int)$c['id_cheque'] ?>"
                         data-image="<?= htmlspecialchars($c['image_path'] ?? '', ENT_QUOTES) ?>"
                         data-numero="<?= htmlspecialchars($c['numero_cheque']) ?>">
                        <h3>Chèque n° <?= htmlspecialchars($c['numero_cheque']) ?></h3>
                        <div class="cheque-meta">
                            <div>Montant : <?= htmlspecialchars($c['montant']) ?> MAD</div>
                            <div>Bénéficiaire : <?= htmlspecialchars($c['beneficiaire']) ?></div>
                            <div>Lieu : <?= htmlspecialchars($c['lieu_redaction']) ?></div>
                            <div>Date émission : <?= htmlspecialchars($c['date_emission']) ?></div>
                        </div>
                        <div class="cheque-actions">
                            <button class="btn btn-options">Options</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p>Aucun chèque trouvé.</p>
        <?php endif; ?>
    </div>
</div>

<!-- Overlay + Popup -->
<div class="overlay" id="overlay"></div>
<div class="popup" id="popup">
    <h4 id="popup-title">Options du chèque</h4>
    <div class="popup-buttons">
        <button class="btn view"  id="btn-view">Voir</button>
        <button class="btn print" id="btn-print">Imprimer</button>
        <button class="btn delete" id="btn-delete">Supprimer</button>
        <button class="btn close" onclick="closePopup()">Fermer</button>
    </div>
</div>

<script>
let currentId = null;
let currentImage = '';

function openPopup(cardEl) {
    currentId = cardEl.dataset.id;
    currentImage = cardEl.dataset.image || '';
    const num = cardEl.dataset.numero || '';
    document.getElementById('popup-title').textContent = 'Options du chèque ' + (num ? ('#' + num) : '');
    document.getElementById('overlay').style.display = 'block';
    document.getElementById('popup').style.display = 'block';
}

function closePopup() {
    currentId = null;
    currentImage = '';
    document.getElementById('overlay').style.display = 'none';
    document.getElementById('popup').style.display = 'none';
}

// Open popup when clicking "Options"
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('btn-options')) {
        const card = e.target.closest('.cheque-card');
        if (card) openPopup(card);
    }
});

// View
document.getElementById('btn-view').addEventListener('click', function() {
    if (!currentImage) { alert("Aucune image enregistrée pour ce chèque."); return; }
    window.open(currentImage, '_blank');
});

// Print
document.getElementById('btn-print').addEventListener('click', function() {
    if (!currentImage) { alert("Aucune image enregistrée pour ce chèque."); return; }
    const w = window.open(currentImage, '_blank');
    if (w) { w.onload = () => w.print(); }
});

// Delete (same page, no extra file)
document.getElementById('btn-delete').addEventListener('click', function() {
    if (!currentId) return;
    if (confirm("Voulez-vous vraiment supprimer ce chèque ?")) {
        // keep current sort param if any
        const params = new URLSearchParams(window.location.search);
        const tri = params.get('tri') || 'desc';
        window.location.href = `historique.php?action=delete&id=${encodeURIComponent(currentId)}&tri=${encodeURIComponent(tri)}`;
    }
});

// Close when clicking overlay
document.getElementById('overlay').addEventListener('click', closePopup);
</script>

</body>
</html>
