<?php
require_once dirname(dirname(__DIR__)) . '/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/login_create_forgot_Account/login.php');
    exit;
}

// Fetch user's complaints with filters
$user_id = $_SESSION['user_id'];
$filter_type = isset($_GET['type']) ? trim($_GET['type']) : '';
$filter_month = isset($_GET['month']) ? trim($_GET['month']) : '';
$filter_year = isset($_GET['year']) ? trim($_GET['year']) : '';

// Fetch user's complaints with proper column references and join users table to get room and tenant info
$sql = "SELECT c.[complaint_id], u.[room_number], u.[full_name] as [tenant_name], c.[complaint_type], c.[description], c.[status], c.[created_date], c.[last_updated] 
        FROM [complaint_db].[dbo].[complaints] c 
        LEFT JOIN [complaint_db].[dbo].[users] u ON c.[user_id] = u.[user_id]
        WHERE c.[user_id] = ?";
$params = [$user_id];

if ($filter_type !== '') {
    $sql .= " AND [complaint_type] = ?";
    $params[] = $filter_type;
}

if ($filter_month !== '') {
    // Convert month name to number (January = 1, February = 2, etc.)
    $months = ['january' => 1, 'february' => 2, 'march' => 3, 'april' => 4, 'may' => 5, 'june' => 6,
               'july' => 7, 'august' => 8, 'september' => 9, 'october' => 10, 'november' => 11, 'december' => 12];
    $month_name = strtolower($filter_month);
    $month_num = $months[$month_name] ?? null;
    
    if ($month_num) {
        $sql .= " AND MONTH([created_date]) = ?";
        $params[] = $month_num;
    }
}

if ($filter_year !== '') {
    $sql .= " AND YEAR([created_date]) = ?";
    $params[] = (int)$filter_year;
}

$sql .= " ORDER BY COALESCE([last_updated], [created_date]) DESC, [created_date] DESC";
$stmt = sqlsrv_query($conn, $sql, $params);

if ($stmt === false) {
    die(print_r(sqlsrv_errors(), true));
}

// Organize complaints by status
$complaints = ['pending' => [], 'in_progress' => [], 'resolved' => []];

while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $status_key = strtolower(str_replace(' ', '_', $row['status']));
    if (!isset($complaints[$status_key])) {
        $complaints[$status_key] = [];
    }
    
    // Fetch all records for this complaint
    $recordsQuery = "SELECT [log_message], [log_timestamp] 
                     FROM [complaint_db].[dbo].[complaint_records] 
                     WHERE [complaint_id] = ? 
                     ORDER BY [log_timestamp] DESC";
    $recordsStmt = sqlsrv_query($conn, $recordsQuery, [$row['complaint_id']]);
    
    $row['records'] = [];
    if ($recordsStmt) {
        while ($recordRow = sqlsrv_fetch_array($recordsStmt, SQLSRV_FETCH_ASSOC)) {
            $row['records'][] = $recordRow;
        }
        sqlsrv_free_stmt($recordsStmt);
    }
    
    $complaints[$status_key][] = $row;
}

sqlsrv_free_stmt($stmt);

// Get greeting based on time of day
$hour = date('H');
if ($hour >= 5 && $hour < 12) {
    $greeting = "Good Morning";
} elseif ($hour >= 12 && $hour < 18) {
    $greeting = "Good Afternoon";
} else {
    $greeting = "Good Evening";
}

// Get user's name from session
$user_name = isset($_SESSION['username']) ? $_SESSION['username'] : 'User';
?>
<link rel="stylesheet" href="styles/user_front.css">

