-- =============================================
-- TUTU MARKETPLACE
-- E-Commerce System
-- =============================================

CREATE DATABASE IF NOT EXISTS Tutu_marketplace
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE Tutu_marketplace;


-- =============================================
-- 1. USERS
-- =============================================

CREATE TABLE users (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_name VARCHAR(100) NOT NULL,
    user_email VARCHAR(255) NOT NULL UNIQUE,
    user_contact VARCHAR(20),
    user_role ENUM('customer', 'admin')
        NOT NULL DEFAULT 'customer',
    user_status ENUM('active', 'inactive')
        NOT NULL DEFAULT 'active',
    user_password_hash VARCHAR(255) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- =============================================
-- 2. ADDRESSES
-- =============================================

CREATE TABLE addresses (
    address_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    recipient_name VARCHAR(100) NOT NULL,
    recipient_phone VARCHAR(20) NOT NULL,
    address_line_1 VARCHAR(255) NOT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(100) NOT NULL,
    is_default BOOLEAN NOT NULL DEFAULT FALSE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    postcode VARCHAR(10) NOT NULL,
    country VARCHAR(100) NOT NULL DEFAULT 'Malaysia',

    FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE CASCADE
) ENGINE=InnoDB;


-- =============================================
-- 3. CATEGORIES
-- =============================================

CREATE TABLE categories (
    category_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE,
    category_desc TEXT,
    category_status ENUM('active', 'inactive')
        NOT NULL DEFAULT 'active',
    category_createdat DATETIME DEFAULT CURRENT_TIMESTAMP         
) ENGINE=InnoDB;


-- =============================================
-- 4. PRODUCTS
-- =============================================

CREATE TABLE products (
    product_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    product_name VARCHAR(150) NOT NULL,
    product_desc TEXT,
    product_price DECIMAL(10,2) NOT NULL,
    product_image VARCHAR(255),
    product_status ENUM('active', 'inactive')
        NOT NULL DEFAULT 'active',
    procreated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    proupdated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    is_customisable BOOLEAN NOT NULL DEFAULT FALSE,

    CHECK (product_price >= 0),

    FOREIGN KEY (category_id)
        REFERENCES categories(category_id)
        ON DELETE RESTRICT
) ENGINE=InnoDB;


-- =============================================
-- 5. PRODUCT VARIANTS
-- =============================================

CREATE TABLE product_variants (
    variant_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    sku VARCHAR(100) NOT NULL UNIQUE,
    colour VARCHAR(50),
    design VARCHAR(100),
    additional_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    stock_quantity INT UNSIGNED NOT NULL DEFAULT 0,
    status_variant ENUM('active', 'inactive')
        NOT NULL DEFAULT 'active',
    pvariants_createdat DATETIME DEFAULT CURRENT_TIMESTAMP,
    pvariants_updatedat DATETIME DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CHECK (additional_price >= 0),

    FOREIGN KEY (product_id)
        REFERENCES products(product_id)
        ON DELETE RESTRICT
) ENGINE=InnoDB;


-- =============================================
-- 6. CUSTOMISATIONS
-- =============================================

CREATE TABLE customisations (
    customisation_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    variant_id INT UNSIGNED NOT NULL,
    custom_text VARCHAR(255),
    artwork_path VARCHAR(255),
    customisation_notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    additional_charge DECIMAL(10,2) NOT NULL DEFAULT 0.00,

    CHECK (additional_charge >= 0),

    FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE RESTRICT,

    FOREIGN KEY (variant_id)
        REFERENCES product_variants(variant_id)
        ON DELETE RESTRICT
) ENGINE=InnoDB;


-- =============================================
-- 7. CARTS
-- =============================================

CREATE TABLE carts (
    cart_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE,
    cartcreated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    cartupdated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
       REFERENCES users(user_id)
       ON DELETE CASCADE    
) ENGINE=InnoDB;


-- =============================================
-- 8. CART ITEMS
-- =============================================

CREATE TABLE cart_items (
    citem_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cart_id INT UNSIGNED NOT NULL,
    customisation_id INT UNSIGNED DEFAULT NULL,
    variant_id INT UNSIGNED NOT NULL,

    customisation_key INT UNSIGNED
        GENERATED ALWAYS AS (
            IFNULL(customisation_id, 0)
        ) STORED,

    quantity_citems INT UNSIGNED NOT NULL DEFAULT 1,

    CHECK (quantity_citems > 0),

    UNIQUE KEY uq_cart_item (
        cart_id,
        variant_id,
        customisation_key
    ),

    FOREIGN KEY (cart_id)
        REFERENCES carts(cart_id)
        ON DELETE CASCADE,

    FOREIGN KEY (customisation_id)
        REFERENCES customisations(customisation_id)
        ON DELETE RESTRICT,

    FOREIGN KEY (variant_id)
        REFERENCES product_variants(variant_id)
        ON DELETE RESTRICT
) ENGINE=InnoDB;


-- =============================================
-- 9. ORDERS
-- =============================================

CREATE TABLE orders (
    order_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    order_num VARCHAR(50) NOT NULL UNIQUE,
    recipient_name VARCHAR(100) NOT NULL,
    recipient_contact VARCHAR(20) NOT NULL,
    recipient_address TEXT NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    delivery_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,

    order_status ENUM(
        'pending_payment',
        'confirmed',
        'processing',
        'completed',
        'cancelled',
        'failed'
    ) NOT NULL DEFAULT 'pending_payment',

    order_createdat DATETIME DEFAULT CURRENT_TIMESTAMP,
    order_updatedat DATETIME DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CHECK (subtotal >= 0),
    CHECK (delivery_fee >= 0),
    CHECK (total_amount = subtotal + delivery_fee),

    FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE RESTRICT
) ENGINE=InnoDB;


-- =============================================
-- 10. ORDER ITEMS
-- =============================================

CREATE TABLE order_items (
    order_item_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    customisation_id INT UNSIGNED DEFAULT NULL,
    variant_id INT UNSIGNED NOT NULL,
    product_name VARCHAR(150) NOT NULL,
    variant TEXT,
    customisation TEXT,
    unit_price DECIMAL(10,2) NOT NULL,
    customisation_charge DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    quantity INT UNSIGNED NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,

    CHECK (quantity > 0),
    CHECK (unit_price >= 0),
    CHECK (customisation_charge >= 0),
    CHECK (
        subtotal = (unit_price + customisation_charge) * quantity
    ),

    FOREIGN KEY (order_id)
        REFERENCES orders(order_id)
        ON DELETE RESTRICT,

    FOREIGN KEY (customisation_id)
        REFERENCES customisations(customisation_id)
        ON DELETE SET NULL,

    FOREIGN KEY (variant_id)
        REFERENCES product_variants(variant_id)
        ON DELETE RESTRICT
) ENGINE=InnoDB;


-- =============================================
-- 11. PAYMENTS
-- =============================================

CREATE TABLE payments (
    payment_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    payment_reference VARCHAR(100) NOT NULL UNIQUE,
    payment_method VARCHAR(50) NOT NULL,
    payment_amount DECIMAL(10,2) NOT NULL,

    payment_status ENUM(
        'pending',
        'successful',
        'failed',
        'refunded'
    ) NOT NULL DEFAULT 'pending',

    payment_paid_at DATETIME DEFAULT NULL,
    payments_createdat DATETIME DEFAULT CURRENT_TIMESTAMP,

    CHECK (payment_amount >= 0),

    FOREIGN KEY (order_id)
        REFERENCES orders(order_id)
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =============================================
-- 12. ADMINISTRATOR AUDIT LOGS
-- =============================================

CREATE TABLE audit_logs (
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


