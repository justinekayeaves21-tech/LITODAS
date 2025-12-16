<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../api/auth/auth_guard.php';
include '../../database/db.php';
  
// Count total registered drivers
$totalDriversQuery = $conn->query("SELECT COUNT(*) as total FROM drivers");
$totalDrivers = $totalDriversQuery->fetch_assoc()['total'] ?? 0;

// Count active drivers today
$activeDriversQuery = $conn->query("SELECT COUNT(*) as total FROM drivers WHERE DATE(registered_at) = CURDATE()");
$activeDrivers = $activeDriversQuery->fetch_assoc()['total'] ?? 0;

// Fetch recent activity logs
$logsQuery = $conn->query("
    SELECT firstname, lastname, 'Registered' AS activity, 'Active' AS status, registered_at AS timestamp
    FROM drivers
    ORDER BY registered_at DESC
    LIMIT 10
");

// Fetch login logs with admin details
$loginLogsQuery = $conn->query("
    SELECT 
        ll.id,
        ll.username,
        ll.status,
        ll.ip_address,
        ll.user_agent,
        ll.login_time,
        ll.failure_reason,
        CONCAT(a.firstname, ' ', a.lastname) as full_name
    FROM login_logs ll
    LEFT JOIN admins a ON ll.admin_id = a.id
    ORDER BY ll.login_time DESC
    LIMIT 100
");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - LITODA</title>
    <link rel="stylesheet" href="../../assets/css/navbar/navbar.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
/* ========================================
   MODAL STYLES
   ======================================== */

.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    animation: fadeIn 0.3s ease;
}

.modal.show {
    display: flex;
    align-items: center;
    justify-content: center;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.modal-content {
    background-color: #f5f5f5;
    border-radius: 8px;
    width: 90%;
    max-width: 1200px;
    max-height: 90vh;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
    animation: slideDown 0.3s ease;
}

@keyframes slideDown {
    from { 
        transform: translateY(-50px);
        opacity: 0;
    }
    to { 
        transform: translateY(0);
        opacity: 1;
    }
}

.modal-header {
    background-color: #fff;
    padding: 20px 30px;
    border-bottom: 2px solid #e0e0e0;
    display: flex;
    justify-content: center;
    align-items: center;
    position: relative;
}

.modal-header h2 {
    margin: 0;
    font-size: 24px;
    font-weight: 600;
    color: #333;
    text-align: center;
}

.modal-close-btn {
    position: absolute;
    top: 20px;
    right: 30px;
    background: none;
    border: none;
    font-size: 32px;
    color: #666;
    cursor: pointer;
    line-height: 1;
    transition: color 0.3s ease;
}

.modal-close-btn:hover {
    color: #333;
}

.modal-body {
    padding: 20px 30px;
    overflow-y: auto;
    max-height: calc(90vh - 140px);
}

/* ========================================
   LOGIN LOGS TABLE
   ======================================== */

.login-logs-table {
    width: 100%;
    border-collapse: collapse;
    background-color: #fff;
    border-radius: 8px;
    overflow: hidden;
}

.login-logs-table thead {
    background-color: #8B0000;
}

.login-logs-table thead th {
    color: #fff;
    padding: 15px;
    text-align: left;
    font-weight: 600;
    font-size: 14px;
    text-transform: uppercase;
}

.login-logs-table tbody tr {
    border-bottom: 1px solid #e0e0e0;
    transition: background-color 0.2s ease;
}

.login-logs-table tbody tr:hover {
    background-color: #f9f9f9;
}

.login-logs-table tbody td {
    padding: 15px;
    color: #666;
    font-size: 14px;
}

.status-badge {
    padding: 4px 12px;
    border-radius: 4px;
    font-size: 13px;
    font-weight: 500;
    display: inline-block;
}

.status-success {
    background-color: #e8f5e9;
    color: #2e7d32;
}

.status-failed {
    background-color: #ffebee;
    color: #c62828;
}

.user-agent {
    font-size: 12px;
    color: #999;
    max-width: 300px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.failure-reason {
    font-size: 12px;
    color: #d32f2f;
    font-style: italic;
}

.full-name {
    font-weight: 500;
    color: #333;
}

.close-btn {
    color: #fff;
    border: none;
    padding: 10px 24px;
    border-radius: 4px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
    margin-top: 20px;
}

.btn-view-logs {
    background-color: #10b981;
    color: #fff;
    border: none;
    padding: 12px 24px;
    border-radius: 4px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
    margin-top: 20px;
    transition: background-color 0.3s ease;
}

.btn-view-logs:hover {
    background-color: #059669;
}

.no-data {
    text-align: center;
    padding: 40px;
    color: #999;
    font-size: 16px;
}

/* ========================================
   CONTAINER & MAIN CONTENT
   ======================================== */

.main-content {
    border: 3px solid #10b981;
    border-radius: 20px;
    padding: 20px;
    margin: 20px;
    background-color: #f0fdf4;
}

.container {
    margin: 40px auto;
    max-width: 1200px;
    padding: 20px;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 30px;
    color: #065f46;
    border: 3px solid #10b981;
    border-radius: 20px;
    background-color: #ffffff;
}

/* ========================================
   CARD STYLES
   ======================================== */

.card {
    background: white;
    border: 3px solid #10b981 !important;
    border-radius: 20px !important;
    padding: 32px;
    width: 95%;
    max-width: 1200px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    margin-bottom: 20px;
}

.card:hover {
    transform: translateY(-4px);
    box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2) !important;
    border-color: #065f46 !important;
}

.card-content {
    position: relative;
    z-index: 2;
}

.card-label {
    color: #10b981;
    padding: 8px 16px;
    border-radius: 12px;
    font-size: 16px;
    font-weight: 600;
    letter-spacing: 0.5px;
    background: #ecfdf5;
    display: inline-block;
    margin-bottom: 10px;
    border: 1px solid #a7f3d0;
}

.card-title {
    color: #065f46;
    font-size: 24px;
    font-weight: 700;
    margin: 0 0 16px 0;
    line-height: 1.3;
    text-align: center;
}

.card-container {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 40px;
    margin-top: 10px;
    flex-wrap: wrap;
}

.card-data {
    background: white;
    border: 2px solid #10b981 !important;
    border-radius: 15px !important;
    padding: 24px;
    width: 100%;
    max-width: 320px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
    text-align: center;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.card-data:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
    border-color: #065f46 !important;
}

.card-data-content {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.card-data-title {
    color: #10b981;
    font-size: 16px;
    font-weight: 600;
    margin: 0;
}

.card-data-p {
    color: #065f46;
    font-size: 15px;
    line-height: 1.4;
    margin: 0;
    font-weight: 400;
}

/* ========================================
   TABLE STYLES
   ======================================== */

table {
    width: 100%;
    background: white;
    border: 2px solid #10b981;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
    border-collapse: collapse;
}

th {
    background: #10b981;
    color: white;
    padding: 16px;
    text-align: left;
    font-weight: 600;
    font-size: 15px;
    letter-spacing: 0.3px;
}

td {
    padding: 16px;
    border-bottom: 1px solid #f3f4f6;
    color: #374151;
    font-size: 14px;
}

tr:hover {
    background: #f9fafb;
}

/* ========================================
   DASHBOARD HEADER
   ======================================== */

.dashboard-header {
    border: 3px solid #10b981;
    border-radius: 20px;
    background-color: #f0fdf4;
    padding: 30px;
    text-align: center;
    margin: 20px;
}

.dashboard-header h1 {
    color: #10b981;
    font-size: 42px;
    font-weight: 700;
    margin: 0;
    letter-spacing: 2px;
}

.container:hover {
    border-color: #065f46 !important;
    box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2) !important;
    transition: all 0.3s ease;
}

/* ========================================
   RESPONSIVE DESIGN - TABLETS & MOBILE
   ======================================== */

/* Large Tablets - 992px and below */
@media screen and (max-width: 992px) {
    .container {
        padding: 20px;
        margin: 20px auto;
    }

    .main-content {
        margin: 10px;
        padding: 15px;
    }

    .card {
        padding: 24px;
        width: 100%;
    }

    .card-container {
        flex-direction: column;
        align-items: center;
        gap: 20px;
    }

    .card-data {
        max-width: 100%;
    }

    .card-title {
        font-size: 22px;
    }

    .dashboard-header {
        padding: 20px;
        margin: 15px;
    }

    .dashboard-header h1 {
        font-size: 32px;
    }

    th, td {
        font-size: 14px;
        padding: 12px;
    }

    .modal-content {
        width: 95%;
    }

    .modal-header h2 {
        font-size: 20px;
    }

    .login-logs-table thead th,
    .login-logs-table tbody td {
        padding: 12px 10px;
        font-size: 13px;
    }
}

/* Tablets (Portrait) - 768px and below */
@media screen and (max-width: 768px) {
    .container {
        padding: 15px;
        margin: 15px auto;
        gap: 20px;
    }

    .main-content {
        border-width: 2px;
        padding: 12px;
        margin: 8px;
    }

    .card {
        padding: 20px;
        border-width: 2px !important;
    }

    .card-title {
        font-size: 20px;
    }

    .card-label {
        font-size: 14px;
        padding: 6px 12px;
    }

    .card-data {
        padding: 20px;
        border-width: 2px !important;
    }

    .card-data-title {
        font-size: 15px;
    }

    .card-data-p {
        font-size: 14px;
    }

    .dashboard-header {
        padding: 20px 15px;
        margin: 10px;
        border-width: 2px;
    }

    .dashboard-header h1 {
        font-size: 28px;
        letter-spacing: 1px;
    }

    table {
        border-width: 2px;
    }

    th, td {
        font-size: 13px;
        padding: 10px 8px;
    }

    .modal-body {
        padding: 15px 20px;
    }

    .modal-header {
        padding: 15px 20px;
    }

    .modal-close-btn {
        font-size: 28px;
        right: 20px;
        top: 15px;
    }

    .login-logs-table {
        font-size: 12px;
    }

    .user-agent {
        max-width: 200px;
    }

    .btn-view-logs {
        padding: 10px 20px;
        font-size: 13px;
    }
}

/* Mobile - 600px and below */
@media screen and (max-width: 600px) {
    .container {
        padding: 12px;
        margin: 10px auto;
        gap: 15px;
        border-width: 2px;
    }

    .main-content {
        padding: 10px;
        margin: 5px;
        border-width: 2px;
        border-radius: 15px;
    }

    .card {
        padding: 15px;
        width: 100%;
        border-radius: 15px !important;
    }

    .card-title {
        font-size: 18px;
    }

    .card-label {
        font-size: 13px;
        padding: 5px 10px;
    }

    .card-container {
        gap: 15px;
    }

    .card-data {
        padding: 16px;
        max-width: 100%;
        border-radius: 12px !important;
    }

    .card-data-title {
        font-size: 14px;
    }

    .card-data-p {
        font-size: 13px;
    }

    .dashboard-header {
        padding: 15px 10px;
        margin: 8px;
        border-radius: 15px;
    }

    .dashboard-header h1 {
        font-size: 24px;
        letter-spacing: 0.5px;
    }

    /* Table Responsive - Horizontal Scroll */
    .modal-body {
        padding: 10px 15px;
        overflow-x: auto;
    }

    table {
        min-width: 600px;
        border-radius: 12px;
    }

    th, td {
        font-size: 12px;
        padding: 8px 6px;
        white-space: nowrap;
    }

    .login-logs-table thead th {
        font-size: 11px;
        padding: 10px 8px;
    }

    .login-logs-table tbody td {
        font-size: 11px;
        padding: 10px 8px;
    }

    .status-badge {
        font-size: 11px;
        padding: 3px 8px;
    }

    .user-agent {
        max-width: 150px;
        font-size: 10px;
    }

    .modal-content {
        width: 98%;
        border-radius: 12px;
    }

    .modal-header {
        padding: 12px 15px;
    }

    .modal-header h2 {
        font-size: 18px;
    }

    .modal-close-btn {
        font-size: 24px;
        right: 15px;
        top: 12px;
    }

    .btn-view-logs,
    .close-btn {
        padding: 8px 16px;
        font-size: 12px;
    }

    .no-data {
        font-size: 14px;
        padding: 30px 15px;
    }
}

/* Extra Small Mobile - 400px and below */
@media screen and (max-width: 400px) {
    .container {
        padding: 10px;
        margin: 8px auto;
        border-width: 2px;
        border-radius: 15px;
    }

    .main-content {
        padding: 8px;
        margin: 5px;
        border-radius: 12px;
    }

    .card {
        padding: 12px;
        border-radius: 12px !important;
    }

    .card-title {
        font-size: 16px;
    }

    .card-label {
        font-size: 12px;
        padding: 4px 8px;
    }

    .card-data {
        padding: 12px;
        border-radius: 10px !important;
    }

    .card-data-title {
        font-size: 13px;
    }

    .card-data-p {
        font-size: 12px;
    }

    .dashboard-header {
        padding: 12px 8px;
        border-radius: 12px;
    }

    .dashboard-header h1 {
        font-size: 20px;
    }

    .modal-content {
        width: 100%;
        max-height: 95vh;
        border-radius: 10px;
    }

    .modal-header {
        padding: 10px 12px;
    }

    .modal-header h2 {
        font-size: 16px;
    }

    .modal-close-btn {
        font-size: 22px;
        right: 12px;
        top: 10px;
    }

    .login-logs-table thead th,
    .login-logs-table tbody td {
        font-size: 10px;
        padding: 8px 5px;
    }

    .btn-view-logs,
    .close-btn {
        padding: 6px 12px;
        font-size: 11px;
    }
}

/* Landscape orientation fixes */
@media screen and (max-height: 500px) and (orientation: landscape) {
    .modal-content {
        max-height: 95vh;
    }

    .modal-body {
        max-height: calc(95vh - 100px);
    }

    .dashboard-header h1 {
        font-size: 24px;
    }

    .card {
        padding: 15px;
    }
}
    </style>
</head>
<body>
    <?php include('../../assets/components/navbar.php'); ?>

    <div class="main-content">
       
       
                <div class="card-content">
                    <h2 class="card-title">Drivers Overview</h2>
                    <div class="card-container">
                        <div class="card-data"> 
                            <div class="card-data-content">
                                <div class="card-data-title">Registered Drivers :</div>
                                <div class="card-data-p"><?= $totalDrivers ?></div>
                            </div>
                        </div>
                        <div class="card-data"> 
                            <div class="card-data-content">
                                <div class="card-data-title">Active Today :</div>
                                <div class="card-data-p"><?= $activeDrivers ?></div>
                            </div>
                        </div>
                    </div>
                   
              
           
        </div>

        <!-- Activity Logs -->
        <div class="container">
            <h2>Recent Driver Activity</h2>
            <table>
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>Driver</th>
                        <th>Activity</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($logsQuery->num_rows > 0): ?>
                        <?php while($row = $logsQuery->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars(date("Y-m-d H:i", strtotime($row['timestamp']))) ?></td>
                                <td><?= htmlspecialchars($row['firstname'].' '.$row['lastname']) ?></td>
                                <td><?= htmlspecialchars($row['activity']) ?></td>
                                <td><?= htmlspecialchars($row['status']) ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align:center;">No activity found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Login Logs Modal -->
  <div id="loginLogsModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Login Logs</h2>
            <button class="modal-close-btn" onclick="closeModal()">&times;</button>
        </div>
        <div class="modal-body">
            <table class="login-logs-table">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Status</th>
                        <th>IP Address</th>
                        <th>Date & Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($loginLogsQuery && $loginLogsQuery->num_rows > 0): ?>
                        <?php while($log = $loginLogsQuery->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <?php if ($log['full_name']): ?>
                                        <div class="full-name"><?= htmlspecialchars($log['full_name']) ?></div>
                                    <?php endif; ?>
                                    <div style="color: #666; font-size: 13px;">@<?= htmlspecialchars($log['username']) ?></div>
                                </td>
                                <td>
                                    <span class="status-badge <?= strtolower($log['status']) == 'success' ? 'status-success' : 'status-failed' ?>">
                                        <?= htmlspecialchars($log['status']) ?>
                                    </span>
                                    <?php if ($log['failure_reason']): ?>
                                        <div class="failure-reason"><?= htmlspecialchars($log['failure_reason']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($log['ip_address'] ?? 'N/A') ?>
                                    <?php if ($log['user_agent']): ?>
                                        <div class="user-agent" title="<?= htmlspecialchars($log['user_agent']) ?>">
                                            <?= htmlspecialchars($log['user_agent']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars(date("M d, Y h:i A", strtotime($log['login_time']))) ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="no-data">No login logs found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
          
        </div>
    </div>
</div>

<script src="../../assets/js/dashboard/dashboard.js"></script>
 <script>
// Auto-open login logs modal if URL parameter is present
document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('openLogs') === 'true') {
        // Wait a bit for the page to fully load
        setTimeout(() => {
            if (typeof openModal === 'function') {
                openModal();
            }
        }, 300);
        // Clean up URL
        window.history.replaceState({}, document.title, window.location.pathname);
    }
});
</script>
</html>