-- ============================================================================
-- 07_seed_catalog.sql — Idempotent Catalog, Default Admin & Consumables Seed
-- ============================================================================

-- 1. Default Admin (Password: Admin@2026)
INSERT INTO admins (name, email, password_hash, is_active)
VALUES (
    'Mardi Admin',
    'admin@mardisbites.com',
    '$2y$12$TZMwjA6JlqG/iIhUAczrmeNWVxwIV58EQUwsM.z8cnaiODJYCSEM.',
    TRUE
)
ON CONFLICT (email) DO UPDATE
SET name = EXCLUDED.name,
    is_active = TRUE;

-- 2. Grazing Packages (6 Sets)
INSERT INTO packages (name, description, inclusions_text, is_active, sort_order)
VALUES
    ('Set A', 'Classic Savory & Cheese Grazing Spread', 'Assorted cold cuts, artisan cheeses, crackers, seasonal fruits, dips, and styling props', TRUE, 1),
    ('Set B', 'Signature Deli & Pastry Grazing Spread', 'Premium cold cuts, triple-cheese selection, mini croissants, sandwiches, fruits, nuts, and dips', TRUE, 2),
    ('Set C', 'Grand Celebration Grazing Feast', 'Full artisan charcuterie, gourmet sliders, pasta cups, pastries, fresh fruits, cheeses, and floral styling', TRUE, 3),
    ('Street Foods', 'Filipino Street Food Grazing Cart', 'Kwek-kwek, fishballs, kikiam, squidballs, cheese sticks, mini turon, and signature sweet-spicy sauces', TRUE, 4),
    ('Kakanin Grazing', 'Traditional Filipino Kakanin Spread', 'Assorted kutsinta, sapin-sapin, biko, pichi-pichi, palitaw, puto, and toasted coconut toppings', TRUE, 5),
    ('Charcuterie Board Set', 'Artisan Charcuterie & Wine-Pairing Board', 'Imported cured meats, aged cheeses, olives, dried figs, honey, sourdough crostini, and grapes', TRUE, 6)
ON CONFLICT (name) DO UPDATE
SET description = EXCLUDED.description,
    inclusions_text = EXCLUDED.inclusions_text,
    is_active = TRUE,
    sort_order = EXCLUDED.sort_order;

-- 3. Package Tiers (50 / 100 / 150 / 200 pax for all 6 sets = 24 tiers)
WITH tier_data(pkg_name, pax_count, price) AS (
    VALUES
        ('Set A', 50,  9500.00),
        ('Set A', 100, 17500.00),
        ('Set A', 150, 25000.00),
        ('Set A', 200, 32000.00),

        ('Set B', 50,  11500.00),
        ('Set B', 100, 21000.00),
        ('Set B', 150, 30000.00),
        ('Set B', 200, 38500.00),

        ('Set C', 50,  14000.00),
        ('Set C', 100, 26000.00),
        ('Set C', 150, 37000.00),
        ('Set C', 200, 47500.00),

        ('Street Foods', 50,  8500.00),
        ('Street Foods', 100, 15500.00),
        ('Street Foods', 150, 22000.00),
        ('Street Foods', 200, 28000.00),

        ('Kakanin Grazing', 50,  9000.00),
        ('Kakanin Grazing', 100, 16500.00),
        ('Kakanin Grazing', 150, 23500.00),
        ('Kakanin Grazing', 200, 30000.00),

        ('Charcuterie Board Set', 50,  12500.00),
        ('Charcuterie Board Set', 100, 23000.00),
        ('Charcuterie Board Set', 150, 32500.00),
        ('Charcuterie Board Set', 200, 42000.00)
)
INSERT INTO package_tiers (package_id, pax_count, price, is_active)
SELECT p.id, td.pax_count, td.price, TRUE
FROM tier_data td
JOIN packages p ON p.name = td.pkg_name
ON CONFLICT (package_id, pax_count) DO UPDATE
SET price = EXCLUDED.price,
    is_active = TRUE;

