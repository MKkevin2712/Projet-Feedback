<?php
session_start();
require 'config.php'; 

// --- 1. SÉCURITÉ : VÉRIFICATION DE LA CONNEXION ---
// Redirige si l'utilisateur n'est pas connecté ou n'est pas un formateur.
if (!isset($_SESSION['logged_in']) || $_SESSION['user_role'] !== 'formateur') {
    header("Location: login_user.php?redirect=1");
    exit;
}

$formateur_id = $_SESSION['user_id'];
$formateur_email = $_SESSION['user_email'];

// --- 2. GESTION DE LA SOUMISSION DU FEEDBACK FORMATEUR ---
$submission_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_class_feedback'])) {
    $module_id = (int)$_POST['module_id'];
    $classe_id = (int)$_POST['classe_id'];
    $qualite_travail = (int)$_POST['qualite_travail'];
    $niveau_participation = (int)$_POST['niveau_participation'];
    $commentaire_libre = $_POST['commentaire_libre'] ?? null;
    
    // Validation minimale
    if ($qualite_travail < 1 || $niveau_participation < 1) {
        $submission_message = '<p style="color: red;">Erreur : Les notes de travail et de participation sont obligatoires.</p>';
    } else {
        try {
            // Empêcher les doublons (Un formateur ne devrait soumettre qu'un feedback par Module/Classe)
            $stmt_check = $pdo->prepare("SELECT 1 FROM FEEDBACK_FORMATEUR WHERE formateur_id = ? AND module_id = ? AND classe_id = ?");
            $stmt_check->execute([$formateur_id, $module_id, $classe_id]);

            if ($stmt_check->rowCount() > 0) {
                 $submission_message = '<p style="color: red;">Erreur : Vous avez déjà soumis une évaluation pour cette combinaison Module/Classe.</p>';
            } else {
                $stmt_insert = $pdo->prepare("
                    INSERT INTO FEEDBACK_FORMATEUR (formateur_id, module_id, classe_id, qualite_travail, niveau_participation, commentaire_libre)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt_insert->execute([
                    $formateur_id, 
                    $module_id, 
                    $classe_id, 
                    $qualite_travail, 
                    $niveau_participation, 
                    $commentaire_libre
                ]);
                $submission_message = '<p style="color: green;">✅ Feedback de la classe soumis avec succès.</p>';
            }
        } catch (\PDOException $e) {
            $submission_message = '<p style="color: red;">Erreur BDD : La soumission a échoué. ' . $e->getMessage() . '</p>';
        }
    }
}


