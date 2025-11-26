# Moodle Thesis Project – Custom Local Plugin

This repository contains the source code for my undergraduate thesis project, which focuses on the development of a custom **Moodle Local Plugin**. The goal of the project is to extend Moodle’s core functionality by implementing additional features, improving usability, and demonstrating advanced integration with the Moodle API and overall plugin architecture.

---

## 📌 Project Overview

The plugin is built following Moodle’s official development standards and includes:

- Backend PHP functionality (`index.php`, `lib.php`, `settings.php`, `access.php`, `version.php`)
- AMD JavaScript modules for interactive UI components
- Custom CSS styling for improved presentation
- Language string support (e.g., English)
- Privacy provider implementation for GDPR compliance
- Database access and capability definitions
- Upgrade and installation scripts
- Additional helper classes and local plugin logic

This project demonstrates the complete lifecycle of a Moodle plugin: design, development, testing, and integration into an existing LMS environment.

---

## 🧩 Features

- Fully functional **local plugin structure** inside `/local/`
- Custom UI and front-end elements
- Interaction with Moodle Core APIs
- Extendable backend architecture
- Capability and permission handling
- Language string support for future localization
- Proper upgrade and installation handling
- Clean file structure that follows Moodle coding guidelines

---

## 🛠️ Technologies Used

- **PHP 8+**
- **Moodle API**
- **JavaScript (AMD modules)**
- **CSS**
- **HTML**
- **MySQL** (through Moodle's DB layer)

---

## 📥 Installation Instructions

To install the plugin:

1. Copy the plugin folder into your Moodle installation under:

/moodle/local/

2. Make sure the folder name matches the plugin's component name.

3. Log in as an administrator and navigate to:

Site administration → Notifications

4. Moodle will automatically detect the plugin and guide you through the installation.

---

## 📂 Project Structure

local/
└── myplugin/
├── index.php
├── version.php
├── settings.php
├── access.php
├── lib.php
├── classes/
├── db/
├── lang/
├── amd/
├── style.css
├── upgrade.txt
└── additional plugin resources...



---

## 🎓 Thesis Objective

The purpose of this thesis project is to deeply explore Moodle plugin development and build a functional, maintainable extension that demonstrates:

- Understanding of Moodle’s plugin subsystem  
- Use of core APIs and Moodle architecture  
- Integration of back-end and front-end components  
- Proper Moodle coding style and development workflow  
- Ability to extend academic LMS platforms with new features  

---

## 📜 License

This project is provided for academic and educational purposes as part of a university thesis.


