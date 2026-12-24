// Menu ponsel. Tanpa JavaScript, menu tetap tampil.
const tombol = document.querySelector(".tombol-menu");
const menu = document.getElementById("menu");

// Menu lipat hanya ada pada tampilan staf.
if (tombol) {
  tombol.hidden = false;
  document.documentElement.classList.add("js");
}

function setMenu(terbuka) {
  menu.classList.toggle("terbuka", terbuka);
  tombol.setAttribute("aria-expanded", String(terbuka));
}

tombol?.addEventListener("click", () => setMenu(!menu.classList.contains("terbuka")));
document.addEventListener("keydown", (e) => {
  if (e.key === "Escape" && menu?.classList.contains("terbuka")) {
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

// Nomor peserta hanya ditanyakan jika tidak bayar sendiri.
const penjamin = document.getElementById("penjamin");
const grupPenjamin = document.getElementById("grup-penjamin");
if (penjamin && grupPenjamin) {
  const atur = () => { grupPenjamin.hidden = penjamin.value === "umum"; };
  penjamin.addEventListener("change", atur);
  atur();
}

document.querySelectorAll("[data-lihat-password]").forEach((kotak) => {
  kotak.closest("label").hidden = false;
  kotak.addEventListener("change", () => {
    kotak.form.querySelectorAll("[data-password]").forEach((i) => { i.type = kotak.checked ? "text" : "password"; });
  });
});
