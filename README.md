# 🏥 RS Bunda Landing Page

[![Status](https://img.shields.io/badge/Status-Development-yellow.svg)](https://github.com/Zakvsl/RS-Bunda-Website)
[![License](https://img.shields.io/badge/License-MIT-green.svg)](https://choosealicense.com/licenses/mit/)

> Information website for Bunda Hospital (Rumah Sakit Bunda) - Easy access to health service information for everyone

![image](https://github.com/user-attachments/assets/202ca765-56d8-42a1-9045-96cb93fdec52)

## 📋 Table of Contents
- [Website Features](#-website-features)
- [Technologies](#%EF%B8%8F-technologies)
- [Installation](#-installation)
- [Development Team](#-development-team)
- [Project Status](#-project-status)

## ✨ Website Features

- Home page with today's live queue board per polyclinic and featured services
- Patient account registration and login
- Online registration for a polyclinic visit
- Queue number per polyclinic and date
- Queue ticket with live status, printing, cancellation, and history
- Staff page to call, finish, or mark patients absent, and counter registration
- Role-based dashboard and grouped sidebar navigation
- Superadmin, audit log, and database backup
- Nurse triage, emergency room, inpatient care, and surgery schedule
- ICD-10 codes, laboratory and radiology
- Simulated insurance, online payment, and notifications
- Doctor accounts with examination notes, prescriptions, and referral letters
- Cashier billing with printable receipts, and pharmacy stock
- Doctor schedules, daily quota, holidays, and estimated service time
- Admin management of polyclinics, doctors, schedules, and accounts
- Visit reports with CSV export

## 🛠️ Technologies

- HTML5, CSS3, JavaScript
- PHP 8.2+ with MySQLi
- MySQL or MariaDB

## 💻 Installation

Prerequisites: PHP 8.2+ and MySQL, for example through XAMPP.

1. Clone the repository into the `htdocs` folder.
   ```bash
   git clone https://github.com/rifkihariyanto25/rs-bunda-landing-page.git
   ```
2. Import `database.sql` (it creates the `dbbunda` database).
3. Start Apache and MySQL.
4. Open `http://localhost/rs-bunda-landing-page/`.

The Plus Jakarta Sans font is bundled under the SIL Open Font License.

The connection defaults to `root` without a password. Override it with the `DB_HOST`, `DB_USER`, `DB_PASS`, and `DB_NAME` environment variables.

No doctor schedule ships with the app, so registration opens only after an admin adds one. For a trial run, import `contoh-jadwal.sql`: two fictitious doctors per polyclinic, shown on the Dokter page.

See [docs/ALUR.md](docs/ALUR.md) for the business rules, and run `php tests/logika.php` to test them.

To create an admin or staff account, register through the website, then run:

```bash
php tools/jadikan-petugas.php your-email@example.com superadmin
php tools/buat-akun-dokter.php   # one account per doctor, random passwords shown once
```

If you already have the `dbbunda` database from an earlier version, import `upgrade.sql` (requires MariaDB, as shipped with XAMPP).

## 👥 Development Team

- **UI/UX Designer:** [Muhamad Dimas Nurzaky]
- **Frontend Developer:** [Muhamad Dimas Nurzaky]
- **Backend Developer:** [Rifki Aditya Hariyanto]

## 📈 Project Status

- ✅ UI design and landing page
- ✅ Account, online registration, and queue information
- ✅ Staff queue management
- ✅ Doctor schedules and reports
- 🔜 SATUSEHAT and real third-party integration

---

⭐ Star this repository if you find our project useful!

## License

[MIT License](LICENSE). Copyright (c) 2025 RAFFZ Project. Contact: [Rifki Aditya Hariyanto](https://github.com/rifkihariyanto25).
