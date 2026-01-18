<?php
require_once '../config.php';

// ==========================
// TEMP: Allow access without login
// ==========================
$user = null;

if (isset($_SESSION['user_id'])) {
    // Try to fetch from DB
    $user_id = $_SESSION['user_id'];
    $sql = "SELECT * FROM users WHERE user_id = ?";
    $params = array($user_id);
    $stmt = sqlsrv_query($conn, $sql, $params);

    if ($stmt !== false) {
        $user = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        sqlsrv_free_stmt($stmt);
    }
}

// Fallback: mock user for testing without login or DB
if (!$user) {
    $user = [
        'full_name'    => $_SESSION['username'] ?? 'Guest User',
        'room_number'  => $_SESSION['room_number'] ?? 'N/A',
        'phone_number' => $_SESSION['phone_number'] ?? 'N/A',
    ];
}

// Map fields for display
$user['name']  = $user['full_name'] ?? 'User';
$user['room']  = $user['room_number'] ?? 'N/A';
$user['phone'] = $user['phone_number'] ?? 'N/A';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complaint Management System - User</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
    <link rel="stylesheet" href="main_user_sidebar_design.css">
    <link rel="stylesheet" href="styles/user_front.css">
    <link rel="stylesheet" href="styles/complaint_history.css">
    <link rel="stylesheet" href="styles/about_us.css">
    <link rel="stylesheet" href="styles/account_settings.css">
    <link rel="stylesheet" href="styles/helps_and_faqs.css">
</head>
<body>
    <!-- Top Bar -->
    <header class="top-bar">
        <div class="logo-container">
            <img src="LOGO1.png" alt="LOGO" class="logo" />
            <span class="logo-text-complaint">Complaint</span>
            <span class="logo-text-desk">Desk</span>
        </div>

        <div class="account-name-bar">
            <span class="account-name"><?php echo htmlspecialchars($user['name']); ?></span>
            <span class="material-symbols-rounded account-icon">account_circle</span>
        </div>

        <div class="menu-toggle" id="menuToggle" onclick="toggleSidebar()">
            <span></span>
            <span></span>
            <span></span>
        </div>
    </header>

    <!-- Sidebar Navigation -->
    <aside class="sidebar" id="sidebar">
        <a href="?page=home" class="sidebar-link <?php echo (!isset($_GET['page']) || $_GET['page'] == 'home') ? 'active' : ''; ?>">
            <span class="sidebar-icon material-symbols-rounded">home</span>
            <span class="sidebar-text">Home</span>
        </a>
        <a href="?page=history" class="sidebar-link <?php echo (isset($_GET['page']) && $_GET['page'] == 'history') ? 'active' : ''; ?>">
            <span class="sidebar-icon material-symbols-rounded">history</span>
            <span class="sidebar-text">Complaint History</span>
        </a>
        <a href="?page=about" class="sidebar-link <?php echo (isset($_GET['page']) && $_GET['page'] == 'about') ? 'active' : ''; ?>">
            <span class="sidebar-icon material-symbols-rounded">info</span>
            <span class="sidebar-text">About Us</span>
        </a>
        <a href="?page=help" class="sidebar-link <?php echo (isset($_GET['page']) && $_GET['page'] == 'help') ? 'active' : ''; ?>">
            <span class="sidebar-icon material-symbols-rounded">help</span>
            <span class="sidebar-text">Help & FAQs</span>
        </a>
        <a href="?page=account" class="sidebar-link <?php echo (isset($_GET['page']) && $_GET['page'] == 'account') ? 'active' : ''; ?>">
            <span class="sidebar-icon material-symbols-rounded">settings</span>
            <span class="sidebar-text">Account Settings</span>
        </a>
    </aside>

    <!-- Main Content Area -->
    <div class="main-wrapper">
        <div id="content-container">
            <?php
            $page = isset($_GET['page']) ? $_GET['page'] : 'home';
            
            switch($page) {
                case 'home':
                    if (file_exists('pages/user_front.php')) {
                        include 'pages/user_front.php';
                    } else {
                        echo "<div style='padding: 20px;'>user_front.php not found!</div>";
                    }
                    break;
                case 'history':
                    if (file_exists('pages/complaint_history.php')) {
                        include 'pages/complaint_history.php';
                    } else {
                        echo "<div style='padding: 20px;'>Page not found</div>";
                    }
                    break;
                case 'about':
                    if (file_exists('pages/about_us.php')) {
                        include 'pages/about_us.php';
                    } else {
                        echo "<div style='padding: 20px;'>Page not found</div>";
                    }
                    break;
                case 'help':
                    if (file_exists('pages/helps_and_faqs.php')) {
                        include 'pages/helps_and_faqs.php';
                    } else {
                        echo "<div style='padding: 20px;'>Page not found</div>";
                    }
                    break;
                case 'account':
                    if (file_exists('pages/account_setings.php')) {
                        include 'pages/account_setings.php';
                    } else {
                        echo "<div style='padding: 20px;'>Page not found</div>";
                    }
                    break;
                default:
                    if (file_exists('pages/user_front.php')) {
                        include 'pages/user_front.php';
                    } else {
                        echo "<div style='padding: 20px;'>Page not found</div>";
                    }
            }
            ?>
        </div>
    </div>

    <script>
        window.BASE_URL = '<?php echo BASE_URL; ?>';
        <?php if (isset($_SESSION['user_id'])): ?>
            const CURRENT_USER_ID = <?php echo json_encode($_SESSION['user_id']); ?>;
        <?php endif; ?>
        
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('open');
        }

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const menuToggle = document.getElementById('menuToggle');
            
            if (window.innerWidth <= 768) {
                if (!sidebar.contains(event.target) && !menuToggle.contains(event.target)) {
                    sidebar.classList.remove('open');
                }
            }
        });
    </script>

    <!-- Page-specific Scripts -->
    <script src="js/complaints.js"></script>
</body>
</html>