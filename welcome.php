<?php
// Initialize the session
session_start();

// Check if the user is logged in; if not, redirect to login page
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .modal-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.55);
            backdrop-filter: blur(4px);
            align-items: center;
            justify-content: center;
            padding: 20px;
            z-index: 1000;
        }
        .modal-backdrop.active {
            display: flex;
        }
        .modal-box {
            background: #ffffff;
            width: 100%;
            max-width: 380px;
            padding: 28px 24px;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 20px 40px rgba(15, 23, 42, 0.25);
            border: 1px solid #e2e8f0;
            animation: popIn 0.2s ease-out;
        }
        @keyframes popIn {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }
        .modal-box h3 {
            font-size: 1.2rem;
            color: #0f172a;
            margin-bottom: 8px;
        }
        .modal-box p {
            font-size: 0.9rem;
            color: #64748b;
            margin-bottom: 22px;
            line-height: 1.5;
        }
        .modal-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
        .btn-cancel {
            padding: 11px 14px;
            background: #f1f5f9;
            color: #334155;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-family: inherit;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-cancel:hover {
            background: #e2e8f0;
        }
        .btn-confirm-out {
            display: inline-block;
            padding: 11px 14px;
            background: #ef4444;
            color: #ffffff;
            text-decoration: none;
            border-radius: 10px;
            font-size: 0.9rem;
            font-weight: 600;
        }
        .btn-confirm-out:hover {
            background: #dc2626;
        }
    </style>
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

    <div class="dashboard-wrapper">
        <div class="avatar-circle">
            <?php echo strtoupper(substr(htmlspecialchars($_SESSION["name"]), 0, 1)); ?>
        </div>
        <span class="uid-tag">UID #<?php echo htmlspecialchars($_SESSION["uid"]); ?> • Active Session</span>
        <h2>Hi, <?php echo htmlspecialchars($_SESSION["name"]); ?>!</h2>
        <p style="color: #64748b; font-size: 0.92rem; margin-top: 8px; line-height: 1.5;">
            Signed in as <strong><?php echo htmlspecialchars($_SESSION["email"]); ?></strong>. Your PHP session is active and protected.
        </p>
        <button type="button" class="btn-logout" style="border: none; cursor: pointer;" onclick="openLogoutModal()">Sign Out</button>
    </div>

    <!-- Sign Out Confirmation Modal -->
    <div class="modal-backdrop" id="logoutModal" onclick="closeModalOnBackdrop(event)">
        <div class="modal-box">
            <h3>Confirm Sign Out</h3>
            <p>Are you sure you want to end your current session and sign out?</p>
            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeLogoutModal()">Cancel</button>
                <a href="logout.php" class="btn-confirm-out">Yes, Sign Out</a>
            </div>
        </div>
    </div>

    <script>
        const modal = document.getElementById('logoutModal');

        function openLogoutModal() {
            modal.classList.add('active');
        }

        function closeLogoutModal() {
            modal.classList.remove('active');
        }

        function closeModalOnBackdrop(e) {
            if (e.target === modal) {
                closeLogoutModal();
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