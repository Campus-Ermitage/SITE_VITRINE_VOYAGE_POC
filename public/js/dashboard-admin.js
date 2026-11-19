// Affiche / masque la ligne de détails d'une demande
function toggleDetails(id) {
    const ligne = document.getElementById("details-" + id);
    if (ligne) {
        ligne.classList.toggle("ouverte");
    }
}
