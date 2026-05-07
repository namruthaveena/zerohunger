<?php
require_once '../../config/db.php';
require_once '../../config/constants.php';
require_once '../../includes/auth.php';
requireRole('receiver');

$page_title = 'Received History';
include '../../includes/header.php';
include '../../includes/navbar.php';

// Get all requests history
$stmt = $pdo->prepare("
    SELECT fr.*, fd.food_name, fd.quantity, fd.image_path, 
           u.full_name as donor_name, u.phone as donor_phone,
           d.pickup_time, d.delivery_time, d.status as delivery_status
    FROM food_requests fr
    JOIN food_donations fd ON fr.donation_id = fd.id
    JOIN users u ON fd.donor_id = u.id
    LEFT JOIN deliveries d ON fr.id = d.request_id
    WHERE fr.receiver_id = ?
    ORDER BY fr.request_date DESC
");
$stmt->execute([$_SESSION['user_id']]);
$requests = $stmt->fetchAll();

// Calculate statistics
$total_requests = count($requests);
$delivered = count(array_filter($requests, function($r) { return $r['status'] == 'delivered'; }));
$pending = count(array_filter($requests, function($r) { return $r['status'] == 'pending'; }));
$cancelled = count(array_filter($requests, function($r) { return $r['status'] == 'cancelled'; }));
?>

<div class="container mt-4">
    <h2>My Request History</h2>
    
    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <h6>Total Requests</h6>
                    <h3><?php echo $total_requests; ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <h6>Delivered</h6>
                    <h3><?php echo $delivered; ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <h6>Pending</h6>
                    <h3><?php echo $pending; ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-danger text-white">
                <div class="card-body">
                    <h6>Cancelled</h6>
                    <h3><?php echo $cancelled; ?></h3>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Requests Table -->
    <div class="card">
        <div class="card-header bg-success text-white">
            <h5>All Requests</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" id="historyTable">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Food Item</th>
                            <th>Donor</th>
                            <th>Quantity</th>
                            <th>Request Date</th>
                            <th>Pickup Date</th>
                            <th>Delivery Date</th>
                            <th>Status</th>
                            <th>Rating</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($requests as $request): ?>
                        <tr>
                            <td>#<?php echo $request['id']; ?></td>
                            <td>
                                <?php if($request['image_path']): ?>
                                <img src="<?php echo '../../uploads/' . $request['image_path']; ?>" width="50" height="50" style="object-fit: cover;" class="rounded">
                                <?php endif; ?>
                                <?php echo htmlspecialchars($request['food_name']); ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($request['donor_name']); ?><br>
                                <small><?php echo $request['donor_phone']; ?></small>
                            </td>
                            <td><?php echo htmlspecialchars($request['quantity']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($request['request_date'])); ?></td>
                            <td><?php echo $request['pickup_time'] ? date('M d, Y H:i', strtotime($request['pickup_time'])) : '-'; ?></td>
                            <td><?php echo $request['delivery_time'] ? date('M d, Y H:i', strtotime($request['delivery_time'])) : '-'; ?></td>
                            <td>
                                <span class="badge bg-<?php 
                                    echo $request['status'] == 'delivered' ? 'success' : 
                                        ($request['status'] == 'pending' ? 'warning' : 'danger'); 
                                ?>">
                                    <?php echo ucfirst($request['status']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if($request['status'] == 'delivered'): ?>
                                <div class="rating">
                                    <i class="far fa-star" onclick="rateFood(<?php echo $request['id']; ?>, 1)"></i>
                                    <i class="far fa-star" onclick="rateFood(<?php echo $request['id']; ?>, 2)"></i>
                                    <i class="far fa-star" onclick="rateFood(<?php echo $request['id']; ?>, 3)"></i>
                                    <i class="far fa-star" onclick="rateFood(<?php echo $request['id']; ?>, 4)"></i>
                                    <i class="far fa-star" onclick="rateFood(<?php echo $request['id']; ?>, 5)"></i>
                                </div>
                                <?php else: ?>
                                -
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

<style>
.rating i {
    color: #ffc107;
    cursor: pointer;
    font-size: 18px;
    margin: 0 2px;
}
.rating i:hover {
    transform: scale(1.1);
}
</style>

<script>
function rateFood(requestId, rating) {
    $.ajax({
        url: '../../api/requests.php',
        type: 'POST',
        data: {
            action: 'rate_food',
            request_id: requestId,
            rating: rating
        },
        dataType: 'json',
        success: function(response) {
            if(response.success) {
                alert('Thank you for your rating!');
                location.reload();
            }
        }
    });
}
</script>

<?php include '../../includes/footer.php'; ?>