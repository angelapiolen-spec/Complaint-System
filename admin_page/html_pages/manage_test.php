<?php
// ========================================
// MANAGE USERS PAGE - COMPLETE VERSION
// ========================================
session_start();
require_once __DIR__ . '/../../db_config.php';

// Helper function to get all rows
function getAllRows($conn, $query, $params = array()) {
    $stmt = sqlsrv_query($conn, $query, $params);
    if ($stmt === false) {
        die(print_r(sqlsrv_errors(), true));
    }
    $results = array();
    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $results[] = $row;
    }
    sqlsrv_free_stmt($stmt);
    return $results;
}

// Helper function to format date
function formatDate($datetime) {
    if ($datetime instanceof DateTime) {
        return $datetime->format('M d, Y h:i A');
    }
    return date('M d, Y h:i A', strtotime($datetime));
}

// Helper function to close connection
function closeConnection($conn) {
    if ($conn) {
        sqlsrv_close($conn);
    }
}

// ========================================
// FETCH FILTERS FROM URL
// ========================================
$searchName = isset($_GET['search']) ? trim($_GET['search']) : '';
$filterRoom = isset($_GET['room']) ? trim($_GET['room']) : '';
$sortName = isset($_GET['sort_name']) ? $_GET['sort_name'] : 'az';
$sortDate = isset($_GET['sort_date']) ? $_GET['sort_date'] : 'newest';

// ========================================
// BUILD QUERY FOR ADMINS
// ========================================
$adminQuery = "SELECT * FROM users WHERE user_type = 'Admin'";
$adminParams = array();

if (!empty($searchName)) {
    $adminQuery .= " AND full_name LIKE ?";
    $adminParams[] = "%$searchName%";
}

if ($sortName == 'az') {
    $adminQuery .= " ORDER BY full_name ASC";
} else {
    $adminQuery .= " ORDER BY full_name DESC";
}

if ($sortDate == 'newest') {
    $adminQuery .= ", created_at DESC";
} else {
    $adminQuery .= ", created_at ASC";
}

$admins = getAllRows($conn, $adminQuery, $adminParams);

// ========================================
// BUILD QUERY FOR REGULAR USERS
// ========================================
$userQuery = "SELECT * FROM users WHERE user_type = 'User'";
$userParams = array();

if (!empty($searchName)) {
    $userQuery .= " AND full_name LIKE ?";
    $userParams[] = "%$searchName%";
}

if (!empty($filterRoom)) {
    $userQuery .= " AND room_number = ?";
    $userParams[] = $filterRoom;
}

if ($sortName == 'az') {
    $userQuery .= " ORDER BY full_name ASC";
} else {
    $userQuery .= " ORDER BY full_name DESC";
}

if ($sortDate == 'newest') {
    $userQuery .= ", created_at DESC";
} else {
    $userQuery .= ", created_at ASC";
}