<!-- Include complaints.js -->
<script src="../js/complaints.js"></script>

    <div class="main-content" data-page="user_front">
    <h1 class="greeting"><?php echo htmlspecialchars($greeting . ', ' . $user_name . '!'); ?></h1>
        <p class="subtitle">Hi there! Welcome to Complaint Desk where service meets responsibility.</p>

        <!-- Enhanced Submit Complaint Modal -->
        <div class="modal-overlay" id="submitModal">
            <div class="modal-content">
                <h2 class="modal-header">Submit New Complaint</h2>
                <p class="modal-subtitle">Please provide details about your complaint</p>
                
                <div class="form-group">
                    <label>Complaint Type:</label>
                    <select class="form-input" id="complaintType">
                        <option value="">Select Type</option>
                        <option value="maintenance">Maintenance</option>
                        <option value="facility">Facility</option>
                        <option value="noise">Noise</option>
                        <option value="security">Security</option>
                        <option value="billing">Billing</option>
                        <option value="neighbor">Neighbor</option>
                        <option value="other">Others</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Description:</label>
                    <textarea class="form-textarea" id="complaintDescription" placeholder="Please describe your complaint in detail..."></textarea>
                </div>

                <div class="validate-message" id="submitError">
                    <label>Validation</label>
                </div>

                <div class="modal-buttons">
                    <button class="btn btn-secondary" onclick="closeSubmitModal()">Cancel</button>
                    <button class="btn btn-primary" onclick="submitComplaint()">Submit Complaint</button>
                </div>
            </div>
        </div>
        
        <div class="menu-wrapper">
        <!-- Enhanced Filter Container -->
        <div class="filter-container" data-page="user_front">
            <div class="filter-header">
                <div class="filter-title">Filter Complaints</div>
                <div>
                    <button class="clear-filters-btn" onclick="clearFilters()">Clear All</button>
                    <button class="apply-filters-btn" style="margin-left:8px;" onclick="applyFilters()">Apply</button>
                </div>
            </div>

            <div class="filter-grid">
                <div class="filter-group">
                    <label for="filter-type">Complaint Type</label>
                    <select id="filter-type">
                        <option value="">All Types</option>
                        <option value="maintenance">Maintenance</option>
                        <option value="facility">Facility</option>
                        <option value="noise">Noise</option>
                        <option value="billing">Billing</option>
                        <option value="neighbor">Neighbor</option>
                        <option value="security">Security</option>
                        <option value="other">Other</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="filter-month">Month</label>
                    <select id="filter-month">
                        <option value="">All Months</option>
                        <option value="January">January</option>
                        <option value="February">February</option>
                        <option value="March">March</option>
                        <option value="April">April</option>
                        <option value="May">May</option>
                        <option value="June">June</option>
                        <option value="July">July</option>
                        <option value="August">August</option>
                        <option value="September">September</option>
                        <option value="October">October</option>
                        <option value="November">November</option>
                        <option value="December">December</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="filter-year">Year</label>
                    <select id="filter-year">
                        <option value="">All Years</option>
                        <option value="2024">2024</option>
                        <option value="2025">2025</option>
                        <option value="2026">2026</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="submit-complaints">
            <div class="submit-header">
                <div class="filter-title">Add New Complaint</div>
            </div>
            <button class="add-complaint-btn" onclick="openSubmitModal()">
                <span class="material-symbols-rounded">add</span>
            </button>
        </div>
        </div>

            <!-- Kanban Columns -->
            <h2 class="section-title">My Complaints</h2>
            <div class="kanban-container">
                <!-- Pending Column -->
                <div class="kanban-column">
                    <div class="kanban-header pending">
                        <h3>Pending</h3>
                        <span class="column-count"><?php echo count($complaints['pending']); ?></span>
                    </div>
                    <div class="kanban-cards">
                        <?php foreach ($complaints['pending'] as $complaint): ?>
                        <div class="complaint-card">
                            <div class="card-header">
                                <div class="card-id"><?php echo htmlspecialchars($complaint['complaint_id']); ?></div>
                                <button class="delete-btn" type="button" onclick="event.preventDefault(); deleteComplaint('<?php echo htmlspecialchars($complaint['complaint_id']); ?>'); return false;">
                                        <span class="material-symbols-rounded" style="font-size: 20px;">delete</span>
                                        Delete
                                </button>
                            </div>
                            <div class="card-info">
                                <span>Room: <?php echo htmlspecialchars($complaint['room_number']); ?></span>
                                <span>Tenant: <?php echo htmlspecialchars($complaint['tenant_name']); ?></span>
                            </div>
                            <div class="type-badge"><?php echo ucfirst(htmlspecialchars($complaint['complaint_type'])); ?></div>
                            <div class="card-description"><?php echo htmlspecialchars($complaint['description']); ?></div>
                            <div class="card-date">Created: <?php echo $complaint['created_date']->format('M d, Y h:i A'); ?></div>
                        </div>
                        <?php endforeach; ?>
                        <?php if (empty($complaints['pending'])): ?>
                        <div style="padding: 20px; text-align: center; color: #999;">
                            No pending complaints
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- In Progress Column -->
                <div class="kanban-column">
                    <div class="kanban-header progress">
                        <h3>In Progress</h3>
                        <span class="column-count"><?php echo count($complaints['in_progress']); ?></span>
                    </div>
                    <div class="kanban-cards">
                        <?php foreach ($complaints['in_progress'] as $complaint): ?>
                        <div class="complaint-card">
                            <div class="card-header">
                                <div class="card-id"><?php echo htmlspecialchars($complaint['complaint_id']); ?></div>
                                <button class="delete-btn" type="button" onclick="event.preventDefault(); deleteComplaint('<?php echo htmlspecialchars($complaint['complaint_id']); ?>'); return false;">
                                        <span class="material-symbols-rounded" style="font-size: 20px;">delete</span>
                                        Delete
                                </button>
                            </div>
                            <div class="card-info">
                                <span>Room: <?php echo htmlspecialchars($complaint['room_number']); ?></span>
                                <span>Tenant: <?php echo htmlspecialchars($complaint['tenant_name']); ?></span>
                            </div>
                            <div class="type-badge"><?php echo ucfirst(htmlspecialchars($complaint['complaint_type'])); ?></div>
                            <div class="card-description"><?php echo htmlspecialchars($complaint['description']); ?></div>
                            <div class="card-date">Created: <?php echo $complaint['created_date']->format('M d, Y h:i A'); ?></div>
                            <div class="last-update">Updated: <?php echo $complaint['last_updated']->format('M d, Y h:i A'); ?></div>
                            
                            <?php if (count($complaint['records']) > 0): ?>
                            <div class="records-title">RECORDS</div>
                            <div class="record-logs-container">
                                <?php foreach ($complaint['records'] as $record): ?>
                                <div class="record-log">
                                    <span class="log-timestamp"><?php echo $record['log_timestamp']->format('M d, Y h:i A'); ?>:</span>
                                    <span class="log-message"><?php echo htmlspecialchars($record['log_message']); ?></span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                        <?php if (empty($complaints['in_progress'])): ?>
                        <div style="padding: 20px; text-align: center; color: #999;">
                            No complaints in progress
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Resolved Column -->
                <div class="kanban-column">
                    <div class="kanban-header resolved">
                        <h3>Resolved</h3>
                        <span class="column-count"><?php echo count($complaints['resolved']); ?></span>
                    </div>

                    <div class="kanban-cards">
                        <?php foreach ($complaints['resolved'] as $complaint): ?>
                        <div class="complaint-card">
                            <div class="card-header">
                                <div class="card-id"><?php echo htmlspecialchars($complaint['complaint_id']); ?></div>
                                <button class="delete-btn" type="button" onclick="event.preventDefault(); deleteComplaint('<?php echo htmlspecialchars($complaint['complaint_id']); ?>'); return false;">
                                        <span class="material-symbols-rounded" style="font-size: 20px;">delete</span>
                                        Delete
                                </button>
                            </div>

                            <div class="card-info">
                                <span>Room: <?php echo htmlspecialchars($complaint['room_number']); ?></span>
                                <span>Tenant: <?php echo htmlspecialchars($complaint['tenant_name']); ?></span>
                            </div>
                            <div class="type-badge"><?php echo ucfirst(htmlspecialchars($complaint['complaint_type'])); ?></div>
                            <div class="card-description"><?php echo htmlspecialchars($complaint['description']); ?></div>
                            <div class="card-date">Created: <?php echo $complaint['created_date']->format('M d, Y h:i A'); ?></div>
                            <div class="last-update" style="color: #66BB6A;">Resolved: <?php echo $complaint['last_updated']->format('M d, Y h:i A'); ?></div>
                            
                            <?php if (count($complaint['records']) > 0): ?>
                            <div class="records-title">RECORDS</div>
                            <div class="record-logs-container">
                                <?php foreach ($complaint['records'] as $record): ?>
                                <div class="record-log">
                                    <span class="log-timestamp"><?php echo $record['log_timestamp']->format('M d, Y h:i A'); ?>:</span>
                                    <span class="log-message"><?php echo htmlspecialchars($record['log_message']); ?></span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                        <?php if (empty($complaints['resolved'])): ?>
                        <div style="padding: 20px; text-align: center; color: #999;">
                            No resolved complaints
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

