# 🖥️ IT Helpdesk & Asset Management System

A professional web-based application designed to streamline IT support operations and hardware inventory tracking. Built with a focus on security, role-based access, and real-time analytics.

---

## Features

- 🎫 **Ticketing System**: Multi-stage ticket lifecycle (Open, Pending, Resolved, Closed) with user feedback loop and CSAT scoring.
- 📦 **Asset Management**: Comprehensive inventory tracking with low-stock alerts, warranty monitoring, and financial allocation charts.
- 🛠️ **Consumables Tracking**: Real-time stock management for toners, cables, and small parts with automated usage logs.
- 📊 **Dynamic Dashboard**: Interactive charts (Chart.js) showing infrastructure health, technician performance, and budget trends.
- 🔐 **Security**: CSRF protection, SQL injection prevention (PDO), XSS sanitization, and session guard with BFcache protection.
- 📜 **Audit Logs**: Detailed tracking of administrative actions for accountability.
- 📄 **PDF Export**: Generate professional IT operation reports instantly.

## Tech Stack

- **Backend**: PHP 8.x (Vanilla)
- **Database**: MariaDB / MySQL (PDO Driver)
- **Frontend**: Bootstrap 5, FontAwesome 6, Plus Jakarta Sans font
- **Charts**: Chart.js 4.4

## 📸 Screenshots

<table border="0">
  <tr>
    <td><img src="assets/screenshots/dashboard.png" width="100%" alt="Admin Dashboard"><br><sub><b>Main Dashboard:</b> Real-time analytics & KPIs</sub></td>
    <td><img src="assets/screenshots/login_page.png" width="100%" alt="Login Page"><br><sub><b>Auth System:</b> Secure login with CSRF protection</sub></td>
  </tr>
  <tr>
    <td><img src="assets/screenshots/tickets.png" width="100%" alt="Tickets List"><br><sub><b>Ticket Center:</b> Role-based ticket management</sub></td>
    <td><img src="assets/screenshots/ticket_details.png" width="100%" alt="Ticket Timeline"><br><sub><b>Timeline:</b> Full communication & maintenance log</sub></td>
  </tr>
  <tr>
    <td><img src="assets/screenshots/assets.png" width="100%" alt="Asset Inventory"><br><sub><b>Asset Tracking:</b> Hardware lifecycle & warranty tracking</sub></td>
    <td><img src="assets/screenshots/consumables.png" width="100%" alt="Consumables stock"><br><sub><b>Inventory:</b> Real-time consumable stock alerts</sub></td>
  </tr>
  <tr>
    <td><img src="assets/screenshots/audit_logs.png" width="100%" alt="Audit Logs"><br><sub><b>Security:</b> Full administrative audit trail</sub></td>
    <td><img src="assets/screenshots/pdf_report.png" width="100%" alt="PDF Export"><br><sub><b>Reporting:</b> Professional PDF export for operations</sub></td>
  </tr>
</table>

---

Developed for efficient IT internal operations.
