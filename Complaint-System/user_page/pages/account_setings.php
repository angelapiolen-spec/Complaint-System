<?php
require_once dirname(dirname(__DIR__)) . '/config.php';
requireLogin();

// ==========================
// GET USER DATA
// ==========================
$user = [
    'user_id' => '',
    'full_name' => 'Guest User',
    'email' => 'guest@example.com',
    'phone_number' => 'N/A',
    'room_number' => 'N/A',
    'member_since' => 'N/A',
];

if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $sql = "SELECT user_id, full_name, email, phone_number, room_number, created_at FROM users WHERE user_id = ?";
    $params = array($user_id);
    $stmt = sqlsrv_query($conn, $sql, $params);
    
    if ($stmt !== false) {
        $user = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        if (!$user) {
            $user = $_SESSION ?? $user;
        } else {
            // Format the date if it exists
            if ($user['created_at']) {
                $date = $user['created_at'];
                $user['member_since'] = $date instanceof DateTime ? $date->format('F d, Y') : $user['created_at'];
            }
        }
        sqlsrv_free_stmt($stmt);
    }
}

$success_message = '';
$error_message = '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Settings - Complaint System</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
    <link rel="stylesheet" href="styles/account_settings.css">
</head>
<body>

<div class="main-content">
    <h1 class="greeting">Account Settings</h1>
    <p class="subtitle">Welcome to your profile!</p>

    <?php if ($success_message): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
    <?php endif; ?>

    <?php if ($error_message): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <div class="container">
        <!-- Profile Card -->
        <div class="profile-card">
            <div class="profile-header">
                <div class="avatar-container">
                    <div class="avatar"><span class="material-symbols-rounded">person</span></div>
                </div>
                <h2 class="profile-name"><?php echo htmlspecialchars($user['full_name'] ?? 'User', ENT_QUOTES); ?></h2>
                <div class="profile-role"><span class="material-symbols-rounded">account_circle</span>User</div>
            </div>

                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-icon">
                            <span class="material-symbols-rounded">badge</span>
                        </div>
                        <div class="info-content">
                            <div class="info-label">Full Name</div>
                            <div class="info-value"><?php echo htmlspecialchars($user['full_name'] ?? 'N/A', ENT_QUOTES); ?></div>
                        </div>
                    </div>

                    <div class="info-item">
                        <div class="info-icon">
                            <span class="material-symbols-rounded">email</span>
                        </div>
                        <div class="info-content">
                            <div class="info-label">Email Address</div>
                            <div class="info-value"><?php echo htmlspecialchars($user['email'] ?? 'N/A', ENT_QUOTES); ?></div>
                        </div>
                    </div>

                    <div class="info-item">
                        <div class="info-icon">
                            <span class="material-symbols-rounded">phone</span>
                        </div>
                        <div class="info-content">
                            <div class="info-label">Phone Number</div>
                            <div class="info-value"><?php echo htmlspecialchars($user['phone_number'] ?? 'N/A', ENT_QUOTES); ?></div>
                        </div>
                    </div>

                    <div class="info-item">
                        <div class="info-icon">
                            <span class="material-symbols-rounded">door_front</span>
                        </div>
                        <div class="info-content">
                            <div class="info-label">Room Number</div>
                            <div class="info-value"><?php echo htmlspecialchars($user['room_number'] ?? 'N/A', ENT_QUOTES); ?></div>

                        </div>

                    </div>

                    <div class="info-item">
                        <div class="info-icon">
                            <span class="material-symbols-rounded">date_range</span>
                        </div>
                        <div class="info-content">
                            <div class="info-label">Member Since</div>
                            <div class="info-value"><?php echo htmlspecialchars($user['member_since'] ?? 'N/A', ENT_QUOTES); ?></div>
                        </div>
                    </div>

                </div>

                <button class="edit-profile-btn" onclick="openEditModal()">
                    <span class="material-symbols-rounded">edit</span>
                    Edit Profile
                </button>
            </div>

            <!-- Actions Card -->
            <div class="actions-card">

                <!-- Security Settings -->
                <div class="action-item">
                    <div class="action-header">
                        <div class="action-icon-circle security">
                            <span class="material-symbols-rounded">lock</span>
                        </div>
                        <div class="action-content">
                            <h3 class="action-title">Security Settings</h3>
                            <p class="action-subtitle">Manage your login credentials and keep your account secure.</p>
                        </div>
                    </div>
                    <button class="action-btn security" onclick="openPasswordModal()">
                        <span class="material-symbols-rounded">key</span>
                        Change Password
                    </button>
                </div>

                <!-- Logout -->
                <div class="action-item logout">
                    <div class="action-header">
                        <div class="action-icon-circle logout">
                            <span class="material-symbols-rounded">logout</span>
                        </div>
                        <div class="action-content">
                            <h3 class="action-title">Logout</h3>
                            <p class="action-subtitle">End your current session and return to the login page.</p>
                        </div>
                    </div>
                    <a class="action-btn logout-btn" href="<?php echo BASE_URL; ?>/user_page/logout.php">
                        <span class="material-symbols-rounded">logout</span>
                        Logout Now
                    </a>
                </div>

                <!-- Information -->
                <div class="action-item info">
                    <div class="action-header">
                        <div class="action-icon-circle info">
                            <span class="material-symbols-rounded">info</span>
                        </div>
                        <div class="action-content">
                            <h3 class="action-title">Account Information</h3>
                            <p class="action-subtitle">View additional details and helpful resources about your account.</p>
                        </div>
                    </div>
                    <button class="action-btn info" onclick="openExtrasModal()">
                        <span class="material-symbols-rounded">description</span>
                        View Details
                    </button>
                </div>

            </div>
        </div>
    </div>

