<?php
session_start();
require 'config.php'; 

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    // Tenter la connexion en tant qu'ÉTUDIANT
    $stmt_etudiant = $pdo->prepare("SELECT etudiant_id AS id, nom_prenom, mot_de_passe, first_login FROM ETUDIANT WHERE email = ?");
    $stmt_etudiant->execute([$email]);
    $user = $stmt_etudiant->fetch();
    $role = 'etudiant';

    if (!$user) {
        // Tenter la connexion en tant que FORMATEUR
        $stmt_formateur = $pdo->prepare("SELECT formateur_id AS id, nom_prenom, mot_de_passe FROM FORMATEUR WHERE email = ?");
        $stmt_formateur->execute([$email]);
        $user = $stmt_formateur->fetch();
        $role = 'formateur';
    }
    
    // Tenter la connexion en tant qu'ADMIN (Réutilisation de la logique de la partie 2)
    if (!$user) {
        $stmt_admin = $pdo->prepare("SELECT id_admin AS id, nom_utilisateur AS nom_prenom, mot_de_passe FROM ADMIN WHERE nom_utilisateur = ?");
        $stmt_admin->execute([$email]); // L'admin utilise le nom d'utilisateur comme identifiant
        $user = $stmt_admin->fetch();
        $role = 'admin';
    }

    if ($user && password_verify($password, $user['mot_de_passe'])) {
        // Connexion réussie
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_role'] = $role;
        $_SESSION['user_email'] = $email;
        $_SESSION['user_name'] = $user['nom_prenom'];
        $_SESSION['logged_in'] = true;
        
        // Logique First Login (uniquement pour les étudiants)
        if ($role == 'etudiant' && $user['first_login']) {
            header("Location: change_password.php"); // Force le changement de mot de passe
            exit;
        }

        // Redirection vers le tableau de bord par défaut
        if ($role == 'etudiant') {
            header("Location: espace_etudiant.php");
        } else if ($role == 'formateur') {
            header("Location: espace_formateur.php");
        } else if ($role == 'admin') {
            header("Location: admin_dashboard.php");
        }
        exit;
    } else {
        // Échec de l'authentification
        header("Location: login_user.php?error=1");
        exit;
    }
}
?>