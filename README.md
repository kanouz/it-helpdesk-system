# IT Helpdesk System

# 🖥️ IT Helpdesk & Asset Management System

A web-based IT Asset and Helpdesk Management System.
A professional web-based application designed to streamline IT support operations and hardware inventory tracking. Built with focus on security, role-based access, and real-time analytics.

## Features

- 🎫 **Ticketing System**: Multi-stage ticket lifecycle (Open, Pending, Resolved, Closed) with user feedback loop and CSAT scoring.
- 📦 **Asset Management**: Comprehensive inventory tracking with low-stock alerts, warranty monitoring, and financial allocation charts.
- 🛠️ **Consumables Tracking**: Real-time stock management for toners, cables, and small parts with automated usage logs.
- 📊 **Dynamic Dashboard**: Interactive charts (Chart.js) showing infrastructure health, technician performance, and budget trends.
- 🔐 **Security**: CSRF protection, SQL injection prevention (PDO), XSS sanitization, and session guard with BFcache protection.
- 📜 **Audit Logs**: Detailed tracking of administrative actions for accountability.
- 📄 **PDF Export**: Generate professional IT operation reports instantly.

- Ticket Management
- Asset Tracking
- User Roles (Admin, Technician, Employee)
- Dashboard & Reports

## 🚀 Installation

1. **Clone the repository**:
   ```bash
   git clone https://github.com/yourusername/it-helpdesk-system.git
   ```
2. **Setup Database**:
   - Create a database named `it_helpdesk` in MySQL.
   - Import the provided SQL structure (usually `database.sql`).
3. **Configuration**:
   - Update `config/db.php` with your local database credentials.
4. **Run**:
   - Place the folder in your server root (XAMPP/htdocs).
   - Access via `http://localhost/it-helpdesk-system/`.

## Tech Stack

- **Backend**: PHP 8.x (Vanilla)
- **Database**: MariaDB / MySQL (PDO Driver)
- **Frontend**: Bootstrap 5, FontAwesome 6, Plus Jakarta Sans font
- **Charts**: Chart.js 4.4

- PHP
- MySQL
- Bootstrap

## 🔑 Default Credentials

| Role           | Email               | Password   |
| :------------- | :------------------ | :--------- |
| **Admin**      | `admin@company.com` | `admin123` |
| **Technician** | `tech@company.com`  | `tech123`  |

## 📸 Screenshots

_(Add your screenshots here later)_

---

Developed for efficient IT internal operations.
