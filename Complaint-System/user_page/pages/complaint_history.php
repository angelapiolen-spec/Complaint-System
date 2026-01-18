<?php
// Get filter values
$filter_type = isset($_GET['type']) ? $_GET['type'] : '';
$filter_month = isset($_GET['month']) ? $_GET['month'] : '';
$filter_year = isset($_GET['year']) ? $_GET['year'] : '';

// Get ALL resolved complaints from database (SQLSRV)
$db_complaints = [];

// Query database for resolved complaints
$user_id = $user['user_id'] ?? $user['id'] ?? null;

if ($user_id) {
    $sql = "SELECT complaint_id, user_id, complaint_type, description, status, created_date, last_updated, admin_notes
            FROM complaints WHERE user_id = ? AND status = 'resolved'";
    $params = [$user_id];

    if (!empty($filter_type)) {
        $sql .= " AND complaint_type = ?";
        $params[] = $filter_type;
    }

    if (!empty($filter_month)) {
        // Convert month name to number (January = 1, February = 2, etc.)
        $month_num = (int)date('m', strtotime($filter_month));
        $sql .= " AND MONTH(created_date) = ?";
        $params[] = $month_num;
    }

    if (!empty($filter_year)) {
        $sql .= " AND YEAR(created_date) = ?";
        $params[] = (int)$filter_year;
    }

    $sql .= " ORDER BY COALESCE(last_updated, created_date) DESC, created_date DESC";

    $stmt = sqlsrv_query($conn, $sql, $params);
    if ($stmt !== false) {
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            // Normalize datetime fields that may be DateTime objects
            foreach (['created_date','last_updated'] as $dt) {
                if (isset($row[$dt]) && $row[$dt] instanceof DateTime) {
                    $row[$dt] = $row[$dt]->format('Y-m-d H:i:s');
                }
            }
            $db_complaints[] = $row;
        }
        sqlsrv_free_stmt($stmt);
    }
}

// Results from DB are already filtered; use them directly
$filtered_complaints = $db_complaints;
$total_complaints = count($filtered_complaints);
?>

<link rel="stylesheet" href="styles/complaint_history.css">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,1,0" />
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<!-- Include complaints.js -->
<script src="js/complaints.js"></script>

<style>
/* Action Buttons Styles */
.action-buttons {
    display: flex;
    gap: 8px;
    margin-top: 8px;
}

.action-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 16px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 500;
    text-decoration: none;
    transition: all 0.2s ease;
    border: none;
    cursor: pointer;
    font-family: 'Poppins', sans-serif;
}

.action-btn.delete {
    background: #fef2f2;
    color: #dc2626;
    border: 1px solid #fecaca;
}

.action-btn.delete:hover {
    background: #fee2e2;
    color: #b91c1c;
    border-color: #fca5a5;
    transform: translateY(-1px);
}

.action-btn.export {
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
}

.action-btn.export:hover {
    background: #dbeafe;
    color: #1e40af;
    border-color: #93c5fd;
    transform: translateY(-1px);
}

.action-btn .material-symbols-rounded {
    font-size: 16px;
}

@media (max-width: 768px) {
    .action-buttons {
        flex-direction: column;
    }
    
    .action-btn {
        width: 100%;
        justify-content: center;
    }
}
</style>

<div class="main-content">
    <h1 class="greeting">Complaint History</h1>
    <p class="subtitle">See your resolved complaint logs here.</p>
    
    <!-- Filter Container -->
    <div class="filter-container" data-page="complaint_history">
        <div class="filter-header">
            <div class="filter-title">Filter Complaints</div>
            <div>
                <button class="clear-filters-btn" onclick="clearFiltersHistory()">Clear All</button>
                <button class="apply-filters-btn" style="margin-left:8px;" onclick="applyFiltersHistory()">Apply</button>
            </div>
        </div>

        <div class="filter-grid">
            <!-- Search -->
            <div class="filter-group">
                <label for="searchInput">Search by Name</label>
                <div class="search-wrapper">
                    <span class="material-symbols-rounded search-icon">search</span>
                    <input type="text" id="searchInput" placeholder="Search...">
                </div>
            </div>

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

    <!-- Resolved Complaints Section -->
    <div class="kanban-column full-width">
        <div class="kanban-header resolved">
            <h3>Resolved Complaint Records</h3>
            <span class="column-count"><?php echo $total_complaints; ?></span>
        </div>

        <div class="kanban-cards">
            <?php if(empty($filtered_complaints)): ?>
                <div class="no-complaints-message">
                    <p>No resolved complaints found.</p>
                    <p>Complaints marked as resolved will appear here.</p>
                </div>
            <?php else: ?>
                <?php foreach($filtered_complaints as $complaint): ?>
                    <div class="complaint-card">
                        <div class="card-header">
                            <div>
                                <span class="card-id"><?php echo htmlspecialchars($complaint['complaint_id']); ?></span>
                                <div class="action-buttons">
                                    <button class="action-btn delete" onclick="deleteComplaint('<?php echo htmlspecialchars($complaint['complaint_id']); ?>')">
                                        <span class="material-symbols-rounded">delete</span>
                                        Delete
                                    </button>
                                    <button class="action-btn export" onclick="exportToPDF(<?php echo htmlspecialchars($complaint['complaint_id']); ?>)">
                                        <span class="material-symbols-rounded">download</span>
                                        Export PDF
                                    </button>
                                </div>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-weight: 500; color: #0a1128;">🏠 Room <?php echo htmlspecialchars($user['room'] ?? $user['room_number'] ?? 'N/A'); ?></div>
                                <div style="color: #6b7280; font-size: 14px;">👤 <?php echo htmlspecialchars($user['name'] ?? $user['full_name'] ?? 'User'); ?></div>
                            </div>
                        </div>
                        
                        <div class="type-badge"><?php echo ucfirst($complaint['complaint_type']); ?></div>
                        
                        <div class="card-description">
                            <p><?php echo htmlspecialchars($complaint['description']); ?></p>
                        </div>
                        
                        <div class="card-date">
                            📅 Submitted: <?php echo formatDate($complaint['created_date']); ?>
                        </div>
                        
                        <div class="last-update" style="color: #66BB6A;">
                            ✅ Updated: <?php echo formatDate($complaint['last_updated']); ?>
                        </div>

                        <?php if(!empty($complaint['admin_notes'])): ?>
                            <div class="records-title">Resolution Timeline</div>
                            <div class="record-logs-container">
                                <?php 
                                    $lines = explode("\n", trim((string)$complaint['admin_notes']));
                                    foreach($lines as $line): if (trim($line)):
                                ?>
                                    <div class="record-log">
                                        <span class="log-message"><?php echo htmlspecialchars(trim($line)); ?></span>
                                    </div>
                                <?php endif; endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>