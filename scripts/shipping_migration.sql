-- Chạy trên database flora hiện tại, không import lại SQL mẫu.
ALTER TABLE users DROP CONSTRAINT IF EXISTS chk_users_role;
ALTER TABLE users ADD CONSTRAINT chk_users_role CHECK (role IN ('admin','staff','customer','carrier'));
CREATE TABLE IF NOT EXISTS shipments (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 order_id INT UNSIGNED NOT NULL UNIQUE,
 tracking_code VARCHAR(40) NOT NULL UNIQUE,
 status VARCHAR(20) NOT NULL DEFAULT 'waiting',
 carrier_id INT UNSIGNED NULL,
 sender_name VARCHAR(100) NOT NULL,
 sender_phone VARCHAR(20) NOT NULL,
 sender_address VARCHAR(500) NOT NULL,
 print_opened_at DATETIME NULL,
 picked_up_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(order_id) REFERENCES orders(id),
 FOREIGN KEY(carrier_id) REFERENCES users(id),
 CHECK(status IN ('waiting','shipping','delivered','failed','returned','cancelled'))
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS shipment_events (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 shipment_id INT UNSIGNED NOT NULL,
 status VARCHAR(20) NOT NULL,
 note VARCHAR(500) NOT NULL,
 actor_id INT UNSIGNED NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(shipment_id) REFERENCES shipments(id),
 FOREIGN KEY(actor_id) REFERENCES users(id)
) ENGINE=InnoDB;
