# PHP & MySQL Authentication System

A complete user registration, authentication, and password recovery system built with PHP, MySQLi, PHPMailer, and custom CSS. It implements salted bcrypt password hashing, SQL injection prevention via prepared statements, session fixation protection, email-based OTP password resets, one-time flash toast notifications, and a confirmation modal for signing out.

---

## Project Overview

This application provides a secure authentication workflow inside a modern emerald-and-slate split-screen interface:

- **User Registration (`register.php`):** Validates full name, email format, password length (minimum 6 characters), and password confirmation matching. Checks for duplicate email addresses, hashes passwords via `password_hash()`, and assigns an auto-incrementing User ID (`uid`).
- **User Login (`login.php`):** Verifies credentials against the database using `password_verify()`, prevents session fixation with `session_regenerate_id(true)`, stores authenticated session metadata (`uid`, `name`, `email`), and links directly to account recovery.
- **Forgot Password (`forgot_password.php`):** Verifies that the requested email is registered in the `users` table, generates a cryptographically random 6-digit OTP with a 10-minute expiration window, stores it in MySQL, and dispatches the verification code via Gmail SMTP using PHPMailer.
- **OTP Verification & Reset (`verify_otp.php`):** Validates the 6-digit OTP and expiration timestamp against the database, hashes the new password with bcrypt, clears the used OTP fields (`reset_otp` and `otp_expiry`), and redirects back to `login.php`.
- **Protected Dashboard (`welcome.php`):** Restricts access to authenticated sessions (`$_SESSION["loggedin"] === true`), displays the user's dynamic avatar initial, sequential `uid`, name, and email, and triggers a custom confirmation modal before signing out.
- **Session Termination (`logout.php`):** Unsets all `$_SESSION` variables, destroys the active session with `session_destroy()`, and redirects cleanly to `login.php`.
- **Responsive UI (`style.css`):** Wide split-screen card layout (`1080px`) with password visibility toggles (`Show` / `Hide`), confirmation modals, and auto-dismissing toast notifications.

### Project Structure

```text
php-login-system/
├── PHPMailer/              # PHPMailer library (manual source installation)
│   └── src/
│       ├── Exception.php
│       ├── PHPMailer.php
│       └── SMTP.php
├── config.php              # MySQLi database connection configuration
├── register.php            # User registration form, validation & DB insertion
├── login.php               # User login form, credential verification & session start
├── forgot_password.php     # OTP generation & Gmail SMTP email delivery
├── verify_otp.php          # 6-digit OTP verification & password update
├── welcome.php             # Session-protected user dashboard & sign-out modal
├── logout.php              # Session destruction & redirect handler
├── style.css               # Split-screen layout, dashboard, modal & toast styles
├── screenshots/            # Database and application UI screenshots
│   ├── db-users-table.png
│   ├── register-page.png
│   ├── login-page.png
│   ├── forgot-password.png
│   ├── verify-otp.png
│   ├── welcome-dashboard.png
│   └── logout-confirm.png
└── README.md               # Project documentation
```

### Security Practices Implemented

| Security Measure | Implementation |
| :--- | :--- |
| **Password Storage** | One-way salted hashing via `password_hash($password, PASSWORD_DEFAULT)` |
| **SQL Injection Prevention** | Parameterized queries using `mysqli_prepare()` and `mysqli_stmt_bind_param()` |
| **XSS Mitigation** | Output escaping with `htmlspecialchars()` on all user-supplied values |
| **Session Security** | `session_regenerate_id(true)` on login and full `session_destroy()` on logout |
| **OTP Password Recovery** | Cryptographic `random_int(100000, 999999)` codes with 10-minute expiry and automatic invalidation after reset |
| **Route Protection** | Server-side `$_SESSION["loggedin"]` checks at the top of `welcome.php` |

---

## How to Set Up and Run the Project

### Prerequisites
- [XAMPP](https://www.apachefriends.org/) (Apache + MySQL/MariaDB + PHP 8.x)
- A Google Account with **2-Step Verification** and a generated **App Password** for SMTP delivery
- A modern web browser (Chrome, Edge, Firefox)

### 1. Place the Project in XAMPP `htdocs`
Clone or copy the repository into your local XAMPP web root directory (`C:\xampp\htdocs\php-login-system`):
```bash
cd C:\xampp\htdocs
git clone [https://github.com/asho-1308/](https://github.com/asho-1308/)<your-repo-name>.git php-login-system
```

### 2. Start Apache and MySQL
1. Open the **XAMPP Control Panel**.
2. Click **Start** next to **Apache** (configured on port `8080`) and **MySQL** (port `3306`).

### 3. Create the Database and `users` Table
1. Open **phpMyAdmin** at `http://localhost:8080/phpmyadmin`.
2. Create a new database named `login system`.
3. Select the `login system` database, open the **SQL** tab, and execute:
   ```sql
   CREATE TABLE users (
       uid INT(11) NOT NULL AUTO_INCREMENT,
       name VARCHAR(100) NOT NULL,
       email VARCHAR(150) NOT NULL UNIQUE,
       password VARCHAR(255) NOT NULL,
       reset_otp VARCHAR(6) NULL,
       otp_expiry DATETIME NULL,
       created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
       PRIMARY KEY (uid)
   );
   ```

### 4. Configure `config.php` and Gmail SMTP
1. Verify that `config.php` matches your local MySQL server credentials:
   ```php
   <?php
   define('DB_SERVER', 'localhost');
   define('DB_USERNAME', 'root');
   define('DB_PASSWORD', '');
   define('DB_NAME', 'login system');

   $conn = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

   if ($conn === false) {
       die("ERROR: Could not connect. " . mysqli_connect_error());
   }
   ?>
   ```
2. Open `forgot_password.php` and add your Gmail address and 16-character Google App Password (without spaces):
   ```php
   $mail->Username   = 'your-email@gmail.com';
   $mail->Password   = 'YOUR_16_CHAR_APP_PASSWORD';
   ```
   *(Before pushing to a public GitHub repository, replace the App Password with a placeholder so credentials are not exposed.)*

### 5. Run the Application
Open your browser and test the authentication and recovery workflow:
1. **Register a new account:** `http://localhost:8080/php-login-system/register.php`
2. **Sign in:** `http://localhost:8080/php-login-system/login.php`
3. **Request password reset OTP:** `http://localhost:8080/php-login-system/forgot_password.php`
4. **Verify OTP & update password:** `http://localhost:8080/php-login-system/verify_otp.php`
5. **View protected dashboard & sign out:** `http://localhost:8080/php-login-system/welcome.php`

---

## Screenshots

### 1. Database Schema & `users` Table (`phpMyAdmin`)
![Database Users Table](screenshots/db-users-table.png)

### 2. Registration Page (`register.php`)
![Registration Page](screenshots/register-page.png)

### 3. Login Page & Toast Notification (`login.php`)
![Login Page](screenshots/login-page.png)

### 4. Forgot Password OTP Request (`forgot_password.php`)
![Forgot Password Page](screenshots/forgot-password.png)

### 5. OTP Verification & Password Reset (`verify_otp.php`)
![Verify OTP Page](screenshots/verify-otp.png)

### 6. Protected Dashboard (`welcome.php`)
![Welcome Dashboard](screenshots/welcome-dashboard.png)

### 7. Sign-Out Confirmation Modal
![Sign Out Confirmation Modal](screenshots/logout-confirm.png)

---

## Tutorial & Demo Reference

- **Tutorial Used:** [PHP Login System Tutorial](https://www.youtube.com/watch?v=gCo6JqGMi30)
- **Screencast Walkthrough:** [Add your Loom or Google Drive video link here]