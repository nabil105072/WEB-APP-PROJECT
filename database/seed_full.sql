-- =============================================
-- TUTU MARKETPLACE — FULL 20-PRODUCT SEED
-- Compatible 100% with database/schema.sql
-- 4 Sarawak Craft Categories + 20 Products + Variants
-- =============================================

USE Tutu_marketplace;

START TRANSACTION;

-- 1. Insert 4 Core Product Categories
INSERT INTO categories (category_name, category_desc, category_status)
VALUES ('Customisable Tote Bags', 'Personalised canvas totes with custom names, cursive Tutu prints, and Sarawak motifs.', 'active')
ON DUPLICATE KEY UPDATE category_desc = VALUES(category_desc);
SELECT category_id INTO @cat_1 FROM categories WHERE category_name = 'Customisable Tote Bags';

INSERT INTO categories (category_name, category_desc, category_status)
VALUES ('Sarawak-Inspired Tote Bags', 'Original canvas totes celebrating Kenyalang hornbills, Pua Kumbu geometry, and Kuching landmarks.', 'active')
ON DUPLICATE KEY UPDATE category_desc = VALUES(category_desc);
SELECT category_id INTO @cat_2 FROM categories WHERE category_name = 'Sarawak-Inspired Tote Bags';

INSERT INTO categories (category_name, category_desc, category_status)
VALUES ('Locally Designed Accessories', 'Everyday carry charms, beaded lanyards, enamel pins, and stickers by Sarawakian creators.', 'active')
ON DUPLICATE KEY UPDATE category_desc = VALUES(category_desc);
SELECT category_id INTO @cat_3 FROM categories WHERE category_name = 'Locally Designed Accessories';

INSERT INTO categories (category_name, category_desc, category_status)
VALUES ('Sarawak Handicrafts', 'Handwoven Penan rattan bangles, Bidayuh bamboo keepsake boxes, and carved pepperwood crafts.', 'active')
ON DUPLICATE KEY UPDATE category_desc = VALUES(category_desc);
SELECT category_id INTO @cat_4 FROM categories WHERE category_name = 'Sarawak Handicrafts';

-- 2. Insert 20 Sarawak Craft Products & Active Variants
-- Product #1: Ori-Asli Cursive Canvas Tote
INSERT INTO products (category_id, product_name, product_desc, product_price, product_image, product_status, is_customisable)
VALUES (@cat_1, 'Ori-Asli Cursive Canvas Tote', 'ToteCharm.co''s signature minimalist everyday cotton canvas tote featuring the cursive Tutu emblem. Lightweight, durable, and ready for custom name or Sarawak motif printing.', 8.00, 'images/ori-asli.jpg', 'active', 1);
SET @prod_1 = LAST_INSERT_ID();
INSERT INTO product_variants (product_id, sku, colour, design, additional_price, stock_quantity, status_variant) VALUES
  (@prod_1, 'TUTU-ORI-01-ECRU', 'Natural Ecru', 'Original Cursive', 0.00, 14, 'active'),
  (@prod_1, 'TUTU-ORI-01-BLK',  'Classic Black', 'Original Cursive', 0.00, 10, 'active'),
  (@prod_1, 'TUTU-ORI-01-EMR',  'Rainforest Emerald', 'Original Cursive', 0.00, 9, 'active'),
  (@prod_1, 'TUTU-ORI-01-BLS',  'Tutu Blossom', 'Original Cursive', 0.00, 9, 'active');

