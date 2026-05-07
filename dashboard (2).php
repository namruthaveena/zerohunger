<?php
require_once '../../config/db.php';
require_once '../../config/constants.php';
require_once '../../includes/auth.php';
requireRole('admin');

$page_title = 'Admin Dashboard';
include '../../includes/header.php';
include '../../includes/navbar.php';

// Get statistics
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
$total_users = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM food_donations");
$total_donations = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM food_requests WHERE status = 'pending'");
$pending_requests = $stmt->fetch()['total'];
?>

<div class="container mt-4">
    <h2>Admin Dashboard</h2>
    
    <div class="row mt-4">
        <div class="col-md-4">
            <div class="card text-white bg-primary">
                <div class="card-body">
                    <h5>Total Users</h5>
                    <h2><?php echo $total_users; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-white bg-success">
                <div class="card-body">
                    <h5>Total Donations</h5>
                    <h2><?php echo $total_donations; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-white bg-warning">
                <div class="card-body">
                    <h5>Pending Requests</h5>
                    <h2><?php echo $pending_requests; ?></h2>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row mt-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5>Quick Actions</h5>
                </div>
                <div class="card-body">
                    <a href="manage_users.php" class="btn btn-primary mb-2 w-100">Manage Users</a>
                    <a href="reports.php" class="btn btn-info w-100">View Reports</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>