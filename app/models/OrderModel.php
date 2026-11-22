<?php
declare(strict_types=1);

/**
 * Phụ trách: TV5 phối hợp TV6 TV2.
 * Truy vấn bảng orders và order_items (snapshot đơn hàng).
 */
final class OrderModel
{
    public const STATUS_LABELS = [
        'pending'   => 'Chờ xác nhận',
        'confirmed' => 'Đã xác nhận',
        'shipping'  => 'Đang giao hàng',
        'completed' => 'Hoàn tất',
        'cancelled' => 'Đã hủy',
    ];
    public const PAYMENT_STATUS_LABELS = [
        'unpaid'       => 'Chưa thanh toán',
        'paid'         => 'Đã thanh toán',
        'refunded'     => 'Đã hoàn tiền',
        'not_required' => 'Không cần thanh toán (0đ)',
    ];

    private mysqli $conn;

    /** Thời gian trong DB lưu UTC; giao diện khách hiển thị giờ Việt Nam. */
    public static function formatVnTime(?string $utc, string $format = 'd/m/Y H:i'): string
    {
        if ($utc === null || $utc === '') {
            return '—';
        }
        return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))
            ->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'))->format($format);
    }

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    /**
     * Tìm đơn hàng theo checkout_token và user_id (chống tạo đơn trùng).
     */
    public function findByCheckoutTokenAndUser(string $token, int $userId): ?array
    {
        $sql = 'SELECT * FROM orders WHERE checkout_token = ? AND user_id = ? LIMIT 1';
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('si', $token, $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row ?: null;
    }

    /**
     * Tìm đơn hàng theo id và user_id (đảm bảo khách chỉ xem đơn của chính mình).
     */
    public function findByIdAndUser(int $orderId, int $userId): ?array
    {
        $sql = 'SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1';
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('ii', $orderId, $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row ?: null;
    }

    /**
     * Tìm đơn hàng theo order_code và user_id.
     */
    public function findByCodeAndUser(string $orderCode, int $userId): ?array
    {
        $sql = 'SELECT * FROM orders WHERE order_code = ? AND user_id = ? LIMIT 1';
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('si', $orderCode, $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row ?: null;
    }

    /**
     * Danh sách đơn hàng của một khách hàng (mới nhất lên đầu).
     */
    public function getOrdersByUser(int $userId, ?string $statusFilter = null): array
    {
        $from = ' FROM orders o WHERE o.user_id = ?';
        $types = 'i';
        $values = [$userId];
        if ($statusFilter !== null && isset(self::STATUS_LABELS[$statusFilter])) {
            $from .= ' AND o.status = ?';
            $types .= 's';
            $values[] = $statusFilter;
        }
        $select = 'SELECT o.*,
            (SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi WHERE oi.order_id = o.id) AS total_items';
        return flora_list_page($this->conn, 'SELECT COUNT(*)' . $from,
            $select . $from . ' ORDER BY o.created_at DESC, o.id DESC', $types, $values);
    }

    /**
     * Lấy danh sách dòng chi tiết snapshot của một đơn hàng.
     */
    public function getOrderItems(int $orderId): array
    {
        $sql = 'SELECT oi.*,
                       (oi.quantity * oi.unit_price) AS line_total
                FROM order_items oi
                WHERE oi.order_id = ?
                ORDER BY oi.id ASC';
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('i', $orderId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Lấy lịch sử thay đổi trạng thái của đơn hàng.
     */
    public function getOrderStatusHistory(int $orderId): array
    {
        $sql = 'SELECT h.*, u.full_name AS actor_name, u.role AS actor_role
                FROM order_status_history h
                LEFT JOIN users u ON u.id = h.changed_by
                WHERE h.order_id = ?
                ORDER BY h.created_at ASC, h.id ASC';
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('i', $orderId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Tạo bản ghi đơn hàng (chạy bên trong transaction của CheckoutService).
     */
    public function createOrder(array $data): int
    {
        $sql = 'INSERT INTO orders (
                    order_code, checkout_token, user_id,
                    recipient_name, recipient_phone, shipping_address, note,
                    subtotal, coupon_id, coupon_code, coupon_discount,
                    shipping_fee, total_amount,
                    payment_method, payment_status, status,
                    payment_expires_at, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';

        $stmt = $this->conn->prepare($sql);
        // Dùng 's' cho coupon_id (vị trí thứ 9) để truyền đúng SQL NULL khi không áp mã
        $stmt->bind_param(
            'ssissssdssdddssssss',
            $data['order_code'],
            $data['checkout_token'],
            $data['user_id'],
            $data['recipient_name'],
            $data['recipient_phone'],
            $data['shipping_address'],
            $data['note'],
            $data['subtotal'],
            $data['coupon_id'],
            $data['coupon_code'],
            $data['coupon_discount'],
            $data['shipping_fee'],
            $data['total_amount'],
            $data['payment_method'],
            $data['payment_status'],
            $data['status'],
            $data['payment_expires_at'],
            $data['created_at'],
            $data['updated_at']
        );
        $stmt->execute();
        return (int) $this->conn->insert_id;
    }

    /**
     * Tạo một dòng chi tiết snapshot trong order_items.
     */
    public function createOrderItem(array $item): void
    {
        $sql = 'INSERT INTO order_items (
                    order_id, variant_id, product_name, size_name, color_name,
                    quantity, original_unit_price, unit_price
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)';

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param(
            'iisssidd',
            $item['order_id'],
            $item['variant_id'],
            $item['product_name'],
            $item['size_name'],
            $item['color_name'],
            $item['quantity'],
            $item['original_unit_price'],
            $item['unit_price']
        );
        $stmt->execute();
    }
}