-- 4. Add-ons (Donut Wall + Audio Guestbook)
INSERT INTO addons (name, description, is_active, sort_order)
VALUES
    ('Donut Wall', 'Custom wooden donut wall display stocked with assorted glazed and filled donuts', TRUE, 1),
    ('Audio Guestbook', 'Vintage rotary phone audio guestbook with unlimited voice messages for your guests', TRUE, 2)
ON CONFLICT (name) DO UPDATE
SET description = EXCLUDED.description,
    is_active = TRUE,
    sort_order = EXCLUDED.sort_order;

-- 5. Add-on Tiers
WITH addon_tier_data(addon_name, pax_label, price) AS (
    VALUES
        ('Donut Wall', '50-70 pax',   3500.00),
        ('Donut Wall', '80-100 pax',  4800.00),
        ('Donut Wall', '100-120 pax', 6000.00),
        ('Audio Guestbook', 'Standard Event Rental', 3000.00)
)
INSERT INTO addon_tiers (addon_id, pax_label, price, is_active)
SELECT a.id, atd.pax_label, atd.price, TRUE
FROM addon_tier_data atd
JOIN addons a ON a.name = atd.addon_name
ON CONFLICT (addon_id, pax_label) DO UPDATE
SET price = EXCLUDED.price,
    is_active = TRUE;

-- 6. Starter Consumable Inventory Items
INSERT INTO inventory_items (item_name, category, unit_of_measure, current_stock, reorder_threshold, is_active)
VALUES
    ('Paper Plates (6-inch)', 'Tableware', 'pcs', 2000.00, 400.00, TRUE),
    ('Cocktail Napkins', 'Tableware', 'pcs', 3000.00, 500.00, TRUE),
    ('Bamboo Skewers (6-inch)', 'Utensils', 'pcs', 2500.00, 500.00, TRUE),
    ('Mini Tasting Cups (3oz)', 'Packaging', 'pcs', 1500.00, 300.00, TRUE),
    ('Kraft Boat Trays', 'Packaging', 'pcs', 1200.00, 250.00, TRUE),
    ('Parchment Grazing Roll', 'Styling', 'meters', 120.00, 25.00, TRUE),
    ('Mini Wooden Forks', 'Utensils', 'pcs', 2000.00, 400.00, TRUE),
    ('Sauce Dipping Cups (1oz)', 'Packaging', 'pcs', 1500.00, 300.00, TRUE),
    ('Disposable Serving Gloves', 'Hygiene', 'pairs', 300.00, 60.00, TRUE),
    ('Donut Wall Wax Papers', 'Packaging', 'pcs', 800.00, 150.00, TRUE),
    ('Wet Wipes Sachets', 'Hygiene', 'pcs', 1200.00, 250.00, TRUE),
    ('Toothpick Flags', 'Styling', 'pcs', 1500.00, 300.00, TRUE)
ON CONFLICT (item_name) DO UPDATE
SET category = EXCLUDED.category,
    unit_of_measure = EXCLUDED.unit_of_measure,
    is_active = TRUE;

-- 7. Package-to-Consumable Mappings (all 24 package tiers)
INSERT INTO package_consumable_mappings (package_tier_id, addon_tier_id, inventory_item_id, required_quantity)
SELECT
    pt.id,
    NULL,
    ii.id,
    CASE ii.item_name
        WHEN 'Paper Plates (6-inch)' THEN pt.pax_count * 1.20
        WHEN 'Cocktail Napkins' THEN pt.pax_count * 2.00
        WHEN 'Mini Wooden Forks' THEN pt.pax_count * 1.10
        WHEN 'Bamboo Skewers (6-inch)' THEN pt.pax_count * 1.50
        WHEN 'Parchment Grazing Roll' THEN GREATEST(5.00, ROUND(pt.pax_count * 0.10, 2))
        WHEN 'Disposable Serving Gloves' THEN GREATEST(4.00, ROUND(pt.pax_count * 0.04, 2))
        WHEN 'Kraft Boat Trays' THEN pt.pax_count * 1.00
        WHEN 'Sauce Dipping Cups (1oz)' THEN pt.pax_count * 1.20
        WHEN 'Mini Tasting Cups (3oz)' THEN pt.pax_count * 1.00
        WHEN 'Toothpick Flags' THEN pt.pax_count * 0.50
        WHEN 'Wet Wipes Sachets' THEN pt.pax_count * 1.00
        ELSE pt.pax_count * 1.00
    END AS required_quantity
