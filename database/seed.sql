USE Tutu_marketplace;

START TRANSACTION;

-- Insert product categories
INSERT INTO categories
(category_name, category_desc)
VALUES
('Tote Bags', 'Locally designed tote bags');

-- Get category ID
SET @category_id = LAST_INSERT_ID();

-- INSERT ORI-ASLI
INSERT INTO products
(category_id, product_name, product_desc, product_price, is_customisable)
VALUES
(@category_id, 'Ori-Asli', 'Original Tote Bag Collection', 8.00, 1);

SET @ori_id = LAST_INSERT_ID();

-- INSERT Vari-Candy
INSERT INTO products
(category_id, product_name, product_desc, product_price, is_customisable)
VALUES
(@category_id, 'Vari-Candy', 'Colourful Tote Bag Collection', 12.00, 1);

SET @vari_id = LAST_INSERT_ID();

-- INSERT PRODUCT VARIANTS
INSERT INTO product_variants
(product_id, sku, colour, design, additional_price, stock_quantity)
VALUES 
(@ori_id, 'ORI-NAT-001', 'Natural', 'Original', 0.00, 30),
(@ori_id, 'ORI-BLK-002', 'Black', 'Original', 0.00, 20),
(@vari_id, 'VAR-PNK-001', 'Pink', 'Candy', 0.00, 25),
(@vari_id, 'VAR-BLU-002', 'BLUE', 'Candy', 0.00, 25),
(@vari_id, 'VAR-GRN-003', 'GREEN', 'Candy', 0.00, 20);

COMMIT;