<?php
require_once '../../config/db.php';
require_once '../../config/constants.php';
require_once '../../includes/auth.php';
requireRole('donor');

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $food_name = $_POST['food_name'];
    $quantity = $_POST['quantity'];
    $expiry_date = $_POST['expiry_date'];
    $pickup_address = $_POST['pickup_address'];
    $city = $_POST['city'];
    $description = $_POST['description'];
    
    // Handle image upload
    $image_path = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_filename = uniqid() . '.' . $ext;
            $upload_path = UPLOAD_PATH . $new_filename;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                $image_path = $new_filename;
            }
        }
    }
    
    $stmt = $pdo->prepare("INSERT INTO food_donations (donor_id, food_name, quantity, expiry_date, pickup_address, city, description, image_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    
    if ($stmt->execute([$_SESSION['user_id'], $food_name, $quantity, $expiry_date, $pickup_address, $city, $description, $image_path])) {
        $success = "Food donation added successfully!";
    } else {
        $error = "Failed to add donation. Please try again.";
    }
}

$page_title = 'Add Food Donation';
include '../../includes/header.php';
include '../../includes/navbar.php';
?>

<div class="container mt-4">
    <h2>Add New Food Donation</h2>
    
    <?php if($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    <?php if($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <form method="POST" enctype="multipart/form-data" class="mt-3">
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Food Name</label>
                <input type="text" class="form-control" name="food_name" required>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Quantity</label>
                <input type="text" class="form-control" name="quantity" placeholder="e.g., 10kg, 5 plates" required>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Expiry Date</label>
                <input type="date" class="form-control" name="expiry_date" required>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">City</label>
                <input type="text" class="form-control" name="city" required>
            </div>
            <div class="col-12 mb-3">
                <label class="form-label">Pickup Address</label>
                <textarea class="form-control" name="pickup_address" rows="2" required></textarea>
            </div>
            <div class="col-12 mb-3">
                <label class="form-label">Description</label>
                <textarea class="form-control" name="description" rows="3"></textarea>
            </div>
            <div class="col-12 mb-3">
                <label class="form-label">Food Image (Optional)</label>
                <input type="file" class="form-control" name="image" accept="image/*">
            </div>
        </div>
        <button type="submit" class="btn btn-success">Submit Donation</button>
        <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>

<?php include '../../includes/footer.php'; ?>