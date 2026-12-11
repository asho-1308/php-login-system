<?php
session_start();
require_once "config.php";

$name = $email = $password = $confirm_password = "";
$name_err = $email_err = $password_err = $confirm_password_err = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Validate Full Name
    if (empty(trim($_POST["name"]))) {
        $name_err = "Please enter your full name.";
    } else {
        $name = trim($_POST["name"]);
    }

    // 2. Validate Email
    if (empty(trim($_POST["email"]))) {
        $email_err = "Please enter your email address.";
    } elseif (!filter_var(trim($_POST["email"]), FILTER_VALIDATE_EMAIL)) {
        $email_err = "Please enter a valid email address.";
    } else {
        $sql = "SELECT uid FROM users WHERE email = ?";
        if ($stmt = mysqli_prepare($conn, $sql)) {
            mysqli_stmt_bind_param($stmt, "s", $param_email);
            $param_email = trim($_POST["email"]);

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_store_result($stmt);
                if (mysqli_stmt_num_rows($stmt) == 1) {
                    $email_err = "An account with this email already exists.";
                } else {
                    $email = trim($_POST["email"]);
                }
            } else {
                echo "Oops! Something went wrong. Please try again later.";
            }
            mysqli_stmt_close($stmt);
        }
    }

    // 3. Validate Password
    if (empty(trim($_POST["password"]))) {
        $password_err = "Please enter a password.";
    } elseif (strlen(trim($_POST["password"])) < 6) {
        $password_err = "Password must be at least 6 characters.";
    } else {
        $password = trim($_POST["password"]);
    }

    // 4. Validate Re-enter Password
    if (empty(trim($_POST["confirm_password"]))) {
        $confirm_password_err = "Please re-enter your password.";
    } else {
        $confirm_password = trim($_POST["confirm_password"]);
        if (empty($password_err) && ($password !== $confirm_password)) {
            $confirm_password_err = "Passwords do not match.";
        }
    }

    // 5. Insert into database (uid auto-increments 1, 2, 3... automatically)
    if (empty($name_err) && empty($email_err) && empty($password_err) && empty($confirm_password_err)) {
        $sql = "INSERT INTO users (name, email, password) VALUES (?, ?, ?)";

        if ($stmt = mysqli_prepare($conn, $sql)) {
            mysqli_stmt_bind_param($stmt, "sss", $param_name, $param_email, $param_password);

            $param_name = $name;
            $param_email = $email;
            $param_password = password_hash($password, PASSWORD_DEFAULT);

            if (mysqli_stmt_execute($stmt)) {
                $_SESSION["toast"] = "Account created successfully! Please sign in.";
                header("location: login.php");
                exit;
            } else {
                echo "Something went wrong. Please try again later.";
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
    <title>Create Account</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="auth-wrapper">
        <!-- Left Brand / Info Panel -->
        <div class="auth-side">
            <div class="brand-pill">PHP + MySQL Auth</div>
            <h1>Start building with a secure account.</h1>
            <p>Your profile is protected with salted bcrypt password hashing, prepared SQL statements, and isolated session management.</p>
            <ul class="feature-list">
                <li><span>✓</span> Auto-assigned sequential User ID (UID)</li>
                <li><span>✓</span> Duplicate email verification</li>
                <li><span>✓</span> Encrypted credential storage</li>
            </ul>
        </div>

        <!-- Right Form Panel -->
        <div class="auth-main">
            <div class="form-header">
                <h2>Create an account</h2>
                <p>Fill in your details below to register.</p>
            </div>

            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" novalidate>
                <div class="form-group">
                    <label for="name">Full Name</label>
                    <input type="text" id="name" name="name" placeholder="e.g. Kuganathan Ashokan" value="<?php echo htmlspecialchars($name); ?>" class="<?php echo !empty($name_err) ? 'input-error' : ''; ?>">
                    <?php if (!empty($name_err)): ?>
                        <span class="error"><?php echo $name_err; ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" placeholder="you@example.com" value="<?php echo htmlspecialchars($email); ?>" class="<?php echo !empty($email_err) ? 'input-error' : ''; ?>">
                    <?php if (!empty($email_err)): ?>
                        <span class="error"><?php echo $email_err; ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="password-wrap">
                            <input type="password" id="password" name="password" placeholder="Min. 6 chars" class="<?php echo !empty($password_err) ? 'input-error' : ''; ?>">
                            <button type="button" class="toggle-pw" onclick="togglePassword('password', this)">Show</button>
                        </div>
                        <?php if (!empty($password_err)): ?>
                            <span class="error"><?php echo $password_err; ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Re-enter Password</label>
                        <div class="password-wrap">
                            <input type="password" id="confirm_password" name="confirm_password" placeholder="Repeat password" class="<?php echo !empty($confirm_password_err) ? 'input-error' : ''; ?>">
                            <button type="button" class="toggle-pw" onclick="togglePassword('confirm_password', this)">Show</button>
                        </div>
                        <?php if (!empty($confirm_password_err)): ?>
                            <span class="error"><?php echo $confirm_password_err; ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <button type="submit" class="btn-primary">Create Account</button>
            </form>

            <p class="switch-link">Already have an account? <a href="login.php">Sign in</a></p>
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
    </script>
</body>
</html>