-- Product #2: Vari-Candy Pop-Sarawak Tote
INSERT INTO products (category_id, product_name, product_desc, product_price, product_image, product_status, is_customisable)
VALUES (@cat_1, 'Vari-Candy Pop-Sarawak Tote', 'Expressive multi-coloured graphic canvas tote combining bold pop-culture artwork with playful Sarawak cultural icons. Reinforced shoulder straps for daily campus carry.', 12.00, 'images/vari-candy.jpg', 'active', 1);
SET @prod_2 = LAST_INSERT_ID();
INSERT INTO product_variants (product_id, sku, colour, design, additional_price, stock_quantity, status_variant) VALUES
  (@prod_2, 'TUTU-VAR-02-ECRU', 'Natural Ecru', 'Vari-Candy', 0.00, 14, 'active'),
  (@prod_2, 'TUTU-VAR-02-BLK',  'Classic Black', 'Vari-Candy', 0.00, 4, 'active'),
  (@prod_2, 'TUTU-VAR-02-EMR',  'Rainforest Emerald', 'Vari-Candy', 0.00, 4, 'active'),
  (@prod_2, 'TUTU-VAR-02-BLS',  'Tutu Blossom', 'Vari-Candy', 0.00, 6, 'active');

-- Product #3: Pua Kumbu Monogram Custom Tote
INSERT INTO products (category_id, product_name, product_desc, product_price, product_image, product_status, is_customisable)
VALUES (@cat_1, 'Pua Kumbu Monogram Custom Tote', 'Heavyweight 12oz unbleached cotton carryall framed with a woven Pua Kumbu geometric hem. Add your custom name or student society title in archival ink.', 16.50, 'images/monogram.jpg', 'active', 1);
SET @prod_3 = LAST_INSERT_ID();
INSERT INTO product_variants (product_id, sku, colour, design, additional_price, stock_quantity, status_variant) VALUES
  (@prod_3, 'TUTU-CUS-03-ECRU', 'Natural Ecru', 'Pua Kumbu', 0.00, 9, 'active'),
  (@prod_3, 'TUTU-CUS-03-BLK',  'Classic Black', 'Pua Kumbu', 0.00, 3, 'active'),
  (@prod_3, 'TUTU-CUS-03-EMR',  'Rainforest Emerald', 'Pua Kumbu', 0.00, 3, 'active'),
  (@prod_3, 'TUTU-CUS-03-BLS',  'Tutu Blossom', 'Pua Kumbu', 0.00, 4, 'active');

-- Product #4: Kenyalang Crest Custom Study Tote
INSERT INTO products (category_id, product_name, product_desc, product_price, product_image, product_status, is_customisable)
VALUES (@cat_1, 'Kenyalang Crest Custom Study Tote', 'Gusseted A4 laptop-friendly canvas tote featuring a minimalist Rhinoceros Hornbill line crest with space for personalised text underneath.', 15.00, 'images/crest.jpg', 'active', 1);
SET @prod_4 = LAST_INSERT_ID();
INSERT INTO product_variants (product_id, sku, colour, design, additional_price, stock_quantity, status_variant) VALUES
  (@prod_4, 'TUTU-CUS-04-ECRU', 'Natural Ecru', 'Kenyalang', 0.00, 7, 'active'),
  (@prod_4, 'TUTU-CUS-04-BLK',  'Classic Black', 'Kenyalang', 0.00, 2, 'active'),
  (@prod_4, 'TUTU-CUS-04-EMR',  'Rainforest Emerald', 'Kenyalang', 0.00, 2, 'active'),
  (@prod_4, 'TUTU-CUS-04-BLS',  'Tutu Blossom', 'Kenyalang', 0.00, 3, 'active');

-- Product #5: Noir Matte Custom Zip Tote
INSERT INTO products (category_id, product_name, product_desc, product_price, product_image, product_status, is_customisable)
VALUES (@cat_1, 'Noir Matte Custom Zip Tote', 'Jet-black 14oz canvas tote with top zip closure and inner pocket. Customisable in metallic gold or berry-pink lettering for a sleek studio look.', 18.00, 'images/noir.jpg', 'active', 1);
SET @prod_5 = LAST_INSERT_ID();
INSERT INTO product_variants (product_id, sku, colour, design, additional_price, stock_quantity, status_variant) VALUES
  (@prod_5, 'TUTU-CUS-05-ECRU', 'Natural Ecru', 'Noir Gold', 0.00, 2, 'active'),
  (@prod_5, 'TUTU-CUS-05-BLK',  'Classic Black', 'Noir Gold', 0.00, 0, 'active'),
  (@prod_5, 'TUTU-CUS-05-EMR',  'Rainforest Emerald', 'Noir Gold', 0.00, 0, 'active'),
  (@prod_5, 'TUTU-CUS-05-BLS',  'Tutu Blossom', 'Noir Gold', 0.00, 2, 'active');

