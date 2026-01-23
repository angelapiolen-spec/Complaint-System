<?php
// Include database connection
require_once __DIR__ . '/../../db_config.php';

// Get filter values
$filter_type = isset($_GET['type']) ? $_GET['type'] : '';
$filter_month = isset($_GET['month']) ? $_GET['month'] : '';
$filter_year = isset($_GET['year']) ? $_GET['year'] : '';
$filter_room = isset($_GET['room']) ? $_GET['room'] : '';

// Base queries with filters - JOIN with users table to get current room_number and name
$pendingQuery = "SELECT c.complaint_id, c.user_id, c.complaint_type, c.description, c.status, c.created_date, c.last_updated, c.resolved_date, u.room_number, u.full_name as tenant_name FROM complaints c LEFT JOIN users u ON c.user_id = u.user_id WHERE c.status = 'Pending'";
$inProgressQuery = "SELECT c.complaint_id, c.user_id, c.complaint_type, c.description, c.status, c.created_date, c.last_updated, c.resolved_date, u.room_number, u.full_name as tenant_name FROM complaints c LEFT JOIN users u ON c.user_id = u.user_id WHERE c.status = 'In Progress'";
$resolvedQuery = "SELECT c.complaint_id, c.user_id, c.complaint_type, c.description, c.status, c.created_date, c.last_updated, c.resolved_date, u.room_number, u.full_name as tenant_name FROM complaints c LEFT JOIN users u ON c.user_id = u.user_id WHERE c.status = 'Resolved'";

// Build filter conditions
$conditions = [];
$params = [];

if (!empty($filter_type)) {
    $conditions[] = "complaint_type = ?";
    $params[] = $filter_type;
}

if (!empty($filter_month) && !empty($filter_year)) {
    $conditions[] = "MONTH(created_date) = ? AND YEAR(created_date) = ?";
    $params[] = $filter_month;
    $params[] = $filter_year;
} elseif (!empty($filter_month)) {
    $conditions[] = "MONTH(created_date) = ?";
    $params[] = $filter_month;
} elseif (!empty($filter_year)) {
    $conditions[] = "YEAR(created_date) = ?";
    $params[] = $filter_year;
}

if (!empty($filter_room)) {
    $conditions[] = "room_number = ?";
    $params[] = $filter_room;
}

// Add conditions to queries if any filters are set
if (!empty($conditions)) {
    $whereClause = " AND " . implode(" AND ", $conditions);
    $pendingQuery .= $whereClause;
    $inProgressQuery .= $whereClause;
    $resolvedQuery .= $whereClause;
}

// Add ordering
$pendingQuery .= " ORDER BY created_date DESC";
$inProgressQuery .= " ORDER BY last_updated DESC";
$resolvedQuery .= " ORDER BY resolved_date DESC";

// Fetch complaints with filters
$pendingComplaints = empty($params) ? getAllRows($conn, $pendingQuery) : getAllRows($conn, $pendingQuery, $params);
$inProgressComplaints = empty($params) ? getAllRows($conn, $inProgressQuery) : getAllRows($conn, $inProgressQuery, $params);
$resolvedComplaints = empty($params) ? getAllRows($conn, $resolvedQuery) : getAllRows($conn, $resolvedQuery, $params);

// Function to get records for a complaint
function getComplaintRecords($conn, $complaintId) {
    $query = "SELECT * FROM complaint_records WHERE complaint_id = ? ORDER BY log_timestamp DESC";
    return getAllRows($conn, $query, array($complaintId));
}
?>

<link rel="stylesheet" href="../styles/manage_complaints.css">
<?php include 'main_file.php'; ?>

<style>
/* Filter Container Styles */
.filter-container {
    background: white;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

.filter-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 16px;
}

.filter-title {
    font-size: 16px;
    font-weight: 600;
    color: #0a1128;
}

.filter-buttons {
    display: flex;
    gap: 8px;
}

.clear-filters-btn,
.apply-filters-btn {
    padding: 8px 16px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s ease;
    font-family: 'Poppins', sans-serif;
}

.clear-filters-btn {
    background: transparent;
    color: #dc2626;
    border: 1px solid #dc2626;
}

.clear-filters-btn:hover {
    background: #fef2f2;
    color: #b91c1c;
}

.apply-filters-btn {
    background: transparent;
    color: #1e40af;
    border: 1px solid #1e40af;
}

