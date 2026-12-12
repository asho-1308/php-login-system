<?php
session_start();
require_once "config.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

$email = "";
$email_err = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (empty(trim($_POST["email"]))) {
        $email_err = "Please enter your registered email address.";
    } elseif (!filter_var(trim($_POST["email"]), FILTER_VALIDATE_EMAIL)) {
        $email_err = "Please enter a valid email address.";
    } else {
        $email = trim($_POST["email"]);

        // Check if the user's email exists in the database
        $sql = "SELECT uid, name FROM users WHERE email = ?";
        if ($stmt = mysqli_prepare($conn, $sql)) {
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);

            if (mysqli_stmt_num_rows($stmt) == 1) {
                mysqli_stmt_bind_result($stmt, $uid, $name);
                mysqli_stmt_fetch($stmt);
                mysqli_stmt_close($stmt);

                // Generate 6-digit OTP and 10-minute expiry
                $otp = strval(random_int(100000, 999999));
                $expiry = date("Y-m-d H:i:s", strtotime("+10 minutes"));

                // Save OTP to database
                $update_sql = "UPDATE users SET reset_otp = ?, otp_expiry = ? WHERE email = ?";
                if ($up_stmt = mysqli_prepare($conn, $update_sql)) {
                    mysqli_stmt_bind_param($up_stmt, "sss", $otp, $expiry, $email);
                    mysqli_stmt_execute($up_stmt);
                    mysqli_stmt_close($up_stmt);
                }

                // Send OTP via Gmail SMTP using ashocrush@gmail.com
                $mail = new PHPMailer(true);
                try {
                    $mail->isSMTP();
                    $mail->Host       = 'smtp.gmail.com';
                    $mail->SMTPAuth   = true;
                    $mail->Username   = 'ashocrush@gmail.com';
                    $mail->Password   = 'syoo fjut emmt jgrg';
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port       = 587;

                    $mail->setFrom('ashocrush@gmail.com', 'PHP Auth System');
                    $mail->addAddress($email, $name);

                    $mail->isHTML(true);
                    $mail->Subject = 'Password Reset OTP Verification';
                    $mail->Body    = "
                        <div style='font-family: Arial, sans-serif; padding: 20px; border: 1px solid #e2e8f0; border-radius: 10px;'>
                            <h2 style='color: #065f46;'>Password Reset Request</h2>
                            <p>Hi <strong>" . htmlspecialchars($name) . "</strong>,</p>
                            <p>Use the 6-digit OTP below to reset your password. This code is valid for <strong>10 minutes</strong>.</p>
                            <div style='font-size: 28px; font-weight: bold; letter-spacing: 6px; color: #059669; background: #ecfdf5; padding: 14px 20px; border-radius: 8px; display: inline-block; margin: 12px 0;'>
                                {$otp}
                            </div>
                            <p style='color: #64748b; font-size: 13px;'>If you did not request this, please ignore this email.</p>
                        </div>";

                    $mail->send();

                    $_SESSION["reset_email"] = $email;
                    $_SESSION["toast"] = "A 6-digit OTP has been sent to " . $email;
                    header("location: verify_otp.php");
                    exit;
                } catch (Exception $e) {
                    $email_err = "Failed to send OTP email. Mailer Error: " . $mail->ErrorInfo;
                }
            } else {
                $email_err = "No account found with that email address.";
                mysqli_stmt_close($stmt);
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
    <title>Forgot Password</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-side">
            <div class="brand-pill">Account Recovery</div>
            <h1>Forgot your password?</h1>
            <p>Enter your registered email address and we will send a 6-digit one-time verification code to reset your credentials.</p>
            <ul class="feature-list">
                <li><span>✓</span> 6-digit encrypted OTP delivery</li>
                <li><span>✓</span> 10-minute automatic expiration</li>
                <li><span>✓</span> Instant password reset</li>
            </ul>
        </div>

        <div class="auth-main">
            <div class="form-header">
                <h2>Reset Password</h2>
                <p>Enter your registered email to receive an OTP.</p>
            </div>

            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" novalidate>
                <div class="form-group">
                    <label for="email">Registered Email Address</label>
                    <input type="email" id="email" name="email" placeholder="Enter your registered email" value="<?php echo htmlspecialchars($email); ?>" class="<?php echo !empty($email_err) ? 'input-error' : ''; ?>">
                    <?php if (!empty($email_err)): ?>
                        <span class="error"><?php echo $email_err; ?></span>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn-primary">Send OTP</button>
            </form>

            <p class="switch-link">Remembered your password? <a href="login.php">Back to Sign in</a></p>
        </div>
    </div>
</body>
</html>