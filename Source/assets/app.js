// Menu ponsel. Tanpa JavaScript, menu tetap tampil.
const tombol = document.querySelector(".tombol-menu");
const menu = document.getElementById("menu");

tombol.hidden = false;
document.documentElement.classList.add("js");

function setMenu(terbuka) {
  menu.classList.toggle("terbuka", terbuka);
  tombol.setAttribute("aria-expanded", String(terbuka));
}

tombol.addEventListener("click", () => setMenu(!menu.classList.contains("terbuka")));
document.addEventListener("keydown", (e) => {
  if (e.key === "Escape" && menu.classList.contains("terbuka")) {
    setMenu(false);
    tombol.focus();
  }
});

// Konfirmasi sebelum tindakan yang tidak dapat diurungkan.
document.querySelectorAll("form[data-konfirmasi]").forEach((form) => {
  form.addEventListener("submit", (e) => {
    if (!confirm(form.dataset.konfirmasi)) e.preventDefault();
  });
});

document.querySelectorAll("[data-cetak]").forEach((b) => {
  b.hidden = false;
  b.addEventListener("click", () => print());
});

// Nomor rekam medik hanya wajib untuk pasien lama.
const jenis = document.getElementById("jenis_pendaftaran");
const rekam = document.getElementById("rekam_medik");
if (jenis && rekam) {
  const atur = () => {
    const lama = jenis.value === "Pasien Lama";
    rekam.required = lama;
    document.getElementById("grup-rekam").hidden = jenis.value === "Pasien Baru";
    if (jenis.value === "Pasien Baru") rekam.value = "";
  };
  jenis.addEventListener("change", atur);
  atur();
}
