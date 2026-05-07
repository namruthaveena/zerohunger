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
                    <a href="request_food