// --- 3. RÉCUPÉRATION DES MODULES ASSIGNÉS AU FORMATEUR ---
// Jointure pour obtenir les informations de module et de classe associées
$stmt_modules = $pdo->prepare("
    SELECT 
        M.module_id, 
        M.nom_module, 
        C.id_classe, 
        C.nom_classe
    FROM 
        MODULE M
    JOIN 
        CLASSE C ON M.id_classe = C.id_classe
    WHERE 
        M.formateur_id = ?
    ORDER BY C.nom_classe, M.nom_module
");
$stmt_modules->execute([$formateur_id]);
$modules_assigned = $stmt_modules->fetchAll();


// --- 4. VÉRIFICATION DU STATUT DE SOUMISSION POUR CHAQUE MODULE/CLASSE ---
foreach ($modules_assigned as &$module) {
    // Vérifie si le feedback formateur a déjà été soumis pour ce module et cette classe
    $stmt_status = $pdo->prepare("
        SELECT 1 
        FROM FEEDBACK_FORMATEUR 
        WHERE formateur_id = ? AND module_id = ? AND classe_id = ?
    ");
    $stmt_status->execute([$formateur_id, $module['module_id'], $module['id_classe']]);
    $module['feedback_submitted'] = ($stmt_status->rowCount() > 0);
    
    // NOTE: Dans une application réelle, la date du cours (M.date_cours) serait utilisée 
    // pour déterminer si le module est "terminé" avant de demander le feedback.
    // Pour ce TP, nous considérons tous les modules assignés comme éligibles.
}
unset($module); // Détache la référence après la boucle


// --- Fonction Utilitaire ---
function display_stars_formateur($score) {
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
    <title>Espace Formateur - Tableau de Bord</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f7f6; padding: 20px; }
        .container { max-width: 1200px; margin: auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1); }
        h1 { color: #007bff; border-bottom: 2px solid #007bff; padding-bottom: 10px; margin-bottom: 20px; }
        h2 { color: #333; margin-top: 30px; }
        .logout-btn { float: right; padding: 8px 15px; background-color: #dc3545; color: white; border: none; border-radius: 4px; text-decoration: none; }
        .module-list { list-style: none; padding: 0; }
        .module-item { border: 1px solid #ddd; padding: 15px; margin-bottom: 10px; border-radius: 6px; background: #fafafa; display: flex; justify-content: space-between; align-items: center; }
        .module-info { flex-grow: 1; }
        .status-button, .action-button { padding: 8px 12px; margin-left: 10px; border: none; border-radius: 4px; cursor: pointer; }
        .status-submitted { background-color: #d4edda; color: #155724; }
        .status-pending { background-color: #fff3cd; color: #856404; }
        .btn-open-form { background-color: #007bff; color: white; }
        .form-area { border: 1px solid #007bff; padding: 20px; margin-top: 10px; border-radius: 6px; background: #e9f0ff; }
        .form-area select, .form-area textarea { width: 100%; padding: 10px; margin-bottom: 10px; border-radius: 4px; }
        .rating-labels { display: flex; justify-content: space-between; font-size: 0.8em; color: #6c757d; margin-bottom: 5px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Espace Formateur</h1>
        <a href="logout_user.php" class="logout-btn">Déconnexion</a>
        
        <h2>Bienvenue, <?php echo htmlspecialchars($_SESSION['user_email']); ?></h2>
        <?php echo $submission_message; ?>

        <h2>Mes Modules et Feedback Classe</h2>
        <ul class="module-list">
            <?php if (count($modules_assigned) > 0): ?>
                <?php foreach ($modules_assigned as $module): ?>
                    <li class="module-item">
                        <div class="module-info">
                            <strong>Module:</strong> <?php echo htmlspecialchars($module['nom_module']); ?> 
                            (Classe: <?php echo htmlspecialchars($module['nom_classe']); ?>)
                        </div>
                        
                        <div>
                            <?php if ($module['feedback_submitted']): ?>
                                <span class="status-button status-submitted">✅ Évalué</span>
                            <?php else: ?>
                                <span class="status-button status-pending">A Évaluer</span>
                                <button class="action-button btn-open-form" 
                                        onclick="document.getElementById('form-<?php echo $module['module_id']; ?>').style.display='block'">
                                    Donner Feedback Classe
                                </button>
                            <?php endif; ?>
                        </div>
                    </li>
                    
                    <?php if (!$module['feedback_submitted']): ?>
                    <div id="form-<?php echo $module['module_id']; ?>" class="form-area" style="display:none;">
                        <h3>Évaluation de la classe : <?php echo htmlspecialchars($module['nom_classe']); ?></h3>
                        <form method="POST" action="espace_formateur.php">
                            <input type="hidden" name="submit_class_feedback" value="1">
                            <input type="hidden" name="module_id" value="<?php echo $module['module_id']; ?>">
                            <input type="hidden" name="classe_id" value="<?php echo $module['id_classe']; ?>">

                            <label>1. Qualité du travail global de la classe (1-5)</label>
                            <div class="rating-labels"><span>1 - Très faible</span><span>5 - Excellent</span></div>
                            <select name="qualite_travail" required>
                                <option value="">-- Note (1 à 5) --</option>
                                <option value="5">5</option><option value="4">4</option>
                                <option value="3">3</option><option value="2">2</option><option value="1">1</option>
                            </select>

                            <label>2. Niveau de participation et d'engagement (1-5)</label>
                            <div class="rating-labels"><span>1 - Aucun engagement</span><span>5 - Très impliqué</span></div>
                            <select name="niveau_participation" required>
                                <option value="">-- Note (1 à 5) --</option>
                                <option value="5">5</option><option value="4">4</option>
                                <option value="3">3</option><option value="2">2</option><option value="1">1</option>
                            </select>

                            <label for="commentaire_libre">Commentaire Libre (Ponctualité, engagement, etc.)</label>
                            <textarea name="commentaire_libre" placeholder="Vos remarques sur la classe..."></textarea>

                            <button type="submit" style="background-color: #5cb85c; margin-top: 10px;">Soumettre l'Évaluation de Classe</button>
                        </form>
                    </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php else: ?>
                <p>Aucun module ne vous a été assigné.</p>
            <?php endif; ?>
        </ul>
    </div>
</body>
</html>