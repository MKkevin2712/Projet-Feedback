<?php session_start(); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion Étudiant/Formateur</title>
    <style> /* Utilisez les styles de login.php / admin_dashboard.php */ </style>
</head>
<body>
    <div class="login-container">
        <h2>Connexion Espace Personnel</h2>
        
        <?php
        if (isset($_GET['error'])) {
            echo '<p class="error">Identifiants incorrects ou rôle non reconnu.</p>';
        }
        if (isset($_GET['redirect'])) {
            echo '<p class="error">Veuillez vous connecter pour accéder à cette page.</p>';
        }
        ?>

        <form action="authenticate_user.php" method="POST">
            <input type="email" name="email" placeholder="Votre Email" required>
            <input type="password" name="password" placeholder="Mot de passe" required>
            <button type="submit">Se connecter</button>
        </form>
    </div>
</body>
</html>