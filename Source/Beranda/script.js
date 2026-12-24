document.addEventListener("DOMContentLoaded", function () {
  const menuButton = document.getElementById("menu");
  const mobileMenu = document.getElementById("mobile-menu");

  function setMenu(terbuka) {
    mobileMenu.classList.toggle("open", terbuka);
    menuButton.setAttribute("aria-expanded", String(terbuka));
  }

  menuButton.addEventListener("click", () => setMenu(true));
  document.getElementById("close-menu").addEventListener("click", () => setMenu(false));
  mobileMenu.querySelectorAll("li a").forEach((link) => {
    link.addEventListener("click", () => setMenu(false));
  });
  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") setMenu(false);
  });
});
