-- Pivot table for Many-to-Many Product <-> Brand relationships
CREATE TABLE IF NOT EXISTS `product_brands` (
  `product_id` INT NOT NULL,
  `brand_id` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`product_id`, `brand_id`),
  KEY `idx_pb_brand_id` (`brand_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Backfill all existing primary brands into product_brands
INSERT IGNORE INTO `product_brands` (`product_id`, `brand_id`)
SELECT `id`, `brand_id` FROM `products` WHERE `brand_id` IS NOT NULL AND `brand_id` > 0;