-- Product #6: Kenyalang Sovereign Heritage Tote
INSERT INTO products (category_id, product_name, product_desc, product_price, product_image, product_status, is_customisable)
VALUES (@cat_2, 'Kenyalang Sovereign Heritage Tote', 'Screen-printed illustration of Sarawak''s majestic Rhinoceros Hornbill perched over rainforest ferns, crafted by an independent Kuching illustrator.', 19.90, 'images/kenyalang-tote.jpg', 'active', 0);
SET @prod_6 = LAST_INSERT_ID();
INSERT INTO product_variants (product_id, sku, colour, design, additional_price, stock_quantity, status_variant)
VALUES (@prod_6, 'SRW-TOT-06', 'Standard', 'Hornbill Art', 0.00, 22, 'active');

-- Product #7: Pua Kumbu Crimson Ikat Shopper
INSERT INTO products (category_id, product_name, product_desc, product_price, product_image, product_status, is_customisable)
VALUES (@cat_2, 'Pua Kumbu Crimson Ikat Shopper', 'Inspired by traditional Iban ceremonial textiles, this deep terracotta and ochre patterned canvas bag celebrates ancestral Sarawakian weaving geometry.', 22.00, 'images/pua-kumbu.jpg', 'active', 0);
SET @prod_7 = LAST_INSERT_ID();
INSERT INTO product_variants (product_id, sku, colour, design, additional_price, stock_quantity, status_variant)
VALUES (@prod_7, 'SRW-TOT-07', 'Standard', 'Ikat Weave', 0.00, 15, 'active');

-- Product #8: Kuching Waterfront Dusk Tote
INSERT INTO products (category_id, product_name, product_desc, product_price, product_image, product_status, is_customisable)
VALUES (@cat_2, 'Kuching Waterfront Dusk Tote', 'Architectural line-art print capturing the Darul Hana Bridge, Astana, and Sarawak River sampans at sunset on warm ecru cotton.', 18.50, 'images/waterfront.jpg', 'active', 0);
SET @prod_8 = LAST_INSERT_ID();
INSERT INTO product_variants (product_id, sku, colour, design, additional_price, stock_quantity, status_variant)
VALUES (@prod_8, 'SRW-TOT-08', 'Standard', 'Waterfront', 0.00, 17, 'active');

-- Product #9: Mount Santubong Mist Canvas Bag
INSERT INTO products (category_id, product_name, product_desc, product_price, product_image, product_status, is_customisable)
VALUES (@cat_2, 'Mount Santubong Mist Canvas Bag', 'Botanical and coastal folklore print depicting Gunung Santubong shrouded in morning clouds with native pitcher plants along the base.', 20.00, 'images/santubong.jpg', 'active', 0);
SET @prod_9 = LAST_INSERT_ID();
INSERT INTO product_variants (product_id, sku, colour, design, additional_price, stock_quantity, status_variant)
VALUES (@prod_9, 'SRW-TOT-09', 'Standard', 'Santubong', 0.00, 11, 'active');

-- Product #10: Sarawak Laksa & Kolo Mee Foodie Tote
INSERT INTO products (category_id, product_name, product_desc, product_price, product_image, product_status, is_customisable)
VALUES (@cat_2, 'Sarawak Laksa & Kolo Mee Foodie Tote', 'Playful hand-drawn culinary tribute to Kuching''s beloved breakfast bowls—complete with lime, sambal, and chopsticks motifs.', 16.00, 'images/laksa.jpg', 'active', 0);
SET @prod_10 = LAST_INSERT_ID();
INSERT INTO product_variants (product_id, sku, colour, design, additional_price, stock_quantity, status_variant)
VALUES (@prod_10, 'SRW-TOT-10', 'Standard', 'Sarawak Laksa', 0.00, 0, 'active');

