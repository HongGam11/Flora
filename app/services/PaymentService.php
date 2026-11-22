<?php
declare(strict_types=1);

final class PaymentService
{
    public function __construct(private mysqli $conn)
    {
    }

    public function reconcile(array $event, string $account, string $gateway): void
    {
        $id = $event['id'] ?? null;
        $amount = $event['transferAmount'] ?? null;
        $content = $event['content'] ?? null;
        $date = $event['transactionDate'] ?? null;

        $found = is_string($content)
            ? preg_match_all('/\bFLORA(?:[0-9]{12}[A-F0-9]{4}|[0-9]{6}[A-F0-9]{6})\b/i', $content, $matches)
            : 0;
        if (($event['transferType'] ?? null) !== 'in') {
            throw new UnexpectedValueException('transferType khong phai "in"');
        }
        if (($event['accountNumber'] ?? null) !== $account) {
            throw new UnexpectedValueException('accountNumber trong webhook khac SEPAY_ACCOUNT_NUMBER');
        }
        if (strcasecmp((string) ($event['gateway'] ?? ''), $gateway) !== 0) {
            throw new UnexpectedValueException('gateway "' . (string) ($event['gateway'] ?? '') . '" khac SEPAY_GATEWAY "' . $gateway . '"');
        }
        if (!is_int($id) || $id <= 0 || !is_int($amount) || $amount <= 0 || !is_string($date) || !is_string($content)) {
            throw new UnexpectedValueException('truong id/transferAmount/transactionDate/content sai kieu hoac thieu');
        }
        if ($found !== 1) {
            throw new UnexpectedValueException('tim thay ' . $found . ' ma don FLORA trong noi dung chuyen khoan (can dung 1)');
        }

        $paidAt = DateTimeImmutable::createFromFormat(
            '!Y-m-d H:i:s', $date, new DateTimeZone('Asia/Ho_Chi_Minh')
        );
        if (!$paidAt || $paidAt->format('Y-m-d H:i:s') !== $date || $paidAt->getTimestamp() > time() + 60) {
            throw new UnexpectedValueException('transactionDate sai dinh dang hoac nam o tuong lai');
        }

        $paidUtc = $paidAt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $code = strtoupper($matches[0][0]);
        $transactionCode = 'SEPAY-' . $id;

        $this->conn->begin_transaction();
        try {
            $stmt = $this->conn->prepare('SELECT id, payment_method, payment_status, status,
                total_amount, created_at, payment_expires_at FROM orders WHERE order_code = ? FOR UPDATE');
            $stmt->bind_param('s', $code);
            $stmt->execute();
            $order = $stmt->get_result()->fetch_assoc();
            if (!$order) {
                throw new UnexpectedValueException('khong co don nao co order_code ' . $code);
            }
            if ($order['payment_method'] !== 'ewallet') {
                throw new UnexpectedValueException('don ' . $code . ' co payment_method=' . $order['payment_method'] . ' (can ewallet)');
            }
            if ((string) $order['total_amount'] !== (string) $amount) {
                throw new UnexpectedValueException('so tien khac don ' . $code . ': don=' . $order['total_amount'] . ', chuyen=' . $amount);
            }

            $stmt = $this->conn->prepare('SELECT order_id, amount FROM payment_transactions WHERE transaction_code = ?');
            $stmt->bind_param('s', $transactionCode);
            $stmt->execute();
            $previous = $stmt->get_result()->fetch_assoc();

            if ($previous) {
                if ((int) $previous['order_id'] !== (int) $order['id'] || (string) $previous['amount'] !== (string) $amount) {
                    throw new UnexpectedValueException('giao dich ' . $transactionCode . ' da ghi nhan cho don/so tien khac');
                }
                $this->conn->commit();
                return;
            }

            if ($order['status'] !== 'pending' || $order['payment_status'] !== 'unpaid') {
                throw new UnexpectedValueException('don ' . $code . ' khong con cho thanh toan: status=' . $order['status']
                    . ', payment_status=' . $order['payment_status'] . ' (don da huy/het han hoac da tra tien?)');
            }
            if (!$order['payment_expires_at']) {
                throw new UnexpectedValueException('don ' . $code . ' khong co payment_expires_at');
            }
            // Ngân hàng chỉ báo giờ chuyển khoản đến phút (giây luôn là :00), nên so với thời điểm tạo đơn cũng tính theo phút.
            $createdFloor = substr((string) $order['created_at'], 0, 16) . ':00';
            if ($paidUtc < $createdFloor || $paidUtc >= $order['payment_expires_at']) {
                throw new UnexpectedValueException('thoi diem chuyen khoan ' . $paidUtc . ' UTC nam ngoai han thanh toan cua don ('
                    . $order['created_at'] . ' den ' . $order['payment_expires_at'] . ' UTC)');
            }

            $orderId = (int) $order['id'];
            $stmt = $this->conn->prepare("INSERT INTO payment_transactions
                (transaction_code, order_id, transaction_type, payment_method, amount, status, is_simulated, processed_at)
                VALUES (?, ?, 'payment', 'ewallet', ?, 'success', 0, UTC_TIMESTAMP())");
            $stmt->bind_param('sii', $transactionCode, $orderId, $amount);
            $stmt->execute();

            $stmt = $this->conn->prepare("UPDATE orders SET payment_status = 'paid' WHERE id = ?");
            $stmt->bind_param('i', $orderId);
            $stmt->execute();
            $this->conn->commit();
        } catch (Throwable $error) {
            $this->conn->rollback();
            throw $error;
        }
    }
}
