<?php
require_once '../../config/db.php';
require_once '../../config/constants.php';
require_once '../../includes/auth.php';
requireRole('volunteer');

$page_title = 'Volunteer Dashboard';
include '../../includes/header.php';
include '../../includes/navbar.php';

// Get statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_assigned,
        SUM(CASE WHEN status = 'assigned' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as completed
    FROM deliveries 
    WHERE volunteer_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$stats = $stmt->fetch();

// Get recent assignments
$stmt = $pdo->prepare("
    SELECT d.*, fd.food_name, fd.quantity, fd.pickup_address, fd.city, u.full_name as receiver_name
    FROM deliveries d
    JOIN food_requests fr ON d.request_id = fr.id
    JOIN food_donations fd ON fr.donation_id = fd.id
    JOIN users u ON fr.receiver_id = u.id
    WHERE d.volunteer_id = ?
    ORDER BY d.created_at DESC
    LIMIT 5
");
$stmt->execute([$_SESSION['user_id']]);
$recent_tasks = $stmt->fetchAll();
?>

<div class="container mt-4">
    <h2>Welcome, <?php echo $_SESSION['full_name']; ?>!</h2>
    <p class="text-muted">Thank you for helping us fight hunger!</p>
    
    <div class="row mt-4">
        <div class="col-md-4">
            <div class="card text-white bg-primary mb-3">
                <div class="card-body">
                    <h5 class="card-title">Total Assigned</h5>
                    <h2><?php echo $stats['total_assigned']; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-white bg-warning mb-3">
                <div class="card-body">
                    <h5 class="card-title">Pending Pickups</h5>
                    <h2><?php echo $stats['pending']; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-white bg-success mb-3">
                <div class="card-body">
                    <h5 class="card-title">Completed Deliveries</h5>
                    <h2><?php echo $stats['completed']; ?></h2>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row mt-4">
        <div class="col-md-4 mb-3">
            <div class="card">
                <div class="card-body text-center">
                    <i class="fas fa-tasks fa-3x text-primary"></i>
                    <h5 class="mt-2">Pickup Requests</h5>
                    <a href="pickup_requests.php" class="btn btn-primary mt-2">View Requests</a>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card">
                <div class="card-body text-center">
                    <i class="fas fa-truck fa-3x text-success"></i>
                    <h5 class="mt-2">My Deliveries</h5>
                    <a href="deliveries.php" class="btn btn-success mt-2">Track Deliveries</a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Tasks -->
    <div class="card mt-4">
        <div class="card-header bg-success text-white">
            <h5>Recent Tasks</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Food Item</th>
                            <th>Quantity</th>
                            <th>Pickup Location</th>
                            <th>Receiver</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($recent_tasks as $task): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($task['food_name']); ?></td>
                            <td><?php echo htmlspecialchars($task['quantity']); ?></td>
                            <td><?php echo htmlspecialchars($task['pickup_address']); ?></td>
                            <td><?php echo htmlspecialchars($task['receiver_name']); ?></td>
                            <td>
                                <span class="badge bg-<?php 
                                    echo $task['status'] == 'delivered' ? 'success' : 
                                        ($task['status'] == 'assigned' ? 'warning' : 'info'); 
                                ?>">
                                    <?php echo ucfirst($task['status']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if($task['status'] == 'assigned'): ?>
                                <button class="btn btn-sm btn-info" onclick="updateStatus(<?php echo $task['id']; ?>, 'picked_up')">
                                    Mark Picked Up
                                </button>
                                <?php elseif($task['status'] == 'picked_up'): ?>
                                <button class="btn btn-sm btn-success" onclick="updateStatus(<?php echo $task['id']; ?>, 'delivered')">
                                    Mark Delivered
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function updateStatus(deliveryId, status) {
    if(confirm('Update delivery status to ' + status + '?')) {
        $.ajax({
            url: '../../api/requests.php',
            type: 'POST',
            data: {
                action: 'update_delivery_status',
                delivery_id: deliveryId,
                status: status
            },
            success: function(response) {
                if(response.success) {
                    location.reload();
                } else {
                    alert('Error updating status');
                }
            }
        });
    }
}
</script>

<?php include '../../includes/footer.php'; ?>