-- Product #11: Orang Ulu Seed-Bead Lanyard
INSERT INTO products (category_id, product_name, product_desc, product_price, product_image, product_status, is_customisable)
VALUES (@cat_3, 'Orang Ulu Seed-Bead Lanyard', 'Hand-strung glass seed-bead lanyard featuring traditional Kayan-Kenyah spiral motifs in emerald, ochre, and crimson with a brass swivel clasp.', 14.50, 'images/bead-lanyard.jpg', 'active', 0);
SET @prod_11 = LAST_INSERT_ID();
INSERT INTO product_variants (product_id, sku, colour, design, additional_price, stock_quantity, status_variant)
VALUES (@prod_11, 'ACC-SRW-11', 'Standard', 'Seed Beads', 0.00, 18, 'active');

-- Product #12: Kenyalang & Rafflesia Enamel Pin Duo
INSERT INTO products (category_id, product_name, product_desc, product_price, product_image, product_status, is_customisable)
VALUES (@cat_3, 'Kenyalang & Rafflesia Enamel Pin Duo', 'Hard-enamel gold-plated lapel and tote pins featuring the Sarawak Hornbill and Borneo Rafflesia bloom with secure rubber clutches.', 9.50, 'images/enamel.jpg', 'active', 0);
SET @prod_12 = LAST_INSERT_ID();
INSERT INTO product_variants (product_id, sku, colour, design, additional_price, stock_quantity, status_variant)
VALUES (@prod_12, 'ACC-SRW-12', 'Standard', 'Enamel Pins', 0.00, 35, 'active');

-- Product #13: Borneo Culture Matte Sticker Pack (8 pcs)
INSERT INTO products (category_id, product_name, product_desc, product_price, product_image, product_status, is_customisable)
VALUES (@cat_3, 'Borneo Culture Matte Sticker Pack (8 pcs)', 'Weatherproof die-cut vinyl stickers illustrating Sarawak pepper vines, hornbills, sampans, and local Sarawakian phrases for laptops and tumblers.', 5.00, 'images/sticker.jpg', 'active', 0);
SET @prod_13 = LAST_INSERT_ID();
INSERT INTO product_variants (product_id, sku, colour, design, additional_price, stock_quantity, status_variant)
VALUES (@prod_13, 'ACC-SRW-13', 'Standard', 'Sticker Pack', 0.00, 60, 'active');

-- Product #14: Mini Pua Kumbu Zip Coin Pouch
INSERT INTO products (category_id, product_name, product_desc, product_price, product_image, product_status, is_customisable)
VALUES (@cat_3, 'Mini Pua Kumbu Zip Coin Pouch', 'Compact lined canvas pouch printed with Iban woven motifs—ideal for student matric cards, earbuds, and loose change.', 7.50, 'images/pouch.jpg', 'active', 0);
SET @prod_14 = LAST_INSERT_ID();
INSERT INTO product_variants (product_id, sku, colour, design, additional_price, stock_quantity, status_variant)
VALUES (@prod_14, 'ACC-SRW-14', 'Standard', 'Coin Pouch', 0.00, 26, 'active');

-- Product #15: Woven Bemban Tassel Bag Charm
INSERT INTO products (category_id, product_name, product_desc, product_price, product_image, product_status, is_customisable)
VALUES (@cat_3, 'Woven Bemban Tassel Bag Charm', 'Hand-braided natural reed tassel accented with wooden beads to clip onto your Ori-Asli or Vari-Candy tote handle.', 6.50, 'images/charm.jpg', 'active', 0);
SET @prod_15 = LAST_INSERT_ID();
INSERT INTO product_variants (product_id, sku, colour, design, additional_price, stock_quantity, status_variant)
VALUES (@prod_15, 'ACC-SRW-15', 'Standard', 'Bag Charm', 0.00, 24, 'active');

