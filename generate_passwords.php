<?php
/**
 * Script de gestion des mots de passe initiaux pour la table ETUDIANT.
 * Conforme aux recommandations de la CNIL.
 */

// 1. Configuration et Connexion (Récupération du fichier config.php)
require 'config.php'; 

// --- Configuration CNIL ---
const MIN_LENGTH = 12; 
const CHARS_UPPER = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
const CHARS_LOWER = 'abcdefghijklmnopqrstuvwxyz';
const CHARS_DIGIT = '0123456789';
const CHARS_SPECIAL = '!@#$%^&*()-_=+';
const ALL_CHARS = CHARS_UPPER . CHARS_LOWER . CHARS_DIGIT . CHARS_SPECIAL;

$output_file = 'initial_passwords_etudiants.txt'; // Fichier de sortie [cite: 170, 176]
$f_handle = fopen($output_file, 'w');

if (!$f_handle) {
    die("Erreur: Impossible d'ouvrir le fichier d'écriture ($output_file).");
}

// En-tête du fichier
fwrite($f_handle, "Fichier d'identifiants initiaux | Généré le: " . date('Y-m-d H:i:s') . "\n");
fwrite($f_handle, "IMPORTANT: Ces mots de passe doivent être communiqués par un canal sécurisé et doivent être changés lors de la première connexion. \n");
fwrite($f_handle, "----------------------------------------------------------------\n");

// Fonction de génération sécurisée de mot de passe (Conforme CNIL)
function generateSecurePassword($length = MIN_LENGTH) {
    $password = '';
    // Garantir au moins un caractère de chaque type (Maj, Min, Chiffre, Spécial) [cite: 167, 246]
    $password .= CHARS_UPPER[random_int(0, strlen(CHARS_UPPER) - 1)];
    $password .= CHARS_LOWER[random_int(0, strlen(CHARS_LOWER) - 1)];
    $password .= CHARS_DIGIT[random_int(0, strlen(CHARS_DIGIT) - 1)];
    $password .= CHARS_SPECIAL[random_int(0, strlen(CHARS_SPECIAL) - 1)];

    // Remplir le reste de la longueur minimale (12 caractères) [cite: 166, 245]
    for ($i = 4; $i < $length; $i++) {
        $password .= ALL_CHARS[random_int(0, strlen(ALL_CHARS) - 1)];
    }

    // Mélanger les caractères pour éviter la prédictibilité
    return str_shuffle($password);
}


// --- 2. Parcourir et Mettre à Jour les Étudiants ---
$stmt = $pdo->query("SELECT etudiant_id, email, mot_de_passe FROM ETUDIANT");
$etudiants = $stmt->fetchAll();
$updated_count = 0;

// Préparation de la requête UPDATE pour optimiser la boucle
$stmt_update = $pdo->prepare("UPDATE ETUDIANT SET mot_de_passe = ?, first_login = FALSE WHERE etudiant_id = ?"); 
// NOTE: L'énoncé demande de mettre à jour la table ETUDIANT avec le hash ET la colonne 'first_login'.
// Nous mettons 'first_login = FALSE' pour indiquer que l'étape d'initialisation est faite.
// Dans l'étape 2 (Première connexion), nous utiliserons un champ pour déterminer si le mot de passe est celui par défaut pour forcer la redirection.
// ALTERNATIVE : Si 'first_login' doit rester TRUE après l'initialisation, la requête serait:
// $stmt_update = $pdo->prepare("UPDATE ETUDIANT SET mot_de_passe = ? WHERE etudiant_id = ?");
// MAIS nous suivons la logique de "mise à jour de la table" [cite: 169] en considérant que 'first_login' est l'indicateur d'un mot de passe utilisateur défini.

$stmt_update_final = $pdo->prepare("UPDATE ETUDIANT SET mot_de_passe = ?, first_login = TRUE WHERE etudiant_id = ?");


foreach ($etudiants as $etudiant) {
    // 3. Vérifier si la colonne mot_de_passe est vide [cite: 161]
    if (empty($etudiant['mot_de_passe'])) {
        
        // Générer le mot de passe clair
        $plain_password = generateSecurePassword(MIN_LENGTH);
        
        // Hasher le mot de passe avec une méthode sécurisée (bcrypt - password_hash) [cite: 168, 249]
        $hashed_password = password_hash($plain_password, PASSWORD_DEFAULT); 
        
        // Mettre à jour la table avec le hash et forcer first_login à TRUE pour l'initialisation.
        // C'est le flag 'first_login' qui force le changement de mot de passe à la première connexion [cite: 182, 251]
        $stmt_update_final->execute([$hashed_password, $etudiant['etudiant_id']]);
        
        // Écrire la ligne dans le fichier texte (email:mot de passe clair) [cite: 170, 177]
        fwrite($f_handle, $etudiant['email'] . ":" . $plain_password . "\n");
        
        $updated_count++;
    }
}

fclose($f_handle);

echo "Traitement terminé. $updated_count étudiants mis à jour.<br>";
echo "Les mots de passe initiaux non hashés ont été écrits dans $output_file.<br>";
echo "Veuillez maintenant exécuter ce même script pour les Formateurs (si la table FORMATEUR est mise à jour).";

// IMPORTANT: Le fichier doit être supprimé ou sécurisé immédiatement[cite: 180].
?>