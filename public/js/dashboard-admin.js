// Affiche / masque la ligne de détails d'une demande
function toggleDetails(id) {
    const ligne = document.getElementById("details-" + id);
    if (ligne) {
        ligne.classList.toggle("ouverte");
    }
}

// Fenêtre de décision : s'ouvre au clic sur Valider / Refuser, commentaire obligatoire.
document.addEventListener('DOMContentLoaded', function () {
    var modal = document.getElementById('modal-decision');
    if (!modal) {
        return; // page sans fenêtre : rien à faire
    }

    var form = document.getElementById('form-decision');
    var champ = document.getElementById('decision-commentaire');
    var titre = document.getElementById('decision-titre');
    var confirmer = document.getElementById('decision-confirmer');

    // Clic sur « Valider » ou « Refuser » : on remplit la fenêtre avec les données du bouton, puis on l'ouvre.
    document.querySelectorAll('.btn-decision').forEach(function (bouton) {
        bouton.addEventListener('click', function () {
            var validation = bouton.dataset.statut === 'validé';

            form.action = bouton.dataset.action;                                     // adresse de la route changerStatut
            document.getElementById('decision-token').value = bouton.dataset.token;  // jeton CSRF de cette demande
            document.getElementById('decision-statut').value = bouton.dataset.statut;
            titre.textContent = bouton.dataset.titre;
            confirmer.textContent = validation ? 'Confirmer la validation' : 'Confirmer le refus';
            confirmer.className = validation ? 'btn-valider' : 'btn-supprimer';

            champ.value = '';
            champ.setCustomValidity('');
            modal.showModal();   // ouvre la fenêtre modale (fond grisé, Échap pour fermer)
            champ.focus();
        });
    });

    document.getElementById('decision-annuler').addEventListener('click', function () {
        modal.close();
    });

    // L'attribut "required" refuse un champ vide, mais pas un champ rempli d'espaces : on le contrôle ici.
    form.addEventListener('submit', function (event) {
        if (champ.value.trim() === '') {
            event.preventDefault();
            champ.setCustomValidity('Le commentaire est obligatoire.');
            champ.reportValidity();
        }
    });

    champ.addEventListener('input', function () {
        champ.setCustomValidity('');
    });
});