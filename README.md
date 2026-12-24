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

- Home page with hospital services, featured services, and a responsive navigation menu
- Patient account registration and login
- Online registration for a polyclinic visit
- Queue number per polyclinic and date
- Personal queue information and registration history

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

The connection defaults to `root` without a password. Override it with the `DB_HOST`, `DB_USER`, `DB_PASS`, and `DB_NAME` environment variables.

If you already have a `tbl_user` table from an earlier version, check that its columns match `database.sql`.

## 👥 Development Team

- **UI/UX Designer:** [Muhamad Dimas Nurzaky]
- **Frontend Developer:** [Muhamad Dimas Nurzaky]
- **Backend Developer:** [Rifki Aditya Hariyanto]

## 📈 Project Status

- ✅ UI design and landing page
- ✅ Account, online registration, and queue information
- 🔜 Admin panel, doctor schedules, and payment integration

---

⭐ Star this repository if you find our project useful!
