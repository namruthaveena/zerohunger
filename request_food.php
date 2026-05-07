<?php
require_once '../../config/db.php';
require_once '../../config/constants.php';
require_once '../../includes/auth.php';
requireRole('admin');

$page_title = 'Reports & Analytics';
include '../../includes/header.php';
include '../../includes/navbar.php';

// Get date filters
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Get statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT d.id) as total_donations,
        SUM(CASE WHEN d.status = 'available' THEN 1 ELSE 0 END) as available_food,
        SUM(CASE WHEN d.status = 'delivered' THEN 1 ELSE 0 END) as delivered_food,
        SUM(CASE WHEN DATE(d.created_at) BETWEEN ? AND ? THEN 1 ELSE 0 END) as donations_this_month
    FROM food_donations d
");
$stmt->execute([$start_date, $end_date]);
$donation_stats = $stmt->fetch();

// Get user statistics
$stmt = $pdo->prepare("
    SELECT 
        user_type,
        COUNT(*) as count,
        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active
    FROM users 
    WHERE user_type != 'admin'
    GROUP BY user_type
");
$user_stats = $stmt->fetchAll();

// Get top donors
$stmt = $pdo->prepare("
    SELECT u.full_name, u.email, COUNT(d.id) as donation_count, SUM(CASE WHEN d.status = 'delivered' THEN 1 ELSE 0 END) as completed
    FROM users u
    JOIN food_donations d ON u.id = d.donor_id
    GROUP BY u.id
    ORDER BY donation_count DESC
    LIMIT 10
");
$top_donors = $stmt->fetchAll();

// Get monthly trends
$stmt = $pdo->prepare("
    SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        COUNT(*) as total,
        SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as completed
    FROM food_donations
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month DESC
");
$monthly_trends = $stmt->fetchAll();

// Get request statistics
$stmt = $pdo->prepare("
    SELECT 
        status,
        COUNT(*) as count
    FROM food_requests
    GROUP BY status
");
$request_stats = $stmt->fetchAll();

// Get city-wise distribution
$stmt = $pdo->prepare("
    SELECT city, COUNT(*) as donation_count
    FROM food_donations
    GROUP BY city
    ORDER BY donation_count DESC
    LIMIT 5
");
$city_stats = $stmt->fetchAll();
?>

<div class="container mt-4">
    <h2>Reports & Analytics</h2>
    
    <!-- Date Filter -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row">
                <div class="col-md-4">
                    <label>Start Date</label>
                    <input type="date" name="start_date" class="form-control" value="<?php echo $start_date; ?>">
                </div>
                <div class="col-md-4">
                    <label>End Date</label>
                    <input type="date" name="end_date" class="form-control" value="<?php echo $end_date; ?>">
                </div>
                <div class="col-md-4">
                    <label>&nbsp;</label>
                    <button type="submit" class="btn btn-primary form-control">Filter Reports</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-white bg-primary">
                <div class="card-body">
                    <h5>Total Donations</h5>
                    <h2><?php echo $donation_stats['total_donations']; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-success">
                <div class="card-body">
                    <h5>Available Food</h5>
                    <h2><?php echo $donation_stats['available_food']; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-info">
                <div class="card-body">
                    <h5>Delivered Food</h5>
                    <h2><?php echo $donation_stats['delivered_food']; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-warning">
                <div class="card-body">
                    <h5>This Month</h5>
                    <h2><?php echo $donation_stats['donations_this_month']; ?></h2>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <!-- User Statistics -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5>User Statistics</h5>
                </div>
                <div class="card-body">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>User Type</th>
                                <th>Total Users</th>
                                <th>Active Users</th>
                                <th>Inactive</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($user_stats as $stat): ?>
                            <tr>
                                <td><?php echo ucfirst($stat['user_type']); ?></td>
                                <td><?php echo $stat['count']; ?></td>
                                <td><?php echo $stat['active']; ?></td>
                                <td><?php echo $stat['count'] - $stat['active']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Request Statistics -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header bg-info text-white">
                    <h5>Request Status</h5>
                </div>
                <div class="card-body">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Status</th>
                                <th>Count</th>
                                <th>Percentage</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $total_requests = array_sum(array_column($request_stats, 'count'));
                            foreach($request_stats as $stat): 
                            $percentage = $total_requests > 0 ? round(($stat['count'] / $total_requests) * 100, 2) : 0;
                            ?>
                            <tr>
                                <td><?php echo ucfirst($stat['status']); ?></td>
                                <td><?php echo $stat['count']; ?></td>
                                <td>
                                    <div class="progress">
                                        <div class="progress-bar" style="width: <?php echo $percentage; ?>%">
                                            <?php echo $percentage; ?>%
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Top Donors -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header bg-warning">
                    <h5>Top Donors</h5>
                </div>
                <div class="card-body">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Donor Name</th>
                                <th>Total Donations</th>
                                <th>Completed</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($top_donors as $donor): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($donor['full_name']); ?></td>
                                <td><?php echo $donor['donation_count']; ?></td>
                                <td><?php echo $donor['completed']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- City Distribution -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header bg-danger text-white">
                    <h5>City-wise Distribution</h5>
                </div>
                <div class="card-body">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>City</th>
                                <th>Donations</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($city_stats as $city): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($city['city']); ?></td>
                                <td><?php echo $city['donation_count']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Monthly Trends -->
        <div class="col-md-12 mb-4">
            <div class="card">
                <div class="card-header bg-secondary text-white">
                    <h5>Monthly Trends (Last 6 Months)</h5>
                </div>
                <div class="card-body">
                    <canvas id="trendsChart" height="100"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Export Buttons -->
        <div class="col-md-12">
            <div class="card">
                <div class="card-body">
                    <h5>Export Reports</h5>
                    <button onclick="exportToCSV()" class="btn btn-success">Export to CSV</button>
                    <button onclick="window.print()" class="btn btn-primary">Print Report</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Monthly trends chart
const ctx = document.getElementById('trendsChart').getContext('2d');
const trendsChart = new Chart(ctx, {
    type: 'line',
    data: {
        labels: [<?php 
            $months = array_reverse($monthly_trends);
            foreach($months as $trend) {
                echo "'" . date('M Y', strtotime($trend['month'] . '-01')) . "',";
            }
        ?>],
        datasets: [{
            label: 'Total Donations',
            data: [<?php 
                foreach($months as $trend) {
                    echo $trend['total'] . ",";
                }
            ?>],
            borderColor: 'rgb(75, 192, 192)',
            tension: 0.1
        }, {
            label: 'Completed Deliveries',
            data: [<?php 
                foreach($months as $trend) {
                    echo $trend['completed'] . ",";
                }
            ?>],
            borderColor: 'rgb(255, 99, 132)',
            tension: 0.1
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'top',
            },
            title: {
                display: true,
                text: 'Monthly Donation Trends'
            }
        }
    }
});

function exportToCSV() {
    let csv = [];
    const rows = document.querySelectorAll('table tr');
    
    for (let row of rows) {
        const rowData = [];
        const cols = row.querySelectorAll('td, th');
        for (let col of cols) {
            rowData.push('"' + col.innerText + '"');
        }
        csv.push(rowData.join(','));
    }
    
    const blob = new Blob([csv.join('\n')], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'zero_hunger_report.csv';
    a.click();
}
</script>

<?php include '../../includes/footer.php'; ?>