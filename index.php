<?php
require_once '../../config/db.php';
require_once '../../config/constants.php';
require_once '../../includes/auth.php';
requireRole('receiver');

$page_title = 'Receiver Dashboard';
include '../../includes/header.php';
include '../../includes/navbar.php';

// Get statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_requests,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as received
    FROM food_requests 
    WHERE receiver_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$stats = $stmt->fetch();

// Get available food donations
$stmt = $pdo->prepare("
    SELECT fd.*, u.full_name as donor_name, u.phone as donor_phone
    FROM food_donations fd
    JOIN users u ON fd.donor_id = u.id
    WHERE fd.status = 'available' AND fd.expiry_date >= CURDATE()
    ORDER BY fd.created_at DESC
    LIMIT 10
");
$stmt->execute();
$available_food = $stmt->fetchAll();

// Get recent requests
$stmt = $pdo->prepare("
    SELECT fr.*, fd.food_name, fd.quantity, u.full_name as donor_name
    FROM food_requests fr
    JOIN food_donations fd ON fr.donation_id = fd.id
    JOIN users u ON fd.donor_id = u.id
    WHERE fr.receiver_id = ?
    ORDER BY fr.request_date DESC
    LIMIT 5
");
$stmt->execute([$_SESSION['user_id']]);
$recent_requests = $stmt->fetchAll();
?>

<div class="container mt-4">
    <h2>Welcome, <?php echo $_SESSION['full_name']; ?>!</h2>
    
    <div class="row mt-4">
        <div class="col-md-4">
            <div class="card text-white bg-primary mb-3">
                <div class="card-body">
                    <h5 class="card-title">Total Requests</h5>
                    <h2><?php echo $stats['total_requests']; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-white bg-warning mb-3">
                <div class="card-body">
                    <h5 class="card-title">Pending Requests</h5>
                    <h2><?php echo $stats['pending']; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-white bg-success mb-3">
                <div class="card-body">
                    <h5 class="card-title">Food Received</h5>
                    <h2><?php echo $stats['received']; ?></h2>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row mt-4">
        <div class="col-md-6 mb-3">
            <div class="card">
                <div class="card-body text-center">
                    <i class="fas fa-search fa-3x text-primary"></i>
                    <h5 class="mt-2">Find Food</h5>
                    <a href="request_food.php" class="btn btn-primary mt-2">Browse Available Food</a>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="card">
                <div class="card-body text-center">
                    <i class="fas fa-history fa-3x text-success"></i>
                    <h5 class="mt-2">Request History</h5>
                    <a href="received_history.php" class="btn btn-success mt-2">View History</a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Available Food Section -->
    <div class="card mt-4">
        <div class="card-header bg-success text-white">
            <h5>Recently Available Food</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <?php foreach($available_food as $food): ?>
                <div class="col-md-6 mb-3">
                    <div class="card h-100">
                        <?php if($food['image_path']): ?>
                        <img src="<?php echo '../../uploads/' . $food['image_path']; ?>" class="card-img-top" alt="Food" style="height: 200px; object-fit: cover;">
                        <?php endif; ?>
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($food['food_name']); ?></h5>
                            <p class="card-text">
                                <strong>Quantity:</strong> <?php echo htmlspecialchars($food['quantity']); ?><br>
                                <strong>Donor:</strong> <?php echo htmlspecialchars($food['donor_name']); ?><br>
                                <strong>Expires:</strong> <?php echo date('M d, Y', strtotime($food['expiry_date'])); ?><br>
                                <strong>Location:</strong> <?php echo htmlspecialchars($food['city']); ?>
                            </p>
                            <button onclick="requestFood(<?php echo $food['id']; ?>)" class="btn btn-primary">
                                Request This Food
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <!-- Recent Requests -->
    <div class="card mt-4">
        <div class="card-header bg-info text-white">
            <h5>Recent Requests</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Food Item</th>
                            <th>Donor</th>
                            <th>Quantity</th>
                            <th>Request Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($recent_requests as $request): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($request['food_name']); ?></td>
                            <td><?php echo htmlspecialchars($request['donor_name']); ?></td>
                            <td><?php echo htmlspecialchars($request['quantity']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($request['request_date'])); ?></td>
                            <td>
                                <span class="badge bg-<?php 
                                    echo $request['status'] == 'delivered' ? 'success' : 
                                        ($request['status'] == 'pending' ? 'warning' : 'info'); 
                                ?>">
                                    <?php echo ucfirst($request['status']); ?>
                                </span>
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
function requestFood(donationId) {
    if(confirm('Request this food donation?')) {
        $.ajax({
            url: '../../api/requests.php',
            type: 'POST',
            data: {
                action: 'request_food',
                donation_id: donationId,
                receiver_id: <?php echo $_SESSION['user_id']; ?>
            },
            dataType: 'json',
            success: function(response) {
                if(response.success) {
                    alert('Request submitted successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + (response.message || 'Could not submit request'));
                }
            },
            error: function() {
                alert('Error processing request');
            }
        });
    }
}
</script>

<?php include '../../includes/footer.php'; ?>