<?php
require_once '../../config/db.php';
require_once '../../config/constants.php';
require_once '../../includes/auth.php';
requireRole('donor');

$page_title = 'My Donations';
include '../../includes/header.php';
include '../../includes/navbar.php';

$stmt = $pdo->prepare("SELECT * FROM food_donations WHERE donor_id = ? ORDER BY created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$donations = $stmt->fetchAll();
?>

<div class="container mt-4">
    <h2>My Donations</h2>
    
    <div class="table-responsive mt-3">
        <table class="table table-bordered">
            <thead class="table-success">
                <tr>
                    <th>Food Name</th>
                    <th>Quantity</th>
                    <th>Expiry Date</th>
                    <th>Status</th>
                    <th>Created At</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($donations as $donation): ?>
                <tr>
                    <td><?php echo htmlspecialchars($donation['food_name']); ?></td>
                    <td><?php echo htmlspecialchars($donation['quantity']); ?></td>
                    <td><?php echo $donation['expiry_date']; ?></td>
                    <td>
                        <span class="badge bg-<?php 
                            echo $donation['status'] == 'available' ? 'success' : 
                                ($donation['status'] == 'assigned' ? 'warning' : 'secondary'); 
                        ?>">
                            <?php echo ucfirst($donation['status']); ?>
                        </span>
                    </td>
                    <td><?php echo $donation['created_at']; ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>