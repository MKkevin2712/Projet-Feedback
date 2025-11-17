<?php
session_start();
require 'config.php'; 

// --- 1. SÉCURITÉ : VÉRIFICATION DE LA CONNEXION ---
// Redirige si l'utilisateur n'est pas connecté ou n'est pas un étudiant.
if (!isset($_SESSION['logged_in']) || $_SESSION['user_role'] !== 'etudiant') {
    header("Location: login_user.php?redirect=1");
    exit;
}

$etudiant_id = $_SESSION['user_id'];
$etudiant_email = $_SESSION['user_email'];

// --- 2. RÉCUPÉRATION DES INFORMATIONS DE L'ÉTUDIANT ---
$stmt_info = $pdo->prepare("
    SELECT E.nom_prenom, E.email, C.nom_classe, E.first_login
    FROM ETUDIANT E
    JOIN CLASSE C ON E.id_classe = C.id_classe
    WHERE E.etudiant_id = ?
");
$stmt_info->execute([$etudiant_id]);
$etudiant_info = $stmt_info->fetch();

if (!$etudiant_info) {
    session_destroy();
    die("Erreur: Profil étudiant introuvable.");
}

// --- 3. GESTION DES MODIFICATIONS (OPTIONNEL) ---
$update_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_info'])) {
    $new_nom = $_POST['new_nom'] ?? '';
    // NOTE: La modification de l'email est plus complexe et nécessite une re-validation/re-connexion. 
    // Pour l'exemple, nous mettons à jour uniquement le nom.
    
    if (!empty($new_nom)) {
        try {
            $stmt_update = $pdo->prepare("UPDATE ETUDIANT SET nom_prenom = ? WHERE etudiant_id = ?");
            $stmt_update->execute([$new_nom, $etudiant_id]);
            $update_message = '<p style="color: green;">Vos informations ont été mises à jour avec succès.</p>';
            // Recharger les informations après mise à jour
            $etudiant_info['nom_prenom'] = $new_nom;
        } catch (\PDOException $e) {
            $update_message = '<p style="color: red;">Erreur lors de la mise à jour : ' . $e->getMessage() . '</p>';
        }
    }
}


