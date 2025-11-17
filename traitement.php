<?php
/**
 * Script de traitement PHP pour l'enregistrement des feedbacks
 * Applique : Contrainte Temporelle, Anti-Doublon, Identification par Email
 */

session_start();
require 'config.php'; 

// -----------------------------------------------------------------------------
// 1. VÉRIFICATION DES DONNÉES DE BASE ET CONTRAINTE TEMPORELLE
// -----------------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    die("Méthode de requête non autorisée.");
}

// Validation des champs obligatoires
$champs_requis = ['etudiant_email', 'nom_prenom_saisie', 'module_nom', 'date_seance', 'nombre_heures', 'clarite', 'rythme', 'qualite_formateur', 'qualite_support'];
foreach ($champs_requis as $champ) {
    if (empty($_POST[$champ])) {
        die("Erreur: Le champ '$champ' est obligatoire et n'a pas été renseigné.");
    }
}

// Récupération des données pour la vérification temporelle
$etudiant_email = $_POST['etudiant_email'];
$module_nom = $_POST['module_nom'];
$date_seance = $_POST['date_seance'];

$date_aujourdhui = new DateTime('today');
$date_seance_obj = new DateTime($date_seance);

// Contrainte Temporelle : La soumission doit avoir lieu le jour même de la séance
if ($date_seance_obj > $date_aujourdhui) {
    die("Erreur: La séance indiquée ne peut pas être dans le futur.");
}
if ($date_seance_obj < $date_aujourdhui) {
    die("Erreur: Le délai de soumission pour la séance du " . date('d/m/Y', $date_seance_obj->getTimestamp()) . " est expiré (après minuit le jour du cours).");
}

// -----------------------------------------------------------------------------
// 2. IDENTIFICATION DES ID ET CONTRÔLE ANTI-DOUBLON
// -----------------------------------------------------------------------------

// Récupérer l'ID de l'étudiant (etudiant_id)
$stmt_etudiant = $pdo->prepare("SELECT etudiant_id FROM ETUDIANT WHERE email = ?");
$stmt_etudiant->execute([$etudiant_email]);
$etudiant = $stmt_etudiant->fetch();

if (!$etudiant) {
    die("Erreur: Étudiant non trouvé dans la base de données. Veuillez vérifier votre e-mail.");
}
$etudiant_id = $etudiant['etudiant_id'];

// Récupérer l'ID du module (module_id)
$stmt_module = $pdo->prepare("SELECT module_id FROM MODULE WHERE nom_module = ?");
$stmt_module->execute([$module_nom]);
$module = $stmt_module->fetch();

if (!$module) {
    die("Erreur: Module non trouvé. Veuillez sélectionner un module valide.");
}
$module_id = $module['module_id'];

// Contrôle Anti-Doublon (Clé Composite)
$stmt_doublon = $pdo->prepare("SELECT feedback_id FROM FEEDBACK WHERE etudiant_id = ? AND module_id = ?");
$stmt_doublon->execute([$etudiant_id, $module_id]);

if ($stmt_doublon->rowCount() > 0) {
    die("Erreur: Vous avez déjà soumis un feedback pour le module **$module_nom**.");
}

// -----------------------------------------------------------------------------
// 3. ENREGISTREMENT FINAL (INSERTION)
// -----------------------------------------------------------------------------
$nombre_heures = (int)$_POST['nombre_heures'];
$clarite = (int)$_POST['clarite'];
$rythme = (int)$_POST['rythme'];
$qualite_formateur = (int)$_POST['qualite_formateur'];
$qualite_support = (int)$_POST['qualite_support'];
$commentaire = $_POST['commentaire'] ?? null;

$sql_insert = "INSERT INTO FEEDBACK 
               (etudiant_id, module_id, date_seance, nombre_heures, clarite, rythme, qualite_formateur, qualite_support, commentaire) 
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
               
$stmt_insert = $pdo->prepare($sql_insert);

try {
    $stmt_insert->execute([
        $etudiant_id, 
        $module_id, 
        $date_seance, 
        $nombre_heures, 
        $clarite, 
        $rythme, 
        $qualite_formateur, 
        $qualite_support, 
        $commentaire
    ]);
    
    echo "SUCCESS: Le feedback a été enregistré avec succès.";
    
} catch (\PDOException $e) {
    die("Erreur PDO lors de l'insertion : " . $e->getMessage());
}
?>