.apply-filters-btn:hover {
    background: #eff6ff;
}

.filter-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
}

.filter-group {
    display: flex;
    flex-direction: column;
}

.filter-group label {
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 6px;
    color: #374151;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.filter-group select,
.filter-group input {
    padding: 10px 12px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    font-size: 14px;
    font-family: 'Poppins', sans-serif;
    transition: border-color 0.2s;
}

.filter-group select:focus,
.filter-group input:focus {
    outline: none;
    border-color: #1e40af;
}

.no-complaints-message {
    text-align: center;
    padding: 40px 20px;
    color: #9ca3af;
}

.no-complaints-message p {
    margin-top: 8px;
    font-size: 14px;
}

@media (max-width: 768px) {
    .filter-grid {
        grid-template-columns: 1fr;
    }
    
    .filter-header {
        flex-direction: column;
        align-items: stretch;
        gap: 12px;
    }
}
</style>

<!-- Manage Complaints Page -->
<div id="complaints-page" class="main-content">
    <h1 class="greeting">Manage Complaints</h1>
    <p class="subtitle">Manage all complaints in the system</p>

    <!-- Container for both sections -->
    <div class="top-section">
        <!-- Handle Complaint -->
        <div class="handle-menu">
            <div class="menu-title">Handle Complaint</div>
            <form class="menu-form" method="POST" action="handle_complaint.php">
                <div class="form-group">
                    <label for="complaint-id">Complaint ID</label>
                    <input type="text" id="complaint-id" name="complaint_id" placeholder="Enter ID (e.g., C1)" required>
                </div>

                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status" required>
                        <option value="">Select status</option>
                        <option value="In Progress">In Progress</option>
                        <option value="Resolved">Resolved</option>
                    </select>
                </div>

                <div class="form-group notes-group">
                    <label for="notes">Notes</label>
                    <textarea id="notes" name="notes" placeholder="Add notes..." required></textarea>
                </div>

                <button type="submit" class="submit-btn">Submit</button>
            </form>
        </div>

        <!-- Filter Container -->
        <div class="filter-container">
            <div class="filter-header">
                <div class="filter-title">Filter By</div>
                <div class="filter-buttons">
                    <button class="clear-filters-btn" onclick="clearFiltersManage()">Clear All</button>
                    <button class="apply-filters-btn" onclick="applyFiltersManage()">Apply</button>
                </div>
            </div>
            <div class="filter-grid">
                <div class="filter-group">
                    <label for="filter-type">COMPLAINT TYPE</label>
                    <select id="filter-type">
                        <option value="">All Types</option>
                        <option value="Maintenance" <?php echo $filter_type === 'Maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                        <option value="Facility" <?php echo $filter_type === 'Facility' ? 'selected' : ''; ?>>Facility</option>
                        <option value="Noise" <?php echo $filter_type === 'Noise' ? 'selected' : ''; ?>>Noise</option>
                        <option value="Security" <?php echo $filter_type === 'Security' ? 'selected' : ''; ?>>Security</option>
                        <option value="Billing" <?php echo $filter_type === 'Billing' ? 'selected' : ''; ?>>Billing</option>
                        <option value="Neighbor" <?php echo $filter_type === 'Neighbor' ? 'selected' : ''; ?>>Neighbor</option>
                        <option value="Other" <?php echo $filter_type === 'Other' ? 'selected' : ''; ?>>Others</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="filter-month">MONTH</label>
                    <select id="filter-month">
                        <option value="">All Months</option>
                        <option value="1" <?php echo $filter_month === '1' ? 'selected' : ''; ?>>January</option>
                        <option value="2" <?php echo $filter_month === '2' ? 'selected' : ''; ?>>February</option>
                        <option value="3" <?php echo $filter_month === '3' ? 'selected' : ''; ?>>March</option>
                        <option value="4" <?php echo $filter_month === '4' ? 'selected' : ''; ?>>April</option>
                        <option value="5" <?php echo $filter_month === '5' ? 'selected' : ''; ?>>May</option>
                        <option value="6" <?php echo $filter_month === '6' ? 'selected' : ''; ?>>June</option>
                        <option value="7" <?php echo $filter_month === '7' ? 'selected' : ''; ?>>July</option>
                        <option value="8" <?php echo $filter_month === '8' ? 'selected' : ''; ?>>August</option>
                        <option value="9" <?php echo $filter_month === '9' ? 'selected' : ''; ?>>September</option>
                        <option value="10" <?php echo $filter_month === '10' ? 'selected' : ''; ?>>October</option>
                        <option value="11" <?php echo $filter_month === '11' ? 'selected' : ''; ?>>November</option>
                        <option value="12" <?php echo $filter_month === '12' ? 'selected' : ''; ?>>December</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="filter-year">YEAR</label>
                    <select id="filter-year">
                        <option value="">All Years</option>
                        <option value="2024" <?php echo $filter_year === '2024' ? 'selected' : ''; ?>>2024</option>
                        <option value="2025" <?php echo $filter_year === '2025' ? 'selected' : ''; ?>>2025</option>
                        <option value="2026" <?php echo $filter_year === '2026' ? 'selected' : ''; ?>>2026</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="filter-room">ROOM NUMBER</label>
                    <select id="filter-room">
                        <option value="">All Rooms</option>
                        <optgroup label="1st Floor">
                            <?php for($i = 101; $i <= 110; $i++) echo "<option value='$i'" . ($filter_room == $i ? ' selected' : '') . ">$i</option>"; ?>
                        </optgroup>
                        <optgroup label="2nd Floor">
                            <?php for($i = 201; $i <= 210; $i++) echo "<option value='$i'" . ($filter_room == $i ? ' selected' : '') . ">$i</option>"; ?>
                        </optgroup>
                        <optgroup label="3rd Floor">
                            <?php for($i = 301; $i <= 310; $i++) echo "<option value='$i'" . ($filter_room == $i ? ' selected' : '') . ">$i</option>"; ?>
                        </optgroup>
                        <optgroup label="4th Floor">
                            <?php for($i = 401; $i <= 410; $i++) echo "<option value='$i'" . ($filter_room == $i ? ' selected' : '') . ">$i</option>"; ?>
                        </optgroup>
                        <optgroup label="5th Floor">
                            <?php for($i = 501; $i <= 510; $i++) echo "<option value='$i'" . ($filter_room == $i ? ' selected' : '') . ">$i</option>"; ?>
                        </optgroup>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- Kanban Columns -->
    <h2 class="section-title">Complaints Overview</h2>
    <div class="kanban-container">
        
        <!-- Pending Column -->
        <div class="kanban-column">
            <div class="kanban-header pending">
                <h3>Pending</h3>
                <span class="column-count"><?php echo count($pendingComplaints); ?></span>
            </div>
            <div class="kanban-cards">
                <?php if(empty($pendingComplaints)): ?>
                    <div class="no-complaints-message">
                        <p>No pending complaints found.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($pendingComplaints as $complaint): ?>
                    <div class="complaint-card">
                        <div class="card-id"><?php echo htmlspecialchars($complaint['complaint_id']); ?></div>
                        <div class="card-info">
                            <span>🏠 Room <?php echo htmlspecialchars($complaint['room_number']); ?></span>
                            <span>👤 <?php echo htmlspecialchars($complaint['tenant_name']); ?></span>
                        </div>
                        <div class="type-badge"><?php echo htmlspecialchars(ucwords($complaint['complaint_type'])); ?></div>
                        <div class="card-description"><?php echo htmlspecialchars($complaint['description']); ?></div>
                        <div class="card-date">📅 <?php echo formatDate($complaint['created_date']); ?></div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- In Progress Column -->
        <div class="kanban-column">
            <div class="kanban-header progress">
                <h3>In Progress</h3>
                <span class="column-count"><?php echo count($inProgressComplaints); ?></span>
            </div>
            <div class="kanban-cards">
                <?php if(empty($inProgressComplaints)): ?>
                    <div class="no-complaints-message">
                        <p>No complaints in progress.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($inProgressComplaints as $complaint): 
                        $records = getComplaintRecords($conn, $complaint['complaint_id']);
                    ?>
                    <div class="complaint-card">
                        <div class="card-id"><?php echo htmlspecialchars($complaint['complaint_id']); ?></div>
                        <div class="card-info">
                            <span>🏠 Room <?php echo htmlspecialchars($complaint['room_number']); ?></span>
                            <span>👤 <?php echo htmlspecialchars($complaint['tenant_name']); ?></span>
                        </div>
                        <div class="type-badge"><?php echo htmlspecialchars(ucwords($complaint['complaint_type'])); ?></div>
                        <div class="card-description"><?php echo htmlspecialchars($complaint['description']); ?></div>
                        <div class="card-date">📅 <?php echo formatDate($complaint['created_date']); ?></div>
                        <?php if ($complaint['last_updated']): ?>
                        <div class="last-update">🔄 Updated: <?php echo formatDate($complaint['last_updated']); ?></div>
                        <?php endif; ?>
                        
                        <?php if (count($records) > 0): ?>
                        <div class="records-title">Records</div>
                        <div class="record-logs-container">
                            <?php foreach ($records as $record): ?>
                            <div class="record-log">
                                <span class="log-timestamp"><?php echo formatDate($record['log_timestamp']); ?>:</span>
                                <span class="log-message"><?php echo htmlspecialchars($record['log_message']); ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Resolved Column -->
        <div class="kanban-column">
            <div class="kanban-header resolved">
                <h3>Resolved</h3>
                <span class="column-count"><?php echo count($resolvedComplaints); ?></span>
            </div>
            <div class="kanban-cards">
                <?php if(empty($resolvedComplaints)): ?>
                    <div class="no-complaints-message">
                        <p>No resolved complaints found.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($resolvedComplaints as $complaint): 
                        $records = getComplaintRecords($conn, $complaint['complaint_id']);
                    ?>
                    <div class="complaint-card">
                        <div class="card-header">
                            <div class="card-id"><?php echo htmlspecialchars($complaint['complaint_id']); ?></div>
                            <form method="POST" action="delete_complaint.php" style="display: inline;">
                                <input type="hidden" name="complaint_id" value="<?php echo htmlspecialchars($complaint['complaint_id']); ?>">
                                <button type="submit" class="delete-btn" onclick="return confirm('Are you sure you want to delete this complaint?')">
                                    <span class="material-symbols-rounded" style="font-size: 20px;">delete</span>
                                    Delete
                                </button>
                            </form>
                        </div>

                        <div class="card-info">
                            <span>🏠 Room <?php echo htmlspecialchars($complaint['room_number']); ?></span>
                            <span>👤 <?php echo htmlspecialchars($complaint['tenant_name']); ?></span>
                        </div>
                        <div class="type-badge"><?php echo htmlspecialchars(ucwords($complaint['complaint_type'])); ?></div>
                        <div class="card-description"><?php echo htmlspecialchars($complaint['description']); ?></div>
                        <div class="card-date">📅 <?php echo formatDate($complaint['created_date']); ?></div>
                        <?php if ($complaint['resolved_date']): ?>
                        <div class="last-update" style="color: #66BB6A;">✅ Resolved: <?php echo formatDate($complaint['resolved_date']); ?></div>
                        <?php endif; ?>

                        <?php if (count($records) > 0): ?>
                        <div class="records-title">Records</div>
                        <div class="record-logs-container">
                            <?php foreach ($records as $record): ?>
                            <div class="record-log">
                                <span class="log-timestamp"><?php echo formatDate($record['log_timestamp']); ?>:</span>
                                <span class="log-message"><?php echo htmlspecialchars($record['log_message']); ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
// Apply Filters Function
function applyFiltersManage() {
    const type = document.getElementById('filter-type').value;
    const month = document.getElementById('filter-month').value;
    const year = document.getElementById('filter-year').value;
    const room = document.getElementById('filter-room').value;
    
    // Build URL with filter parameters
    let url = window.location.pathname + '?';
    const params = [];
    
    if (type) params.push('type=' + encodeURIComponent(type));
    if (month) params.push('month=' + encodeURIComponent(month));
    if (year) params.push('year=' + encodeURIComponent(year));
    if (room) params.push('room=' + encodeURIComponent(room));
    
    url += params.join('&');
    
    // Redirect to apply filters
    window.location.href = url;
}

// Clear Filters Function
function clearFiltersManage() {
    // Reset all filter inputs
    document.getElementById('filter-type').value = '';
    document.getElementById('filter-month').value = '';
    document.getElementById('filter-year').value = '';
    document.getElementById('filter-room').value = '';
    
    // Redirect to page without filters
    window.location.href = window.location.pathname;
}

// Allow Enter key to apply filters
document.addEventListener('DOMContentLoaded', function() {
    const filterInputs = document.querySelectorAll('#filter-type, #filter-month, #filter-year, #filter-room');
    filterInputs.forEach(input => {
        input.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                applyFiltersManage();
            }
        });
    });
});
</script>

<?php
// Close database connection
closeConnection($conn);
?>