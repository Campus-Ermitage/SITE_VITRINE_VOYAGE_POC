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
    const prevBudget = document.getElementById('prev-budget');
    const prevVoyageurs = document.getElementById('prev-voyageurs');

    if (!region || !dep || !ret || !budget || !selectVoyageurs) {
        return;
    }

    function libelleDestination() {
        const optionChoisie = region.options[region.selectedIndex];
        return (optionChoisie && optionChoisie.value) ? optionChoisie.text : "...";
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
        prevDest.textContent = libelleDestination();
        prevDep.textContent = dep.value ? new Date(dep.value).toLocaleDateString('fr-FR') : "--";
        prevRet.textContent = ret.value ? new Date(ret.value).toLocaleDateString('fr-FR') : "--";
        prevBudget.textContent = budget.value || "0";
        prevVoyageurs.textContent = hiddenVoyageurs.value || "0";

        if (dep.value && ret.value) {
            const d1 = new Date(dep.value);
            const d2 = new Date(ret.value);
            if (d2 > d1) {
                const diff = d2 - d1;
                const jours = Math.ceil(diff / (1000 * 60 * 60 * 24));
                prevDuree.textContent = jours;
            } else {
                prevDuree.textContent = "0";
            }
        } else {
            prevDuree.textContent = "0";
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
