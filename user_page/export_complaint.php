<?php
require_once '../config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/login_create_forgot_Account/login.php');
    exit;
}

// Get complaint ID from URL
$complaint_id = isset($_GET['id']) ? trim($_GET['id']) : null;

if (!$complaint_id) {
    die("No complaint ID provided");
}

$current_user_id = $_SESSION['user_id'];

// Fetch complaint and associated user details
$sql = "SELECT complaint_id, user_id, complaint_type, description, status, created_date, last_updated, 
               room_number, tenant_name
        FROM complaints 
        WHERE complaint_id = ? AND user_id = ?";

$stmt = sqlsrv_query($conn, $sql, [$complaint_id, $current_user_id]);
if ($stmt === false) {
    die("Failed to load complaint");
}

$row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
sqlsrv_free_stmt($stmt);

if (!$row) {
    die("Complaint not found or access denied");
}

// Fetch complaint records/logs
$logSql = "SELECT * FROM complaint_records WHERE complaint_id = ? ORDER BY log_timestamp ASC";
$logStmt = sqlsrv_query($conn, $logSql, [$complaint_id]);
$records = [];
if ($logStmt) {
    while ($logRow = sqlsrv_fetch_array($logStmt, SQLSRV_FETCH_ASSOC)) {
        $records[] = $logRow;
    }
    sqlsrv_free_stmt($logStmt);
}

// Normalize datetime values
if (isset($row['created_date']) && $row['created_date'] instanceof DateTime) {
    $created_date_str = $row['created_date']->format('Y-m-d H:i:s');
} else {
    $created_date_str = $row['created_date'] ?? '';
}

if (isset($row['last_updated']) && $row['last_updated'] instanceof DateTime) {
    $last_updated_str = $row['last_updated']->format('Y-m-d H:i:s');
} else {
    $last_updated_str = $row['last_updated'] ?? '';
}

$complaint = [
    'complaint_id' => $row['complaint_id'],
    'complaint_type' => $row['complaint_type'],
    'description' => $row['description'],
    'created_date' => $created_date_str,
    'last_updated' => $last_updated_str,
    'status' => $row['status'] ?? 'Pending',
    'room_number' => $row['room_number'] ?? 'N/A',
    'tenant_name' => $row['tenant_name'] ?? 'User',
    'records' => $records
];