-- Product #16: Penan Handwoven Rattan Bangle
INSERT INTO products (category_id, product_name, product_desc, product_price, product_image, product_status, is_customisable)
VALUES (@cat_4, 'Penan Handwoven Rattan Bangle', 'Finely plaited natural rattan wrist bangle dyed with traditional jungle root pigments by Penan artisans from Ulu Baram.', 15.00, 'images/rattan.jpg', 'active', 0);
SET @prod_16 = LAST_INSERT_ID();
INSERT INTO product_variants (product_id, sku, colour, design, additional_price, stock_quantity, status_variant)
VALUES (@prod_16, 'HND-SRW-16', 'Standard', 'Rattan Weave', 0.00, 13, 'active');

-- Product #17: Bidayuh Bamboo Keepsake Box
INSERT INTO products (category_id, product_name, product_desc, product_price, product_image, product_status, is_customisable)
VALUES (@cat_4, 'Bidayuh Bamboo Keepsake Box', 'Hand-etched split-bamboo trinket box sealed with natural beeswax, showcasing traditional Bidayuh geometric border carvings.', 24.00, 'images/box.jpg', 'active', 0);
SET @prod_17 = LAST_INSERT_ID();
INSERT INTO product_variants (product_id, sku, colour, design, additional_price, stock_quantity, status_variant)
VALUES (@prod_17, 'HND-SRW-17', 'Standard', 'Bamboo Craft', 0.00, 9, 'active');

-- Product #18: Sarawak Pepperwood Coaster Set (4 pcs)
INSERT INTO products (category_id, product_name, product_desc, product_price, product_image, product_status, is_customisable)
VALUES (@cat_4, 'Sarawak Pepperwood Coaster Set (4 pcs)', 'Sustainably harvested Sarawakian hardwood coasters laser-engraved with four distinct Borneo tribal shield emblems.', 21.50, 'images/coaster.jpg', 'active', 0);
SET @prod_18 = LAST_INSERT_ID();
INSERT INTO product_variants (product_id, sku, colour, design, additional_price, stock_quantity, status_variant)
VALUES (@prod_18, 'HND-SRW-18', 'Standard', 'Wood Coasters', 0.00, 16, 'active');

-- Product #19: Hand-Carved Kenyalang Wood Keychain
INSERT INTO products (category_id, product_name, product_desc, product_price, product_image, product_status, is_customisable)
VALUES (@cat_4, 'Hand-Carved Kenyalang Wood Keychain', 'Miniature alstonia wood hornbill figurine hand-painted in traditional red, black, and ivory tones by Sarawakian woodcarvers.', 12.50, 'images/keychain.jpg', 'active', 0);
SET @prod_19 = LAST_INSERT_ID();
INSERT INTO product_variants (product_id, sku, colour, design, additional_price, stock_quantity, status_variant)
VALUES (@prod_19, 'HND-SRW-19', 'Standard', 'Wood Hornbill', 0.00, 3, 'active');

-- Product #20: Iban Bemban Woven Page Bookmark
INSERT INTO products (category_id, product_name, product_desc, product_price, product_image, product_status, is_customisable)
VALUES (@cat_4, 'Iban Bemban Woven Page Bookmark', 'Delicate hand-plaited bemban reed bookmark finished with a cotton thread tassel, celebrating Sarawak''s living basketry heritage.', 8.50, 'images/bookmark.jpg', 'active', 0);
SET @prod_20 = LAST_INSERT_ID();
INSERT INTO product_variants (product_id, sku, colour, design, additional_price, stock_quantity, status_variant)
VALUES (@prod_20, 'HND-SRW-20', 'Standard', 'Reed Bookmark', 0.00, 31, 'active');

COMMIT;
