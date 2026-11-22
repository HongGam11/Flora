<?php
declare(strict_types=1);

final class LoginThrottle
{
    private const WINDOW = 900;
    private const ACCOUNT_LIMIT = 8;
    private const ADDRESS_LIMIT = 60;

    public function __construct(private mysqli $db) {}

    public function reserve(string $email, string $address): int
    {
        $now = time();
        $expires = $now + self::WINDOW;
        $buckets = [$this->accountKey($email) => self::ACCOUNT_LIMIT];
        $packedAddress = inet_pton($address);
        if ($packedAddress !== false) {
            $buckets[hash('sha256', 'address:' . $packedAddress)] = self::ADDRESS_LIMIT;
        }
        ksort($buckets);
        $retryAfter = 0;

        $this->db->begin_transaction();
        try {
            $init = $this->db->prepare('INSERT INTO login_throttle (bucket_key, attempts, expires_at)
                VALUES (?,0,?) ON DUPLICATE KEY UPDATE bucket_key=bucket_key');
            $read = $this->db->prepare('SELECT attempts,expires_at FROM login_throttle WHERE bucket_key=? FOR UPDATE');
            $update = $this->db->prepare('UPDATE login_throttle SET attempts=?,expires_at=? WHERE bucket_key=?');

            foreach ($buckets as $key => $limit) {
                $init->bind_param('si', $key, $expires);
                $init->execute();
                $read->bind_param('s', $key);
                $read->execute();
                $state = $read->get_result()->fetch_assoc();
                $currentExpiry = (int) $state['expires_at'];
                $attempts = (int) $state['attempts'];
                if ($currentExpiry <= $now) {
                    $currentExpiry = $expires;
                    $attempts = 0;
                }
                if ($attempts >= $limit) {
                    $retryAfter = max($retryAfter, $currentExpiry - $now);
                } else {
                    $attempts++;
                    $update->bind_param('iis', $attempts, $currentExpiry, $key);
                    $update->execute();
                }
            }
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollback();
            throw $error;
        }

        if (random_int(1, 100) === 1) {
            try {
                $this->db->query('DELETE FROM login_throttle WHERE expires_at <= UNIX_TIMESTAMP() ORDER BY expires_at LIMIT 200');
            } catch (mysqli_sql_exception $error) {
                error_log('Flora login throttle cleanup: ' . $error->getCode());
            }
        }
        return $retryAfter;
    }

    public function resetAccount(string $email): void
    {
        $key = $this->accountKey($email);
        $stmt = $this->db->prepare('DELETE FROM login_throttle WHERE bucket_key=?');
        $stmt->bind_param('s', $key);
        $stmt->execute();
    }

    private function accountKey(string $email): string
    {
        return hash('sha256', 'account:' . $email);
    }
}
