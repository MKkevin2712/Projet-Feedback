/**
 * Remplissage automatique du champ email basé sur la sélection du nom de l'étudiant.
 * @param {string} email - L'adresse email sélectionnée (valeur de l'option).
 */
function updateEmailField(email) {
    document.getElementById('email').value = email;
}

// Gestion du Feedback (Confirmation visuelle) après la soumission du formulaire
document.getElementById('feedbackForm').addEventListener('submit', function(event) {
    
    // Annule l'envoi réel du formulaire au serveur (pour la simulation du devoir)
    event.preventDefault(); 
    
    // Récupère les éléments du DOM
    const form = document.getElementById('feedbackForm');
    const confirmation = document.getElementById('confirmation');

    // Cacher le formulaire et afficher le message de confirmation (Feedback)
    form.classList.add('hidden');
    confirmation.classList.remove('hidden');

    console.log("Soumission simulée. Prêt à être envoyé au script PHP 'traitement.php'.");
});