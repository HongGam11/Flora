<?php

final class AdminDashboardController
{
    public function index(): void
    {
        Auth::requireRole(['admin']);

        require APP_ROOT . '/database.php';
        $today = new DateTimeImmutable('today', new DateTimeZone('UTC'));
        $requestedPeriod = $_GET['period'] ?? 'month';
        $period = is_string($requestedPeriod) && in_array($requestedPeriod, ['today', 'week', 'month', 'year'], true)
            ? $requestedPeriod
            : 'month';
        $days = ['today' => 1, 'week' => 7, 'month' => 30, 'year' => 365][$period];
        $fromDate = $today->modify('-' . ($days - 1) . ' days');
        $from = $fromDate->format('Y-m-d');
        $to = $today->format('Y-m-d');

        $reports = new ReportModel($conn);
        $summary = $reports->getOverview($from, $to);
        $previousTo = $fromDate->modify('-1 day')->format('Y-m-d');
        $previousFrom = $fromDate->modify('-' . $days . ' days')->format('Y-m-d');
        $previousSummary = $reports->getOverview($previousFrom, $previousTo);

        $currentRevenue = (float) $summary['merchandise_revenue'];
        $previousRevenue = (float) $previousSummary['merchandise_revenue'];
        $revenueGrowth = $previousRevenue > 0
            ? (($currentRevenue - $previousRevenue) / $previousRevenue) * 100
            : ($currentRevenue > 0 ? 100 : 0);

        $dailySales = $reports->getDailySales($from, $to);
        $orderStatuses = $reports->getOrderStatusSummary($from, $to);
        $categorySales = $reports->getCategorySales($from, $to);
        $topProducts = $reports->getSalesRanking($from, $to, true);
        $lowStock = $reports->getLowStockVariants(6);

        $orderStatusMap = [];
        foreach ($orderStatuses as $row) {
            $orderStatusMap[(string) $row['status']] = (int) $row['order_count'];
        }
        $totalOrders = array_sum($orderStatusMap);

        $completedCount = (int) ($orderStatusMap['completed'] ?? 0);
        $averageOrderValue = $completedCount > 0 ? $currentRevenue / $completedCount : 0;

        $customerRow = $conn->query("SELECT
            COUNT(*) AS total_customers,
            SUM(CASE WHEN role='customer' AND created_at >= '$from 00:00:00' AND created_at < DATE_ADD('$to', INTERVAL 1 DAY) THEN 1 ELSE 0 END) AS new_customers
            FROM users WHERE role='customer'")->fetch_assoc();
        $totalCustomers = (int) ($customerRow['total_customers'] ?? 0);
        $newCustomers = (int) ($customerRow['new_customers'] ?? 0);

        $productRow = $conn->query("SELECT
            COUNT(*) AS total_products,
            SUM(status='active') AS active_products
            FROM products")->fetch_assoc();
        $totalProducts = (int) ($productRow['total_products'] ?? 0);
        $activeProducts = (int) ($productRow['active_products'] ?? 0);

        $stockRow = $conn->query("SELECT
            COALESCE(SUM(stock <= 0), 0) AS out_of_stock,
            COALESCE(SUM(stock > 0 AND stock <= 5), 0) AS low_stock
            FROM product_variants WHERE status='active'")->fetch_assoc();
        $outOfStock = (int) ($stockRow['out_of_stock'] ?? 0);
        $lowStockVariants = (int) ($stockRow['low_stock'] ?? 0);

        $paymentMethods = $conn->query("SELECT payment_method, COUNT(*) AS order_count
            FROM orders
            WHERE created_at >= '$from 00:00:00' AND created_at < DATE_ADD('$to', INTERVAL 1 DAY)
            GROUP BY payment_method")->fetch_all(MYSQLI_ASSOC);

        $recentOrders = $conn->query("SELECT o.id, o.order_code, o.recipient_name, o.status,
                o.payment_method, o.payment_status, o.total_amount, o.created_at,
                u.full_name AS customer_name,
                (SELECT SUM(quantity) FROM order_items WHERE order_id=o.id) AS total_quantity,
                (SELECT oi.product_name FROM order_items oi WHERE oi.order_id=o.id LIMIT 1) AS product_name,
                (SELECT p.main_image FROM
                    (SELECT pi.product_id, pi.image_path AS main_image FROM product_images pi WHERE pi.is_main=1) p
                    JOIN product_variants pv ON pv.product_id=p.product_id
                    JOIN order_items oi ON oi.variant_id=pv.id
                    WHERE oi.order_id=o.id LIMIT 1) AS product_image
            FROM orders o
            LEFT JOIN users u ON u.id=o.user_id
            ORDER BY o.created_at DESC, o.id DESC LIMIT 8")->fetch_all(MYSQLI_ASSOC);

        $pendingOrders = (int) $conn->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetch_row()[0];
        $pendingRefunds = (int) $conn->query("SELECT COUNT(*) FROM orders
            WHERE status = 'cancelled' AND payment_status = 'paid' AND total_amount > 0")->fetch_row()[0];
        $recentTransactions = $conn->query("SELECT t.id,t.transaction_code,t.transaction_type,t.payment_method,t.amount,t.status,
                t.is_simulated,t.created_at,o.id AS order_id,o.order_code,u.full_name AS customer_name
            FROM payment_transactions t
            JOIN orders o ON o.id=t.order_id
            JOIN users u ON u.id=o.user_id
            ORDER BY t.created_at DESC,t.id DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
        $title = 'Tổng quan quản trị | Flora';
        flora_catalog_page('dashboard/index', compact(
            'title', 'summary', 'previousSummary', 'revenueGrowth', 'from', 'to', 'period',
            'pendingOrders', 'pendingRefunds', 'recentOrders', 'dailySales', 'orderStatusMap',
            'totalOrders', 'completedCount', 'averageOrderValue', 'totalCustomers', 'newCustomers',
            'totalProducts', 'activeProducts', 'lowStockVariants', 'outOfStock',
            'topProducts', 'lowStock', 'categorySales', 'paymentMethods', 'recentTransactions'
        ));
    }
}