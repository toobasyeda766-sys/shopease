CREATE DATABASE IF NOT EXISTS shopease_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE shopease_db;

CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_id INT UNSIGNED NOT NULL,
    name VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(10, 2) UNSIGNED NOT NULL,
    image VARCHAR(255) NOT NULL,
    stock INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_products_category_name (category_id, name),
    CONSTRAINT fk_products_category
        FOREIGN KEY (category_id) REFERENCES categories (id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_images (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    product_id INT UNSIGNED NOT NULL,
    image VARCHAR(255) NOT NULL,
    alt_text VARCHAR(255) NOT NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    attribution VARCHAR(255) NULL,
    source_url VARCHAR(500) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_product_images_product_image (product_id, image),
    KEY idx_product_images_gallery (product_id, sort_order, id),
    CONSTRAINT fk_product_images_product
        FOREIGN KEY (product_id) REFERENCES products (id)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(254) NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NULL,
    address TEXT NULL,
    role VARCHAR(30) NOT NULL DEFAULT 'customer',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Academic demo administrator.
-- Login: admin@shopease.test / Admin@123
INSERT INTO users (name, email, password, role)
VALUES (
    'ShopEase Admin',
    'admin@shopease.test',
    '$2y$12$GWpJg/FiC95wdrzcLvla0.LwAj.5p/77/znMN70GAY3Q7rCPVWqSy',
    'admin'
)
ON DUPLICATE KEY UPDATE
    password = VALUES(password),
    role = 'admin';

CREATE TABLE IF NOT EXISTS cart (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cart_user (user_id),
    CONSTRAINT fk_cart_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cart_items (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    cart_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cart_item_product (cart_id, product_id),
    CONSTRAINT fk_cart_items_cart
        FOREIGN KEY (cart_id) REFERENCES cart (id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT fk_cart_items_product
        FOREIGN KEY (product_id) REFERENCES products (id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    shipping_name VARCHAR(150) NOT NULL DEFAULT '',
    shipping_email VARCHAR(254) NOT NULL DEFAULT '',
    shipping_phone VARCHAR(20) NOT NULL DEFAULT '',
    shipping_address TEXT NOT NULL,
    total_amount DECIMAL(10, 2) UNSIGNED NOT NULL DEFAULT 0.00,
    status VARCHAR(30) NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_orders_user (user_id),
    CONSTRAINT fk_orders_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS shipping_name VARCHAR(150) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS shipping_email VARCHAR(254) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS shipping_phone VARCHAR(20) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS shipping_address TEXT NOT NULL;

CREATE TABLE IF NOT EXISTS order_items (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    product_name VARCHAR(150) NOT NULL,
    unit_price DECIMAL(10, 2) UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    KEY idx_order_items_order (order_id),
    CONSTRAINT fk_order_items_order
        FOREIGN KEY (order_id) REFERENCES orders (id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT fk_order_items_product
        FOREIGN KEY (product_id) REFERENCES products (id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id INT UNSIGNED NOT NULL,
    amount DECIMAL(10, 2) UNSIGNED NOT NULL,
    currency CHAR(3) NOT NULL DEFAULT 'PKR',
    payment_method VARCHAR(50) NOT NULL,
    transaction_reference VARCHAR(255) NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_payments_order (order_id),
    CONSTRAINT fk_payments_order
        FOREIGN KEY (order_id) REFERENCES orders (id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO categories (name, description) VALUES
    ('Electronics', 'Electronic gadgets and devices'),
    ('Fashion', 'Clothing and fashion accessories'),
    ('Home Appliances', 'Products for your home'),
    ('Beauty', 'Beauty and skincare products'),
    ('Sports', 'Sports and fitness products')
ON DUPLICATE KEY UPDATE description = VALUES(description);

INSERT INTO products (category_id, name, description, price, image, stock)
SELECT
    categories.id,
    sample_products.name,
    sample_products.description,
    sample_products.price,
    CASE
        WHEN sample_products.name = 'Adjustable Cycling Helmet'
            THEN 'adjustable_cycling_helmet_rockbros.png'
        ELSE CONCAT(
            'gallery_',
            LOWER(REPLACE(REPLACE(REPLACE(sample_products.name, ' ', '_'), '-', '_'), ',', '_')),
            '_2.jpg'
        )
    END,
    sample_products.stock
FROM (
    SELECT 'Electronics' AS category_name, 'Wireless Headphones' AS name,
        'High quality wireless headphones' AS description, 3500.00 AS price,
        '61_wireless_headphones.jpg' AS image, 20 AS stock
    UNION ALL SELECT 'Electronics', 'Smart Watch',
        'Modern smartwatch with fitness tracking', 5500.00, '60_smart_watch.jpg', 15
    UNION ALL SELECT 'Fashion', 'Mens T-Shirt',
        'Comfortable cotton T-shirt', 1500.00, '59_mens_t_shirt.jpg', 30
    UNION ALL SELECT 'Fashion', 'Ladies Handbag',
        'Stylish handbag for women', 2800.00, '58_ladies_handbag.jpg', 12
    UNION ALL SELECT 'Home Appliances', 'Electric Kettle',
        'Fast boiling electric kettle', 2500.00, '57_electric_kettle.jpg', 10
    UNION ALL SELECT 'Beauty', 'Skin Care Kit',
        'Daily skin care products', 2200.00, '56_skin_care_kit.jpg', 18
    UNION ALL SELECT 'Electronics', 'Bluetooth Speaker',
        'Portable wireless speaker with clear everyday sound', 4200.00, '55_bluetooth_speaker.jpg', 16
    UNION ALL SELECT 'Electronics', '20,000mAh Power Bank',
        'High-capacity portable charger for phones and small devices', 3800.00, '54_20_000mah_power_bank.jpg', 22
    UNION ALL SELECT 'Electronics', 'USB-C Fast Charger',
        'Compact fast wall charger for compatible devices', 1800.00, '53_usb_c_fast_charger.jpg', 30
    UNION ALL SELECT 'Electronics', 'Gaming Mouse',
        'Comfortable optical mouse for gaming and daily use', 2400.00, '52_gaming_mouse.jpg', 14
    UNION ALL SELECT 'Electronics', 'Mechanical Keyboard',
        'Durable keyboard with responsive mechanical-style keys', 6500.00, '51_mechanical_keyboard.jpg', 9
    UNION ALL SELECT 'Electronics', 'Adjustable Laptop Stand',
        'Foldable stand to raise a laptop to a comfortable viewing height', 3200.00, '50_adjustable_laptop_stand.jpg', 12
    UNION ALL SELECT 'Electronics', 'Wireless Mouse',
        'Portable wireless mouse with a compact ergonomic design', 1600.00, '49_wireless_mouse.jpg', 25
    UNION ALL SELECT 'Electronics', 'Four-Port USB-C Hub',
        'Multiport hub for connecting everyday USB accessories', 2900.00, '48_four_port_usb_c_hub.jpg', 13
    UNION ALL SELECT 'Electronics', 'Bluetooth Earbuds',
        'Lightweight wireless earbuds for calls and music', 4600.00, '47_bluetooth_earbuds.jpg', 18
    UNION ALL SELECT 'Electronics', '32GB USB Flash Drive',
        'Portable storage for documents, photos, and media', 900.00, '46_32gb_usb_flash_drive.jpg', 35
    UNION ALL SELECT 'Electronics', 'Adjustable Phone Tripod',
        'Compact tabletop tripod for hands-free phone use', 2100.00, '45_adjustable_phone_tripod.jpg', 11
    UNION ALL SELECT 'Fashion', 'Classic Denim Jeans',
        'Everyday denim jeans with a comfortable straight fit', 3200.00, '44_classic_denim_jeans.jpg', 20
    UNION ALL SELECT 'Fashion', 'Casual Sneakers',
        'Lightweight sneakers for daily walks and casual outfits', 4800.00, '43_casual_sneakers.jpg', 14
    UNION ALL SELECT 'Fashion', 'Cotton Pullover Hoodie',
        'Soft cotton-blend hoodie for cool days', 3500.00, '42_cotton_pullover_hoodie.jpg', 17
    UNION ALL SELECT 'Fashion', 'Classic Sunglasses',
        'Everyday sunglasses with a lightweight frame', 1900.00, '41_classic_sunglasses.jpg', 23
    UNION ALL SELECT 'Fashion', 'Leather-Style Wallet',
        'Slim everyday wallet with multiple card slots', 1400.00, '40_leather_style_wallet.jpg', 19
    UNION ALL SELECT 'Fashion', 'Canvas Day Backpack',
        'Versatile backpack with room for daily essentials', 3900.00, '39_canvas_day_backpack.jpg', 12
    UNION ALL SELECT 'Fashion', 'Soft Woven Scarf',
        'Lightweight scarf for a simple seasonal layer', 1250.00, '38_soft_woven_scarf.jpg', 16
    UNION ALL SELECT 'Fashion', 'Minimal Analog Watch',
        'Classic analog wristwatch with a simple everyday design', 4200.00, '37_minimal_analog_watch.jpg', 10
    UNION ALL SELECT 'Fashion', 'Everyday Polo Shirt',
        'Breathable polo shirt for casual and smart-casual wear', 1850.00, '36_everyday_polo_shirt.jpg', 24
    UNION ALL SELECT 'Fashion', 'Adjustable Sports Cap',
        'Lightweight cap with an adjustable back strap', 950.00, '35_adjustable_sports_cap.jpg', 21
    UNION ALL SELECT 'Fashion', 'Classic Casual Belt',
        'Adjustable belt for everyday outfits', 1150.00, '34_classic_casual_belt.jpg', 18
    UNION ALL SELECT 'Home Appliances', 'Multi-Speed Blender',
        'Countertop blender for smoothies and everyday kitchen prep', 5200.00, '33_multi_speed_blender.jpg', 10
    UNION ALL SELECT 'Home Appliances', 'Two-Slice Toaster',
        'Compact toaster with adjustable browning settings', 3600.00, '32_two_slice_toaster.jpg', 11
    UNION ALL SELECT 'Home Appliances', 'Electric Rice Cooker',
        'Convenient rice cooker with a keep-warm function', 5900.00, '31_electric_rice_cooker.jpg', 8
    UNION ALL SELECT 'Home Appliances', 'Portable Table Fan',
        'Compact fan with adjustable tilt for desk or bedside use', 3100.00, '30_portable_table_fan.jpg', 13
    UNION ALL SELECT 'Home Appliances', 'LED Bulb 9W',
        'Energy-saving LED bulb for everyday home lighting', 350.00, '29_led_bulb_9w.jpg', 50
    UNION ALL SELECT 'Home Appliances', 'Two-Tier Desk Organizer',
        'Simple organizer for stationery and small desk essentials', 1250.00, '28_two_tier_desk_organizer.jpg', 15
    UNION ALL SELECT 'Home Appliances', 'Nonstick Frying Pan',
        'Everyday frying pan with a nonstick cooking surface', 2200.00, '27_nonstick_frying_pan.jpg', 12
    UNION ALL SELECT 'Home Appliances', 'Stainless Steel Water Bottle',
        'Reusable bottle for carrying drinks at home or on the go', 950.00, '26_stainless_steel_water_bottle.jpg', 26
    UNION ALL SELECT 'Home Appliances', 'Food Storage Container Set',
        'Reusable containers for storing pantry and meal-prep items', 1750.00, '25_food_storage_container_set.jpg', 18
    UNION ALL SELECT 'Home Appliances', 'Digital Kitchen Scale',
        'Compact digital scale for measuring cooking ingredients', 2100.00, '24_digital_kitchen_scale.jpg', 9
    UNION ALL SELECT 'Home Appliances', 'Cotton Bedsheet Set',
        'Comfortable cotton-blend bedsheet set for everyday use', 3400.00, '23_cotton_bedsheet_set.jpg', 7
    UNION ALL SELECT 'Beauty', 'Daily Sunscreen SPF 50',
        'Broad-spectrum daily sunscreen for face and body', 1450.00, '22_daily_sunscreen_spf_50.jpg', 20
    UNION ALL SELECT 'Beauty', 'Hydrating Moisturizer',
        'Lightweight moisturizer for a comfortable daily skincare routine', 1250.00, '21_hydrating_moisturizer.jpg', 17
    UNION ALL SELECT 'Beauty', 'Gentle Face Cleanser',
        'Mild daily cleanser for removing dirt and excess oil', 950.00, '20_gentle_face_cleanser.jpg', 22
    UNION ALL SELECT 'Beauty', 'Nourishing Shampoo',
        'Everyday shampoo for a clean and refreshed feel', 850.00, '19_nourishing_shampoo.jpg', 19
    UNION ALL SELECT 'Beauty', 'Daily Hair Conditioner',
        'Smooth-feel conditioner for regular hair care', 900.00, '18_daily_hair_conditioner.jpg', 15
    UNION ALL SELECT 'Beauty', 'Lightweight Hair Oil',
        'Hair oil for a simple weekly grooming routine', 780.00, '17_lightweight_hair_oil.jpg', 14
    UNION ALL SELECT 'Beauty', 'Moisturizing Lip Balm',
        'Pocket-size lip balm for everyday moisture', 320.00, '16_moisturizing_lip_balm.jpg', 30
    UNION ALL SELECT 'Beauty', 'Nourishing Body Lotion',
        'Daily body lotion with a light, comfortable feel', 1100.00, '15_nourishing_body_lotion.jpg', 16
    UNION ALL SELECT 'Beauty', 'Makeup Brush Set',
        'Everyday brush set for basic makeup application', 1650.00, '14_makeup_brush_set.jpg', 8
    UNION ALL SELECT 'Beauty', 'Vitamin C Face Serum',
        'Lightweight facial serum for a simple skincare routine', 1850.00, '13_vitamin_c_face_serum.jpg', 12
    UNION ALL SELECT 'Beauty', 'Soothing Hand Cream',
        'Compact hand cream for daily use at home or on the go', 480.00, '12_soothing_hand_cream.jpg', 21
    UNION ALL SELECT 'Sports', 'Non-Slip Yoga Mat',
        'Cushioned exercise mat for stretching and home workouts', 2300.00, '11_non_slip_yoga_mat.jpg', 14
    UNION ALL SELECT 'Sports', '5kg Dumbbell Pair',
        'Pair of hand weights for strength training at home', 4200.00, '10_5kg_dumbbell_pair.jpg', 8
    UNION ALL SELECT 'Sports', 'Resistance Band Set',
        'Set of resistance bands for varied home exercises', 1350.00, '09_resistance_band_set.jpg', 20
    UNION ALL SELECT 'Sports', 'Adjustable Skipping Rope',
        'Lightweight jump rope with adjustable cable length', 650.00, '08_adjustable_skipping_rope.jpg', 25
    UNION ALL SELECT 'Sports', 'Training Football',
        'Durable football for casual practice and recreation', 1900.00, '07_training_football.jpg', 11
    UNION ALL SELECT 'Sports', 'Outdoor Basketball',
        'Textured basketball for outdoor play and practice', 2400.00, '06_outdoor_basketball.jpg', 9
    UNION ALL SELECT 'Sports', 'Practice Cricket Bat',
        'Lightweight cricket bat for casual practice sessions', 2800.00, '05_practice_cricket_bat.jpg', 7
    UNION ALL SELECT 'Sports', 'Sports Sipper Bottle',
        'Reusable sports bottle with a convenient flip-top lid', 700.00, '04_sports_sipper_bottle.jpg', 22
    UNION ALL SELECT 'Sports', 'Training Gym Gloves',
        'Comfortable workout gloves for grip during training', 1100.00, '03_training_gym_gloves.jpg', 13
    UNION ALL SELECT 'Sports', 'Recreational Badminton Racket',
        'Lightweight racket for casual badminton games', 1750.00, '02_recreational_badminton_racket.jpg', 10
    UNION ALL SELECT 'Sports', 'Adjustable Cycling Helmet',
        'Lightweight adjustable helmet for recreational cycling', 3600.00, '01_adjustable_cycling_helmet.jpg', 6
) AS sample_products
INNER JOIN categories ON categories.name = sample_products.category_name
ON DUPLICATE KEY UPDATE
    description = VALUES(description),
    price = VALUES(price),
    image = VALUES(image),
    stock = VALUES(stock);

DELETE product_images
FROM product_images
INNER JOIN products ON products.id = product_images.product_id
WHERE (
    products.name = 'Adjustable Cycling Helmet'
    AND product_images.image = 'adjustable_cycling_helmet_rockbros.png'
) OR (
    products.name <> 'Adjustable Cycling Helmet'
    AND product_images.attribution = 'Photo via Pexels'
    AND LEFT(product_images.image, 8) = 'gallery_'
);

INSERT INTO product_images (product_id, image, alt_text, sort_order, attribution, source_url)
SELECT
    products.id,
    gallery_images.image,
    gallery_images.alt_text,
    gallery_images.sort_order,
    gallery_images.attribution,
    gallery_images.source_url
FROM (
    SELECT 'Adjustable Cycling Helmet' AS product_name,
        'adjustable_cycling_helmet_rockbros.png' AS image,
        'Rockbros matte black and red cycling helmet' AS alt_text,
        0 AS sort_order, NULL AS attribution, NULL AS source_url
    UNION ALL SELECT 'Adjustable Cycling Helmet',
        'adjustable_cycling_helmet_pexels_5789228.jpg',
        'Cyclist wearing a helmet', 1,
        'Photo by Asep Saeful Bahri on Pexels',
        'https://www.pexels.com/photo/cyclist-wearing-a-helmet-5789228/'
    UNION ALL SELECT 'Adjustable Cycling Helmet',
        'adjustable_cycling_helmet_pexels_12956080.jpg',
        'Bicycle helmets displayed on bicycle handlebars', 2,
        'Photo via Pexels',
        'https://www.pexels.com/photo/cycling-helmets-on-bicycle-handles-12956080/'
) AS gallery_images
INNER JOIN products ON products.name = gallery_images.product_name
INNER JOIN categories ON categories.id = products.category_id
    AND categories.name = 'Sports'
ON DUPLICATE KEY UPDATE
    alt_text = VALUES(alt_text),
    sort_order = VALUES(sort_order),
    attribution = VALUES(attribution),
    source_url = VALUES(source_url);

INSERT INTO product_images (product_id, image, alt_text, sort_order, attribution, source_url)
SELECT
    products.id,
    CONCAT(
        'gallery_',
        LOWER(REPLACE(REPLACE(REPLACE(products.name, ' ', '_'), '-', '_'), ',', '_')),
        '_',
        gallery_views.image_number,
        '.jpg'
    ),
    CASE
        WHEN gallery_views.sort_order = 0 THEN products.name
        ELSE CONCAT(products.name, ' alternate product view')
    END,
    gallery_views.sort_order,
    'Photo via Pexels',
    CONCAT(
        'https://www.pexels.com/search/',
        REPLACE(LOWER(products.name), ' ', '%20'),
        '/'
    )
FROM products
CROSS JOIN (
    SELECT 2 AS image_number, 0 AS sort_order
    UNION ALL SELECT 3, 1
    UNION ALL SELECT 4, 2
) AS gallery_views
WHERE products.name <> 'Adjustable Cycling Helmet'
ON DUPLICATE KEY UPDATE
    alt_text = VALUES(alt_text),
    sort_order = VALUES(sort_order),
    attribution = VALUES(attribution),
    source_url = VALUES(source_url);
