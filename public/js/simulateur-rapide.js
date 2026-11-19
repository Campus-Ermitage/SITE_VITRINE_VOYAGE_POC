document.addEventListener('DOMContentLoaded', function () {
    const region = document.getElementById('region');
    const dep = document.getElementById('date-dep');
    const ret = document.getElementById('date-ret');
    const budget = document.getElementById('budget');

    const selectVoyageurs = document.getElementById('voyageurs_select');
    const champVoyageursAutre = document.getElementById('voyageurs_autre');
    const hiddenVoyageurs = document.getElementById('voyageurs');

    const prevDest = document.getElementById('prev-dest');
    const prevDep = document.getElementById('prev-dep');
    const prevRet = document.getElementById('prev-ret');
    const prevDuree = document.getElementById('prev-duree');
    const prevDureeLabel = document.getElementById('prev-duree-label');
    const prevBudget = document.getElementById('prev-budget');
    const prevVoyageurs = document.getElementById('prev-voyageurs');
    const prevVoyageursLabel = document.getElementById('prev-voyageurs-label');
    const prevAlerte = document.getElementById('prev-alerte');

    if (!region || !dep || !ret || !budget || !selectVoyageurs) {
        return;
    }

    const DUREE_MAX = 90; // règle de gestion RG-02

    function libelleDestination() {
        const optionChoisie = region.options[region.selectedIndex];
        return (optionChoisie && optionChoisie.value) ? optionChoisie.text : null;
    }

    function formatDate(valeur) {
        return valeur ? new Date(valeur).toLocaleDateString('fr-FR') : '--';
    }

    function syncVoyageurs() {
        if (selectVoyageurs.value === 'autre') {
            champVoyageursAutre.style.display = 'block';
            champVoyageursAutre.required = true;
            hiddenVoyageurs.value = champVoyageursAutre.value || '';
        } else {
            champVoyageursAutre.style.display = 'none';
            champVoyageursAutre.required = false;
            hiddenVoyageurs.value = selectVoyageurs.value;
        }
    }

    function majApercu() {
        // Destination (atténuée tant qu'aucune région n'est choisie)
        const dest = libelleDestination();
        prevDest.textContent = dest || 'À choisir';
        prevDest.classList.toggle('vide', !dest);

        prevDep.textContent = formatDate(dep.value);
        prevRet.textContent = formatDate(ret.value);

        // Budget avec séparateur de milliers
        const montant = parseInt(budget.value, 10);
        prevBudget.textContent = isNaN(montant) ? '0' : montant.toLocaleString('fr-FR');

        // Voyageurs
        const nbVoyageurs = parseInt(hiddenVoyageurs.value, 10) || 0;
        prevVoyageurs.textContent = nbVoyageurs;
        prevVoyageursLabel.textContent = nbVoyageurs > 1 ? 'voyageurs' : 'voyageur';

        // Durée + messages d'aide
        let jours = 0;
        let alerte = '';
        if (dep.value && ret.value) {
            const diff = new Date(ret.value) - new Date(dep.value);
            if (diff > 0) {
                jours = Math.ceil(diff / (1000 * 60 * 60 * 24));
                if (jours > DUREE_MAX) {
                    alerte = 'Le séjour ne peut pas dépasser ' + DUREE_MAX + ' jours.';
                }
            } else {
                alerte = 'La date de retour doit être après la date de départ.';
            }
        }
        prevDuree.textContent = jours;
        prevDureeLabel.textContent = jours > 1 ? 'jours' : 'jour';

        if (prevAlerte) {
            prevAlerte.textContent = alerte;
            prevAlerte.hidden = alerte === '';
        }
    }

    function majTout() {
        syncVoyageurs();
        majApercu();
    }

    region.addEventListener('change', majApercu);
    dep.addEventListener('input', majApercu);
    ret.addEventListener('input', majApercu);
    budget.addEventListener('input', majApercu);
    selectVoyageurs.addEventListener('change', majTout);
    champVoyageursAutre.addEventListener('input', majTout);

    const aujourd = new Date();
    const dans7j = new Date(aujourd);
    dans7j.setDate(aujourd.getDate() + 7);
    dep.value = aujourd.toISOString().split('T')[0];
    ret.value = dans7j.toISOString().split('T')[0];

    majTout();
});