<!-- Edit Profile Modal -->
<div class="modal-overlay" id="editModal">
    <div class="modal">
        <div class="modal-header">
            <h2 class="modal-title">
                <span class="material-symbols-rounded">edit</span>
                Edit Your Profile
            </h2>
            <p class="modal-subtitle">Update your personal information to keep your profile accurate and up to date.</p>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label class="form-label">
                    <span class="material-symbols-rounded">badge</span>
                    Name
                </label>
                <input type="text" class="form-input" id="profileName" value="<?php echo htmlspecialchars($user['full_name'] ?? '', ENT_QUOTES); ?>">
            </div>

            <div class="form-group">
                <label class="form-label">
                    <span class="material-symbols-rounded">email</span>
                    Email
                </label>
                <input type="email" class="form-input" id="profileEmail" value="<?php echo htmlspecialchars($user['email'] ?? '', ENT_QUOTES); ?>">
            </div>

            <div class="form-group">
                <label class="form-label">
                    <span class="material-symbols-rounded">phone</span>
                    Phone Number
                </label>
                <input type="tel" class="form-input" id="profilePhone" value="<?php echo htmlspecialchars($user['phone_number'] ?? '', ENT_QUOTES); ?>">
            </div>

            <div class="form-group">
                <label class="form-label">
                    <span class="material-symbols-rounded">door_front</span>
                    Room Number
                </label>
                <input type="tel" class="form-input" id="roomNumber" value="<?php echo htmlspecialchars($user['room_number'] ?? '', ENT_QUOTES); ?>">
            </div>

            <div class="error-message" id="editError"></div>
        </div>
        <div class="modal-footer">
            <button class="btn-save" onclick="saveProfile()">
                Save
            </button>
            <button class="btn-cancel" onclick="closeEditModal()">
                Cancel
            </button>
        </div>
    </div>
</div>