FROM package_tiers pt
JOIN packages p ON p.id = pt.package_id
JOIN inventory_items ii ON (
    ii.item_name IN ('Paper Plates (6-inch)', 'Cocktail Napkins', 'Parchment Grazing Roll', 'Disposable Serving Gloves')
    OR (p.name IN ('Set A', 'Set B', 'Set C', 'Charcuterie Board Set') AND ii.item_name IN ('Mini Wooden Forks', 'Bamboo Skewers (6-inch)', 'Toothpick Flags'))
    OR (p.name = 'Street Foods' AND ii.item_name IN ('Kraft Boat Trays', 'Bamboo Skewers (6-inch)', 'Sauce Dipping Cups (1oz)', 'Wet Wipes Sachets'))
    OR (p.name = 'Kakanin Grazing' AND ii.item_name IN ('Mini Tasting Cups (3oz)', 'Mini Wooden Forks', 'Wet Wipes Sachets'))
)
ON CONFLICT (package_tier_id, inventory_item_id) WHERE package_tier_id IS NOT NULL
DO UPDATE SET required_quantity = EXCLUDED.required_quantity;

-- 8. Donut Wall Add-on Consumable Mappings
INSERT INTO package_consumable_mappings (package_tier_id, addon_tier_id, inventory_item_id, required_quantity)
SELECT
    NULL,
    at.id,
    ii.id,
    CASE at.pax_label
        WHEN '50-70 pax' THEN 70.00
        WHEN '80-100 pax' THEN 100.00
        WHEN '100-120 pax' THEN 120.00
        ELSE 70.00
    END AS required_quantity
FROM addon_tiers at
JOIN addons a ON a.id = at.addon_id
JOIN inventory_items ii ON ii.item_name IN ('Donut Wall Wax Papers', 'Cocktail Napkins')
WHERE a.name = 'Donut Wall'
ON CONFLICT (addon_tier_id, inventory_item_id) WHERE addon_tier_id IS NOT NULL
DO UPDATE SET required_quantity = EXCLUDED.required_quantity;

-- 9. Default Site Settings (Single-row id = 1)
INSERT INTO site_settings (
    id,
    business_name,
    tagline,
    contact_mobile,
    contact_email,
    payment_number,
    down_payment_rate,
    prep_lead_days,
    stock_alert_min_days,
    stock_alert_max_days,
    default_daily_capacity,
    payment_channels
)
VALUES (
    1,
    'Mardi''s Bites & Bliss',
    'Artisanal Grazing Tables & Curated Spreads',
    '+63 917 555 0148',
    'hello@mardisbites.ph',
    '0917 555 0148',
    0.50,
    3,
    3,
    7,
    3,
    '[
        {"method":"GCash","account_name":"Mardi''s Bites & Bliss","account_number":"0917 555 0148","qr_image":""},
        {"method":"Maya","account_name":"Mardi''s Bites & Bliss","account_number":"0917 555 0148","qr_image":""},
        {"method":"Bank Transfer (BPI)","account_name":"Mardi''s Bites & Bliss","account_number":"1234-5678-90","qr_image":""}
    ]'::JSONB
)
ON CONFLICT (id) DO NOTHING;
