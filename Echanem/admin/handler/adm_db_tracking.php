<?php
    // Determine date range based on selected period
    $time_period = isset($_GET['period']) ? $_GET['period'] : 'weekly';

    switch ($time_period) {
        case 'monthly':
            $start_date = date('Y-m-d', strtotime('-1 month'));
            $group_by = 'WEEK'; // Group by week for monthly view
            break;
        case 'yearly':
            $start_date = date('Y-m-d', strtotime('-1 year'));
            $group_by = 'MONTH'; // Group by month for yearly view
            break;
        case 'all':
            // Get the earliest order date
            $first_order_query = "SELECT MIN(created_at) as first_date FROM orders";
            $first_order_result = mysqli_query($dbc, $first_order_query);
            $first_order = mysqli_fetch_assoc($first_order_result);
            $start_date = $first_order['first_date'] ? date('Y-m-d', strtotime($first_order['first_date'])) : date('Y-m-d', strtotime('-1 year'));
            $group_by = 'MONTH'; // Group by month for all time view
            break;
        default: // weekly
            $start_date = date('Y-m-d', strtotime('-1 week'));
            $group_by = 'DAY'; // Group by day for weekly view
    }

    // Fetch sales data with dynamic grouping
    if ($group_by == 'DAY') {
        $sales_data_query = "SELECT DATE(created_at) as sale_date, SUM(total) as total_sales  
            FROM orders 
            WHERE created_at BETWEEN '$start_date' AND CURDATE() + INTERVAL 1 DAY
            GROUP BY DATE(created_at) 
            ORDER BY sale_date";
    } elseif ($group_by == 'WEEK') {
        $sales_data_query = "SELECT 
                YEAR(created_at) as year, 
                WEEK(created_at) as week,
                MIN(DATE(created_at)) as sale_date,
                SUM(total) as total_sales  
            FROM orders 
            WHERE created_at BETWEEN '$start_date' AND CURDATE() + INTERVAL 1 DAY
            GROUP BY YEAR(created_at), WEEK(created_at) 
            ORDER BY sale_date";
    } else { // MONTH
        $sales_data_query = "SELECT 
                YEAR(created_at) as year, 
                MONTH(created_at) as month,
                MIN(DATE(created_at)) as sale_date,
                SUM(total) as total_sales  
            FROM orders 
            WHERE created_at BETWEEN '$start_date' AND CURDATE() + INTERVAL 1 DAY
            GROUP BY YEAR(created_at), MONTH(created_at) 
            ORDER BY sale_date";
    }

    $sales_data_result = mysqli_query($dbc, $sales_data_query);
    $sales_data = [];
    while ($row = mysqli_fetch_assoc($sales_data_result)) {
        $sales_data[$row['sale_date']] = $row['total_sales'];
    }

    // Format dates for display
    $formatted_sales_data = [];
    foreach ($sales_data as $date => $total) {
        if ($group_by == 'WEEK') {
            $formatted_date = 'Week of ' . date('M j', strtotime($date));
        } elseif ($group_by == 'MONTH') {
            $formatted_date = date('M Y', strtotime($date));
        } else {
            $formatted_date = date('M j', strtotime($date));
        }
        $formatted_sales_data[$formatted_date] = $total;
    }

    // Convert PHP array to JSON
    $sales_dates = json_encode(array_keys($formatted_sales_data));
    $sales_totals = json_encode(array_values($formatted_sales_data));


    // Fetch top selling products
    $top_selling_query = "SELECT p.name, SUM(oi.quantity) AS total_quantity FROM order_items oi JOIN products p ON oi.product_id = p.id  GROUP BY p.id ORDER BY total_quantity DESC LIMIT 5";
    $top_selling_result = mysqli_query($dbc, $top_selling_query);
    $top_selling_count = mysqli_num_rows($top_selling_result);


    // Fetch products with normal stock levels
    $normal_stock_query = "SELECT * FROM products WHERE stock >= 10";
    $normal_stock_result = mysqli_query($dbc, $normal_stock_query);
    // Fetch products with low stock levels
    $low_stock_query = "SELECT * FROM products WHERE stock < 10";
    $low_stock_result = mysqli_query($dbc, $low_stock_query);


    // Fetch pending orders
    $pending_orders_query = "SELECT * FROM orders WHERE status = 'Pending'";
    $pending_orders_result = mysqli_query($dbc, $pending_orders_query);
    $pending_orders_count = mysqli_num_rows($pending_orders_result);

    // Fetch completed orders
    $completed_orders_query = "SELECT * FROM orders WHERE status = 'Completed'";
    $completed_orders_result = mysqli_query($dbc, $completed_orders_query);
    $completed_orders_count = mysqli_num_rows($completed_orders_result);
?>
