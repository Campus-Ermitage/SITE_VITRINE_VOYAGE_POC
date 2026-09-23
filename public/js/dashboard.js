function toggleDetails(id) {
    const bloc = document.getElementById("details-" + id);
    bloc.style.display = (bloc.style.display === "block") ? "none" : "block";
}
