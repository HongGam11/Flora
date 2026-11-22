<?php
require_once __DIR__ . '/../models/OrderStatusHistoryModel.php';
require_once __DIR__ . '/../models/PaymentTransactionModel.php';
final class OrderService
{
    public function __construct(private mysqli $db) {}

    private const EXPIRATION_BATCH_SIZE = 100;
    private const EXPIRATION_REASON = 'Đơn hàng quá hạn thanh toán online.';

    public const RECIPIENT_UPDATE_NOTE = 'Khách cập nhật thông tin nhận hàng (1 lần).';

    public function updateRecipient(int $orderId, int $actorId, string $name, string $phone, string $address): array
    {
        $name=trim($name); $phone=trim($phone); $address=trim($address);
        if ($name==='' || preg_match('//u',$name)!==1 || preg_match_all('/./us',$name)>100) throw new DomainException('Họ tên người nhận phải từ 1 đến 100 ký tự.');
        $digits=preg_replace('/\D+/','',$phone);
        if (!preg_match('/^[0-9+\s().-]{8,20}$/D',$phone) || strlen($digits)<8 || strlen($digits)>15) throw new DomainException('Số điện thoại nhận hàng không hợp lệ.');
        if ($address==='' || preg_match('//u',$address)!==1 || preg_match_all('/./us',$address)>500) throw new DomainException('Địa chỉ nhận hàng phải từ 1 đến 500 ký tự.');
        return $this->transaction(function () use ($orderId,$actorId,$name,$phone,$address): array {
            $this->actor($actorId); $order=$this->order($orderId);
            if ((int)$order['user_id']!==$actorId) throw new DomainException('Bạn không có quyền cập nhật đơn này.');
            if ($order['status']!=='pending' || $order['payment_method']!=='cod') throw new DomainException('Chỉ cập nhật thông tin khi đơn COD đang chờ xác nhận.');
            $same=$order['recipient_name']===$name && $order['recipient_phone']===$phone && $order['shipping_address']===$address;
            if ($same) return ['message'=>'Thông tin nhận hàng đã được ghi nhận.','idempotent'=>true];
            $note=self::RECIPIENT_UPDATE_NOTE;
            $stmt=$this->db->prepare("SELECT id FROM order_status_history WHERE order_id=? AND note=? AND old_status='pending' AND new_status='pending' LIMIT 1");
            $stmt->bind_param('is',$orderId,$note); $stmt->execute();
            if ($stmt->get_result()->fetch_assoc()) throw new DomainException('Thông tin nhận hàng của đơn này đã được cập nhật một lần.');
            $stmt=$this->db->prepare('UPDATE orders SET recipient_name=?, recipient_phone=?, shipping_address=? WHERE id=?');
            $stmt->bind_param('sssi',$name,$phone,$address,$orderId); $stmt->execute();
            (new OrderStatusHistoryModel($this->db))->addHistory($orderId,'pending',$note,$actorId,'pending');
            return ['message'=>'Đã cập nhật thông tin nhận hàng. Đơn hàng vẫn được giữ nguyên.','idempotent'=>false];
        });
    }

    public static function canCancel(array $order, bool $staff): bool
    {
        $allowedStatuses = $staff ? ['pending', 'confirmed'] : ['pending'];
        return in_array($order['status'], $allowedStatuses, true)
            && in_array($order['payment_status'], ['unpaid', 'not_required', 'paid'], true);
    }

