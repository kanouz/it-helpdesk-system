<div align="center">

# 🖥️ IT Helpdesk & Asset Management System

**A role-based IT operations platform for support tickets, hardware, consumables, suppliers, users, and reporting.**

![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-PDO-4479A1?logo=mysql&logoColor=white)
![Apache](https://img.shields.io/badge/XAMPP-Apache-D22128?logo=apache&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5-7952B3?logo=bootstrap&logoColor=white)
![Groq](https://img.shields.io/badge/AI-Groq-F55036)
![Status](https://img.shields.io/badge/Status-MVP%20Demo-orange)

</div>

---

## 📌 Overview

The project centralizes internal IT support and inventory operations in one web application.

| Area              | What it manages                                                           |
| ----------------- | ------------------------------------------------------------------------- |
| 🎫 Support        | Tickets, comments, assignment, resolution, and employee feedback          |
| 📦 Assets         | Equipment lifecycle, status, assignment, warranty, maintenance, and value |
| 🧰 Consumables    | Stock levels, withdrawals, additions, logs, and low-stock alerts          |
| 🤝 Suppliers      | Vendor contact information and supply relationships                       |
| 👥 Administration | Users, roles, departments, locations, audit logs, and reports             |
| 🤖 AI             | Groq-powered IT troubleshooting assistant                                 |

---

## 🧭 Ticket Workflow

```mermaid
flowchart LR
    A[Employee creates ticket] --> B[Open]
    B --> C[Admin assigns Technician]
    C --> D[Pending]
    D --> E[Technician resolves ticket]
    E --> F[Awaiting Feedback]
    F --> G{Employee review}
    G -->|Satisfied| H[Closed + Rating]
    G -->|Not resolved| D
```

### Status Meaning

| Status              | Meaning                                                     |
| ------------------- | ----------------------------------------------------------- |
| `open`              | Submitted and waiting for assignment                        |
| `pending`           | Assigned and under technician investigation                 |
| `awaiting_feedback` | Resolved by staff; waiting for employee confirmation        |
| `closed`            | Employee reviewed and closed                                |
| `resolved`          | Legacy/resolution-related status retained for compatibility |

---

## 🏗️ Architecture

```mermaid
flowchart TD
    Browser[Browser] --> Pages[PHP Pages]
    Pages --> Actions[POST/GET Action Handlers]
    Actions --> DB[(MariaDB / MySQL)]
    Pages --> Session[PHP Session / CSRF]
    Pages --> Assets[Uploads / Screenshots]
    Actions --> Groq[Groq API]
    DB --> Logs[Audit and Stock Logs]
```

```text
it-helpdesk-system/
├── index.php
├── README.md
├── auth/
├── config/
├── includes/
├── pages/
├── actions/
├── assets/
│   ├── css/
│   ├── js/
│   ├── uploads/
│   └── screenshots/
└── database/
    └── migrations/
```

---

## 🛠️ Technology

| Layer      | Technology                                     |
| ---------- | ---------------------------------------------- |
| Backend    | PHP 8.x                                        |
| Database   | MariaDB / MySQL with PDO                       |
| Web server | Apache through XAMPP                           |
| UI         | Bootstrap 5, Font Awesome                      |
| Charts     | Chart.js 4                                     |
| AI         | Groq OpenAI-compatible API                     |
| Security   | Sessions, CSRF tokens, prepared SQL statements |

---

## 👤 Role Overview

| Feature                      | Employee  | Technician | Admin |
| ---------------------------- | :-------: | :--------: | :---: |
| Create tickets               |    ✅     |     ✅     |  ✅   |
| View own tickets             |    ✅     |     ✅     |  ✅   |
| View assigned tickets        |     —     |     ✅     |  ✅   |
| Assign tickets               |     —     |     —      |  ✅   |
| Resolve tickets              |     —     |     ✅     |  ✅   |
| Submit rating                |    ✅     |     —      |   —   |
| Manage assets                |     —     |     ✅     |  ✅   |
| Edit/delete suppliers        | View/Edit |    Edit    |  ✅   |
| Manage users                 |     —     |     —      |  ✅   |
| Manage departments/locations |     —     |     —      |  ✅   |
| View audit logs              |     —     |     —      |  ✅   |
| Export dashboard PDF         |     —     |     —      |  ✅   |
| AI Assistant                 |    ✅     |     ✅     |  ✅   |

Role IDs used by the application:

- `1` — Administrator
- `2` — Technician
- `3` — Employee

---

## 🚀 Local Installation

### 1. Requirements

- XAMPP with Apache, PHP 8.x, and MariaDB/MySQL
- PHP cURL extension enabled
- Modern browser
- Groq API key for AI features

### 2. Database

1. Start Apache and MySQL.
2. Open phpMyAdmin.
3. Create the `it_helpdesk` database.
4. Import/create the application tables.
5. Back up the database before applying migrations.

Configure `config/db.php`:

```php
$host = "localhost";
$dbname = "it_helpdesk";
$username = "root";
$password = "";
```

### 3. Database Migrations

Apply each SQL migration **once**, in filename order:

```text
database/migrations/
├── 20261101_add_ticket_resolution_fields.sql
├── 20261101_align_ticket_statuses.sql
├── 20261101_align_ticket_categories.sql
└── 20261129_align_asset_statuses.sql
```

Run them with phpMyAdmin or MySQL CLI after creating the baseline database.

> ⚠️ Do not rerun an already-applied column migration without checking the database first.

### 4. Groq Configuration

The application reads `GROQ_API_KEY` from Apache's server environment.

Add this to:

```text
C:\xampp\apache\conf\extra\httpd-xampp.conf
```

```apache
SetEnv GROQ_API_KEY "YOUR_NEW_GROQ_API_KEY"
```

Then restart Apache.

> Never commit or display a real API key in source code, screenshots, or chat.

### 5. Run the Website

Place the project in:

```text
C:\xampp\htdocs\it-helpdesk-system
```

Open:

```text
http://localhost/it-helpdesk-system/
```

---

## 🖼️ Screenshots

<table>
  <tr>
    <td align="center"><img src="assets/screenshots/dashboard.png" width="420" alt="Dashboard"><br><sub><b>Dashboard</b></sub></td>
    <td align="center"><img src="assets/screenshots/login.png" width="420" alt="Login"><br><sub><b>Login</b></sub></td>
  </tr>
  <tr>
    <td align="center"><img src="assets/screenshots/tickets.png" width="420" alt="Tickets"><br><sub><b>Ticket Management</b></sub></td>
    <td align="center"><img src="assets/screenshots/ticket_details.png" width="420" alt="Ticket Details"><br><sub><b>Ticket Details</b></sub></td>
  </tr>
  <tr>
    <td align="center"><img src="assets/screenshots/assets.png" width="420" alt="Assets"><br><sub><b>Asset Inventory</b></sub></td>
    <td align="center"><img src="assets/screenshots/consumables.png" width="420" alt="Consumables"><br><sub><b>Consumables</b></sub></td>
  </tr>
  <tr>
    <td align="center"><img src="assets/screenshots/audit_logs.png" width="420" alt="Audit Logs"><br><sub><b>Audit Logs</b></sub></td>
    <td align="center"><img src="assets/screenshots/pdf_report.png" width="420" alt="PDF Report"><br><sub><b>PDF Report</b></sub></td>
  </tr>
</table>

---