$users = getAllRows($conn, $userQuery, $userParams);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Complaint Desk</title>
    
    <!-- Google Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
    
    <style>
        /* ========================================
           COMPLETE CSS - EMBEDDED
           ======================================== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #f5f7fa;
            color: #333;
        }

        .main-content {
            padding: 40px;
            max-width: 1400px;
            margin: 0 auto;
        }

        .greeting {
            font-size: 32px;
            font-weight: 700;
            color: #1a202c;
            margin-bottom: 8px;
        }

        .subtitle {
            font-size: 16px;
            color: #718096;
            margin-bottom: 30px;
        }

        /* Top Section */
        .top-section {
            margin-bottom: 30px;
        }

        .controls {
            background: white;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-bottom: 20px;
        }

        .filter-group label {
            display: block;
            font-size: 13px;
            font-weight: 500;
            color: #4a5568;
            margin-bottom: 6px;
        }

        .search-wrapper {
            position: relative;
        }

        .search-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #a0aec0;
            font-size: 20px;
        }

        .filter-group input,
        .filter-group select {
            width: 100%;
            padding: 10px 12px 10px 40px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            font-family: 'Poppins', sans-serif;
            transition: all 0.2s;
        }

        .filter-group select {
            padding-left: 12px;
        }

        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .add-admin-btn {
            padding: 12px 24px;
            background: #3b82f6;
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
            font-family: 'Poppins', sans-serif;
        }

        .add-admin-btn:hover {
            background: #2563eb;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }

        /* Section Title */
        .section-title {
            font-size: 24px;
            font-weight: 600;
            color: #1a202c;
            margin-bottom: 20px;
        }

        /* Kanban Container */
        .kanban-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 24px;
        }

        .kanban-column {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            overflow: hidden;
        }

        .kanban-header {
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #e2e8f0;
        }

        .kanban-header.admins {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .kanban-header.users {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
        }

        .kanban-header h3 {
            font-size: 18px;
            font-weight: 600;
        }

        .column-count {
            background: rgba(255,255,255,0.3);
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
        }

        .kanban-cards {
            padding: 20px;
            max-height: 600px;
            overflow-y: auto;
        }

        /* User Card */
        .user-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 16px;
            margin-bottom: 16px;
            position: relative;
            transition: all 0.2s;
        }

        .user-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            transform: translateY(-2px);
        }

        .delete-btn {
            position: absolute;
            top: 12px;
            right: 12px;
            padding: 6px 12px;
            background: #ef4444;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 12px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 4px;
            transition: all 0.2s;
            font-family: 'Poppins', sans-serif;
        }

        .delete-btn:hover:not(:disabled) {
            background: #dc2626;
        }

        .delete-btn:disabled {
            background: #cbd5e0;
            cursor: not-allowed;
        }

        .card-header {
            margin-bottom: 12px;
        }

        .user-id-badge {
            display: inline-block;
            background: #3b82f6;
            color: white;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
        }

        .user-info {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .info-row {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
        }

        .info-icon {
            color: #64748b;
            font-size: 18px;
        }

        .info-label {
            font-weight: 500;
            color: #64748b;
            min-width: 80px;
        }

        .info-value {
            color: #1e293b;
            flex: 1;
        }

        .empty-state {
            text-align: center;
            padding: 40px;
            color: #94a3b8;
            font-size: 14px;
        }

        /* Modal Styles */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
            z-index: 10000;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .modal-overlay.active {
            display: flex;
        }

        .modal {
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 500px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            padding: 24px;
            border-bottom: 1px solid #e2e8f0;
        }

        .modal-title {
            font-size: 20px;
            font-weight: 600;
            color: #1a202c;
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 8px;
        }

        .modal-subtitle {
            font-size: 14px;
            color: #718096;
        }

        .modal-body {
            padding: 24px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 14px;
            font-weight: 500;
            color: #4a5568;
            margin-bottom: 8px;
        }

        .form-group input {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            font-family: 'Poppins', sans-serif;
            transition: all 0.2s;
        }

        .form-group input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .error-message {
            display: none;
            padding: 12px;
            background: #fee2e2;
            border: 1px solid #fecaca;
            border-radius: 8px;
            color: #dc2626;
            font-size: 14px;
            margin-top: 16px;
        }

        .error-message.active {
            display: block;
        }

        .modal-footer {
            padding: 16px 24px 24px;
            display: flex;
            gap: 12px;
            justify-content: flex-end;
        }

        .submit-btn,
        .cancel-btn {
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s;
            border: none;
            font-family: 'Poppins', sans-serif;
        }

        .submit-btn {
            background: #3b82f6;
            color: white;
        }

        .submit-btn:hover {
            background: #2563eb;
        }

        .cancel-btn {
            background: #f3f4f6;
            color: #6b7280;
        }

        .cancel-btn:hover {
            background: #e5e7eb;
        }
    </style>
</head>
<body>

<div class="main-content">
    <h1 class="greeting">Manage Users</h1>
    <p class="subtitle">View and manage all registered users in the system</p>

    <!-- Success/Error Messages -->
    <?php if (isset($_GET['success'])): ?>
        <div style="background: #d4edda; color: #155724; padding: 12px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #c3e6cb;">
            <?php 
                if ($_GET['success'] == 'admin_added') echo '✅ Admin successfully added!';
                if ($_GET['success'] == 'user_deleted') echo '✅ User successfully deleted!';
            ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <div style="background: #f8d7da; color: #721c24; padding: 12px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #f5c6cb;">
            <?php 
                if ($_GET['error'] == 'empty_fields') echo '❌ All fields are required!';
                if ($_GET['error'] == 'email_exists') echo '❌ Email already exists!';
                if ($_GET['error'] == 'insert_failed') echo '❌ Failed to add admin!';
            ?>
        </div>
    <?php endif; ?>

    <!-- Controls -->
    <div class="top-section">
        <div class="controls">
            <form method="GET" action="" id="filterForm">
                <div class="filter-grid">
                    <div class="filter-group">
                        <label for="searchInput">Search by Name</label>
                        <div class="search-wrapper">
                            <span class="material-symbols-rounded search-icon">search</span>
                            <input type="text" id="searchInput" name="search" placeholder="Search by name..." 
                                   value="<?php echo htmlspecialchars($searchName); ?>" onchange="submitFilter()">
                        </div>
                    </div>

                    <div class="filter-group">
                        <label for="sortAlphabetSelect">Sort by Name</label>
                        <select id="sortAlphabetSelect" name="sort_name" onchange="submitFilter()">
                            <option value="az" <?php echo $sortName == 'az' ? 'selected' : ''; ?>>A to Z</option>
                            <option value="za" <?php echo $sortName == 'za' ? 'selected' : ''; ?>>Z to A</option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="sortRoomnumberselect">Sort by Room</label>
                        <select id="sortRoomnumberselect" name="room" onchange="submitFilter()">
                            <option value="">All Rooms</option>
                            <?php for($i = 101; $i <= 510; $i++): ?>
                                <option value="<?php echo $i; ?>" <?php echo $filterRoom == $i ? 'selected' : ''; ?>><?php echo $i; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="sortDateSelect">Sort by Date</label>
                        <select id="sortDateSelect" name="sort_date" onchange="submitFilter()">
                            <option value="newest" <?php echo $sortDate == 'newest' ? 'selected' : ''; ?>>Newest First</option>
                            <option value="oldest" <?php echo $sortDate == 'oldest' ? 'selected' : ''; ?>>Oldest First</option>
                        </select>
                    </div>
                </div>
            </form>

            <button class="add-admin-btn" onclick="openAddAdminModal()">
                <span class="material-symbols-rounded">person_add</span>
                Add New Admin
            </button>
        </div>
    </div>

    <!-- Modal -->
    <div class="modal-overlay" id="addAdminModal">
        <div class="modal">
            <div class="modal-header">
                <h2 class="modal-title">
                    <span class="material-symbols-rounded">person_add</span>
                    Add New Admin
                </h2>
                <p class="modal-subtitle">Create a new administrator account</p>
            </div>

            <form method="POST" action="add_admin.php" id="addAdminForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label><span class="material-symbols-rounded">badge</span> Full Name</label>
                        <input type="text" name="full_name" required>
                    </div>

                    <div class="form-group">
                        <label><span class="material-symbols-rounded">email</span> Email</label>
                        <input type="email" name="email" required>
                    </div>

                    <div class="form-group">
                        <label><span class="material-symbols-rounded">phone</span> Phone Number</label>
                        <input type="tel" name="phone_number" placeholder="09XXXXXXXXX" required>
                    </div>

                    <div class="form-group">
                        <label><span class="material-symbols-rounded">lock</span> Password</label>
                        <input type="password" id="password" name="password" required>
                    </div>

                    <div class="form-group">
                        <label><span class="material-symbols-rounded">lock_open</span> Confirm Password</label>
                        <input type="password" id="confirmPassword" required>
                    </div>

                    <div class="error-message" id="editError"></div>
                </div>

                <div class="modal-footer">
                    <button type="submit" class="submit-btn">
                        <span class="material-symbols-rounded">check</span> Save
                    </button>
                    <button type="button" class="cancel-btn" onclick="closeAddAdminModal()">
                        <span class="material-symbols-rounded">close</span> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Kanban -->
    <h2 class="section-title">Users Overview</h2>
    <div class="kanban-container">
        <!-- Admins -->
        <div class="kanban-column">
            <div class="kanban-header admins">
                <h3>Administrators</h3>
                <span class="column-count"><?php echo count($admins); ?></span>
            </div>
            <div class="kanban-cards">
                <?php if (empty($admins)): ?>
                    <div class="empty-state">No administrators found</div>
                <?php else: ?>
                    <?php foreach ($admins as $admin): ?>
                    <div class="user-card">
                        <button class="delete-btn" disabled>
                            <span class="material-symbols-rounded">delete</span> Remove
                        </button>
                        <div class="card-header">
                            <span class="user-id-badge">ID: <?php echo str_pad($admin['user_id'], 3, '0', STR_PAD_LEFT); ?></span>
                        </div>
                        <div class="user-info">
                            <div class="info-row">
                                <span class="material-symbols-rounded info-icon">person</span>
                                <span class="info-label">Name:</span>
                                <span class="info-value"><?php echo htmlspecialchars($admin['full_name']); ?></span>
                            </div>
                            <div class="info-row">
                                <span class="material-symbols-rounded info-icon">email</span>
                                <span class="info-label">Email:</span>
                                <span class="info-value"><?php echo htmlspecialchars($admin['email']); ?></span>
                            </div>
                            <div class="info-row">
                                <span class="material-symbols-rounded info-icon">phone</span>
                                <span class="info-label">Phone:</span>
                                <span class="info-value"><?php echo htmlspecialchars($admin['phone_number']); ?></span>
                            </div>
                            <div class="info-row">
                                <span class="material-symbols-rounded info-icon">calendar_today</span>
                                <span class="info-label">Joined:</span>
                                <span class="info-value"><?php echo formatDate($admin['created_at']); ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Users -->
        <div class="kanban-column">
            <div class="kanban-header users">
                <h3>Users</h3>
                <span class="column-count"><?php echo count($users); ?></span>
            </div>
            <div class="kanban-cards">
                <?php if (empty($users)): ?>
                    <div class="empty-state">No users found</div>
                <?php else: ?>
                    <?php foreach ($users as $user): ?>
                    <div class="user-card">
                        <form method="POST" action="delete_user.php" style="display: inline;">
                            <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                            <button type="submit" class="delete-btn" onclick="return confirm('Remove this user?')">
                                <span class="material-symbols-rounded">delete</span> Remove
                            </button>
                        </form>
                        <div class="card-header">
                            <span class="user-id-badge">ID: <?php echo str_pad($user['user_id'], 3, '0', STR_PAD_LEFT); ?></span>
                        </div>
                        <div class="user-info">
                            <div class="info-row">
                                <span class="material-symbols-rounded info-icon">person</span>
                                <span class="info-label">Name:</span>
                                <span class="info-value"><?php echo htmlspecialchars($user['full_name']); ?></span>
                            </div>
                            <div class="info-row">
                                <span class="material-symbols-rounded info-icon">email</span>
                                <span class="info-label">Email:</span>
                                <span class="info-value"><?php echo htmlspecialchars($user['email']); ?></span>
                            </div>
                            <div class="info-row">
                                <span class="material-symbols-rounded info-icon">phone</span>
                                <span class="info-label">Phone:</span>
                                <span class="info-value"><?php echo htmlspecialchars($user['phone_number']); ?></span>
                            </div>
                            <div class="info-row">
                                <span class="material-symbols-rounded info-icon">home</span>
                                <span class="info-label">Room:</span>
                                <span class="info-value"><?php echo htmlspecialchars($user['room_number']); ?></span>
                            </div>
                            <div class="info-row">
                                <span class="material-symbols-rounded info-icon">calendar_today</span>
                                <span class="info-label">Joined:</span>
                                <span class="info-value"><?php echo formatDate($user['created_at']); ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function submitFilter() {
    document.getElementById('filterForm').submit();
}

function openAddAdminModal() {
    document.getElementById('addAdminModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeAddAdminModal() {
    document.getElementById('addAdminModal').classList.remove('active');
    document.body.style.overflow = '';
    document.getElementById('editError').classList.remove('active');
}

document.getElementById('addAdminModal').addEventListener('click', function(e) {
    if (e.target === this) closeAddAdminModal();
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeAddAdminModal();
});

document.getElementById('addAdminForm').addEventListener('submit', function(e) {
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirmPassword').value;
    const errorDiv = document.getElementById('editError');
    
    if (password !== confirmPassword) {
        e.preventDefault();
        errorDiv.textContent = 'Passwords do not match!';
        errorDiv.classList.add('active');
        return false;
    }
    
    if (password.length < 8) {
        e.preventDefault();
        errorDiv.textContent = 'Password must be at least 8 characters!';
        errorDiv.classList.add('active');
        return false;
    }
});
</script>

</body>
</html>

<?php closeConnection($conn); ?>