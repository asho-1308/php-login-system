<?php
// Initialize the session
session_start();

// Check if the user is already logged in; if yes, redirect to welcome page
if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    header("location: welcome.php");
    exit;
}

require_once "config.php";

$email = $password = "";
$email_err = $password_err = $login_err = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Validate Email
    if (empty(trim($_POST["email"]))) {
        $email_err = "Please enter your email address.";
    } elseif (!filter_var(trim($_POST["email"]), FILTER_VALIDATE_EMAIL)) {
        $email_err = "Please enter a valid email address.";
    } else {
        $email = trim($_POST["email"]);
    }

    // 2. Validate Password
    if (empty(trim($_POST["password"]))) {
        $password_err = "Please enter your password.";
    } else {
        $password = trim($_POST["password"]);
    }

    // 3. Verify Credentials against database
    if (empty($email_err) && empty($password_err)) {
        $sql = "SELECT uid, name, email, password FROM users WHERE email = ?";

        if ($stmt = mysqli_prepare($conn, $sql)) {
            mysqli_stmt_bind_param($stmt, "s", $param_email);
            $param_email = $email;

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_store_result($stmt);

                if (mysqli_stmt_num_rows($stmt) == 1) {
                    mysqli_stmt_bind_result($stmt, $uid, $name, $db_email, $hashed_password);
                    if (mysqli_stmt_fetch($stmt)) {
                        if (password_verify($password, $hashed_password)) {
                            // Regenerate session ID to prevent session fixation
                            session_regenerate_id(true);

                            // Store user details in session variables
                            $_SESSION["loggedin"] = true;
                            $_SESSION["uid"] = $uid;
                            $_SESSION["name"] = $name;
                            $_SESSION["email"] = $db_email;
                            $_SESSION["toast"] = "Welcome back, " . $name . "! Login successful.";

                            header("location: welcome.php");
                            exit;
                        } else {
                            $login_err = "Invalid email or password.";
                        }
                    }
                } else {
                    $login_err = "Invalid email or password.";
                }
            } else {
                echo "Oops! Something went wrong. Please try again later.";
            }
            mysqli_stmt_close($stmt);
        }
    }
    mysqli_close($conn);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php if (isset($_SESSION["toast"])): ?>
        <div class="toast-notification" id="toastMsg">
            <span class="toast-icon">✓</span>
            <span><?php echo htmlspecialchars($_SESSION["toast"]); ?></span>
            <button type="button" class="toast-close" onclick="dismissToast()">×</button>
        </div>
        <?php unset($_SESSION["toast"]); ?>
    <?php endif; ?>

    <div class="auth-wrapper">
        <!-- Left Brand / Info Panel -->
        <div class="auth-side">
            <div class="brand-pill">PHP + MySQL Auth</div>
            <h1>Welcome back to your workspace.</h1>
            <p>Sign in with your registered email address to verify your credentials and start an authenticated session.</p>
            <ul class="feature-list">
                <li><span>✓</span> Bcrypt password verification</li>
                <li><span>✓</span> Prepared MySQLi queries</li>
                <li><span>✓</span> Session-protected dashboard</li>
            </ul>
        </div>

        <!-- Right Form Panel -->
        <div class="auth-main">
            <div class="form-header">
                <h2>Sign in</h2>
                <p>Enter your email and password to continue.</p>
            </div>

            <?php if (!empty($login_err)): ?>
                <div class="alert"><?php echo $login_err; ?></div>
            <?php endif; ?>

            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" novalidate>
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" placeholder="you@example.com" value="<?php echo htmlspecialchars($email); ?>" class="<?php echo !empty($email_err) ? 'input-error' : ''; ?>">
                    <?php if (!empty($email_err)): ?>
                        <span class="error"><?php echo $email_err; ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="password-wrap">
                        <input type="password" id="password" name="password" placeholder="Enter your password" class="<?php echo !empty($password_err) ? 'input-error' : ''; ?>">
                        <button type="button" class="toggle-pw" onclick="togglePassword('password', this)">Show</button>
                    </div>
                    <?php if (!empty($password_err)): ?>
                        <span class="error"><?php echo $password_err; ?></span>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn-primary">Sign In</button>
            </form>

            <p class="switch-link">Don't have an account? <a href="register.php">Create one</a></p>
        </div>
    </div>

    <script>
        function togglePassword(fieldId, btn) {
            const input = document.getElementById(fieldId);
            if (input.type === "password") {
                input.type = "text";
                btn.textContent = "Hide";
            } else {
                input.type = "password";
                btn.textContent = "Show";
            }
        }

        function dismissToast() {
            const toast = document.getElementById('toastMsg');
            if (toast) {
                toast.classList.add('hide');
                setTimeout(() => toast.remove(), 350);
            }
        }
        setTimeout(dismissToast, 4000);
    </script>
</body>
</html>