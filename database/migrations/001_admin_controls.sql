USE Tutu_marketplace;

ALTER TABLE orders
    MODIFY order_status ENUM(
        'pending',
        'pending_payment',
        'confirmed',
        'processing',
        'shipped',
        'delivered',
        'completed',
        'cancelled',
        'failed'
    ) NOT NULL DEFAULT 'pending_payment';

UPDATE orders
SET order_status = 'pending_payment'
WHERE order_status = 'pending';

UPDATE orders
SET order_status = 'completed'
WHERE order_status IN ('shipped', 'delivered');

ALTER TABLE orders
    MODIFY order_status ENUM(
        'pending_payment',
        'confirmed',
        'processing',
        'completed',
        'cancelled',
        'failed'
    ) NOT NULL DEFAULT 'pending_payment';

CREATE TABLE IF NOT EXISTS audit_logs (
    audit_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_user_id INT UNSIGNED NOT NULL,
    action_type VARCHAR(60) NOT NULL,
    entity_type VARCHAR(40) NOT NULL,
    entity_id INT UNSIGNED NOT NULL,
    old_values TEXT,
    new_values TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_entity_created (entity_type, entity_id, created_at),
    INDEX idx_audit_admin_created (admin_user_id, created_at),
    FOREIGN KEY (admin_user_id)
        REFERENCES users(user_id)
        ON DELETE RESTRICT
) ENGINE=InnoDB;
