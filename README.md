# نظام تحليل بلاغات المستهلكين
**Consumer Complaints Management & Analytics System**

A web-based system for managing, tracking, and analyzing consumer complaints across different regions and business activity types in Saudi Arabia.

---

## Features

- **Complaint Management** — Add, view, edit, and track complaints with full details (status, priority, source, assignee)
- **Interactive Dashboard** — Visual charts for complaints by region, activity type, and status
- **Analytics** — Trend analysis and statistical breakdowns
- **User Management** — Role-based access control (Admin, Manager, Viewer)
- **Export** — Export complaint data for external reporting
- **Audit Trail** — Complaint action history logging
- **Full Arabic UI** — RTL layout with Arabic localization and date formatting
- **CSRF Protection** — Token-based form security

---

## Tech Stack

| Layer | Technology |
|-------|-----------|
| Backend | PHP 8.x |
| Database | MySQL / MariaDB (via PDO) |
| Frontend | Bootstrap 5.3, Bootstrap Icons |
| Charts | Chart.js |
| Fonts | Noto Sans Arabic (Google Fonts) |
| Server | Apache (XAMPP) |

---

## Prerequisites

- [XAMPP](https://www.apachefriends.org/) (or any Apache + PHP + MySQL stack)
- PHP 8.0+
- MySQL 5.7+ / MariaDB 10.4+

---

## Installation

### 1. Clone or copy the project

Place the project folder inside your XAMPP `htdocs` directory:

```
C:\xampp\htdocs\consumer_complaints_system\
```

### 2. Import the database

1. Open **phpMyAdmin** at `http://localhost/phpmyadmin`
2. Create a new database named `consumer_complaints`
3. Import the SQL file:

```
sql/consumer_complaints.sql
```

> This will create all tables (`complaints`, `regions`, `activity_types`, `users`, `complaint_actions`) and seed sample data.

### 3. Configure database connection

Open `config/database.php` and verify the settings match your environment:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'consumer_complaints');
define('DB_USER', 'root');
define('DB_PASS', '');         // Change if you have a MySQL password
```

> ⚠️ Change `ENCRYPTION_KEY` to a secure value before deploying to production.

### 4. Start Apache and MySQL

Launch XAMPP Control Panel and start both **Apache** and **MySQL**.

### 5. Open the application

Navigate to:

```
http://localhost/consumer_complaints_system/
```

---

## Default Login

| Field | Value |
|-------|-------|
| Username | `admin` |
| Password | `123456` |

> Change this password immediately after your first login.

---

## User Roles

| Role | Permissions |
|------|------------|
| `admin` | Full access — manage users, complaints, and settings |
| `manager` | Manage and update complaints |
| `viewer` | Read-only access to complaints and dashboard |

---

## Project Structure

```
consumer_complaints_system/
├── config/
│   └── database.php          # DB connection and app constants
├── includes/
│   └── functions.php         # Shared helper functions
├── api/
│   ├── complaints_by_activity.php
│   ├── complaints_by_region.php
│   ├── complaints_status.php
│   ├── complaints_trends.php
│   └── dashboard_data.php
├── css/
│   └── dashboard.css
├── js/
│   ├── dashboard.js
│   └── dashboard_charts.js
├── sql/
│   ├── consumer_complaints.sql   # Main schema + seed data
│   ├── database.sql
│   └── setup_database.sql
├── index.php                 # Login page
├── dashboard.php             # Main dashboard
├── complaints.php            # Complaints list
├── add_complaint.php         # New complaint form
├── edit_complaint.php        # Edit complaint
├── view_complaint.php        # Complaint detail view
├── export_complaints.php     # Data export
├── analytics.php             # Analytics page
├── users.php                 # User management (admin only)
├── profile.php               # User profile
├── logout.php
└── README.md
```

---

## Database Schema

| Table | Description |
|-------|-------------|
| `complaints` | Core complaint records |
| `regions` | Saudi Arabian regions (Riyadh, Jeddah, etc.) |
| `activity_types` | Business categories (restaurants, banking, telecom, etc.) |
| `users` | System users with roles |
| `complaint_actions` | Audit log of actions taken on complaints |

### Complaint Statuses
`جديد` (New) → `قيد المعالجة` (In Progress) → `تم الحل` (Resolved) → `مغلق` (Closed)

### Complaint Priorities
`منخفض` (Low) · `متوسط` (Medium) · `عالي` (High) · `عاجل` (Urgent)

### Complaint Sources
`موقع ويب` (Website) · `هاتف` (Phone) · `بريد إلكتروني` (Email) · `زيارة شخصية` (In-person)

---

## Security Notes

- Passwords are hashed using PHP's `password_hash()` (bcrypt)
- All database queries use PDO prepared statements
- User inputs are sanitized via `htmlspecialchars` and `stripslashes`
- CSRF tokens protect all forms
- Session-based authentication with role hierarchy enforcement
- Update `ENCRYPTION_KEY` in `config/database.php` before any production deployment

---

## Version

`1.0.0` — Timezone: `Asia/Riyadh`