// --- 4. RÉCUPÉRATION DES FEEDBACKS ENVOYÉS ---
$stmt_envoyes = $pdo->prepare("
    SELECT 
        F.clarite, F.rythme, F.qualite_formateur, F.qualite_support, F.commentaire, 
        M.nom_module, F.date_seance
    FROM FEEDBACK F
    JOIN MODULE M ON F.module_id = M.module_id
    WHERE F.etudiant_id = ?
    ORDER BY F.date_seance DESC
");
$stmt_envoyes->execute([$etudiant_id]);
$feedbacks_envoyes = $stmt_envoyes->fetchAll();


// --- 5. RÉCUPÉRATION DES FEEDBACKS EN COURS (Modules éligibles) ---
// Définition de l'éligibilité : Modules terminés (date_seance <= aujourd'hui), 
// non encore évalués par cet étudiant.
$sql_en_cours = "
    SELECT 
        M.module_id, M.nom_module, C.nom_classe
    FROM 
        MODULE M
    JOIN CLASSE C ON M.id_classe = C.id_classe
    LEFT JOIN FEEDBACK F ON M.module_id = F.module_id AND F.etudiant_id = ?
    WHERE 
        F.feedback_id IS NULL -- L'étudiant n'a pas encore soumis de feedback pour ce module
        AND M.id_classe = ? -- Optionnel: Si l'on suppose que les modules éligibles sont ceux de sa propre classe
    ORDER BY M.nom_module
";
$stmt_en_cours = $pdo->prepare($sql_en_cours);
$stmt_en_cours->execute([$etudiant_id, $etudiant_info['id_classe']]); 
$feedbacks_en_cours = $stmt_en_cours->fetchAll();

// --- Fonction Utilitaire ---
function display_stars($score) {
    $stars = '';
    $full_stars = round($score); 
    for ($i = 1; $i <= 5; $i++) {
        $stars .= ($i <= $full_stars) ? '★' : '☆';
    }
    return $stars;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Espace Étudiant - <?php echo htmlspecialchars($etudiant_info['nom_prenom']); ?></title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f7f6; padding: 20px; }
        .container { max-width: 1000px; margin: auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1); }
        h2 { color: #007bff; border-bottom: 2px solid #007bff; padding-bottom: 5px; margin-top: 30px; }
        .logout-btn { float: right; padding: 8px 15px; background-color: #dc3545; color: white; border: none; border-radius: 4px; text-decoration: none; }
        .info-card, .feedbacks-section { border: 1px solid #ddd; padding: 15px; border-radius: 6px; margin-top: 15px; }
        .info-card p, .info-card form { margin: 5px 0; }
        .info-card input[type="text"], .info-card button { padding: 8px; margin-right: 10px; }
        .rating { color: gold; }
        .table-module { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .table-module th, .table-module td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        .alert-error { background-color: #f8d7da; color: #721c24; padding: 10px; border-radius: 4px; }
        .alert-info { background-color: #d1ecf1; color: #0c5460; padding: 10px; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Espace Étudiant</h1>
        <a href="logout_user.php" class="logout-btn">Déconnexion</a>
        
        <?php if ($etudiant_info['first_login']): ?>
            <div class="alert-error">
                ⚠ **IMPORTANT :** C'est votre première connexion. [cite_start]Veuillez **<a href="change_password.php">changer votre mot de passe</a>** immédiatement pour des raisons de sécurité (recommandation CNIL)[cite: 251].
            </div>
        <?php endif; ?>

        [cite_start]<h2>Mes Informations [cite: 189]</h2>
        <div class="info-card">
            <?php echo $update_message; ?>
            <p><strong>Nom :</strong> <?php echo htmlspecialchars($etudiant_info['nom_prenom']); ?></p>
            <p><strong>Email :</strong> <?php echo htmlspecialchars($etudiant_info['email']); ?></p>
            <p><strong>Classe :</strong> <?php echo htmlspecialchars($etudiant_info['nom_classe']); ?></p>
            <p>
                <button onclick="document.getElementById('edit-form').style.display='block'">Modifier le Nom</button>
                <a href="change_password.php"><button style="background-color: #007bff;">Changer le Mot de Passe</button></a>
            </p>

            <form id="edit-form" method="POST" style="display: none; margin-top: 15px;">
                <input type="text" name="new_nom" placeholder="Nouveau Nom et Prénom" required 
                       value="<?php echo htmlspecialchars($etudiant_info['nom_prenom']); ?>">
                <button type="submit" name="update_info">Enregistrer</button>
            </form>
        </div>
        
        [cite_start]<h2>Feedbacks en Cours / Éligibles [cite: 196]</h2>
        <p class="alert-info">Ces modules n'ont pas encore été évalués par vous. La soumission est ouverte le jour du cours.</p>
        
        <?php if (count($feedbacks_en_cours) > 0): ?>
        <table class="table-module">
            <thead>
                <tr><th>Module</th><th>Classe</th><th>Action</th></tr>
            </thead>
            <tbody>
                <?php foreach ($feedbacks_en_cours as $module): ?>
                <tr>
                    <td><?php echo htmlspecialchars($module['nom_module']); ?></td>
                    <td><?php echo htmlspecialchars($module['nom_classe']); ?></td>
                    <td>
                        <a href="formulaire.html?module=<?php echo urlencode($module['nom_module']); ?>&classe=<?php echo urlencode($module['nom_classe']); ?>">
                            <button style="background-color: #28aa45;">Donner le Feedback</button>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <p>✅ Aucun feedback en cours. Vous avez tout soumis !</p>
        <?php endif; ?>

        [cite_start]<h2>Mes Feedbacks Envoyés [cite: 193]</h2>
        
        <?php if (count($feedbacks_envoyes) > 0): ?>
        <table class="table-module">
            <thead>
                <tr><th>Module</th><th>Séance</th><th>Clarté</th><th>Qualité</th><th>Commentaire</th></tr>
            </thead>
            <tbody>
                <?php foreach ($feedbacks_envoyes as $feedback): ?>
                <tr>
                    <td><?php echo htmlspecialchars($feedback['nom_module']); ?></td>
                    <td><?php echo date('d/m/Y', strtotime($feedback['date_seance'])); ?></td>
                    <td class="rating"><?php echo display_stars(($feedback['clarite'] + $feedback['rythme']) / 2); ?></td>
                    <td class="rating"><?php echo display_stars(($feedback['qualite_formateur'] + $feedback['qualite_support']) / 2); ?></td>
                    <td><?php echo htmlspecialchars($feedback['commentaire'] ?? 'N/A'); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <p>Aucun feedback trouvé.</p>
        <?php endif; ?>

    </div>
</body>
</html>