<script>
    function showModal(title, message, isConfirm = false, onConfirm = null) {
        // Create modal overlay
        const overlay = document.createElement('div');
        overlay.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
        `;
        
        // Create modal dialog
        const modal = document.createElement('div');
        modal.style.cssText = `
            background: white;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            text-align: center;
            min-width: 350px;
            max-width: 500px;
        `;
        
        // Create title
        const titleEl = document.createElement('div');
        titleEl.style.cssText = `
            font-size: 18px;
            font-weight: 600;
            color: #333;
            margin-bottom: 15px;
        `;
        titleEl.textContent = title;
        
        // Create message
        const messageEl = document.createElement('div');
        messageEl.style.cssText = `
            font-size: 16px;
            color: #666;
            margin-bottom: 30px;
            line-height: 1.5;
        `;
        messageEl.textContent = message;
        
        modal.appendChild(titleEl);
        modal.appendChild(messageEl);
        
        if (isConfirm) {
            // Create button container
            const btnContainer = document.createElement('div');
            btnContainer.style.cssText = `
                display: flex;
                gap: 15px;
                justify-content: center;
            `;
            
            // Create OK button
            const okBtn = document.createElement('button');
            okBtn.textContent = 'OK';
            okBtn.style.cssText = `
                padding: 12px 40px;
                font-size: 16px;
                font-weight: 600;
                color: white;
                background: #3b5bdb;
                border: none;
                border-radius: 25px;
                cursor: pointer;
                transition: background 0.3s;
            `;
            okBtn.onmouseover = () => okBtn.style.background = '#2d47b0';
            okBtn.onmouseout = () => okBtn.style.background = '#3b5bdb';
            okBtn.onclick = () => {
                overlay.remove();
                if (onConfirm) onConfirm();
            };
            
            // Create Cancel button
            const cancelBtn = document.createElement('button');
            cancelBtn.textContent = 'Cancel';
            cancelBtn.style.cssText = `
                padding: 12px 40px;
                font-size: 16px;
                font-weight: 600;
                color: #666;
                background: #e0e0e0;
                border: none;
                border-radius: 25px;
                cursor: pointer;
                transition: background 0.3s;
            `;
            cancelBtn.onmouseover = () => cancelBtn.style.background = '#d0d0d0';
            cancelBtn.onmouseout = () => cancelBtn.style.background = '#e0e0e0';
            cancelBtn.onclick = () => overlay.remove();
            
            btnContainer.appendChild(okBtn);
            btnContainer.appendChild(cancelBtn);
            modal.appendChild(btnContainer);
        } else {
            // Auto-close after 2 seconds for success/error messages
            setTimeout(() => {
                overlay.remove();
            }, 2000);
        }
        
        overlay.appendChild(modal);
        document.body.appendChild(overlay);
        
        return overlay;
    }
    
    function deleteComplaint(complaintId) {
        showModal('Delete Complaint', 'Are you sure you want to delete this complaint?', true, () => {
            const payload = { complaint_id: complaintId };
            
            fetch('../delete_complaint.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(payload)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showModal('Success', 'Complaint deleted successfully!', true, () => {
                        location.reload();
                    });
                } else {
                    showModal('Error', data.message || 'Failed to delete complaint', true);
                }
            })
            .catch(error => {
                showModal('Error', error.message || 'An error occurred', true);
            });
        });
        
        return false;
    }

    function updateGreeting() {
        const hour = new Date().getHours();
        const userName = "<?php echo htmlspecialchars($user_name); ?>";
        let greeting;

        if (hour >= 5 && hour < 12) {
            greeting = "Good Morning, " + userName + "!";
        } else if (hour >= 12 && hour < 18) {
            greeting = "Good Afternoon, " + userName + "!";
        } else {
            greeting = "Good Evening, " + userName + "!";
        }

        const greetingElement = document.querySelector('.greeting');
        if (greetingElement) {
            greetingElement.textContent = greeting;
        }
    }

    updateGreeting();

            function openSubmitModal() {
            document.getElementById('submitModal').classList.add('active');
        }

function closeSubmitModal() {
    document.getElementById('submitModal').classList.remove('active');
    document.getElementById('complaintType').value = '';
    document.getElementById('complaintDescription').value = '';

    // hide & clear validate/success message
    const err = document.getElementById('submitvalidate');
    if (err) {
        err.classList.remove('active', 'success');
        err.innerHTML = '';
    }
}

function submitComplaint() {
    const type = document.getElementById('complaintType').value.trim();
    const description = document.getElementById('complaintDescription').value.trim();
    const err = document.getElementById('submitError');

    // Clear previous messages
    err.classList.remove('active');
    err.innerHTML = '';

    let errors = [];

    if (!type) {
        errors.push("Please select a complaint type.");
    }

    if (!description) {
        errors.push("Description cannot be empty.");
    } else if (description.length < 10) {
        errors.push("Description must be at least 10 characters long.");
    }

    if (errors.length > 0) {
        err.innerHTML = errors.join("<br>");
        err.classList.add('active');
        return;
    }

    // Success
    err.innerHTML = "Complaint submitted successfully!";
    err.style.color = "#155724";
    err.style.backgroundColor = "#d4edda";
    err.style.border = "1px solid #c3e6cb";
    err.classList.add('active');

    setTimeout(() => {
        closeSubmitModal();

        // Reset error box to default red styles after closing
        err.style.color = "";
        err.style.backgroundColor = "";
        err.style.border = "";
        err.innerHTML = "";
        err.classList.remove('active');

    }, 800);
}

        // Close modal when clicking outside
        document.getElementById('submitModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeSubmitModal();
            }
        });

        updateGreeting();

    
</script>