<!-- Change Password Modal -->
<div class="modal-overlay" id="passwordModal">
    <div class="modal">
        <div class="modal-header">
            <h2 class="modal-title">
                <span class="material-symbols-rounded">key</span>
                Change Password
            </h2>
            <p class="modal-subtitle">Update your password to enhance your account's security.</p>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label class="form-label">
                    <span class="material-symbols-rounded">lock</span>
                    Current Password
                </label>
                <input type="password" class="form-input" id="currentPassword">
            </div>

            <div class="form-group">
                <label class="form-label">
                    <span class="material-symbols-rounded">lock_open</span>
                    New Password
                </label>
                <input type="password" class="form-input" id="newPassword">
                <small style="color: #666; font-size: 12px; margin-top: 4px; display: block;">
                    Must be at least 8 characters with uppercase, lowercase, and number
                </small>
            </div>

            <div class="form-group">
                <label class="form-label">
                    <span class="material-symbols-rounded">verified_user</span>
                    Confirm New Password
                </label>
                <input type="password" class="form-input" id="confirmPassword">
            </div>

            <div class="error-message" id="passwordError"></div>
        </div>
        <div class="modal-footer">
            <button class="btn-save" onclick="savePassword()">
                Save
            </button>
            <button class="btn-cancel" onclick="closePasswordModal()">
                Cancel
            </button>
        </div>
    </div>
</div>

<!-- Extras Information Modal -->
<div id="extrasModal" class="modal-overlay">
    <div class="modal">

        <!-- Header -->
        <div class="modal-header">
            <h2 class="modal-title">
                <span class="material-symbols-rounded">info</span>
                Information
            </h2>
            <p class="modal-subtitle">
                Additional details and helpful resources about your account and the system.
            </p>
        </div>

        <!-- Body -->
        <div class="modal-body">
            <div class="extras-content">

                <!-- Section 1: Account Information -->
                <div class="extras-section">
                    <h3 class="extras-section-title">
                        <span class="material-symbols-rounded">account_circle</span>
                        Account Information
                    </h3>
                    <div class="extras-grid">
                        <div class="extras-card">
                            <span class="material-symbols-rounded extras-icon">verified_user</span>
                            <div>
                                <div class="extras-item-title">Account Status</div>
                                <div class="extras-item-value">Active and in good standing</div>
                            </div>
                        </div>

                        <div class="extras-card">
                            <span class="material-symbols-rounded extras-icon">calendar_month</span>
                            <div>
                                <div class="extras-item-title">Member Since</div>
                                <div class="extras-item-value"><?php echo htmlspecialchars($user['member_since'] ?? 'N/A', ENT_QUOTES); ?></div>
                            </div>
                        </div>

                        <div class="extras-card">
                            <span class="material-symbols-rounded extras-icon">schedule</span>
                            <div>
                                <div class="extras-item-title">Last Login</div>
                                <div class="extras-item-value">Today</div>
                            </div>
                        </div>

                        <div class="extras-card">
                            <span class="material-symbols-rounded extras-icon">badge</span>
                            <div>
                                <div class="extras-item-title">Account ID</div>
                                <div class="extras-item-value"><?php echo htmlspecialchars($user['user_id'] ?? 'N/A', ENT_QUOTES); ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 2: Activity & Support -->
                <div class="extras-section">
                    <h3 class="extras-section-title">
                        <span class="material-symbols-rounded">insights</span>
                        Activity & Support
                    </h3>
                    <div class="extras-grid">
                        <div class="extras-card">
                            <span class="material-symbols-rounded extras-icon">bar_chart</span>
                            <div>
                                <div class="extras-item-title">Total Complaints Filed</div>
                                <div class="extras-item-value" id="complaintCount">--</div>
                            </div>
                        </div>

                        <div class="extras-card">
                            <span class="material-symbols-rounded extras-icon">support_agent</span>
                            <div>
                                <div class="extras-item-title">Support Contact</div>
                                <div class="extras-item-value">
                                    support@complaintdesk.com<br>(02) 1234-5678
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- Footer -->
        <div class="modal-footer">
            <button class="btn-cancel" onclick="closeExtrasModal()">
                Close
            </button>
        </div>

    </div>
</div>

<script>
    // Make BASE_URL available to JS for absolute API calls
    window.BASE_URL = '<?php echo BASE_URL; ?>';
</script>
<script src="js/account_settings.js" defer></script>
<script>
    // Pass user_id to JS for AJAX operations
    const CURRENT_USER_ID = <?php echo json_encode($user['user_id'] ?? ''); ?>;
</script>
</body>
</html>