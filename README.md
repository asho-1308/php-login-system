# PHP Login & Authentication System

A secure user registration and login system built with PHP and MySQLi, featuring password hashing, prepared statements, and session-based access control.

## Features
- **User Registration (`register.php`):** Input validation, duplicate username checks, and secure password hashing via `password_hash()`.
- **User Login (`login.php`):** Credential verification using `password_verify()` and PHP session initialization.
- **Protected Dashboard (`welcome.php`):** Restricts access to authenticated sessions (`$_SESSION["loggedin"]`) and redirects unauthenticated visitors.
- **Session Logout (`logout.php`):** Clears session variables, destroys the active session, and redirects to the login screen.

## Setup & Installation
1. Clone this repository into your local server's web root (e.g., `C:\xampp\htdocs\php-login-system`).
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open **phpMyAdmin**, create a database named `login system`, and run the following SQL to create the `users` table:
   ```sql
   CREATE TABLE users (
       id INT(11) NOT NULL PRIMARY KEY AUTO_INCREMENT,
       username VARCHAR(50) NOT NULL UNIQUE,
       password VARCHAR(255) NOT NULL,
       created_at DATETIME DEFAULT CURRENT_TIMESTAMP
   );