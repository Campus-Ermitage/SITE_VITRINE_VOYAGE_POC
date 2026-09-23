document.addEventListener('DOMContentLoaded', function () {
    const form = document.querySelector('.form-simu');
    if (!form) {
        return;
    }

    // --- Bloc "besoins spécifiques" : afficher/masquer + exiger le consentement ---
    const caseBesoins = document.getElementById('a-besoins');
    const blocBesoins = document.getElementById('bloc-besoins');
    const consentement = document.getElementById('consentement-besoins');

    if (caseBesoins && blocBesoins && consentement) {
        caseBesoins.addEventListener('change', () => {
            blocBesoins.style.display = caseBesoins.checked ? 'block' : 'none';
            if (!caseBesoins.checked) {
                blocBesoins.querySelector('textarea').value = '';
                consentement.checked = false;
            }
        });

        form.addEventListener('submit', (e) => {
            const texteBesoins = blocBesoins.querySelector('textarea').value.trim();
            if (caseBesoins.checked && texteBesoins && !consentement.checked) {
                e.preventDefault();
                alert("Merci de cocher la case de consentement pour transmettre vos besoins spécifiques, ou de décocher la case au-dessus si vous ne souhaitez pas les renseigner.");
            }
        });
    }

    // --- Calcul automatique du nombre d'adultes ---
    const totalVoyageurs = parseInt(form.dataset.totalVoyageurs, 10) || 0;
    const bebesInput = document.getElementById('bebes');
    const enfantsInput = document.getElementById('enfants');
    const seniorsInput = document.getElementById('seniors');
    const adultesInput = document.getElementById('adultes');
    const erreurComposition = document.getElementById('erreur-composition');
    const btnEnvoyer = document.getElementById('btn-envoyer-demande');

    if (!bebesInput || !enfantsInput || !seniorsInput || !adultesInput) {
        return;
    }

    function recalculerAdultes() {
        const bebes = parseInt(bebesInput.value) || 0;
        const enfants = parseInt(enfantsInput.value) || 0;
        const seniors = parseInt(seniorsInput.value) || 0;
        const adultes = totalVoyageurs - bebes - enfants - seniors;

        adultesInput.value = adultes >= 0 ? adultes : 0;

        const personnesResponsables = (adultes >= 0 ? adultes : 0) + seniors;

        if (adultes < 0) {
            erreurComposition.textContent = "Le total dépasse le nombre de voyageurs annoncé (" + totalVoyageurs + "). Réduisez le nombre de bébés, enfants ou seniors.";
            erreurComposition.style.display = 'block';
            btnEnvoyer.disabled = true;
        } else if (personnesResponsables < 1) {
            erreurComposition.textContent = "Le groupe doit compter au moins un adulte ou un senior (personne responsable).";
            erreurComposition.style.display = 'block';
            btnEnvoyer.disabled = true;
        } else {
            erreurComposition.style.display = 'none';
            btnEnvoyer.disabled = false;
        }
    }

    [bebesInput, enfantsInput, seniorsInput].forEach(input => {
        input.addEventListener('input', recalculerAdultes);
    });

    recalculerAdultes();
});
