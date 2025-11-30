function switchSection(sectionId, event) {
    // Hide all sections
    document.querySelectorAll(".section").forEach(sec => sec.classList.remove("active"));
    document.getElementById(sectionId).classList.add("active");

    // Update title
    document.getElementById("section-title").textContent =
        sectionId.charAt(0).toUpperCase() + sectionId.slice(1);

    // Update active sidebar link
    document.querySelectorAll(".nav-link").forEach(link => link.classList.remove("active"));
    event.target.classList.add("active");
}
