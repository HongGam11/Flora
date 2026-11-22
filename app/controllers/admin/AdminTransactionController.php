<?php

declare(strict_types=1);

final class AdminTransactionController
{
    public function index(): void
    {
        Auth::requireRole(['admin']);
        require APP_ROOT . '/database.php';

        $query = is_string($_GET['q'] ?? null) ? substr(trim($_GET['q']), 0, 100) : '';
        $type = in_array($_GET['type'] ?? '', ['payment', 'refund'], true) ? $_GET['type'] : '';
        $status = in_array($_GET['status'] ?? '', ['pending', 'success', 'failed'], true) ? $_GET['status'] : '';
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;

        $where = ['1=1'];
        $types = '';
        $values = [];
        if ($query !== '') {
            $where[] = '(t.transaction_code LIKE ? OR o.order_code LIKE ? OR u.full_name LIKE ?)';
            $like = '%' . $query . '%';
            $types .= 'sss';
            array_push($values, $like, $like, $like);
        }
        if ($type !== '') {
            $where[] = 't.transaction_type=?';
            $types .= 's';
            $values[] = $type;
        }
        if ($status !== '') {
            $where[] = 't.status=?';
            $types .= 's';
            $values[] = $status;
        }
        $condition = implode(' AND ', $where);
        $joins = ' FROM payment_transactions t
            JOIN orders o ON o.id=t.order_id
            JOIN users u ON u.id=o.user_id ';

        $countStatement = $conn->prepare('SELECT COUNT(*)' . $joins . 'WHERE ' . $condition);
        flora_bind($countStatement, $types, $values);
        $countStatement->execute();
        $total = (int) $countStatement->get_result()->fetch_row()[0];
        $countStatement->close();

        $summary = $conn->query("SELECT COUNT(*) AS total,
                COALESCE(SUM(status='success'),0) AS successful,
                COALESCE(SUM(status='pending'),0) AS pending,
                COALESCE(SUM(transaction_type='refund' AND status='success'),0) AS refunds,
                COALESCE(SUM(CASE WHEN status='success' AND transaction_type='payment' THEN amount ELSE 0 END),0) AS paid_amount
            FROM payment_transactions")->fetch_assoc();

        $pageSize = 20;
        $pages = max(1, (int) ceil($total / $pageSize));
        $page = min($page, $pages);
        $offset = ($page - 1) * $pageSize;
        $listStatement = $conn->prepare("SELECT t.id,t.order_id,t.transaction_code,t.transaction_type,
                t.payment_method,t.amount,t.status,t.is_simulated,t.created_at,t.processed_at,
                t.result_message,o.order_code,o.recipient_name,u.full_name AS customer_name,
                processor.full_name AS processor_name
            $joins
            LEFT JOIN users processor ON processor.id=t.processed_by
            WHERE $condition
            ORDER BY t.created_at DESC,t.id DESC
            LIMIT ? OFFSET ?");
        flora_bind($listStatement, $types . 'ii', [...$values, $pageSize, $offset]);
        $listStatement->execute();
        $transactions = $listStatement->get_result()->fetch_all(MYSQLI_ASSOC);
        $listStatement->close();

        $title = 'Giao dịch thanh toán | Flora';
        flora_catalog_page('transactions/index', compact(
            'title', 'query', 'type', 'status', 'page', 'pages', 'total', 'summary', 'transactions'
        ));
    }
}
