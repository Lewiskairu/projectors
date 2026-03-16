# OptiTrack Pro - SaaS Projector Monitoring Platform

This is a complete, production-grade SaaS platform built for monitoring and controlling network projectors across a campus environment using the PJLink protocol (Port 4352).

## Technologies Used
* **Backend:** Custom lightweight PHP 8.2 MVC framework
* **Frontend:** TailwindCSS, Vanilla JS, View Templates
* **Visuals:** Three.js (3D Authentication login screen), Chart.js (Analytics)
* **Database:** MySQL / MariaDB (PDO)
* **Background Tasks:** PHP Cron scripts

---

## 🚀 Setup Instructions for Linux/Windows Server

### 1. Requirements
* PHP 8.2+ with PDO & ext-sockets enabled
* MySQL 8.0+
* Web Server (Apache/Nginx or XAMPP)

### 2. Database Configuration
1. Create a MySQL database named `optitrack_pro`.
2. Import the provided schema:
   ```bash
   mysql -u root -p optitrack_pro < database/schema.sql
   ```
3. The SQL schema will automatically insert an initial Admin account:
   * **Username:** `admin`
   * **Password:** `admin123`

### 3. Application Configuration
1. Rename or ensure `.env` is present in the project root:
   ```env
    APP_NAME="OptiTrack Pro"
    APP_ENV=production
    APP_DEBUG=false
    APP_URL=http://your-server-ip/projectors

    DB_HOST=localhost
    DB_NAME=optitrack_pro
    DB_USER=root
    DB_PASS=your_password

    # PJLink Settings
    PJLINK_TIMEOUT=2
    PJLINK_PORT=4352
   ```
2. Update the `APP_URL` and `DB_` credentials to match your environment.

### 4. Background Monitoring (Cron Job)
The system relies on a background script to scan projectors and generate alerts automatically without relying on web requests.

Add the following to your Linux `crontab -e`:
```bash
# Run OptiTrack sync every 5 minutes
*/5 * * * * cd /path/to/projectors/scripts && php cron_sync.php >> /var/log/optitrack_cron.log 2>&1
```
*(On Windows, set up a Task Scheduler task to run `php.exe c:\xampp\htdocs\projectors\scripts\cron_sync.php` every 5 minutes).*

### 5. Web Server Root
Point your web server document root to the `public/` folder, or if running out of an alias like `/projectors`, ensure routing handles the `/public/index.php` entry point.

---

## 🔒 Security Best Practices Implemented
* **PDO Prepared Statements:** Complete protection against SQL Injection.
* **Password Hashing:** Uses secure PHP `password_hash()` (bcrypt).
* **Role-based Access Control:** Distinct Admin, Technician, and Viewer permissions enforced via Middleware.
* **PJLink Security:** Supports protocol MD5 Auth challenges for protected devices.

## 🌟 Key Features
* **Live Dashboard:** Real-time metrics with pulsing UI elements.
* **3D Auth Screen:** High-end visual experience for logins.
* **Automation:** Night shutdown scheduling for energy savings.
* **Analytics:** Visual tracking of device usage.
