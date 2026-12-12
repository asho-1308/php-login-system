<?php
session_start();
require_once "config.php";

if (!isset($_SESSION["reset_email"])) {
    header("location: forgot_password.php");
    exit;
}

$email = $_SESSION["reset_email"];
$otp = $new_password = $confirm_password = "";
$otp_err = $password_err = $confirm_password_err = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Validate OTP
    if (empty(trim($_POST["otp"]))) {
        $otp_err = "Please enter the 6-digit OTP.";
    } else {
        $otp = trim($_POST["otp"]);
    }

    // 2. Validate New Password
    if (empty(trim($_POST["new_password"]))) {
        $password_err = "Please enter a new password.";
    } elseif (strlen(trim($_POST["new_password"])) < 6) {
        $password_err = "Password must be at least 6 characters.";
    } else {
        $new_password = trim($_POST["new_password"]);
    }

    // 3. Validate Confirm Password
    if (empty(trim($_POST["confirm_password"]))) {
        $confirm_password_err = "Please confirm your new password.";
    } else {
        $confirm_password = trim($_POST["confirm_password"]);
        if (empty($password_err) && ($new_password !== $confirm_password)) {
            $confirm_password_err = "Passwords do not match.";
        }
    }

    // 4. Verify OTP against database & update password
    if (empty($otp_err) && empty($password_err) && empty($confirm_password_err)) {
        $sql = "SELECT reset_otp, otp_expiry FROM users WHERE email = ?";
        if ($stmt = mysqli_prepare($conn, $sql)) {
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_bind_result($stmt, $db_otp, $db_expiry);
            mysqli_stmt_fetch($stmt);
            mysqli_stmt_close($stmt);

            $current_time = date("Y-m-d H:i:s");

            if ($db_otp === null || $db_otp !== $otp) {
                $otp_err = "Invalid OTP code. Please check your email.";
            } elseif ($current_time > $db_expiry) {
                $otp_err = "This OTP has expired. Please request a new one.";
            } else {
                // Hash new password and clear used OTP
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $update_sql = "UPDATE users SET password = ?, reset_otp = NULL, otp_expiry = NULL WHERE email = ?";

                if ($up_stmt = mysqli_prepare($conn, $update_sql)) {
                    mysqli_stmt_bind_param($up_stmt, "ss", $hashed_password, $email);
                    if (mysqli_stmt_execute($up_stmt)) {
                        unset($_SESSION["reset_email"]);
                        $_SESSION["toast"] = "Password updated successfully! Sign in with your new password.";
                        header("location: login.php");
                        exit;
                    }
                    mysqli_stmt_close($up_stmt);
                }
            }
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
    <title>Verify OTP & Reset Password</title>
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
        <div class="auth-side">
            <div class="brand-pill">OTP Verification</div>
            <h1>Check your inbox.</h1>
            <p>We sent a 6-digit verification code to <strong><?php echo htmlspecialchars($email); ?></strong>. Enter the code along with your new password.</p>
            <ul class="feature-list">
                <li><span>✓</span> One-time code automatically cleared after use</li>
                <li><span>✓</span> Salted bcrypt password re-hashing</li>
            </ul>
        </div>

        <div class="auth-main">
            <div class="form-header">
                <h2>Verify OTP</h2>
                <p>Enter the 6-digit code and set your new password.</p>
            </div>

            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" novalidate>
                <div class="form-group">
                    <label for="otp">6-Digit OTP Code</label>
                    <input type="text" id="otp" name="otp" maxlength="6" placeholder="e.g. 482910" value="<?php echo htmlspecialchars($otp); ?>" class="<?php echo !empty($otp_err) ? 'input-error' : ''; ?>">
                    <?php if (!empty($otp_err)): ?>
                        <span class="error"><?php echo $otp_err; ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <div class="password-wrap">
                            <input type="password" id="new_password" name="new_password" placeholder="Min. 6 chars" class="<?php echo !empty($password_err) ? 'input-error' : ''; ?>">
                            <button type="button" class="toggle-pw" onclick="togglePassword('new_password', this)">Show</button>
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

                <button type="submit" class="btn-primary">Verify & Update Password</button>
            </form>

            <p class="switch-link">Didn't receive the code? <a href="forgot_password.php">Resend OTP</a></p>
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