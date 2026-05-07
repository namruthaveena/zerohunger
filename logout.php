<?php
require_once '../../config/db.php';
require_once '../../config/constants.php';
require_once '../../includes/auth.php';
requireRole('receiver');

$page_title = 'Request Food';
include '../../includes/header.php';
include '../../includes/navbar.php';

// Get search parameters
$search = $_GET['search'] ?? '';
$city = $_GET['city'] ?? '';

// Build query
$query = "
    SELECT fd.*, u.full_name as donor_name, u.phone as donor_phone, u.address as donor_address
    FROM food_donations fd
    JOIN users u ON fd.donor_id = u.id
    WHERE fd.status = 'available' AND fd.expiry_date >= CURDATE()
";

$params = [];
if($search) {
    $query .= " AND (fd.food_name LIKE ? OR fd.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if($city) {
    $query .= " AND fd.city LIKE ?";
    $params[] = "%$city%";
}

$query .= " ORDER BY fd.created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$available_food = $stmt->fetchAll();

// Get unique cities for filter
$cities = $pdo->query("SELECT DISTINCT city FROM food_donations WHERE status = 'available'")->fetchAll();
?>

<div class="container mt-4">
    <h2>Browse Available Food</h2>
    
    <!-- Search Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row">
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control" placeholder="Search by food name..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-3">
                    <select name="city" class="form-control">
                        <option value="">All Cities</option>
                        <?php foreach($cities as $c): ?>
                        <option value="<?php echo $c['city']; ?>" <?php echo $city == $c['city'] ? 'selected' : ''; ?>>
                            <?php echo $c['city']; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Search</button>
                </div>
                <div class="col-md-2">
                    <a href="request_food.php" class="btn btn-secondary w-100">Reset</a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Available Food List -->
    <div class="row">
        <?php if(count($available_food) > 0): ?>
            <?php foreach($available_food as $food): ?>
            <div class="col-md-6 mb-4">
                <div class="card h-100 shadow-sm">
                    <?php if($food['image_path']): ?>
                    <img src="<?php echo '../../uploads/' . $food['image_path']; ?>" class="card-img-top" alt="Food" style="height: 250px; object-fit: cover;">
                    <?php else: ?>
                    <div class="bg-light text-center py-5">
                        <i class="fas fa-utensils fa-4x text-muted"></i>
                    </div>
                    <?php endif; ?>
                    <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($food['food_name']); ?></h5>
                        <p class="card-text">
                            <strong>Quantity:</strong> <?php echo htmlspecialchars($food['quantity']); ?><br>
                            <strong>Donor:</strong> <?php echo htmlspecialchars($food['donor_name']); ?><br>
                            <strong>Contact:</strong> <?php echo $food['donor_phone']; ?><br>
                            <strong>Location:</strong> <?php echo htmlspecialchars($food['city']); ?><br>
                            <strong>Expiry Date:</strong> <span class="text-<?php echo strtotime($food['expiry_date']) < strtotime('+3 days') ? 'danger' : 'success'; ?>">
                                <?php echo date('M d, Y', strtotime($food['expiry_date'])); ?>
                            </span><br>
                            <?php if($food['description']): ?>
                            <strong>Description:</strong> <?php echo htmlspecialchars($food['description']); ?>
                            <?php endif; ?>
                        </p>
                        <button onclick="requestFood(<?php echo $food['id']; ?>)" class="btn btn-success w-100">
                            <i class="fas fa-hand-holding-heart"></i> Request This Food
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="alert alert-info text-center">
                    <i class="fas fa-info-circle"></i> No food available at the moment. Please check back later.
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function requestFood(donationId) {
    if(confirm('Are you sure you want to request this food?')) {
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
                    alert('✓ Request submitted successfully! A volunteer will contact you soon.');
                    location.reload();
                } else {
                    alert('Error: ' + (response.message || 'Could not submit request'));
                }
            },
            error: function() {
                alert('Error processing request. Please try again.');
            }
        });
    }
}
</script>

<?php include '../../includes/footer.php'; ?>