// Helper function to get status colors
function getStatusColor($status) {
    $status_lower = strtolower($status);
    return match($status_lower) {
        'resolved' => ['text' => '#10b981', 'bg' => '#d1fae5'],
        'pending' => ['text' => '#f59e0b', 'bg' => '#fef3c7'],
        'in progress' => ['text' => '#3b82f6', 'bg' => '#dbeafe'],
        default => ['text' => '#6b7280', 'bg' => '#f3f4f6']
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complaint Receipt - <?php echo htmlspecialchars($complaint['complaint_id']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #f5f5f5;
            padding: 20px;
            margin: 0;
        }

        .receipt-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            padding: 25px 30px;
            color: #0a1128;
            page-break-after: avoid;
        }

        @media print {
            .receipt-container {
                max-width: 100%;
                height: auto;
                border-radius: 0;
                box-shadow: none;
                padding: 20mm;
            }
            
            .print-button {
                display: none;
            }
        }

        .receipt-header {
            text-align: center;
            margin-bottom: 15px;
            border-bottom: 3px solid #3b82f6;
            padding-bottom: 12px;
        }

        .logo {
            font-size: 32px;
            font-weight: bold;
            color: #3b82f6;
            margin-bottom: 10px;
        }

        .logo-sub {
            font-size: 14px;
            color: #6b7280;
            letter-spacing: 1px;
        }

        .receipt-title {
            font-size: 24px;
            font-weight: 700;
            margin-top: 20px;
            color: #0a1128;
        }

        .complaint-id {
            font-size: 14px;
            color: #6b7280;
            margin-top: 8px;
        }

        .section {
            margin-bottom: 15px;
        }

        .section-title {
            font-size: 14px;
            font-weight: 700;
            color: #0a1128;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
            padding-bottom: 6px;
            border-bottom: 2px solid #e5e7eb;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin-bottom: 12px;
        }

        .info-item {
            display: flex;
            flex-direction: column;
        }

        .info-label {
            font-size: 12px;
            font-weight: 600;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
        }

        .info-value {
            font-size: 15px;
            font-weight: 500;
            color: #0a1128;
        }

        .status-badge {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            width: fit-content;
        }

        .description-box {
            background: #f9fafb;
            border-left: 4px solid #3b82f6;
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .description-box p {
            font-size: 14px;
            line-height: 1.6;
            color: #4b5563;
        }

        .timeline {
            background: #f9fafb;
            border-radius: 8px;
            padding: 20px;
        }

        .timeline-item {
            display: flex;
            gap: 16px;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #e5e7eb;
        }

        .timeline-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        .timeline-dot {
            width: 12px;
            height: 12px;
            background: #3b82f6;
            border-radius: 50%;
            margin-top: 4px;
            flex-shrink: 0;
        }

        .timeline-content {
            flex: 1;
        }

        .timeline-time {
            font-size: 12px;
            font-weight: 600;
            color: #3b82f6;
            margin-bottom: 4px;
        }

        .timeline-message {
            font-size: 14px;
            color: #4b5563;
            line-height: 1.5;
        }

        .admin-notes {
            background: #fffbeb;
            border-left: 4px solid #f59e0b;
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .admin-notes-title {
            font-size: 12px;
            font-weight: 700;
            color: #b45309;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }

        .admin-notes-text {
            font-size: 14px;
            color: #78350f;
            line-height: 1.6;
        }

        .footer {
            margin-top: 15px;
            padding-top: 10px;
            border-top: 2px solid #e5e7eb;
            text-align: center;
            color: #6b7280;
            font-size: 12px;
            page-break-before: avoid;
        }

        .print-button {
            text-align: center;
            margin-bottom: 30px;
        }

        .btn-print {
            background: #3b82f6;
            color: white;
            border: none;
            padding: 12px 28px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            font-family: 'Poppins', sans-serif;
            transition: background 0.3s ease;
        }

        .btn-print:hover {
            background: #2563eb;
        }

        @media print {
            .print-button {
                display: none;
            }
        }

        @media (max-width: 600px) {
            .receipt-container {
                padding: 20px;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }

            .receipt-title {
                font-size: 20px;
            }
        }
    </style>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script>
        function downloadPDF() {
            // Hide the download button before generating PDF
            const printButton = document.querySelector('.print-button');
            printButton.style.display = 'none';
            
            const element = document.querySelector('.receipt-container');
            const complaintId = '<?php echo htmlspecialchars($complaint['complaint_id']); ?>';
            const filename = `Complaint_${complaintId}_${new Date().getTime()}.pdf`;
            
            const opt = {
                margin: [8, 10, 8, 10],
                filename: filename,
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { 
                    scale: 2,
                    useCORS: true,
                    letterRendering: true
                },
                jsPDF: { 
                    unit: 'mm', 
                    format: 'letter', 
                    orientation: 'portrait'
                },
                pagebreak: { mode: 'avoid-all' }
            };
            
            html2pdf().set(opt).from(element).save().then(function() {
                // Show the button again after PDF is generated
                printButton.style.display = 'block';
            });
        }
    </script>
</head>
<body>
    <div class="print-button">
        <button class="btn-print" onclick="downloadPDF()">⬇️ Download PDF</button>
    </div>

    <div class="receipt-container">
        <!-- Header -->
        <div class="receipt-header">
            <div class="logo">Complaint Desk</div>
            <div class="logo-sub">OFFICIAL COMPLAINT RECEIPT</div>
            <div class="receipt-title">Complaint Record</div>
            <div class="complaint-id">Complaint ID: <?php echo htmlspecialchars($complaint['complaint_id']); ?></div>
        </div>

        <!-- Complaint Details -->
        <div class="section">
            <div class="section-title">Complaint Information</div>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Complaint ID</span>
                    <span class="info-value"><?php echo htmlspecialchars($complaint['complaint_id']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Type</span>
                    <span class="info-value"><?php echo ucfirst(htmlspecialchars($complaint['complaint_type'])); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Room Number</span>
                    <span class="info-value"><?php echo htmlspecialchars($complaint['room_number']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Tenant Name</span>
                    <span class="info-value"><?php echo htmlspecialchars($complaint['tenant_name']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Submitted Date</span>
                    <span class="info-value"><?php echo date('M d, Y h:i A', strtotime($complaint['created_date'])); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Status</span>
                    <span class="status-badge" style="background-color: <?php echo getStatusColor($complaint['status'])['bg']; ?>; color: <?php echo getStatusColor($complaint['status'])['text']; ?>;">
                        <?php echo ucfirst($complaint['status']); ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Description -->
        <div class="section">
            <div class="section-title">Description</div>
            <div class="description-box">
                <p><?php echo htmlspecialchars($complaint['description']); ?></p>
            </div>
        </div>

        <!-- Resolution Info (if resolved) -->
        <?php if (strtolower($complaint['status']) === 'resolved'): ?>
            <div class="section">
                <div class="section-title">Resolution Details</div>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Resolved Date</span>
                        <span class="info-value"><?php echo date('M d, Y h:i A', strtotime($complaint['last_updated'])); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Resolution Time</span>
                        <span class="info-value">
                            <?php 
                                $created = new DateTime($complaint['created_date']);
                                $resolved = new DateTime($complaint['last_updated']);
                                $interval = $created->diff($resolved);
                                echo $interval->days . ' days, ' . $interval->h . ' hours';
                            ?>
                        </span>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Timeline -->
        <div class="section">
            <div class="section-title">Activity Timeline</div>
            <div class="timeline">
                <?php if (!empty($complaint['records'])): ?>
                    <?php foreach ($complaint['records'] as $record): ?>
                        <div class="timeline-item">
                            <div class="timeline-dot"></div>
                            <div class="timeline-content">
                                <div class="timeline-time"><?php echo ($record['log_timestamp'] instanceof DateTime) ? $record['log_timestamp']->format('M d, Y h:i A') : date('M d, Y h:i A', strtotime($record['log_timestamp'])); ?></div>
                                <div class="timeline-message"><?php echo htmlspecialchars($record['log_message']); ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="padding: 20px; text-align: center; color: #6b7280;">
                        No activity records yet
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>This is an official complaint receipt from Complaint Desk.</p>
            <p>Generated on: <?php echo date('M d, Y h:i A'); ?></p>
            <p>Please keep this receipt for your records.</p>
        </div>
    </div>
</body>
</html>
