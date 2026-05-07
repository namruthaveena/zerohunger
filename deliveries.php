<?php
require_once '../../config/db.php';
require_once '../../config/constants.php';
require_once '../../includes/auth.php';
requireRole('donor');

$page_title = 'Donor Dashboard';
include '../../includes/header.php';
include '../../includes/navbar.php';

// Get statistics
$stmt = $pdo->prepare("SELECT COUNT(*) as total, SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) as available FROM food_donations WHERE donor_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$stats = $stmt->fetch();
?>

<div class="container mt-4">
    <h2>Welcome, <?php echo $_SESSION['full_name']; ?>!</h2>
    
    <div class="row mt-4">
        <div class="col-md-6">
            <div class="card text-white bg-primary mb-3">
                <div class="card-body">
                    <h5 class="card-title">Total Donations</h5>
                    <h2><?php echo $stats['total']; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card text-white bg-success mb-3">
                <div class="card-body">
                    <h5 class="card-title">Active Donations</h5>
                    <h2><?php echo $stats['available']; ?></h2>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-4 mb-3">
            <div class="card">
                <div class="card-body text-center">
                    <i class="fas fa-plus-circle fa-3x text-success"></i>
                    <h5 class="mt-2">Add New Food</h5>
                    <a href="add_food.php" class="btn btn-success mt-2">Donate Food</a>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card">
                <div class="card-body text-center">
                    <i class="fas fa-list fa-3x text-primary"></i>
                    <h5 class="mt-2">My Donations</h5>
                    <a href="my_donations.php" class="btn btn-primary mt-2">View All</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>