    /** Vai trò truyền vào không cấp quyền: luôn kiểm tra lại người thao tác trong DB. */
    public function cancelOrder(int $orderId, int $userId, string $userRole, string $reason): array
    {
        $reason = trim($reason);
        if ($reason === '' || preg_match('//u', $reason)!==1 || preg_match_all('/./us', $reason)>500) {
            throw new DomainException('Vui lòng nhập lý do hủy từ 1 đến 500 ký tự.');
        }
        return $this->transaction(function () use ($orderId, $userId, $reason): array {
            $actor = $this->actor($userId);
            $this->lockOrderCoupon($orderId);
            $order = $this->order($orderId);
            $staff = in_array($actor['role'], ['admin','staff'], true);
            if (!$staff && ($actor['role']!=='customer' || (int)$order['user_id']!==$userId)) {
                throw new DomainException('Bạn không có quyền hủy đơn này.');
            }
            if ($order['status']==='cancelled') return ['success'=>true,'idempotent'=>true,'message'=>'Đơn đã được hủy trước đó.'];
            if (!self::canCancel($order, $staff)) {
                throw new DomainException('Trạng thái hiện tại không cho phép hủy đơn.');
            }
            $this->restoreStock($orderId);
            $shipStmt=$this->db->prepare('SELECT id,status FROM shipments WHERE order_id=? FOR UPDATE');$shipStmt->bind_param('i',$orderId);$shipStmt->execute();$ship=$shipStmt->get_result()->fetch_assoc();
            if($ship && $ship['status']!=='waiting') throw new DomainException('Vận đơn không còn chờ lấy hàng.');
            if($ship){
                $shipStmt=$this->db->prepare("UPDATE shipments SET status='cancelled' WHERE id=?");$shipStmt->bind_param('i',$ship['id']);$shipStmt->execute();
                $shipStmt=$this->db->prepare("INSERT INTO shipment_events(shipment_id,status,note,actor_id) VALUES(?,'cancelled','Đơn hàng được shop hủy.',?)");$shipStmt->bind_param('ii',$ship['id'],$userId);$shipStmt->execute();
            }
            $this->markCancelled($orderId, $order['status'], $reason, $userId);
            $message = $order['payment_status'] === 'paid'
                ? 'Đã hủy đơn và hoàn kho. Đơn đang chờ quản trị viên ghi nhận hoàn tiền mô phỏng.'
                : 'Đã hủy đơn và hoàn kho.';
            return ['success' => true, 'idempotent' => false, 'message' => $message];
        });
    }

    public function confirmReturnedOrder(int $orderId, int $actorId): array
    {
        return $this->transaction(function () use ($orderId, $actorId): array {
            $actor = $this->actor($actorId);
            if (!in_array($actor['role'], ['staff', 'admin'], true)) {
                throw new DomainException('Chỉ cửa hàng được xác nhận đã nhận hàng hoàn.');
            }

            $this->lockOrderCoupon($orderId);
            $order = $this->order($orderId);
            $stmt = $this->db->prepare('SELECT id, status FROM shipments WHERE order_id = ? FOR UPDATE');
            $stmt->bind_param('i', $orderId);
            $stmt->execute();
            $shipment = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$shipment || $shipment['status'] !== 'returned') {
                throw new DomainException('Vận đơn chưa được ghi nhận hoàn hàng.');
            }
            if ($order['status'] === 'cancelled') {
                return ['message' => 'Đơn hoàn này đã được xử lý.'];
            }
            if ($order['status'] !== 'shipping') {
                throw new DomainException('Trạng thái đơn không hợp lệ để hoàn hàng.');
            }

            $reason = 'Cửa hàng đã nhận lại kiện hàng hoàn.';
            $this->restoreStock($orderId);
            $this->markCancelled($orderId, 'shipping', $reason, $actorId);

            $shipmentId = (int) $shipment['id'];
            $stmt = $this->db->prepare("INSERT INTO shipment_events (shipment_id, status, note, actor_id)
                VALUES (?, 'returned', ?, ?)");
            $stmt->bind_param('isi', $shipmentId, $reason, $actorId);
            $stmt->execute();
            $stmt->close();

            return ['message' => $order['payment_status'] === 'paid'
                ? 'Đã nhận hàng hoàn và hoàn kho. Đơn đang chờ hoàn tiền mô phỏng.'
                : 'Đã nhận hàng hoàn và hoàn kho.'];
        });
    }

