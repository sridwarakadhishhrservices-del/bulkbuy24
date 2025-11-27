<?php
// seller_reports.php
// Allows 'Active' sellers to view aggregated sales reports.
session_start();
require_once 'db_connect.php';

// --- Security Check & Redirection ---
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'Seller') {
    header("Location: seller_login.php");
    exit();
}

$seller_id = $_SESSION['user_id'];
$message = '';

// Check if the seller is 'Active'
try {
    $stmt = $pdo->prepare("SELECT status, company_name FROM users WHERE user_id = ? AND user_type = 'Seller'");
    $stmt->execute([$seller_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || $user['status'] !== 'Active') {
        session_destroy();
        $msg = "Access denied. Your account is not active.";
        header("Location: seller_login.php?message=" . urlencode($msg));
        exit();
    }
    $company_name = htmlspecialchars($user['company_name']);

} catch (PDOException $e) {
    error_log("Report management access error: " . $e->getMessage());
    $message = "Database error. Please try again.";
}

// --- Fetch Sales Aggregates ---

$reports = [
    'total_revenue' => 0.00,
    'total_orders' => 0,
    'total_units_sold' => 0,
    'top_products' => []
];

try {
    // 1. Calculate Total Revenue and Units Sold (considering only 'Delivered' items for actual sales)
    $stmt = $pdo->prepare("
        SELECT 
            SUM(oi.quantity * oi.unit_price) AS total_revenue,
            SUM(oi.quantity) AS total_units_sold
        FROM order_items oi
        JOIN products p ON oi.product_id = p.product_id
        WHERE p.seller_id = ? AND oi.status = 'Delivered'
    ");
    $stmt->execute([$seller_id]);
    $revenue_data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($revenue_data) {
        $reports['total_revenue'] = (float)$revenue_data['total_revenue'];
        $reports['total_units_sold'] = (int)$revenue_data['total_units_sold'];
    }

    // 2. Count Total Orders (Unique orders containing at least one of this seller's delivered items)
    // Using a DISTINCT count on order_id ensures we only count the order once, even if it has multiple items from this seller.
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(DISTINCT oi.order_id) AS total_orders
        FROM order_items oi
        JOIN products p ON oi.product_id = p.product_id
        WHERE p.seller_id = ? AND oi.status = 'Delivered'
    ");
    $stmt->execute([$seller_id]);
    $orders_data = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($orders_data) {
        $reports['total_orders'] = (int)$orders_data['total_orders'];
    }

    // 3. Fetch Top 5 Products by Revenue
    $stmt = $pdo->prepare("
        SELECT 
            p.product_id,
            p.name,
            SUM(oi.quantity) AS units_sold,
            SUM(oi.quantity * oi.unit_price) AS product_revenue
        FROM order_items oi
        JOIN products p ON oi.product_id = p.product_id
        WHERE p.seller_id = ? AND oi.status = 'Delivered'
        GROUP BY p.product_id, p.name
        ORDER BY product_revenue DESC
        LIMIT 5
    ");
    $stmt->execute([$seller_id]);
    $reports['top_products'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Reports fetch error: " . $e->getMessage());
    $message = "Database error. Could not load sales data.";
}

// Prepare data for D3.js chart
$chart_data_json = json_encode($reports['top_products']);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Reports - BulkBuy24</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Load D3.js for Charting -->
    <script src="https://d3js.org/d3.v7.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .sidebar { min-width: 280px; }
        .stat-card { transition: transform 0.3s ease; }
        .stat-card:hover { transform: translateY(-3px); box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05); }
        .chart-bar { transition: fill 0.3s ease; }
        .chart-bar:hover { fill: #4f46e5; } /* Tailwind indigo-600 */
        @media (max-width: 768px) {
            .sidebar { width: 100%; min-width: unset; }
            .flex-col-md { flex-direction: column; }
        }
    </style>
</head>
<body class="bg-gray-100 min-h-screen flex flex-col md:flex-row">

    <!-- Sidebar -->
    <aside class="sidebar bg-indigo-800 text-white flex flex-col p-6 shadow-xl w-full md:w-auto">
        <div class="text-3xl font-extrabold mb-10 text-center text-indigo-200 hidden md:block">
            BB24 Seller
        </div>
        <div class="text-2xl font-extrabold mb-4 text-center text-indigo-200 block md:hidden">
            Menu
        </div>

        <div class="space-y-4 flex-grow md:space-y-2">
            <!-- Navigation Links -->
            <a href="seller_dashboard.php" class="flex items-center p-3 rounded-lg hover:bg-indigo-700 transition duration-150">
                <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11v10a1 1 0 001 1h3m-6 4h-2m2 0h-2"></path></svg>
                Dashboard
            </a>
            <a href="seller_products.php" class="flex items-center p-3 rounded-lg hover:bg-indigo-700 transition duration-150">
                <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0h2m4 0h2m-6 0h6"></path></svg>
                Manage Products
            </a>
            <a href="seller_orders.php" class="flex items-center p-3 rounded-lg hover:bg-indigo-700 transition duration-150">
                <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                View Orders
            </a>
            <a href="seller_reports.php" class="flex items-center p-3 rounded-lg bg-indigo-700 font-semibold transition duration-150">
                <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 4h4c0 1.657-1.343 3-3 3s-3-1.343-3-3z"></path></svg>
                Sales Reports
            </a>
        </div>
        
        <!-- Logout -->
        <a href="logout.php" class="mt-8 flex items-center p-3 rounded-lg text-red-300 hover:bg-indigo-900 transition duration-150 border border-red-300">
            <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
            Logout
        </a>
    </aside>

    <!-- Main Content Area -->
    <main class="flex-1 p-4 md:p-8 overflow-y-auto">
        
        <!-- Header -->
        <header class="mb-6">
            <h1 class="text-3xl md:text-4xl font-extrabold text-gray-900">
                Sales Reports
            </h1>
            <p class="mt-1 text-lg text-indigo-600">
                Performance overview for **<?= $company_name ?>**.
            </p>
        </header>

        <?php if ($message): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mt-6 text-sm font-medium flex items-center shadow-md mb-6" role="alert">
                <p><?= htmlspecialchars($message) ?></p>
            </div>
        <?php endif; ?>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            
            <!-- Total Revenue Card -->
            <div class="stat-card bg-white p-6 rounded-xl shadow-lg border-l-4 border-indigo-500">
                <p class="text-sm font-medium text-gray-500">Total Revenue (Delivered)</p>
                <p class="text-3xl font-bold text-gray-900 mt-1">
                    ₹<?= number_format($reports['total_revenue'], 2) ?>
                </p>
                <span class="text-xs text-green-500 mt-2 block">Based on delivered items.</span>
            </div>

            <!-- Total Orders Card -->
            <div class="stat-card bg-white p-6 rounded-xl shadow-lg border-l-4 border-green-500">
                <p class="text-sm font-medium text-gray-500">Total Orders Processed</p>
                <p class="text-3xl font-bold text-gray-900 mt-1">
                    <?= number_format($reports['total_orders']) ?>
                </p>
                <span class="text-xs text-indigo-500 mt-2 block">Unique orders with delivered items.</span>
            </div>

            <!-- Units Sold Card -->
            <div class="stat-card bg-white p-6 rounded-xl shadow-lg border-l-4 border-yellow-500">
                <p class="text-sm font-medium text-gray-500">Total Units Sold</p>
                <p class="text-3xl font-bold text-gray-900 mt-1">
                    <?= number_format($reports['total_units_sold']) ?>
                </p>
                <span class="text-xs text-yellow-600 mt-2 block">Total item quantity delivered.</span>
            </div>
        </div>

        <!-- Top Products & Visualization -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

            <!-- Top Products Table -->
            <div class="bg-white p-6 rounded-xl shadow-lg border border-gray-200">
                <h2 class="text-xl font-semibold text-gray-800 mb-4 border-b pb-2">Top 5 Products by Revenue</h2>
                
                <?php if (empty($reports['top_products'])): ?>
                    <p class="text-center py-6 text-gray-500">No delivered sales data available yet.</p>
                <?php else: ?>
                    <div class="table-scroll">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Product</th>
                                    <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Units Sold</th>
                                    <th class="px-3 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Revenue (₹)</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($reports['top_products'] as $product): ?>
                                <tr>
                                    <td class="px-3 py-3 text-sm font-medium text-gray-900 truncate max-w-xs">
                                        <?= htmlspecialchars($product['name']) ?>
                                    </td>
                                    <td class="px-3 py-3 whitespace-nowrap text-sm text-gray-700">
                                        <?= number_format($product['units_sold']) ?>
                                    </td>
                                    <td class="px-3 py-3 whitespace-nowrap text-sm font-semibold text-gray-800 text-right">
                                        <?= number_format($product['product_revenue'], 2) ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Visualization Area (D3.js Bar Chart) -->
            <div class="bg-white p-6 rounded-xl shadow-lg border border-gray-200">
                <h2 class="text-xl font-semibold text-gray-800 mb-4 border-b pb-2">Top Product Revenue Chart</h2>
                <div id="revenue-chart" class="h-64">
                    <!-- D3.js will render the chart here -->
                </div>
                <p class="text-center text-gray-500 text-xs mt-2">Revenue distribution across top 5 products.</p>
            </div>
        </div>
        
    </main>

    <script>
        // --- D3.js Chart Implementation ---
        document.addEventListener('DOMContentLoaded', function() {
            const data = JSON.parse('<?= $chart_data_json ?>');

            if (data.length === 0) {
                document.getElementById('revenue-chart').innerHTML = '<p class="text-center pt-10 text-gray-500">No data to display in chart.</p>';
                return;
            }

            // Set up dimensions
            const margin = {top: 20, right: 30, bottom: 90, left: 60},
                  container = document.getElementById('revenue-chart'),
                  containerWidth = container.clientWidth,
                  containerHeight = container.clientHeight,
                  width = containerWidth - margin.left - margin.right,
                  height = containerHeight - margin.top - margin.bottom;

            // Append SVG object to the div
            const svg = d3.select("#revenue-chart")
              .append("svg")
                .attr("width", containerWidth)
                .attr("height", containerHeight)
              .append("g")
                .attr("transform", `translate(${margin.left}, ${margin.top})`);

            // X axis: Product Name
            const x = d3.scaleBand()
              .range([ 0, width ])
              .domain(data.map(d => d.name))
              .padding(0.2);
              
            svg.append("g")
              .attr("transform", `translate(0, ${height})`)
              .call(d3.axisBottom(x).tickSizeOuter(0))
              .selectAll("text")
                .attr("transform", "translate(-10,0)rotate(-45)")
                .style("text-anchor", "end")
                .style("font-size", "10px");

            // Y axis: Revenue
            const y = d3.scaleLinear()
              .domain([0, d3.max(data, d => parseFloat(d.product_revenue)) * 1.1]) // Add 10% padding to top
              .range([ height, 0]);
              
            svg.append("g")
              .call(d3.axisLeft(y).ticks(5).tickFormat(d => `₹${d3.format(".2s")(d)}`))
              .style("font-size", "10px");

            // Bars
            svg.selectAll(".bar")
              .data(data)
              .join("rect")
                .attr("class", "chart-bar")
                .attr("x", d => x(d.name))
                .attr("y", d => y(parseFloat(d.product_revenue)))
                .attr("width", x.bandwidth())
                .attr("height", d => height - y(parseFloat(d.product_revenue)))
                .attr("fill", "#6366f1"); // Tailwind indigo-500
                
            // Y-axis Label
            svg.append("text")
                .attr("class", "y label")
                .attr("text-anchor", "end")
                .attr("y", -margin.left + 15)
                .attr("dy", ".75em")
                .attr("transform", "rotate(-90)")
                .style("font-size", "12px")
                .style("fill", "#4b5563")
                .text("Revenue (₹)");

        });
    </script>
</body>
</html>