    /** Ghi nhận hoàn tiền trong Flora cho đơn đã hủy. */
    public function simulateRefund(int $orderId, int $actorId): array
    {
        return $this->transaction(function () use ($orderId, $actorId): array {
            $actor = $this->actor($actorId);
            if ($actor['role'] !== 'admin') {
                throw new DomainException('Chỉ quản trị viên được hoàn tiền mô phỏng.');
            }
            $order = $this->order($orderId);
            if ($order['status'] === 'cancelled' && $order['payment_status'] === 'refunded') {
                return ['success' => true, 'idempotent' => true,
                    'message' => 'Đơn đã được ghi nhận hoàn tiền mô phỏng trước đó.'];
            }

            $amount = (int) $order['total_amount'];
            if ($order['status'] !== 'cancelled' || $order['payment_status'] !== 'paid' || $amount <= 0) {
                throw new DomainException('Chỉ hoàn tiền mô phỏng cho đơn đã hủy và đã thanh toán.');
            }

            $transactions = new PaymentTransactionModel($this->db);
            $payment = $transactions->successfulTransaction($orderId, 'payment');
            if (!$payment || $payment['payment_method'] !== $order['payment_method'] || (int) $payment['amount'] !== $amount) {
                throw new DomainException('Giao dịch thanh toán gốc bị thiếu hoặc không khớp với đơn.');
            }
            if ($transactions->successfulTransaction($orderId, 'refund')) {
                throw new DomainException('Đã có giao dịch hoàn tiền nhưng trạng thái đơn chưa đồng bộ.');
            }

            $transactions->recordSimulatedRefund($orderId, $payment, $actorId);
            $stmt = $this->db->prepare("UPDATE orders SET payment_status = 'refunded'
                WHERE id = ? AND status = 'cancelled' AND payment_status = 'paid'");
            $stmt->bind_param('i', $orderId);
            $stmt->execute();
            $updated = $stmt->affected_rows === 1;
            $stmt->close();
            if (!$updated) {
                throw new DomainException('Trạng thái thanh toán đã thay đổi. Vui lòng tải lại đơn.');
            }
            return ['success' => true, 'idempotent' => false,
                'message' => 'Đã ghi nhận hoàn tiền toàn bộ trong mô phỏng. Không có tiền được chuyển.'];
        });
    }

    /**
     * Quét theo từng lô. Mỗi ứng viên dùng transaction riêng để một đơn lỗi
     * không làm mất kết quả của đơn khác hoặc chặn cả lượt quét.
     *
     * @return array{cancelled: int, skipped: int, failed: array<int, string>}
     */
    public function cancelExpired(): array
    {
        $result = ['cancelled' => 0, 'skipped' => 0, 'failed' => []];
        $cutoff = $this->db->query('SELECT UTC_TIMESTAMP()')->fetch_row()[0];
        $limit = self::EXPIRATION_BATCH_SIZE;
        $afterId = 0;
        $stmt = $this->db->prepare("SELECT id, user_id, coupon_id FROM orders
            WHERE status = 'pending' AND payment_status = 'unpaid'
                AND payment_method IN ('ewallet', 'paylater') AND payment_expires_at <= ?
                AND id > ?
            ORDER BY id LIMIT ?");
        $stmt->bind_param('sii', $cutoff, $afterId, $limit);

        try {
            do {
                $stmt->execute();
                $candidates = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                foreach ($candidates as $candidate) {
                    $afterId = (int) $candidate['id'];
                    try {
                        $cancelled = $this->cancelExpiredOrder($candidate);
                        ++$result[$cancelled ? 'cancelled' : 'skipped'];
                    } catch (DomainException | RuntimeException $error) {
                        $result['failed'][$afterId] = $error->getMessage();
                    }
                }
            } while (count($candidates) === $limit);
        } finally {
            $stmt->close();
        }

        return $result;
    }

    private function cancelExpiredOrder(array $candidate): bool
    {
        $orderId = (int) $candidate['id'];
        $userId = (int) $candidate['user_id'];
        $couponId = $candidate['coupon_id'] === null ? null : (int) $candidate['coupon_id'];

        $result = $this->transaction(function () use ($orderId, $userId, $couponId): array {
            // Khóa tài khoản dù đã bị vô hiệu hóa: hệ thống vẫn phải hoàn tồn cho đơn của họ.
            $user = $this->db->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE');
            $user->bind_param('i', $userId);
            $user->execute();
            $user->get_result()->fetch_assoc();
            $user->close();

            $this->lockCoupon($couponId);
            // Webhook thanh toán cũng khóa cùng dòng đơn trước khi đổi trạng thái.
            $order = $this->order($orderId);
            $now = $this->db->query('SELECT UTC_TIMESTAMP()')->fetch_row()[0];
            if ($order['status'] !== 'pending' || $order['payment_status'] !== 'unpaid'
                || !in_array($order['payment_method'], ['ewallet', 'paylater'], true)
                || $order['payment_expires_at'] === null || $order['payment_expires_at'] > $now) {
                return ['cancelled' => false];
            }

            $this->restoreStock($orderId);
            $this->markCancelled($orderId, $order['status'], self::EXPIRATION_REASON, null);
            return ['cancelled' => true];
        });

        return $result['cancelled'];
    }

    private function lockOrderCoupon(int $orderId): void
    {
        $stmt = $this->db->prepare('SELECT coupon_id FROM orders WHERE id = ?');
        $stmt->bind_param('i', $orderId);
        $stmt->execute();
        $couponId = $stmt->get_result()->fetch_assoc()['coupon_id'] ?? null;
        $stmt->close();
        $this->lockCoupon($couponId === null ? null : (int) $couponId);
    }

    private function lockCoupon(?int $couponId): void
    {
        if ($couponId === null) {
            return;
        }
        $stmt = $this->db->prepare('SELECT id FROM coupons WHERE id = ? FOR UPDATE');
        $stmt->bind_param('i', $couponId);
        $stmt->execute();
        $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }

    private function restoreStock(int $orderId): void
    {
        $stmt = $this->db->prepare('SELECT variant_id, quantity FROM order_items WHERE order_id = ? ORDER BY variant_id');
        $stmt->bind_param('i', $orderId);
        $stmt->execute();
        $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        if (!$items) {
            throw new DomainException('Không tìm thấy chi tiết đơn để hoàn kho.');
        }

        $update = $this->db->prepare('UPDATE product_variants SET stock = stock + ?
            WHERE id = ? AND stock <= 4294967295 - ?');
        try {
            foreach ($items as $item) {
                $variantId = (int) $item['variant_id'];
                $quantity = (int) $item['quantity'];
                if ($quantity < 1) {
                    throw new DomainException('Số lượng hoàn kho không hợp lệ.');
                }
                $update->bind_param('iii', $quantity, $variantId, $quantity);
                $update->execute();
                if ($update->affected_rows !== 1) {
                    throw new DomainException('Không thể hoàn kho biến thể của đơn.');
                }
            }
        } finally {
            $update->close();
        }
    }

    private function markCancelled(int $orderId, string $oldStatus, string $reason, ?int $actorId): void
    {
        // Lượt mã giảm giá được tính theo đơn chưa hủy, nên trạng thái này cũng giải phóng lượt.
        $stmt = $this->db->prepare("UPDATE orders
            SET status = 'cancelled', cancel_reason = ?, cancelled_at = UTC_TIMESTAMP()
            WHERE id = ?");
        $stmt->bind_param('si', $reason, $orderId);
        $stmt->execute();
        $stmt->close();
        (new OrderStatusHistoryModel($this->db))->addHistory($orderId, 'cancelled', $reason, $actorId, $oldStatus);
    }

    public function changeStatus(int $orderId, int $actorId, string $newStatus, string $expectedStatus): array
    {
        if (!in_array($newStatus,['confirmed','shipping','completed'],true)) throw new DomainException('Trạng thái yêu cầu không hợp lệ.');
        return $this->transaction(function () use ($orderId,$actorId,$newStatus,$expectedStatus): array {
            $actor=$this->actor($actorId);
            if (!in_array($actor['role'],['admin','staff'],true)) throw new DomainException('Chỉ nhân viên hoặc quản trị viên được xử lý đơn.');
            $order=$this->order($orderId);
            $isCod=$order['payment_method']==='cod';
            // Đơn thanh toán online (SePay...) chỉ được xử lý khi đã nhận tiền (paid) hoặc 0đ (not_required).
            if (!$isCod && !in_array($order['payment_status'],['paid','not_required'],true)) throw new DomainException('Đơn chuyển khoản chưa thanh toán, chưa thể xử lý.');
            if ($order['status']===$newStatus) return ['success'=>true,'idempotent'=>true,'message'=>'Thao tác đã được ghi nhận trước đó.'];
            if ($newStatus==='shipping') throw new DomainException('Shop cần yêu cầu lấy hàng; bên vận chuyển quét nhận kiện để bắt đầu giao.');
            if ($newStatus==='completed') {
                $stmt=$this->db->prepare('SELECT id FROM shipments WHERE order_id=? FOR UPDATE');$stmt->bind_param('i',$orderId);$stmt->execute();
                if($stmt->get_result()->fetch_assoc()) throw new DomainException('Vận đơn phải được nhân viên vận chuyển xác nhận giao thành công.');
            }
            $next=['pending'=>'confirmed','confirmed'=>'shipping','shipping'=>'completed'];
            if ($order['status']!==$expectedStatus || ($next[$order['status']]??null)!==$newStatus) {
                throw new DomainException('Đơn đã thay đổi hoặc bước chuyển trạng thái không hợp lệ. Vui lòng tải lại.');
            }
            if ($isCod && !(((int)$order['total_amount']>0 && $order['payment_status']==='unpaid') || ((int)$order['total_amount']===0 && $order['payment_status']==='not_required'))) {
                throw new DomainException('Trạng thái thanh toán của đơn COD không hợp lệ.');
            }
            if ($newStatus==='completed') {
                if ($isCod) {
                    if ((int)$order['total_amount']>0) (new PaymentTransactionModel($this->db))->recordCodReceipt($orderId,(int)$order['total_amount'],$actorId);
                    $stmt=$this->db->prepare("UPDATE orders SET status='completed', payment_status=IF(total_amount=0,'not_required','paid'), completed_at=UTC_TIMESTAMP() WHERE id=?");
                } else {
                    $stmt=$this->db->prepare("UPDATE orders SET status='completed', completed_at=UTC_TIMESTAMP() WHERE id=?"); // đã thanh toán online từ trước
                }
                $stmt->bind_param('i',$orderId);
            } else {
                $stmt=$this->db->prepare('UPDATE orders SET status=? WHERE id=?');
                $stmt->bind_param('si',$newStatus,$orderId);
            }
            $stmt->execute();
            $notes=['confirmed'=>($isCod?'Nhân viên xác nhận đơn COD.':'Nhân viên xác nhận đơn đã thanh toán online.'),'shipping'=>'Nhân viên bắt đầu giao hàng.','completed'=>($isCod?'Đã giao hàng và thu đủ tiền COD (mô phỏng).':'Đã giao hàng thành công.')];
            (new OrderStatusHistoryModel($this->db))->addHistory($orderId,$newStatus,$notes[$newStatus],$actorId,$order['status']);
            return ['success'=>true,'idempotent'=>false,'message'=>'Đã cập nhật trạng thái đơn.'];
        });
    }
    private function actor(int $actorId): array
    {
        $stmt=$this->db->prepare('SELECT id, role, status FROM users WHERE id=? FOR UPDATE');
        $stmt->bind_param('i',$actorId); $stmt->execute(); $actor=$stmt->get_result()->fetch_assoc();
        if (!$actor || $actor['status']!=='active') throw new DomainException('Tài khoản không còn hoạt động.');
        return $actor;
    }
    private function order(int $orderId): array
    {
        $stmt=$this->db->prepare('SELECT * FROM orders WHERE id=? FOR UPDATE');
        $stmt->bind_param('i',$orderId); $stmt->execute(); $order=$stmt->get_result()->fetch_assoc();
        if (!$order) throw new DomainException('Không tìm thấy đơn hàng.');
        return $order;
    }
    private function transaction(callable $action): array
    {
        for ($attempt=1; $attempt<=3; $attempt++) {
            try {
                $this->db->query('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
                $this->db->begin_transaction();
                $result=$action(); $this->db->commit(); return $result;
            } catch (Throwable $error) {
                $this->db->rollback();
                if ($error instanceof mysqli_sql_exception && in_array((int)$error->getCode(),[1205,1213],true) && $attempt<3) { usleep(50000*$attempt); continue; }
                throw $error;
            }
        }
        throw new RuntimeException('Không thể xử lý đơn.');
    }
}
