<?php
namespace App\Models;

use App\Core\Model;
use PDO;

class Product extends Model
{
    /**
     * Safely sync parent product stock_quantity & stock_status from variants for a specific product
     */
    public static function syncProductStock(int $productId): void
    {
        if ($productId <= 0) return;
        $db = self::getDB();
        if (!$db) return;

        try {
            $sumStmt = $db->prepare("SELECT SUM(stock_quantity) FROM product_variants WHERE product_id = ?");
            $sumStmt->execute([$productId]);
            $total = $sumStmt->fetchColumn();

            if ($total !== false && $total !== null) {
                $totalStock = (int)$total;
                $status = ($totalStock <= 0) ? 'Out of Stock' : (($totalStock < 15) ? 'Low Stock' : 'In Stock');
                $upd = $db->prepare("UPDATE products SET stock_quantity = ?, stock_status = ? WHERE id = ?");
                $upd->execute([$totalStock, $status, $productId]);
            }
        } catch (\Exception $e) {
            error_log("Product::syncProductStock error: " . $e->getMessage());
        }
    }

    /**
     * Ensure products.specifications_content column exists (safe, runs at most once per request)
     */
    private static function ensureSpecificationsContentColumn($db): bool
    {
        static $hasColumn = null;
        if ($hasColumn !== null) return $hasColumn;
        if (!$db) return false;

        try {
            $check = $db->query("SHOW COLUMNS FROM products LIKE 'specifications_content'");
            if ($check && $check->fetch()) {
                $hasColumn = true;
                return true;
            }
            $db->exec("ALTER TABLE products ADD COLUMN specifications_content LONGTEXT NULL AFTER long_desc");
            $recheck = $db->query("SHOW COLUMNS FROM products LIKE 'specifications_content'");
            $hasColumn = (bool)($recheck && $recheck->fetch());
            return $hasColumn;
        } catch (\Exception $e) {
            error_log("Product::ensureSpecificationsContentColumn error: " . $e->getMessage());
            $hasColumn = false;
            return false;
        }
    }

    /**
     * Safely clear and drop legacy dummy badge columns from database (guarded to run at most once)
     */
    public static function cleanUnwantedBadges()
    {
        static $hasRun = false;
        if ($hasRun) return;
        $hasRun = true;

        $db = self::getDB();
        if (!$db) return;

        try {
            $check = $db->query("SHOW COLUMNS FROM products LIKE 'badge_text'");
            if ($check && $check->fetch()) {
                $db->exec("ALTER TABLE products DROP COLUMN badge_text, DROP COLUMN badge_type");
            }
        } catch (\Exception $e) {}
    }

    /**
     * Get all products with dynamic Brand & Collection taxonomy
     * Uses single aggregated variant join instead of correlated subqueries.
     */
    public static function all()
    {
        $db = self::getDB();
        if ($db) {
            try {
                $sql = "SELECT p.*, 
                               b.name AS brand,
                               COALESCE(c.name, 'Disposable') AS category,
                               c.id AS collection_id,
                               COALESCE(NULLIF(NULLIF(p.featured_image, ''), 'assets/images/vape-image.webp'), 'assets/images/no-image.svg') AS img,
                               COALESCE(pv.variants_count, 0) AS variants_count,
                               COALESCE(pv.calculated_stock, p.stock_quantity, 0) AS calculated_stock
                        FROM products p 
                        LEFT JOIN brands b ON p.brand_id = b.id
                        LEFT JOIN product_collections pc ON p.id = pc.product_id
                        LEFT JOIN collections c ON pc.collection_id = c.id
                        LEFT JOIN (
                            SELECT product_id, COUNT(*) AS variants_count, SUM(stock_quantity) AS calculated_stock
                            FROM product_variants
                            GROUP BY product_id
                        ) pv ON pv.product_id = p.id
                        GROUP BY p.id
                        ORDER BY p.id DESC";
                $stmt = $db->query($sql);
                $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if (!empty($results)) {
                    foreach ($results as &$r) {
                        if ((int)($r['variants_count'] ?? 0) > 0) {
                            $r['stock_quantity'] = (int)$r['calculated_stock'];
                            $r['stock_status'] = ($r['stock_quantity'] <= 0) ? 'Out of Stock' : (($r['stock_quantity'] < 15) ? 'Low Stock' : 'In Stock');
                        }
                    }
                    unset($r);
                    return $results;
                }
            } catch (\Exception $e) {
                error_log("Product::all() error: " . $e->getMessage());
            }
        }
        return [];
    }

    /**
     * Lightweight product list for Admin Products table (skips large HTML text columns)
     */
    public static function allForAdminList(): array
    {
        $db = self::getDB();
        if (!$db) return [];

        try {
            $sql = "SELECT p.id, p.title, p.name, p.sku, p.slug, p.brand_id,
                           p.base_price, p.compare_price, p.stock_quantity, p.stock_status,
                           p.featured_image, p.status,
                           b.name AS brand,
                           COALESCE(c.name, 'Disposable') AS category,
                           c.id AS collection_id,
                           COALESCE(NULLIF(NULLIF(p.featured_image, ''), 'assets/images/vape-image.webp'), 'assets/images/no-image.svg') AS img,
                           COALESCE(pv.variants_count, 0) AS variants_count,
                           COALESCE(pv.calculated_stock, p.stock_quantity, 0) AS calculated_stock
                    FROM products p
                    LEFT JOIN brands b ON p.brand_id = b.id
                    LEFT JOIN product_collections pc ON p.id = pc.product_id
                    LEFT JOIN collections c ON pc.collection_id = c.id
                    LEFT JOIN (
                        SELECT product_id, COUNT(*) AS variants_count, SUM(stock_quantity) AS calculated_stock
                        FROM product_variants
                        GROUP BY product_id
                    ) pv ON pv.product_id = p.id
                    GROUP BY p.id
                    ORDER BY p.id DESC";
            $stmt = $db->query($sql);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($results as &$r) {
                if ((int)($r['variants_count'] ?? 0) > 0) {
                    $r['stock_quantity'] = (int)$r['calculated_stock'];
                    $r['stock_status'] = ($r['stock_quantity'] <= 0) ? 'Out of Stock' : (($r['stock_quantity'] < 15) ? 'Low Stock' : 'In Stock');
                }
            }
            unset($r);
            return $results;
        } catch (\Exception $e) {
            error_log("Product::allForAdminList() error: " . $e->getMessage());
            return self::all();
        }
    }

    /**
     * Lightweight product list for Admin FBT picker (minimal columns, no category/brand joins)
     */
    public static function allForPicker(?int $excludeId = null): array
    {
        $db = self::getDB();
        if (!$db) return [];

        try {
            $where = $excludeId ? "WHERE p.id != ?" : "";
            $sql = "SELECT p.id, p.title, p.sku, p.base_price, p.stock_quantity, p.stock_status,
                           COALESCE(NULLIF(NULLIF(p.featured_image, ''), 'assets/images/vape-image.webp'), 'assets/images/no-image.svg') AS img,
                           COALESCE(pv.variants_count, 0) AS variants_count,
                           COALESCE(pv.calculated_stock, p.stock_quantity, 0) AS calculated_stock
                    FROM products p
                    LEFT JOIN (
                        SELECT product_id, COUNT(*) AS variants_count, SUM(stock_quantity) AS calculated_stock
                        FROM product_variants
                        GROUP BY product_id
                    ) pv ON pv.product_id = p.id
                    {$where}
                    ORDER BY p.id DESC";
            $stmt = $db->prepare($sql);
            $stmt->execute($excludeId ? [$excludeId] : []);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($results as &$r) {
                if ((int)($r['variants_count'] ?? 0) > 0) {
                    $r['stock_quantity'] = (int)$r['calculated_stock'];
                    $r['stock_status'] = ($r['stock_quantity'] <= 0) ? 'Out of Stock' : (($r['stock_quantity'] < 15) ? 'Low Stock' : 'In Stock');
                }
            }
            unset($r);
            return $results;
        } catch (\Exception $e) {
            error_log("Product::allForPicker() error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get published products formatted for Blog Product Showcase selection
     */
    public static function getPublishedForBlog()
    {
        $db = self::getDB();
        if (!$db) return [];
        try {
            $sql = "SELECT p.id, 
                           COALESCE(NULLIF(p.title, ''), p.name) AS name, 
                           p.slug, 
                           p.base_price, 
                           p.compare_price, 
                           p.stock_status, 
                           COALESCE(NULLIF(NULLIF(p.featured_image, ''), 'assets/images/vape-image.webp'), 'assets/images/no-image.svg') AS featured_image,
                           b.name AS brand_name
                    FROM products p
                    LEFT JOIN brands b ON p.brand_id = b.id
                    WHERE p.status = 'published'
                    ORDER BY p.name ASC";
            $stmt = $db->query($sql);
            return $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Exception $e) {
            error_log("Product::getPublishedForBlog error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get products by IDs preserving requested order for Blog Showcase
     */
    public static function getByIds(array $ids)
    {
        if (empty($ids)) return [];
        $db = self::getDB();
        if (!$db) return [];
        try {
            $cleaned = array_filter(array_map('intval', $ids));
            if (empty($cleaned)) return [];
            $placeholders = implode(',', array_fill(0, count($cleaned), '?'));
            $sql = "SELECT p.id, 
                           COALESCE(NULLIF(p.title, ''), p.name) AS name, 
                           p.slug, 
                           p.base_price, 
                           p.compare_price, 
                           p.stock_status, 
                           p.short_desc,
                           (SELECT spec_value FROM product_specifications WHERE product_id = p.id AND (spec_key = 'Puffs' OR spec_key = 'Puff Count') LIMIT 1) AS spec_puffs,
                           (SELECT spec_value FROM product_specifications WHERE product_id = p.id AND (spec_key = 'Nicotine' OR spec_key = 'Nicotine Strength') LIMIT 1) AS spec_nicotine,
                           COALESCE(NULLIF(NULLIF(p.featured_image, ''), 'assets/images/vape-image.webp'), 'assets/images/no-image.svg') AS featured_image,
                           b.name AS brand_name
                    FROM products p
                    LEFT JOIN brands b ON p.brand_id = b.id
                    WHERE p.id IN ($placeholders) AND p.status = 'published'";
            $stmt = $db->prepare($sql);
            $stmt->execute(array_values($cleaned));
            $products = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            // Re-order by original $cleaned IDs and attach variants
            $map = [];
            foreach ($products as $p) {
                $p['variants'] = self::getVariants($p['id'], $p);
                $map[$p['id']] = $p;
            }
            $ordered = [];
            foreach ($cleaned as $id) {
                if (isset($map[$id])) {
                    $ordered[] = $map[$id];
                }
            }
            return $ordered;
        } catch (\Exception $e) {
            error_log("Product::getByIds error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Find single product by ID with Brand & Collection relations
     */
    public static function find($id)
    {
        $db = self::getDB();
        if ($db) {
            try {
                $isNumeric = is_numeric($id);
                $sql = "SELECT p.*, 
                               b.name AS brand,
                               b.slug AS brand_slug,
                               COALESCE(c.name, 'Disposables') AS category,
                               c.slug AS category_slug,
                               c.id AS collection_id,
                               c.parent_id AS collection_parent_id,
                               CASE 
                                   WHEN c.parent_id IS NOT NULL AND c.parent_id > 0 AND p_col.id IS NOT NULL THEN p_col.name
                                   ELSE COALESCE(c.name, 'Disposables')
                               END AS parent_category_name,
                               CASE 
                                   WHEN c.parent_id IS NOT NULL AND c.parent_id > 0 AND p_col.id IS NOT NULL THEN p_col.slug
                                   ELSE COALESCE(c.slug, 'disposables')
                               END AS parent_category_slug,
                               COALESCE(NULLIF(NULLIF(p.featured_image, ''), 'assets/images/vape-image.webp'), 'assets/images/no-image.svg') AS img,
                               (SELECT COUNT(*) FROM product_variants pv WHERE pv.product_id = p.id) AS variants_count,
                               COALESCE((SELECT SUM(pv.stock_quantity) FROM product_variants pv WHERE pv.product_id = p.id), p.stock_quantity, 0) AS calculated_stock
                        FROM products p 
                        LEFT JOIN brands b ON p.brand_id = b.id 
                        LEFT JOIN product_collections pc ON p.id = pc.product_id
                        LEFT JOIN collections c ON pc.collection_id = c.id
                        LEFT JOIN collections p_col ON c.parent_id = p_col.id
                        WHERE " . ($isNumeric ? "p.id = ?" : "(p.slug = ? OR p.custom_url = ?)") . "
                        LIMIT 1";
                $stmt = $db->prepare($sql);
                if ($isNumeric) {
                    $stmt->execute([(int)$id]);
                } else {
                    $stmt->execute([(string)$id, (string)$id]);
                }
                $item = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($item) {
                    if ((int)($item['variants_count'] ?? 0) > 0) {
                        $item['stock_quantity'] = (int)$item['calculated_stock'];
                        $item['stock_status'] = ($item['stock_quantity'] <= 0) ? 'Out of Stock' : (($item['stock_quantity'] < 15) ? 'Low Stock' : 'In Stock');
                    }
                    return $item;
                }
            } catch (\Exception $e) {
                error_log("Product::find() error: " . $e->getMessage());
            }
        }
        return null;
    }

    /**
     * Get all active collections (and their resolved top-level parent category) assigned to a product
     */
    public static function getProductBreadcrumbCategories(int $productId): array
    {
        if ($productId <= 0) return [];
        $db = self::getDB();
        if (!$db) return [];

        try {
            $sql = "SELECT c.id AS collection_id,
                           c.name AS collection_name,
                           c.slug AS collection_slug,
                           c.parent_id AS collection_parent_id,
                           CASE
                               WHEN c.parent_id IS NOT NULL AND c.parent_id > 0 AND p_col.id IS NOT NULL THEN p_col.id
                               ELSE c.id
                           END AS parent_id,
                           CASE
                               WHEN c.parent_id IS NOT NULL AND c.parent_id > 0 AND p_col.id IS NOT NULL THEN p_col.name
                               ELSE c.name
                           END AS parent_name,
                           CASE
                               WHEN c.parent_id IS NOT NULL AND c.parent_id > 0 AND p_col.id IS NOT NULL THEN p_col.slug
                               ELSE c.slug
                           END AS parent_slug
                    FROM product_collections pc
                    JOIN collections c ON pc.collection_id = c.id
                    LEFT JOIN collections p_col ON c.parent_id = p_col.id
                    WHERE pc.product_id = ? AND c.is_active = 1";
            $stmt = $db->prepare($sql);
            $stmt->execute([$productId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Exception $e) {
            error_log("Product::getProductBreadcrumbCategories() error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get New Arrivals for storefront (Sirf New Arrivals collection select karne par)
     */
    public static function newArrivals($limit = 10)
    {
        return self::byCollection(['new-arrivals', 'new-arrival'], $limit, 'p.id DESC');
    }

    /**
     * Get Best Selling products for storefront (Sirf Best Sellers collection select karne par)
     */
    public static function bestSellers($limit = 10)
    {
        return self::byCollection(['best-sellers', 'best-seller', 'best-selling', 'best-sellings', 'bestsellers'], $limit, 'p.reviews_count DESC, p.id DESC');
    }

    /**
     * Get products by collection/category slug or ID
     */
    public static function byCollection($slugOrId, $limit = 16, $orderBy = 'p.id DESC')
    {
        $db = self::getDB();
        if ($db) {
            try {
                if (is_array($slugOrId)) {
                    $placeholders = implode(',', array_fill(0, count($slugOrId), '?'));
                    $whereClause = "c.slug IN ($placeholders)";
                    $params = array_values($slugOrId);
                } else {
                    $isNumeric = is_numeric($slugOrId);
                    $whereClause = $isNumeric ? "c.id = ?" : "c.slug = ?";
                    $params = [$slugOrId];
                }

                $sql = "SELECT p.*, 
                               COALESCE((SELECT COUNT(*) FROM product_reviews pr WHERE pr.product_id = p.id AND pr.status = 'approved'), 0) AS reviews_count,
                               COALESCE((SELECT ROUND(AVG(rating), 2) FROM product_reviews pr WHERE pr.product_id = p.id AND pr.status = 'approved'), 0.00) AS rating_avg,
                               b.name AS brand,
                               COALESCE(c.name, 'Disposable') AS category,
                               c.id AS collection_id,
                               COALESCE(NULLIF(p.featured_image, ''), 'assets/images/no-image.svg') AS img
                        FROM products p 
                        LEFT JOIN brands b ON p.brand_id = b.id
                        JOIN product_collections pc ON p.id = pc.product_id
                        JOIN collections c ON pc.collection_id = c.id
                        WHERE p.status = 'published' AND ($whereClause)
                        GROUP BY p.id
                        ORDER BY {$orderBy}
                        LIMIT " . (int)$limit;
                $stmt = $db->prepare($sql);
                $stmt->execute($params);
                $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if (!empty($results)) return $results;
            } catch (\Exception $e) {
                error_log("Product::byCollection() error: " . $e->getMessage());
            }
        }
        return [];
    }

    /**
     * Get products for a collection with comprehensive filtering & sorting
     */
    public static function getCollectionProducts($slugOrId = null, array $filters = [])
    {
        $db = self::getDB();
        if (!$db) return [];

        try {
            $params = [];
            $where = ["p.status = 'published'"];

            if (!empty($slugOrId) && $slugOrId !== 'all' && $slugOrId !== 'shop') {
                if (is_numeric($slugOrId)) {
                    $where[] = "pc.collection_id = ?";
                    $params[] = (int)$slugOrId;
                } else {
                    $where[] = "(c.slug = ? OR pc.collection_id = (SELECT id FROM collections WHERE slug = ? LIMIT 1))";
                    $params[] = $slugOrId;
                    $params[] = $slugOrId;
                }
            }

            // Brand filter (single or array) — supports primary brand_id and product_brands pivot table
            if (!empty($filters['brand'])) {
                self::ensureProductBrandsTable($db);
                $brand = $filters['brand'];
                if (is_array($brand)) {
                    $placeholders = implode(',', array_fill(0, count($brand), '?'));
                    $where[] = "(b.slug IN ($placeholders) OR b.name IN ($placeholders) OR EXISTS (
                        SELECT 1 FROM product_brands pb
                        JOIN brands pb_b ON pb.brand_id = pb_b.id
                        WHERE pb.product_id = p.id AND (pb_b.slug IN ($placeholders) OR pb_b.name IN ($placeholders))
                    ))";
                    $params = array_merge($params, $brand, $brand, $brand, $brand);
                } else {
                    $where[] = "(b.slug = ? OR b.name = ? OR EXISTS (
                        SELECT 1 FROM product_brands pb
                        JOIN brands pb_b ON pb.brand_id = pb_b.id
                        WHERE pb.product_id = p.id AND (pb_b.slug = ? OR pb_b.name = ?)
                    ))";
                    $params[] = $brand;
                    $params[] = $brand;
                    $params[] = $brand;
                    $params[] = $brand;
                }
            }

            // Min & Max Price
            if (isset($filters['min_price']) && is_numeric($filters['min_price'])) {
                $where[] = "p.base_price >= ?";
                $params[] = (float)$filters['min_price'];
            }
            if (isset($filters['max_price']) && is_numeric($filters['max_price'])) {
                $where[] = "p.base_price <= ?";
                $params[] = (float)$filters['max_price'];
            }

            // In Stock filter
            if (!empty($filters['in_stock'])) {
                $where[] = "p.stock_quantity > 0 AND p.stock_status != 'Out of Stock'";
            }

            // Search query
            if (!empty($filters['q'])) {
                $where[] = "(p.title LIKE ? OR p.name LIKE ? OR p.short_desc LIKE ? OR b.name LIKE ?)";
                $kw = '%' . trim($filters['q']) . '%';
                $params[] = $kw;
                $params[] = $kw;
                $params[] = $kw;
                $params[] = $kw;
            }

            // Sorting
            $orderBy = "p.id DESC";
            if (!empty($filters['sort'])) {
                switch ($filters['sort']) {
                    case 'price-asc':
                        $orderBy = "p.base_price ASC";
                        break;
                    case 'price-desc':
                        $orderBy = "p.base_price DESC";
                        break;
                    case 'name':
                    case 'name-asc':
                        $orderBy = "COALESCE(p.title, p.name) ASC";
                        break;
                    case 'newest':
                        $orderBy = "p.created_at DESC, p.id DESC";
                        break;
                    case 'bestseller':
                        $orderBy = "p.is_bestseller DESC, p.reviews_count DESC";
                        break;
                    case 'rating':
                        $orderBy = "p.rating_avg DESC, p.reviews_count DESC";
                        break;
                }
            }

            $whereClause = implode(" AND ", $where);
            $limitClause = "";
            if (!empty($filters['limit'])) {
                $limit = (int)$filters['limit'];
                $offset = !empty($filters['offset']) ? (int)$filters['offset'] : 0;
                $limitClause = "LIMIT $offset, $limit";
            }

            $sql = "SELECT p.*, 
                           COALESCE((SELECT COUNT(*) FROM product_reviews pr WHERE pr.product_id = p.id AND pr.status = 'approved'), 0) AS reviews_count,
                           COALESCE((SELECT ROUND(AVG(rating), 2) FROM product_reviews pr WHERE pr.product_id = p.id AND pr.status = 'approved'), 0.00) AS rating_avg,
                           b.name AS brand,
                           b.slug AS brand_slug,
                           COALESCE(c.name, 'Disposable') AS category,
                           c.id AS collection_id,
                           c.slug AS collection_slug,
                           COALESCE(NULLIF(NULLIF(p.featured_image, ''), 'assets/images/vape-image.webp'), 'assets/images/no-image.svg') AS img,
                           (SELECT spec_value FROM product_specifications WHERE product_id = p.id AND (spec_key = 'Puffs' OR spec_key = 'Puff Count') LIMIT 1) AS spec_puffs,
                           (SELECT spec_value FROM product_specifications WHERE product_id = p.id AND (spec_key = 'Nicotine' OR spec_key = 'Nicotine Strength') LIMIT 1) AS spec_nicotine,
                           (SELECT spec_value FROM product_specifications WHERE product_id = p.id AND (spec_key = 'Battery' OR spec_key = 'Battery Capacity') LIMIT 1) AS spec_battery
                    FROM products p
                    LEFT JOIN brands b ON p.brand_id = b.id
                    LEFT JOIN product_collections pc ON p.id = pc.product_id
                    LEFT JOIN collections c ON pc.collection_id = c.id
                    WHERE $whereClause
                    GROUP BY p.id
                    ORDER BY $orderBy
                    $limitClause";

            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Compute and attach detected puff counts
            foreach ($results as &$item) {
                $item['detected_puffs'] = self::extractPuffs($item['title'] ?: ($item['name'] ?? ''), $item['spec_puffs'] ?? null);
            }
            unset($item);

            return $results;
        } catch (\Exception $e) {
            error_log("Product::getCollectionProducts error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Extract puff count number from title or specifications
     */
    public static function extractPuffs($title, $spec = null)
    {
        if (!empty($spec)) {
            $clean = str_replace(',', '', $spec);
            if (preg_match('/(\d{4,6})/', $clean, $m)) {
                return (int)$m[1];
            }
        }
        if (preg_match('/(\d{1,3}(?:,\d{3})+)\s*puffs?/i', $title, $m)) {
            return (int)str_replace(',', '', $m[1]);
        }
        if (preg_match('/(?:MO|SW|N|CT|MT|RX|RYL)?\s*(\d{4,6})\b/i', $title, $m)) {
            return (int)$m[1];
        }
        if (preg_match('/(\d{1,3})\s*k\b/i', $title, $m)) {
            return (int)$m[1] * 1000;
        }
        return 0;
    }

    /**
     * Get brands with product counts for a collection (or all active products)
     */
    public static function getBrandsForCollection($slugOrId = null)
    {
        $db = self::getDB();
        if (!$db) return [];

        try {
            $params = [];
            $collectionJoin = "";
            $where = "p.status = 'published'";

            if (!empty($slugOrId) && $slugOrId !== 'all' && $slugOrId !== 'shop') {
                $collectionJoin = "JOIN product_collections pc ON p.id = pc.product_id 
                                   JOIN collections c ON pc.collection_id = c.id";
                if (is_numeric($slugOrId)) {
                    $where .= " AND pc.collection_id = ?";
                    $params[] = (int)$slugOrId;
                } else {
                    $where .= " AND (c.slug = ? OR pc.collection_id = (SELECT id FROM collections WHERE slug = ? LIMIT 1))";
                    $params[] = $slugOrId;
                    $params[] = $slugOrId;
                }
            }

            self::ensureProductBrandsTable($db);
            $sql = "SELECT b.id, b.name, b.slug, COUNT(DISTINCT p.id) AS products_count
                    FROM brands b
                    JOIN (
                        SELECT id AS product_id, brand_id FROM products WHERE status = 'published' AND brand_id IS NOT NULL
                        UNION
                        SELECT pb.product_id, pb.brand_id FROM product_brands pb
                        JOIN products p2 ON pb.product_id = p2.id AND p2.status = 'published'
                    ) bmap ON b.id = bmap.brand_id
                    JOIN products p ON p.id = bmap.product_id
                    $collectionJoin
                    WHERE $where
                    GROUP BY b.id
                    HAVING products_count > 0
                    ORDER BY products_count DESC, b.name ASC";

            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Exception $e) {
            error_log("Product::getBrandsForCollection error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get min and max price for products in a collection
     */
    public static function getPriceBounds($slugOrId = null)
    {
        $db = self::getDB();
        if (!$db) return ['min' => 0, 'max' => 100];

        try {
            $params = [];
            $collectionJoin = "";
            $where = "p.status = 'published'";

            if (!empty($slugOrId) && $slugOrId !== 'all' && $slugOrId !== 'shop') {
                $collectionJoin = "JOIN product_collections pc ON p.id = pc.product_id 
                                   JOIN collections c ON pc.collection_id = c.id";
                if (is_numeric($slugOrId)) {
                    $where .= " AND pc.collection_id = ?";
                    $params[] = (int)$slugOrId;
                } else {
                    $where .= " AND (c.slug = ? OR pc.collection_id = (SELECT id FROM collections WHERE slug = ? LIMIT 1))";
                    $params[] = $slugOrId;
                    $params[] = $slugOrId;
                }
            }

            $sql = "SELECT MIN(p.base_price) AS min_price, MAX(p.base_price) AS max_price
                    FROM products p
                    $collectionJoin
                    WHERE $where";

            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $res = $stmt->fetch(PDO::FETCH_ASSOC);
            return [
                'min' => !empty($res['min_price']) ? floor($res['min_price']) : 0,
                'max' => !empty($res['max_price']) ? ceil($res['max_price']) : 100,
            ];
        } catch (\Exception $e) {
            error_log("Product::getPriceBounds error: " . $e->getMessage());
            return ['min' => 0, 'max' => 100];
        }
    }

    /**
     * Get Disposable Vapes for storefront
     */
    public static function disposables($limit = 18)
    {
        return self::byCollection(['disposable-vapes', 'disposable-vape', 'disposable'], $limit);
    }

    /**
     * Get Vape Juices for storefront
     */
    public static function vapeJuices($limit = 6)
    {
        return self::byCollection(['e-liquids', 'eliquids'], $limit);
    }

    /**
     * Get Nicotine Pouches for storefront
     */
    public static function nicotinePouches($limit = 6)
    {
        return self::byCollection(['nicotine-pouches', 'nicotine-pouche'], $limit);
    }

    /**
     * Get Hemp & THC products for storefront
     */
    public static function hempThc($limit = 4)
    {
        $results = self::byCollection('hemp-thc', $limit);
        if (empty($results)) {
            $results = self::byCollection(74, $limit); // Lifestyle fallback
        }
        if (empty($results)) {
            $results = self::byCollection('lifestyle', $limit);
        }
        return $results;
    }

    /**
     * Resolve a unique product slug in a single query instead of a per-attempt loop
     */
    private static function resolveUniqueSlug(PDO $db, string $baseSlug, ?int $excludeId = null): string
    {
        $escapedLike = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $baseSlug) . '-%';
        if ($excludeId !== null) {
            $stmt = $db->prepare("SELECT slug FROM products WHERE (slug = ? OR slug LIKE ? ESCAPE '\\\\') AND id != ?");
            $stmt->execute([$baseSlug, $escapedLike, $excludeId]);
        } else {
            $stmt = $db->prepare("SELECT slug FROM products WHERE slug = ? OR slug LIKE ? ESCAPE '\\\\'");
            $stmt->execute([$baseSlug, $escapedLike]);
        }
        $existingSlugs = array_flip($stmt->fetchAll(PDO::FETCH_COLUMN));
        if (!isset($existingSlugs[$baseSlug])) {
            return $baseSlug;
        }
        $counter = 1;
        while (isset($existingSlugs[$baseSlug . '-' . $counter])) {
            $counter++;
        }
        return $baseSlug . '-' . $counter;
    }

    /**
     * Batch-insert product variants with a single SKU collision lookup (eliminates N+1 queries)
     */
    private static function batchInsertVariants(PDO $db, int $productId, string $productSku, float $basePrice, array $variants): int
    {
        $prepared = [];
        $seenSkus = [];
        $candidateSkus = [];
        $totalVariantStock = 0;

        foreach ($variants as $idx => $v) {
            $vName = is_array($v) ? trim((string)($v['name'] ?? $v['variant_name'] ?? '')) : trim((string)$v);
            if ($vName === '') continue;

            $rawSku = trim(is_array($v) ? (string)($v['sku'] ?? '') : '');
            $candidateSku = $rawSku !== '' ? $rawSku : ($productSku . '-V' . ($idx + 1));

            $vSku = $candidateSku;
            $dupCount = 1;
            while (isset($seenSkus[strtoupper($vSku)])) {
                $vSku = $candidateSku . '-' . ($dupCount++);
            }
            $seenSkus[strtoupper($vSku)] = true;
            $candidateSkus[] = $vSku;

            $vPrice = is_array($v) ? (float)($v['price'] ?? $basePrice) : $basePrice;
            $vStock = is_array($v) ? (int)($v['stock'] ?? $v['stock_quantity'] ?? 0) : 0;
            $totalVariantStock += $vStock;
            $vImg = is_array($v) ? (!empty($v['image_url']) ? $v['image_url'] : null) : null;

            $prepared[] = [
                'idx'        => $idx,
                'sku'        => $vSku,
                'name'       => $vName,
                'price'      => $vPrice,
                'stock'      => $vStock,
                'image'      => $vImg,
                'is_default' => empty($prepared) ? 1 : 0,
            ];
        }

        if (empty($prepared)) {
            return 0;
        }

        // Single query to check all SKU collisions against other products
        $dbCollisionMap = [];
        foreach (array_chunk($candidateSkus, 200) as $skuChunk) {
            $ph = implode(',', array_fill(0, count($skuChunk), '?'));
            $chk = $db->prepare("SELECT UPPER(sku) FROM product_variants WHERE sku IN ({$ph}) AND product_id != ?");
            $chk->execute(array_merge($skuChunk, [$productId]));
            foreach ($chk->fetchAll(PDO::FETCH_COLUMN) as $takenSku) {
                $dbCollisionMap[$takenSku] = true;
            }
        }

        // Resolve any cross-product SKU collisions in memory
        foreach ($prepared as &$item) {
            $upper = strtoupper($item['sku']);
            if (isset($dbCollisionMap[$upper])) {
                $item['sku'] = $item['sku'] . '-' . $productId . '-' . ($item['idx'] + 1);
            }
        }
        unset($item);

        // Multi-row batch INSERT (chunks of 100 rows)
        foreach (array_chunk($prepared, 100) as $chunk) {
            $placeholders = [];
            $values = [];
            foreach ($chunk as $item) {
                $placeholders[] = '(?, ?, ?, ?, ?, ?, ?)';
                $values[] = $productId;
                $values[] = $item['sku'];
                $values[] = $item['name'];
                $values[] = $item['price'];
                $values[] = $item['stock'];
                $values[] = $item['is_default'];
                $values[] = $item['image'];
            }

            try {
                $sql = "INSERT INTO product_variants (product_id, sku, variant_name, price, stock_quantity, is_default, image_url) VALUES " . implode(', ', $placeholders);
                $db->prepare($sql)->execute($values);
            } catch (\Exception $batchEx) {
                error_log("Batch variant insert fallback for product {$productId}: " . $batchEx->getMessage());
                $vStmt = $db->prepare("INSERT INTO product_variants (product_id, sku, variant_name, price, stock_quantity, is_default, image_url) VALUES (?, ?, ?, ?, ?, ?, ?)");
                foreach ($chunk as $item) {
                    try {
                        $vStmt->execute([$productId, $item['sku'], $item['name'], $item['price'], $item['stock'], $item['is_default'], $item['image']]);
                    } catch (\Exception $vex) {
                        $fallbackSku = $productSku . '-V' . ($item['idx'] + 1) . '-' . bin2hex(random_bytes(2));
                        $vStmt->execute([$productId, $fallbackSku, $item['name'], $item['price'], $item['stock'], $item['is_default'], $item['image']]);
                    }
                }
            }
        }

        return $totalVariantStock;
    }

    /**
     * Create a new product in the database (single atomic transaction + batch inserts)
     */
    public static function create(array $data)
    {
        $db = self::getDB();
        if (!$db) return false;

        $title = trim($data['title'] ?? $data['name'] ?? '');
        if (empty($title)) return false;

        $name = $title;

        // Resolve Brand IDs (supports single primary brand + multiple brand_ids)
        self::ensureProductBrandsTable($db);
        $brandIds = [];
        $brandNamesToLookup = [];
        if (!empty($data['brand_ids']) && is_array($data['brand_ids'])) {
            foreach ($data['brand_ids'] as $bid) {
                $bInt = (int)$bid;
                if ($bInt > 0) $brandIds[$bInt] = $bInt;
            }
        }
        if (!empty($data['brands']) && is_array($data['brands'])) {
            foreach ($data['brands'] as $bItem) {
                if (is_numeric($bItem)) {
                    $bInt = (int)$bItem;
                    if ($bInt > 0) $brandIds[$bInt] = $bInt;
                } else {
                    $bName = strtolower(trim((string)$bItem));
                    if ($bName !== '') $brandNamesToLookup[$bName] = $bName;
                }
            }
        }
        if (!empty($data['brand_id'])) {
            $bInt = (int)$data['brand_id'];
            if ($bInt > 0 && !isset($brandIds[$bInt])) $brandIds[$bInt] = $bInt;
        }
        if (!empty($data['brand'])) {
            $bName = strtolower(trim((string)$data['brand']));
            if ($bName !== '') $brandNamesToLookup[$bName] = $bName;
        }
        if (!empty($brandNamesToLookup)) {
            $bNames = array_values($brandNamesToLookup);
            $bPh = implode(',', array_fill(0, count($bNames), '?'));
            $bStmt = $db->prepare("SELECT id FROM brands WHERE LOWER(name) IN ({$bPh}) OR LOWER(slug) IN ({$bPh})");
            $bStmt->execute(array_merge($bNames, $bNames));
            foreach ($bStmt->fetchAll(PDO::FETCH_COLUMN) as $foundBid) {
                $bInt = (int)$foundBid;
                if ($bInt > 0) $brandIds[$bInt] = $bInt;
            }
        }
        $brandIds = array_values($brandIds);
        $brandId = !empty($brandIds) ? (int)$brandIds[0] : null;

        // Generate or clean SKU
        $sku = trim($data['sku'] ?? '');
        if (empty($sku)) {
            $prefix = strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $title), 0, 4) ?: 'IVS');
            $sku = $prefix . '-' . rand(1000, 9999) . '-' . strtoupper(bin2hex(random_bytes(2)));
        }

        // Generate or clean Slug (1 query uniqueness check)
        $slug = trim($data['slug'] ?? '');
        if (empty($slug)) {
            $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $title));
            $slug = trim($slug, '-');
        }
        $slug = self::resolveUniqueSlug($db, $slug);

        $customUrl = $slug;
        $shortDesc = trim($data['short_desc'] ?? $data['summary'] ?? '');
        $longDesc = trim($data['long_desc'] ?? $data['description'] ?? '');
        $rawSpecHtml = trim($data['specifications_content'] ?? '');
        $specificationsContent = ($rawSpecHtml !== '' && (trim(strip_tags($rawSpecHtml)) !== '' || stripos($rawSpecHtml, '<img') !== false)) ? $rawSpecHtml : null;
        $relatedPostsContent = !empty($data['related_posts_content']) ? trim($data['related_posts_content']) : null;
        $basePrice = (float)str_replace(['$', ','], '', $data['price'] ?? $data['base_price'] ?? 0);
        $comparePrice = !empty($data['compare_price']) ? (float)str_replace(['$', ','], '', $data['compare_price']) : null;
        $stockQuantity = isset($data['stock_quantity']) ? (int)$data['stock_quantity'] : (isset($data['stock']) ? (int)$data['stock'] : 0);

        // Pre-compute stock from variants before INSERT so we skip a redundant UPDATE products
        $hasValidVariants = false;
        if (!empty($data['variants']) && is_array($data['variants'])) {
            $preVariantStock = 0;
            foreach ($data['variants'] as $v) {
                $vName = is_array($v) ? trim((string)($v['name'] ?? $v['variant_name'] ?? '')) : trim((string)$v);
                if ($vName !== '') {
                    $hasValidVariants = true;
                    $preVariantStock += is_array($v) ? (int)($v['stock'] ?? $v['stock_quantity'] ?? 0) : 0;
                }
            }
            if ($hasValidVariants) {
                $stockQuantity = $preVariantStock;
            }
        }

        $stockStatus = 'In Stock';
        if ($stockQuantity <= 0) {
            $stockStatus = 'Out of Stock';
        } elseif ($stockQuantity < 15) {
            $stockStatus = 'Low Stock';
        }

        $rawFeat = trim($data['featured_image'] ?? $data['image'] ?? $data['img'] ?? '');
        $featuredImage = (!empty($rawFeat) && $rawFeat !== 'assets/images/vape-image.webp' && $rawFeat !== 'assets/images/no-image.svg') ? $rawFeat : null;
        $status = in_array($data['status'] ?? '', ['published', 'draft', 'archived']) ? $data['status'] : (($data['status'] ?? '') === 'active' ? 'published' : 'published');
        $tags = is_array($data['tags'] ?? null) ? implode(', ', $data['tags']) : trim($data['tags'] ?? '');
        $optionNames = array_key_exists('option_names', $data) ? (is_array($data['option_names']) ? json_encode($data['option_names']) : $data['option_names']) : '["Flavor"]';
        $seoTitle = !empty(trim($data['seo_title'] ?? '')) ? trim($data['seo_title']) : null;
        $seoDescription = !empty(trim($data['seo_description'] ?? '')) ? trim($data['seo_description']) : null;
        $bundleBannerActive = !empty($data['bundle_banner_active']) ? 1 : 0;
        $bundleBannerImg = !empty($data['bundle_banner_img']) ? trim($data['bundle_banner_img']) : null;
        $bundleBannerLink = !empty($data['bundle_banner_link']) ? trim($data['bundle_banner_link']) : null;

        $frequentlyBoughtTogether = null;
        if (!empty($data['frequently_bought_together'])) {
            if (is_array($data['frequently_bought_together'])) {
                $fbtClean = array_values(array_slice(array_unique(array_filter(array_map('intval', $data['frequently_bought_together']))), 0, 4));
                $frequentlyBoughtTogether = !empty($fbtClean) ? json_encode($fbtClean) : null;
            } elseif (is_string($data['frequently_bought_together'])) {
                $fbtDecoded = json_decode($data['frequently_bought_together'], true);
                if (is_array($fbtDecoded)) {
                    $fbtClean = array_values(array_slice(array_unique(array_filter(array_map('intval', $fbtDecoded))), 0, 4));
                    $frequentlyBoughtTogether = !empty($fbtClean) ? json_encode($fbtClean) : null;
                } else {
                    $frequentlyBoughtTogether = trim($data['frequently_bought_together']);
                }
            }
        }

        // Resolve Collection IDs BEFORE starting transaction
        $colIds = [];
        $colNamesToLookup = [];
        if (!empty($data['collection_ids']) && is_array($data['collection_ids'])) {
            foreach ($data['collection_ids'] as $cid) {
                $cInt = (int)$cid;
                if ($cInt > 0 && !isset($colIds[$cInt])) $colIds[$cInt] = $cInt;
            }
        }
        if (!empty($data['collections']) && is_array($data['collections'])) {
            foreach ($data['collections'] as $cItem) {
                if (is_numeric($cItem)) {
                    $cInt = (int)$cItem;
                    if ($cInt > 0) $colIds[$cInt] = $cInt;
                } else {
                    $cName = strtolower(trim((string)$cItem));
                    if ($cName !== '') $colNamesToLookup[$cName] = $cName;
                }
            }
        }
        if (empty($colIds) && empty($colNamesToLookup)) {
            $colId = !empty($data['collection_id']) ? (int)$data['collection_id'] : null;
            if ($colId) {
                $colIds[$colId] = $colId;
            } elseif (!empty($data['collection'])) {
                $cName = strtolower(trim((string)$data['collection']));
                if ($cName !== '') $colNamesToLookup[$cName] = $cName;
            }
        }
        if (!empty($colNamesToLookup)) {
            $names = array_values($colNamesToLookup);
            $ph = implode(',', array_fill(0, count($names), '?'));
            $cStmt = $db->prepare("SELECT id FROM collections WHERE LOWER(name) IN ({$ph}) OR LOWER(slug) IN ({$ph})");
            $cStmt->execute(array_merge($names, $names));
            foreach ($cStmt->fetchAll(PDO::FETCH_COLUMN) as $foundCid) {
                $cInt = (int)$foundCid;
                if ($cInt > 0) $colIds[$cInt] = $cInt;
            }
        }
        $colIds = array_values($colIds);

        // Deduplicate images in O(1) map
        $finalCreateImagesMap = [];
        foreach (['images', 'existing_images'] as $imgKey) {
            if (!empty($data[$imgKey]) && is_array($data[$imgKey])) {
                foreach ($data[$imgKey] as $img) {
                    $img = trim((string)$img);
                    if ($img !== '' && !isset($finalCreateImagesMap[$img])) {
                        $finalCreateImagesMap[$img] = $img;
                    }
                }
            }
        }
        if (!empty($data['variants']) && is_array($data['variants'])) {
            foreach ($data['variants'] as $v) {
                $vImg = is_array($v) ? trim((string)($v['image_url'] ?? '')) : '';
                if ($vImg !== '' && !isset($finalCreateImagesMap[$vImg])) {
                    $finalCreateImagesMap[$vImg] = $vImg;
                }
            }
        }
        $finalCreateImages = array_values($finalCreateImagesMap);

        $startedTx = false;
        try {
            if (!$db->inTransaction()) {
                $db->beginTransaction();
                $startedTx = true;
            }

            $insertWithSpec = function () use (
                $db, $brandId, $name, $title, $sku, $slug, $customUrl,
                $shortDesc, $longDesc, $specificationsContent, $relatedPostsContent,
                $basePrice, $comparePrice, $stockQuantity, $stockStatus, $featuredImage,
                $status, $tags, $optionNames, $seoTitle, $seoDescription,
                $bundleBannerActive, $bundleBannerImg, $bundleBannerLink, $frequentlyBoughtTogether
            ) {
                $sql = "INSERT INTO products 
                        (brand_id, name, title, sku, slug, custom_url, short_desc, long_desc, specifications_content, related_posts_content, base_price, compare_price, stock_quantity, stock_status, featured_image, status, tags, option_names, seo_title, seo_description, bundle_banner_active, bundle_banner_img, bundle_banner_link, frequently_bought_together, reviews_count, rating_avg)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0.00)";
                $stmt = $db->prepare($sql);
                $stmt->execute([
                    $brandId, $name, $title, $sku, $slug, $customUrl,
                    $shortDesc, $longDesc, $specificationsContent, $relatedPostsContent,
                    $basePrice, $comparePrice, $stockQuantity, $stockStatus, $featuredImage,
                    $status, $tags, $optionNames, $seoTitle, $seoDescription,
                    $bundleBannerActive, $bundleBannerImg, $bundleBannerLink, $frequentlyBoughtTogether
                ]);
            };

            try {
                $insertWithSpec();
            } catch (\PDOException $colEx) {
                if (stripos($colEx->getMessage(), 'specifications_content') !== false) {
                    if ($startedTx && $db->inTransaction()) {
                        $db->rollBack();
                        $startedTx = false;
                    }
                    $hasSpecCol = self::ensureSpecificationsContentColumn($db);
                    if (!$db->inTransaction()) {
                        $db->beginTransaction();
                        $startedTx = true;
                    }
                    if ($hasSpecCol) {
                        $insertWithSpec();
                    } else {
                        $sql = "INSERT INTO products 
                                (brand_id, name, title, sku, slug, custom_url, short_desc, long_desc, related_posts_content, base_price, compare_price, stock_quantity, stock_status, featured_image, status, tags, option_names, seo_title, seo_description, bundle_banner_active, bundle_banner_img, bundle_banner_link, frequently_bought_together, reviews_count, rating_avg)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0.00)";
                        $db->prepare($sql)->execute([
                            $brandId, $name, $title, $sku, $slug, $customUrl,
                            $shortDesc, $longDesc, $relatedPostsContent,
                            $basePrice, $comparePrice, $stockQuantity, $stockStatus, $featuredImage,
                            $status, $tags, $optionNames, $seoTitle, $seoDescription,
                            $bundleBannerActive, $bundleBannerImg, $bundleBannerLink, $frequentlyBoughtTogether
                        ]);
                    }
                } else {
                    throw $colEx;
                }
            }

            $productId = (int)$db->lastInsertId();

            // Batch link brands (1 query)
            if (!empty($brandIds)) {
                $bPh = implode(', ', array_fill(0, count($brandIds), '(?, ?)'));
                $bVals = [];
                foreach ($brandIds as $bid) {
                    $bVals[] = $productId;
                    $bVals[] = $bid;
                }
                $db->prepare("INSERT IGNORE INTO product_brands (product_id, brand_id) VALUES {$bPh}")->execute($bVals);
            }

            // Batch link collections (1 query)
            if (!empty($colIds)) {
                $cPh = implode(', ', array_fill(0, count($colIds), '(?, ?)'));
                $cVals = [];
                foreach ($colIds as $cid) {
                    $cVals[] = $productId;
                    $cVals[] = $cid;
                }
                $db->prepare("INSERT IGNORE INTO product_collections (product_id, collection_id) VALUES {$cPh}")->execute($cVals);
            }

            // Batch insert images (1 query per 100 images)
            if (!empty($finalCreateImages)) {
                $order = 1;
                foreach (array_chunk($finalCreateImages, 100) as $imgChunk) {
                    $iPh = [];
                    $iVals = [];
                    foreach ($imgChunk as $imgUrl) {
                        $iPh[] = '(?, ?, ?, ?)';
                        $iVals[] = $productId;
                        $iVals[] = $imgUrl;
                        $iVals[] = image_alt_from_path($imgUrl, $title);
                        $iVals[] = $order++;
                    }
                    $db->prepare("INSERT INTO product_images (product_id, image_url, alt_text, sort_order) VALUES " . implode(', ', $iPh))->execute($iVals);
                }
            }

            // Batch insert variants (1 collision check + 1 batch INSERT)
            if ($hasValidVariants) {
                self::batchInsertVariants($db, $productId, $sku, $basePrice, $data['variants']);
            }

            // Batch save specifications if provided
            if (!empty($data['highlights']) || !empty($data['specs'])) {
                self::saveSpecifications($productId, $data['highlights'] ?? [], $data['specs'] ?? [], true);
            }

            // Batch save FAQs if provided
            if (!empty($data['faqs']) && is_array($data['faqs'])) {
                self::saveFaqs($productId, $data['faqs'], true);
            }

            if ($startedTx && $db->inTransaction()) {
                $db->commit();
            }

            return $productId;
        } catch (\Exception $e) {
            if ($startedTx && $db->inTransaction()) {
                $db->rollBack();
            }
            error_log("Product::create() error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Update an existing product in the database (single atomic transaction + batch inserts)
     */
    public static function update($id, array $data, ?array $existing = null)
    {
        $db = self::getDB();
        if (!$db) return false;

        $intId = (int)$id;
        if ($existing === null) {
            $eStmt = $db->prepare("SELECT * FROM products WHERE id = ? LIMIT 1");
            $eStmt->execute([$intId]);
            $existing = $eStmt->fetch(PDO::FETCH_ASSOC);
        }
        if (!$existing) return false;

        $title = trim($data['title'] ?? $data['name'] ?? $existing['title'] ?? '');
        if (empty($title)) return false;

        $name = $title;

        // Resolve Brand IDs (supports single primary brand + multiple brand_ids)
        self::ensureProductBrandsTable($db);
        $shouldSyncBrands = isset($data['brand_ids']) || isset($data['brands']) || isset($data['brand_id']) || isset($data['brand']);
        $brandIds = [];
        if ($shouldSyncBrands) {
            $brandNamesToLookup = [];
            if (isset($data['brand_ids']) && is_array($data['brand_ids'])) {
                foreach ($data['brand_ids'] as $bid) {
                    $bInt = (int)$bid;
                    if ($bInt > 0) $brandIds[$bInt] = $bInt;
                }
            }
            if (isset($data['brands']) && is_array($data['brands'])) {
                foreach ($data['brands'] as $bItem) {
                    if (is_numeric($bItem)) {
                        $bInt = (int)$bItem;
                        if ($bInt > 0) $brandIds[$bInt] = $bInt;
                    } else {
                        $bName = strtolower(trim((string)$bItem));
                        if ($bName !== '') $brandNamesToLookup[$bName] = $bName;
                    }
                }
            }
            if (!empty($data['brand_id'])) {
                $bInt = (int)$data['brand_id'];
                if ($bInt > 0 && !isset($brandIds[$bInt])) $brandIds[$bInt] = $bInt;
            }
            if (empty($brandIds) && !empty($data['brand'])) {
                $bName = strtolower(trim((string)$data['brand']));
                if ($bName !== '') $brandNamesToLookup[$bName] = $bName;
            }
            if (!empty($brandNamesToLookup)) {
                $bNames = array_values($brandNamesToLookup);
                $bPh = implode(',', array_fill(0, count($bNames), '?'));
                $bStmt = $db->prepare("SELECT id FROM brands WHERE LOWER(name) IN ({$bPh}) OR LOWER(slug) IN ({$bPh})");
                $bStmt->execute(array_merge($bNames, $bNames));
                foreach ($bStmt->fetchAll(PDO::FETCH_COLUMN) as $foundBid) {
                    $bInt = (int)$foundBid;
                    if ($bInt > 0) $brandIds[$bInt] = $bInt;
                }
            }
            $brandIds = array_values($brandIds);
        }
        $brandId = !empty($brandIds) ? (int)$brandIds[0] : ($existing['brand_id'] ?? null);

        $sku = !empty($data['sku']) ? trim($data['sku']) : ($existing['sku'] ?? '');
        $slug = !empty($data['slug']) ? trim($data['slug']) : ($existing['slug'] ?? '');
        if (empty($slug)) {
            $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $title));
            $slug = trim($slug, '-');
        }
        if ($slug !== ($existing['slug'] ?? '')) {
            $slug = self::resolveUniqueSlug($db, $slug, $intId);
        }

        $customUrl = $slug;
        $shortDesc = isset($data['short_desc']) ? trim($data['short_desc']) : ($existing['short_desc'] ?? '');
        $longDesc = isset($data['long_desc']) ? trim($data['long_desc']) : (isset($data['description']) ? trim($data['description']) : ($existing['long_desc'] ?? ''));
        if (array_key_exists('specifications_content', $data)) {
            $rawSpecHtml = trim($data['specifications_content'] ?? '');
            $specificationsContent = ($rawSpecHtml !== '' && (trim(strip_tags($rawSpecHtml)) !== '' || stripos($rawSpecHtml, '<img') !== false)) ? $rawSpecHtml : null;
        } else {
            $specificationsContent = $existing['specifications_content'] ?? null;
        }
        $relatedPostsContent = array_key_exists('related_posts_content', $data) ? trim($data['related_posts_content']) : ($existing['related_posts_content'] ?? null);
        $basePrice = isset($data['price']) || isset($data['base_price']) ? (float)str_replace(['$', ','], '', $data['price'] ?? $data['base_price'] ?? 0) : (float)($existing['base_price'] ?? 0);
        $comparePrice = array_key_exists('compare_price', $data) ? (!empty($data['compare_price']) ? (float)str_replace(['$', ','], '', $data['compare_price']) : null) : ($existing['compare_price'] ?? null);
        $stockQuantity = isset($data['stock_quantity']) ? (int)$data['stock_quantity'] : (isset($data['stock']) ? (int)$data['stock'] : (int)($existing['stock_quantity'] ?? 0));

        // Pre-compute stock from variants before UPDATE so we skip a second UPDATE products
        $hasValidVariants = false;
        if (isset($data['variants']) && is_array($data['variants']) && !empty($data['variants'])) {
            $preVariantStock = 0;
            foreach ($data['variants'] as $v) {
                $vName = is_array($v) ? trim((string)($v['name'] ?? $v['variant_name'] ?? '')) : trim((string)$v);
                if ($vName !== '') {
                    $hasValidVariants = true;
                    $preVariantStock += is_array($v) ? (int)($v['stock'] ?? $v['stock_quantity'] ?? 0) : 0;
                }
            }
            if ($hasValidVariants) {
                $stockQuantity = $preVariantStock;
            }
        }

        $stockStatus = 'In Stock';
        if ($stockQuantity <= 0) {
            $stockStatus = 'Out of Stock';
        } elseif ($stockQuantity < 15) {
            $stockStatus = 'Low Stock';
        }

        $hasImageKey = array_key_exists('featured_image', $data) || array_key_exists('image', $data) || array_key_exists('img', $data);
        $rawFeatured = $data['featured_image'] ?? $data['image'] ?? $data['img'] ?? null;
        $featuredImage = (!empty($rawFeatured) && $rawFeatured !== 'assets/images/vape-image.webp' && $rawFeatured !== 'assets/images/no-image.svg') ? $rawFeatured : null;

        $statusVal = $data['status'] ?? $existing['status'] ?? 'published';
        $status = in_array($statusVal, ['published', 'draft', 'archived']) ? $statusVal : ($statusVal === 'active' ? 'published' : 'published');
        $tags = isset($data['tags']) ? (is_array($data['tags']) ? implode(', ', $data['tags']) : trim($data['tags'])) : ($existing['tags'] ?? '');
        $optionNames = array_key_exists('option_names', $data) ? (is_array($data['option_names']) ? json_encode($data['option_names']) : $data['option_names']) : ($existing['option_names'] ?? '["Flavor"]');
        $seoTitle = array_key_exists('seo_title', $data)
            ? (!empty(trim($data['seo_title'] ?? '')) ? trim($data['seo_title']) : null)
            : ($existing['seo_title'] ?? null);
        $seoDescription = array_key_exists('seo_description', $data)
            ? (!empty(trim($data['seo_description'] ?? '')) ? trim($data['seo_description']) : null)
            : ($existing['seo_description'] ?? null);

        $bundleBannerActive = isset($data['bundle_banner_active']) ? (int)$data['bundle_banner_active'] : 0;
        $bundleBannerImg = array_key_exists('bundle_banner_img', $data) ? $data['bundle_banner_img'] : null;
        $bundleBannerLink = array_key_exists('bundle_banner_link', $data) ? $data['bundle_banner_link'] : null;

        $frequentlyBoughtTogether = $existing['frequently_bought_together'] ?? null;
        if (array_key_exists('frequently_bought_together', $data)) {
            if (is_array($data['frequently_bought_together'])) {
                $fbtClean = array_values(array_slice(array_unique(array_filter(array_map('intval', $data['frequently_bought_together']))), 0, 4));
                $frequentlyBoughtTogether = !empty($fbtClean) ? json_encode($fbtClean) : null;
            } elseif (is_string($data['frequently_bought_together'])) {
                $fbtDecoded = json_decode($data['frequently_bought_together'], true);
                if (is_array($fbtDecoded)) {
                    $fbtClean = array_values(array_slice(array_unique(array_filter(array_map('intval', $fbtDecoded))), 0, 4));
                    $frequentlyBoughtTogether = !empty($fbtClean) ? json_encode($fbtClean) : null;
                } else {
                    $val = trim($data['frequently_bought_together']);
                    $frequentlyBoughtTogether = ($val !== '') ? $val : null;
                }
            } else {
                $frequentlyBoughtTogether = null;
            }
        }

        // Resolve Collection IDs BEFORE starting transaction
        $shouldSyncCols = isset($data['collections']) || isset($data['collection_ids']) || isset($data['collection']) || isset($data['collection_id']);
        $colIds = [];
        if ($shouldSyncCols) {
            $colNamesToLookup = [];
            if (isset($data['collection_ids']) && is_array($data['collection_ids'])) {
                foreach ($data['collection_ids'] as $cid) {
                    $cInt = (int)$cid;
                    if ($cInt > 0) $colIds[$cInt] = $cInt;
                }
            }
            if (isset($data['collections']) && is_array($data['collections'])) {
                foreach ($data['collections'] as $cItem) {
                    if (is_numeric($cItem)) {
                        $cInt = (int)$cItem;
                        if ($cInt > 0) $colIds[$cInt] = $cInt;
                    } else {
                        $cName = strtolower(trim((string)$cItem));
                        if ($cName !== '') $colNamesToLookup[$cName] = $cName;
                    }
                }
            }
            if (empty($colIds) && empty($colNamesToLookup) && !isset($data['collections']) && !isset($data['collection_ids'])) {
                $colId = !empty($data['collection_id']) ? (int)$data['collection_id'] : null;
                if ($colId) {
                    $colIds[$colId] = $colId;
                } elseif (!empty($data['collection'])) {
                    $cName = strtolower(trim((string)$data['collection']));
                    if ($cName !== '') $colNamesToLookup[$cName] = $cName;
                }
            }
            if (!empty($colNamesToLookup)) {
                $names = array_values($colNamesToLookup);
                $ph = implode(',', array_fill(0, count($names), '?'));
                $cStmt = $db->prepare("SELECT id FROM collections WHERE LOWER(name) IN ({$ph}) OR LOWER(slug) IN ({$ph})");
                $cStmt->execute(array_merge($names, $names));
                foreach ($cStmt->fetchAll(PDO::FETCH_COLUMN) as $foundCid) {
                    $cInt = (int)$foundCid;
                    if ($cInt > 0) $colIds[$cInt] = $cInt;
                }
            }
            $colIds = array_values($colIds);
        }

        // Deduplicate images in O(1) map
        $shouldSyncImages = isset($data['existing_images']) || isset($data['images']) || !empty($data['variants']);
        $finalImages = [];
        if ($shouldSyncImages) {
            $finalImagesMap = [];
            foreach (['existing_images', 'images'] as $imgKey) {
                if (!empty($data[$imgKey]) && is_array($data[$imgKey])) {
                    foreach ($data[$imgKey] as $img) {
                        $img = trim((string)$img);
                        if ($img !== '' && !isset($finalImagesMap[$img])) {
                            $finalImagesMap[$img] = $img;
                        }
                    }
                }
            }
            if (!empty($data['variants']) && is_array($data['variants'])) {
                foreach ($data['variants'] as $v) {
                    $vImg = is_array($v) ? trim((string)($v['image_url'] ?? '')) : '';
                    if ($vImg !== '' && !isset($finalImagesMap[$vImg])) {
                        $finalImagesMap[$vImg] = $vImg;
                    }
                }
            }
            $finalImages = array_values($finalImagesMap);
        }

        $startedTx = false;
        try {
            if (!$db->inTransaction()) {
                $db->beginTransaction();
                $startedTx = true;
            }

            $runUpdate = function (bool $includeSpecCol) use (
                $db, $hasImageKey, $brandId, $name, $title, $sku, $slug, $customUrl,
                $shortDesc, $longDesc, $specificationsContent, $relatedPostsContent,
                $basePrice, $comparePrice, $stockQuantity, $stockStatus, $featuredImage,
                $status, $tags, $optionNames, $seoTitle, $seoDescription,
                $bundleBannerActive, $bundleBannerImg, $bundleBannerLink,
                $frequentlyBoughtTogether, $intId
            ) {
                $specSetSql = $includeSpecCol ? "specifications_content = ?, " : "";
                $imgSetSql = $hasImageKey ? "featured_image = ?, " : "";
                $sql = "UPDATE products 
                        SET brand_id = ?, name = ?, title = ?, sku = ?, slug = ?, custom_url = ?, 
                            short_desc = ?, long_desc = ?, {$specSetSql}related_posts_content = ?, base_price = ?, compare_price = ?, 
                            stock_quantity = ?, stock_status = ?, {$imgSetSql}status = ?, 
                            tags = ?, option_names = ?, seo_title = ?, seo_description = ?,
                            bundle_banner_active = ?, bundle_banner_img = ?, bundle_banner_link = ?,
                            frequently_bought_together = ?,
                            updated_at = CURRENT_TIMESTAMP
                        WHERE id = ?";
                $params = [$brandId, $name, $title, $sku, $slug, $customUrl, $shortDesc, $longDesc];
                if ($includeSpecCol) $params[] = $specificationsContent;
                $params = array_merge($params, [$relatedPostsContent, $basePrice, $comparePrice, $stockQuantity, $stockStatus]);
                if ($hasImageKey) $params[] = $featuredImage;
                $params = array_merge($params, [
                    $status, $tags, $optionNames, $seoTitle, $seoDescription,
                    $bundleBannerActive, $bundleBannerImg, $bundleBannerLink,
                    $frequentlyBoughtTogether, $intId
                ]);
                $db->prepare($sql)->execute($params);
            };

            try {
                $runUpdate(true);
            } catch (\PDOException $colEx) {
                if (stripos($colEx->getMessage(), 'specifications_content') !== false) {
                    if ($startedTx && $db->inTransaction()) {
                        $db->rollBack();
                        $startedTx = false;
                    }
                    $hasSpecCol = self::ensureSpecificationsContentColumn($db);
                    if (!$db->inTransaction()) {
                        $db->beginTransaction();
                        $startedTx = true;
                    }
                    $runUpdate($hasSpecCol);
                } else {
                    throw $colEx;
                }
            }

            // Update brand links in 1 DELETE + 1 batch INSERT
            if ($shouldSyncBrands) {
                $db->prepare("DELETE FROM product_brands WHERE product_id = ?")->execute([$intId]);
                if (!empty($brandIds)) {
                    $bPh = implode(', ', array_fill(0, count($brandIds), '(?, ?)'));
                    $bVals = [];
                    foreach ($brandIds as $bid) {
                        $bVals[] = $intId;
                        $bVals[] = $bid;
                    }
                    $db->prepare("INSERT IGNORE INTO product_brands (product_id, brand_id) VALUES {$bPh}")->execute($bVals);
                }
            }

            // Update collection links in 1 DELETE + 1 batch INSERT
            if ($shouldSyncCols) {
                $db->prepare("DELETE FROM product_collections WHERE product_id = ?")->execute([$intId]);
                if (!empty($colIds)) {
                    $cPh = implode(', ', array_fill(0, count($colIds), '(?, ?)'));
                    $cVals = [];
                    foreach ($colIds as $cid) {
                        $cVals[] = $intId;
                        $cVals[] = $cid;
                    }
                    $db->prepare("INSERT IGNORE INTO product_collections (product_id, collection_id) VALUES {$cPh}")->execute($cVals);
                }
            }

            // Sync images in 1 DELETE + 1 batch INSERT
            if ($shouldSyncImages) {
                $db->prepare("DELETE FROM product_images WHERE product_id = ?")->execute([$intId]);
                if (!empty($finalImages)) {
                    $order = 1;
                    foreach (array_chunk($finalImages, 100) as $imgChunk) {
                        $iPh = [];
                        $iVals = [];
                        foreach ($imgChunk as $imgUrl) {
                            $iPh[] = '(?, ?, ?, ?)';
                            $iVals[] = $intId;
                            $iVals[] = $imgUrl;
                            $iVals[] = image_alt_from_path($imgUrl, $title);
                            $iVals[] = $order++;
                        }
                        $db->prepare("INSERT INTO product_images (product_id, image_url, alt_text, sort_order) VALUES " . implode(', ', $iPh))->execute($iVals);
                    }
                }
            }

            // Sync variants in 1 DELETE + 1 batch collision check + 1 batch INSERT
            if (isset($data['variants']) && is_array($data['variants'])) {
                $db->prepare("DELETE FROM product_variants WHERE product_id = ?")->execute([$intId]);
                if ($hasValidVariants) {
                    self::batchInsertVariants($db, $intId, $sku, $basePrice, $data['variants']);
                }
            }

            // Save Specifications if provided
            if (isset($data['highlights']) || isset($data['specs'])) {
                self::saveSpecifications($intId, $data['highlights'] ?? [], $data['specs'] ?? []);
            }

            // Save FAQs if provided
            if (isset($data['faqs']) && is_array($data['faqs'])) {
                self::saveFaqs($intId, $data['faqs']);
            }

            if ($startedTx && $db->inTransaction()) {
                $db->commit();
            }

            return true;
        } catch (\Exception $e) {
            if ($startedTx && $db->inTransaction()) {
                $db->rollBack();
            }
            error_log("Product::update() error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get only database-persisted images for a product (strictly for Admin Edit)
     */
    public static function getRawImages($productId)
    {
        $db = self::getDB();
        if (!$db || empty($productId)) return [];
        try {
            $stmt = $db->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order ASC, id ASC");
            $stmt->execute([(int)$productId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get all images for a product (from product_images table or featured image fallback)
     */
    public static function getImages($productId, $product = null)
    {
        $db = self::getDB();
        $images = [];
        if ($db) {
            try {
                $stmt = $db->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order ASC, id ASC");
                $stmt->execute([(int)$productId]);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if (!empty($rows)) {
                    $images = $rows;
                }
            } catch (\Exception $e) {}
        }

        if (empty($images)) {
            $featImg = !empty($product['featured_image']) && $product['featured_image'] !== 'assets/images/vape-image.webp'
                ? $product['featured_image'] 
                : (!empty($product['img']) && $product['img'] !== 'assets/images/vape-image.webp' ? $product['img'] : 'assets/images/no-image.svg');
            $pTitle = $product['title'] ?? ($product['name'] ?? 'Product');
            
            $images = [
                [
                    'image_url' => $featImg,
                    'alt_text'  => image_alt_from_path($featImg, $pTitle)
                ]
            ];
        }

        return $images;
    }

    /**
     * Delete product and all associated dependencies (single atomic transaction)
     */
    public static function delete($id)
    {
        $db = self::getDB();
        if (!$db) return false;

        $startedTx = false;
        try {
            $intId = (int)$id;
            if (!$db->inTransaction()) {
                $db->beginTransaction();
                $startedTx = true;
            }

            // Delete dependencies
            self::ensureProductBrandsTable($db);
            $db->prepare("DELETE FROM product_brands WHERE product_id = ?")->execute([$intId]);
            $db->prepare("DELETE FROM product_collections WHERE product_id = ?")->execute([$intId]);
            $db->prepare("DELETE FROM product_variants WHERE product_id = ?")->execute([$intId]);
            $db->prepare("DELETE FROM product_images WHERE product_id = ?")->execute([$intId]);
            $db->prepare("DELETE FROM product_specifications WHERE product_id = ?")->execute([$intId]);
            $db->prepare("DELETE FROM product_faqs WHERE product_id = ?")->execute([$intId]);
            $db->prepare("DELETE FROM product_reviews WHERE product_id = ?")->execute([$intId]);
            $db->prepare("DELETE FROM product_related_posts WHERE product_id = ?")->execute([$intId]);

            // Delete product
            $stmt = $db->prepare("DELETE FROM products WHERE id = ?");
            $res = $stmt->execute([$intId]);

            if ($startedTx && $db->inTransaction()) {
                $db->commit();
            }
            return $res;
        } catch (\Exception $e) {
            if ($startedTx && $db->inTransaction()) {
                $db->rollBack();
            }
            error_log("Product::delete() error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Dynamic Top 4 Highlight Boxes (Puffs, Nicotine, Battery, Capacity)
     */
    public static function getHighlights($productId, $product = null)
    {
        $db = self::getDB();
        if ($db) {
            try {
                $stmt = $db->prepare("SELECT spec_key as label, spec_value as value, icon_type FROM product_specifications WHERE product_id = ? AND is_highlight = 1 ORDER BY sort_order ASC LIMIT 4");
                $stmt->execute([(int)$productId]);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if (!empty($rows)) return $rows;
            } catch (\Exception $e) {}
        }

        return [];
    }

    /**
     * Dynamic "More Information" Specifications Table
     */
    public static function getSpecifications($productId, $product = null)
    {
        $db = self::getDB();
        if ($db) {
            try {
                $stmt = $db->prepare("SELECT spec_key, spec_value FROM product_specifications WHERE product_id = ? AND is_highlight = 0 ORDER BY sort_order ASC");
                $stmt->execute([(int)$productId]);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if (!empty($rows)) {
                    $specs = [];
                    foreach ($rows as $r) {
                        $specs[$r['spec_key']] = $r['spec_value'];
                    }
                    return $specs;
                }
            } catch (\Exception $e) {}
        }

        return [];
    }

    /**
     * Get only database-persisted variants (strictly for Admin Edit)
     */
    public static function getRawVariants($productId)
    {
        $db = self::getDB();
        if (!$db || empty($productId)) return [];
        try {
            $stmt = $db->prepare("SELECT * FROM product_variants WHERE product_id = ? ORDER BY id ASC");
            $stmt->execute([(int)$productId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get raw highlights and specifications from DB for a product
     */
    public static function getRawSpecifications($productId)
    {
        $db = self::getDB();
        $result = ['highlights' => [], 'specs' => []];
        if (!$db || empty($productId)) return $result;
        try {
            $stmt = $db->prepare("SELECT * FROM product_specifications WHERE product_id = ? ORDER BY is_highlight DESC, sort_order ASC, id ASC");
            $stmt->execute([(int)$productId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                if ((int)$r['is_highlight'] === 1) {
                    $result['highlights'][] = $r;
                } else {
                    $result['specs'][] = $r;
                }
            }
            return $result;
        } catch (\Exception $e) {
            return $result;
        }
    }

    /**
     * Save/Replace Specifications (both highlights and detailed table) for a product
     */
    public static function saveSpecifications($productId, array $highlights = [], array $specs = [], bool $skipDelete = false)
    {
        $db = self::getDB();
        if (!$db || empty($productId)) return false;

        try {
            $intId = (int)$productId;
            if (!$skipDelete) {
                $db->prepare("DELETE FROM product_specifications WHERE product_id = ?")->execute([$intId]);
            }

            $rows = [];
            $hOrder = 1;
            foreach ($highlights as $h) {
                $key = trim($h['key'] ?? $h['spec_key'] ?? $h['label'] ?? '');
                $val = trim($h['value'] ?? $h['spec_value'] ?? '');
                $icon = trim($h['icon_type'] ?? 'general');
                if ($key !== '' && $val !== '') {
                    $rows[] = [$intId, $key, $val, 1, $icon, 'Key Highlights', $hOrder++];
                }
            }

            $sOrder = 1;
            foreach ($specs as $s) {
                $key = trim($s['key'] ?? $s['spec_key'] ?? '');
                $val = trim($s['value'] ?? $s['spec_value'] ?? '');
                $group = trim($s['spec_group'] ?? 'General Specs');
                if ($key !== '' && $val !== '') {
                    $rows[] = [$intId, $key, $val, 0, 'general', $group, $sOrder++];
                }
            }

            if (!empty($rows)) {
                $ph = implode(', ', array_fill(0, count($rows), '(?, ?, ?, ?, ?, ?, ?)'));
                $vals = [];
                foreach ($rows as $r) {
                    foreach ($r as $v) $vals[] = $v;
                }
                $db->prepare("INSERT INTO product_specifications (product_id, spec_key, spec_value, is_highlight, icon_type, spec_group, sort_order) VALUES {$ph}")->execute($vals);
            }

            return true;
        } catch (\Exception $e) {
            error_log("Product::saveSpecifications() error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Dynamic Variants (Flavors, Strengths, Colors, etc.)
     */
    public static function getVariants($productId, $product = null)
    {
        $db = self::getDB();
        if ($db) {
            try {
                $stmt = $db->prepare("SELECT * FROM product_variants WHERE product_id = ? ORDER BY id ASC");
                $stmt->execute([(int)$productId]);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if (!empty($rows)) {
                    $prodCompare = !empty($product['compare_price']) ? (float)$product['compare_price'] : null;
                    foreach ($rows as &$r) {
                        $r['full_image_url'] = !empty($r['image_url']) ? asset($r['image_url']) : '';
                        if (!isset($r['compare_price']) || $r['compare_price'] === null) {
                            $r['compare_price'] = $prodCompare;
                        }
                    }
                    unset($r);
                    return $rows;
                }
            } catch (\Exception $e) {}
        }

        return [];
    }

    /**
     * Find a single variant by its ID
     */
    public static function findVariant($variantId)
    {
        $db = self::getDB();
        if (!$db || empty($variantId)) return null;

        try {
            $stmt = $db->prepare("SELECT * FROM product_variants WHERE id = ? LIMIT 1");
            $stmt->execute([(int)$variantId]);
            $variant = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($variant) {
                $variant['full_image_url'] = !empty($variant['image_url']) ? asset($variant['image_url']) : '';
                return $variant;
            }
        } catch (\Exception $e) {
            error_log("Product::findVariant error: " . $e->getMessage());
        }

        return null;
    }

    /**
     * Dynamic Related Products ("You May Also Like") - Strictly Same Collection
     */
    public static function getRelatedProducts($productId, $brandId = null, $collectionId = null, $limit = 6)
    {
        $db = self::getDB();
        if ($db) {
            try {
                // Fetch all collections assigned to this product
                $cStmt = $db->prepare("
                    SELECT c.id, c.slug
                    FROM product_collections pc
                    JOIN collections c ON pc.collection_id = c.id
                    WHERE pc.product_id = ?
                ");
                $cStmt->execute([(int)$productId]);
                $assignedCols = $cStmt->fetchAll(PDO::FETCH_ASSOC);

                // Prioritize core category collections over generic promo buckets (New Arrivals / Best Sellers)
                $promoSlugs = ['new-arrivals', 'new-arrival', 'best-sellers', 'best-seller', 'best-selling', 'best-sellings', 'bestsellers', 'featured', 'sale', 'deals', 'all'];
                $primaryColIds = [];
                $allColIds = [];
                foreach ($assignedCols as $ac) {
                    $cid = (int)$ac['id'];
                    $cslug = strtolower(trim((string)($ac['slug'] ?? '')));
                    $allColIds[] = $cid;
                    if (!in_array($cslug, $promoSlugs, true)) {
                        $primaryColIds[] = $cid;
                    }
                }

                $targetColIds = !empty($primaryColIds) ? $primaryColIds : $allColIds;
                if (empty($targetColIds) && !empty($collectionId)) {
                    $targetColIds = [(int)$collectionId];
                }

                if (empty($targetColIds)) {
                    return [];
                }

                $placeholders = implode(',', array_fill(0, count($targetColIds), '?'));
                $sql = "SELECT p.*, 
                               COALESCE((SELECT COUNT(*) FROM product_reviews pr WHERE pr.product_id = p.id AND pr.status = 'approved'), 0) AS reviews_count,
                               COALESCE((SELECT ROUND(AVG(rating), 2) FROM product_reviews pr WHERE pr.product_id = p.id AND pr.status = 'approved'), 0.00) AS rating_avg,
                               b.name AS brand,
                               COALESCE(c.name, 'Disposables') AS category,
                               c.slug AS category_slug,
                               COALESCE(NULLIF(NULLIF(p.featured_image, ''), 'assets/images/vape-image.webp'), 'assets/images/no-image.svg') AS img
                        FROM products p 
                        LEFT JOIN brands b ON p.brand_id = b.id
                        INNER JOIN product_collections pc ON p.id = pc.product_id
                        INNER JOIN collections c ON pc.collection_id = c.id
                        WHERE p.id != ? AND p.status = 'published' AND pc.collection_id IN ($placeholders)
                        GROUP BY p.id
                        ORDER BY p.is_bestseller DESC, p.id DESC
                        LIMIT " . (int)$limit;

                $stmt = $db->prepare($sql);
                $stmt->execute(array_merge([(int)$productId], $targetColIds));
                $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // If primary category has fewer than $limit, top up from product's other assigned collections (no duplicates)
                if (count($results) < $limit && !empty($primaryColIds) && count($allColIds) > count($primaryColIds)) {
                    $existingIds = array_merge([(int)$productId], array_map(function ($r) { return (int)$r['id']; }, $results));
                    $remaining = (int)$limit - count($results);
                    $exPh = implode(',', array_fill(0, count($existingIds), '?'));
                    $allPh = implode(',', array_fill(0, count($allColIds), '?'));

                    $topUpSql = "SELECT p.*, 
                                        COALESCE((SELECT COUNT(*) FROM product_reviews pr WHERE pr.product_id = p.id AND pr.status = 'approved'), 0) AS reviews_count,
                                        COALESCE((SELECT ROUND(AVG(rating), 2) FROM product_reviews pr WHERE pr.product_id = p.id AND pr.status = 'approved'), 0.00) AS rating_avg,
                                        b.name AS brand,
                                        COALESCE(c.name, 'Disposables') AS category,
                                        c.slug AS category_slug,
                                        COALESCE(NULLIF(NULLIF(p.featured_image, ''), 'assets/images/vape-image.webp'), 'assets/images/no-image.svg') AS img
                                 FROM products p
                                 LEFT JOIN brands b ON p.brand_id = b.id
                                 INNER JOIN product_collections pc ON p.id = pc.product_id
                                 INNER JOIN collections c ON pc.collection_id = c.id
                                 WHERE p.id NOT IN ($exPh) AND p.status = 'published' AND pc.collection_id IN ($allPh)
                                 GROUP BY p.id
                                 ORDER BY p.is_bestseller DESC, p.id DESC
                                 LIMIT " . $remaining;
                    $topUpStmt = $db->prepare($topUpSql);
                    $topUpStmt->execute(array_merge($existingIds, $allColIds));
                    $results = array_merge($results, $topUpStmt->fetchAll(PDO::FETCH_ASSOC));
                }

                return $results;
            } catch (\Exception $e) {
                error_log("Product::getRelatedProducts error: " . $e->getMessage());
            }
        }
        return [];
    }

    /**
     * Dynamic Product FAQs (Tab 4)
     */
    public static function getFaqs($productId, $product = null)
    {
        $db = self::getDB();
        if ($db) {
            try {
                $stmt = $db->prepare("SELECT question, answer FROM product_faqs WHERE product_id = ? ORDER BY sort_order ASC");
                $stmt->execute([(int)$productId]);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if (!empty($rows)) return $rows;
            } catch (\Exception $e) {}
        }

        return [];
    }

    /**
     * Save/Replace FAQs for a product (single batch INSERT)
     */
    public static function saveFaqs($productId, array $faqs, bool $skipDelete = false)
    {
        $db = self::getDB();
        if (!$db || empty($productId)) return false;

        try {
            $intId = (int)$productId;
            if (!$skipDelete) {
                $db->prepare("DELETE FROM product_faqs WHERE product_id = ?")->execute([$intId]);
            }

            $rows = [];
            $order = 1;
            foreach ($faqs as $faq) {
                $question = trim($faq['question'] ?? '');
                $answer = trim($faq['answer'] ?? '');
                if ($question !== '' && $answer !== '') {
                    $rows[] = [$intId, $question, $answer, $order++];
                }
            }

            if (!empty($rows)) {
                $ph = implode(', ', array_fill(0, count($rows), '(?, ?, ?, ?)'));
                $vals = [];
                foreach ($rows as $r) {
                    foreach ($r as $v) $vals[] = $v;
                }
                $db->prepare("INSERT INTO product_faqs (product_id, question, answer, sort_order) VALUES {$ph}")->execute($vals);
            }
            return true;
        } catch (\Exception $e) {
            error_log("Product::saveFaqs() error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Dynamic Product Reviews (Tab 3)
     */
    public static function getReviews($productId)
    {
        $db = self::getDB();
        if ($db) {
            try {
                $stmt = $db->prepare("SELECT id, customer_name, rating, title, comment, created_at FROM product_reviews WHERE product_id = ? AND status = 'approved' ORDER BY id DESC");
                $stmt->execute([(int)$productId]);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if (!empty($rows)) {
                    foreach ($rows as &$r) {
                        if (!empty($r['created_at'])) {
                            $r['created_at'] = date('M d, Y', strtotime($r['created_at']));
                        }
                    }
                    return $rows;
                }
            } catch (\Exception $e) {}
        }

        return [];
    }

    /**
     * Dynamic Related Posts (Tab 5)
     */
    public static function getRelatedPosts($productId)
    {
        $db = self::getDB();
        if ($db) {
            try {
                $stmt = $db->prepare("SELECT bp.title, bp.slug FROM product_related_posts prp JOIN blog_posts bp ON prp.post_id = bp.id WHERE prp.product_id = ? ORDER BY prp.sort_order ASC");
                $stmt->execute([(int)$productId]);
                return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            } catch (\Exception $e) {}
        }

        return [];
    }

    /**
     * Dynamic Frequently Bought Together products
     */
    public static function getFrequentlyBoughtProducts($productOrId)
    {
        $db = self::getDB();
        if (!$db) return [];

        $fbtRaw = null;
        if (is_array($productOrId)) {
            $fbtRaw = $productOrId['frequently_bought_together'] ?? null;
            if ($fbtRaw === null && isset($productOrId['id'])) {
                $p = self::find($productOrId['id']);
                $fbtRaw = $p['frequently_bought_together'] ?? null;
            }
        } elseif (is_numeric($productOrId)) {
            $p = self::find((int)$productOrId);
            $fbtRaw = $p['frequently_bought_together'] ?? null;
        }

        if (empty($fbtRaw)) return [];

        $ids = [];
        if (is_array($fbtRaw)) {
            $ids = array_map('intval', $fbtRaw);
        } else {
            $decoded = json_decode($fbtRaw, true);
            if (is_array($decoded)) {
                $ids = array_map('intval', $decoded);
            } else {
                $ids = array_map('intval', explode(',', $fbtRaw));
            }
        }

        $ids = array_values(array_unique(array_filter($ids, function($id) { return $id > 0; })));
        $ids = array_slice($ids, 0, 4);

        if (empty($ids)) return [];

        try {
            $inPlaceholders = implode(',', array_fill(0, count($ids), '?'));
            $sql = "SELECT p.*, 
                           b.name AS brand,
                           b.slug AS brand_slug,
                           COALESCE(c.name, 'Disposable') AS category,
                           c.slug AS category_slug,
                           COALESCE(NULLIF(NULLIF(p.featured_image, ''), 'assets/images/vape-image.webp'), 'assets/images/no-image.svg') AS img
                    FROM products p 
                    LEFT JOIN brands b ON p.brand_id = b.id
                    LEFT JOIN product_collections pc ON p.id = pc.product_id
                    LEFT JOIN collections c ON pc.collection_id = c.id
                    WHERE p.id IN ($inPlaceholders) AND p.status = 'published'
                    GROUP BY p.id";

            $stmt = $db->prepare($sql);
            $stmt->execute($ids);
            $fetched = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Index by ID
            $indexed = [];
            foreach ($fetched as $item) {
                $indexed[$item['id']] = $item;
            }

            $results = [];
            foreach ($ids as $fbtId) {
                if (isset($indexed[$fbtId])) {
                    $item = $indexed[$fbtId];
                    // Fetch variants
                    $variants = self::getVariants($item['id'], $item);
                    $item['variants'] = $variants;

                    // Parse option names
                    $optionNames = [];
                    if (!empty($item['option_names'])) {
                        $optDecoded = json_decode($item['option_names'], true);
                        if (is_array($optDecoded)) {
                            $optionNames = $optDecoded;
                        }
                    }
                    if (empty($optionNames)) {
                        $optionNames = ['Flavor'];
                    }
                    $item['parsed_option_names'] = $optionNames;

                    // Parse multi-option dimensions if variants exist
                    $parsedOptions = [];
                    if (!empty($variants)) {
                        $maxParts = 1;
                        foreach ($variants as $pv) {
                            $parts = array_map('trim', explode(' / ', $pv['variant_name']));
                            if (count($parts) > $maxParts) {
                                $maxParts = count($parts);
                            }
                        }

                        $optionLabels = [];
                        for ($i = 0; $i < $maxParts; $i++) {
                            if (!empty($optionNames[$i])) {
                                $optionLabels[$i] = $optionNames[$i];
                            } else {
                                $optionLabels[$i] = ($i === 0) ? 'Flavor' : (($i === 1) ? 'Strength' : (($i === 2) ? 'Size' : 'Option ' . ($i + 1)));
                            }
                        }

                        $optionValuesMap = array_fill(0, $maxParts, []);
                        foreach ($variants as $pv) {
                            $parts = array_map('trim', explode(' / ', $pv['variant_name']));
                            for ($i = 0; $i < $maxParts; $i++) {
                                $val = $parts[$i] ?? ($i === 0 ? $pv['variant_name'] : '');
                                if ($val !== '' && !in_array($val, $optionValuesMap[$i])) {
                                    $optionValuesMap[$i][] = $val;
                                }
                            }
                        }

                        for ($i = 0; $i < $maxParts; $i++) {
                            if (!empty($optionValuesMap[$i])) {
                                $parsedOptions[] = [
                                    'index' => $i,
                                    'name' => $optionLabels[$i],
                                    'values' => $optionValuesMap[$i]
                                ];
                            }
                        }
                    }
                    $item['parsed_options'] = $parsedOptions;

                    // Calculate price range
                    $prices = [];
                    if (!empty($variants)) {
                        foreach ($variants as $v) {
                            $vp = (float)($v['price'] ?? $item['base_price']);
                            if ($vp > 0) $prices[] = $vp;
                        }
                    }
                    if (empty($prices)) {
                        $prices[] = (float)$item['base_price'];
                    }

                    $minPrice = min($prices);
                    $maxPrice = max($prices);

                    $item['min_price'] = $minPrice;
                    $item['max_price'] = $maxPrice;
                    $item['price_display'] = ($minPrice === $maxPrice) 
                        ? '$' . number_format($minPrice, 2) 
                        : '$' . number_format($minPrice, 2) . ' - $' . number_format($maxPrice, 2);

                    // Calculate total stock & stock status
                    $totalStock = 0;
                    $firstInStockVariant = null;
                    if (!empty($variants)) {
                        foreach ($variants as $v) {
                            $vStock = (int)($v['stock_quantity'] ?? 0);
                            $totalStock += $vStock;
                            if ($vStock > 0 && $firstInStockVariant === null) {
                                $firstInStockVariant = $v;
                            }
                        }
                        // Product has variants: It is ONLY out of stock if ALL variants have 0 stock!
                        $isOutOfStock = ($totalStock <= 0);
                    } else {
                        $totalStock = (int)($item['stock_quantity'] ?? 0);
                        $isOutOfStock = ($totalStock <= 0) || (strtolower(str_replace(' ', '_', $item['stock_status'] ?? '')) === 'out_of_stock');
                    }

                    $item['calculated_stock'] = $totalStock;
                    $item['is_out_of_stock'] = $isOutOfStock;
                    $item['first_in_stock_variant'] = $firstInStockVariant ?? (!empty($variants) ? $variants[0] : null);

                    $results[] = $item;
                }
            }

            return $results;
        } catch (\Exception $e) {
            error_log("Product::getFrequentlyBoughtProducts error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Ensure product_brands pivot table exists and is backfilled from products.brand_id
     */
    public static function ensureProductBrandsTable(PDO $db): bool
    {
        static $verified = false;
        if ($verified) return true;

        try {
            $chk = $db->query("SHOW TABLES LIKE 'product_brands'");
            if ($chk && $chk->fetchColumn()) {
                $verified = true;
                return true;
            }

            $db->exec("CREATE TABLE IF NOT EXISTS `product_brands` (
                `product_id` INT NOT NULL,
                `brand_id` INT NOT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`product_id`, `brand_id`),
                KEY `idx_pb_brand_id` (`brand_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $db->exec("INSERT IGNORE INTO `product_brands` (`product_id`, `brand_id`)
                       SELECT `id`, `brand_id` FROM `products` WHERE `brand_id` IS NOT NULL AND `brand_id` > 0");

            $verified = true;
            return true;
        } catch (\Exception $e) {
            error_log("Product::ensureProductBrandsTable error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get all brand IDs assigned to a product
     */
    public static function getBrandIds($productId)
    {
        $db = self::getDB();
        if (!$db || empty($productId)) return [];
        try {
            self::ensureProductBrandsTable($db);
            $stmt = $db->prepare("SELECT brand_id FROM product_brands WHERE product_id = ?");
            $stmt->execute([(int)$productId]);
            $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
            if (empty($ids)) {
                $pStmt = $db->prepare("SELECT brand_id FROM products WHERE id = ? LIMIT 1");
                $pStmt->execute([(int)$productId]);
                $primary = (int)$pStmt->fetchColumn();
                if ($primary > 0) $ids[] = $primary;
            }
            return array_values(array_unique(array_filter($ids)));
        } catch (\Exception $e) {
            error_log("Product::getBrandIds error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get all brand records assigned to a product
     */
    public static function getProductBrands($productId)
    {
        $db = self::getDB();
        if (!$db || empty($productId)) return [];
        try {
            self::ensureProductBrandsTable($db);
            $stmt = $db->prepare("
                SELECT b.id, b.name, b.slug
                FROM brands b
                WHERE b.id = (SELECT p.brand_id FROM products p WHERE p.id = ? LIMIT 1)
                   OR EXISTS (SELECT 1 FROM product_brands pb WHERE pb.product_id = ? AND pb.brand_id = b.id)
                ORDER BY b.sort_order ASC, b.name ASC
            ");
            $stmt->execute([(int)$productId, (int)$productId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Exception $e) {
            error_log("Product::getProductBrands error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get all collection IDs assigned to a product
     */
    public static function getCollectionIds($productId)
    {
        $db = self::getDB();
        if (!$db || empty($productId)) return [];
        try {
            $stmt = $db->prepare("SELECT collection_id FROM product_collections WHERE product_id = ?");
            $stmt->execute([(int)$productId]);
            return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        } catch (\Exception $e) {
            error_log("Product::getCollectionIds error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get all collection records assigned to a product
     */
    public static function getCollections($productId)
    {
        $db = self::getDB();
        if (!$db || empty($productId)) return [];
        try {
            $stmt = $db->prepare("
                SELECT c.id, c.name, c.slug, c.header_image_url
                FROM collections c 
                JOIN product_collections pc ON c.id = pc.collection_id 
                WHERE pc.product_id = ?
                ORDER BY c.name ASC
            ");
            $stmt->execute([(int)$productId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Exception $e) {
            error_log("Product::getCollections error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Published products whose title matches the storefront search.
     * New published products are included on the next search. Drafts and archived products are not.
     */
    public static function searchByTitle($query, $limit = 100)
    {
        $db = self::getDB();
        $query = trim((string)$query);
        if (!$db || $query === '') return [];

        try {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query);
            $contains = '%' . $escaped . '%';
            $starts = $escaped . '%';
            $limit = max(1, (int)$limit);

            $stmt = $db->prepare("
                SELECT p.id, p.title, p.name, p.slug, p.base_price, p.compare_price,
                       p.featured_image, p.stock_quantity, p.stock_status, p.is_bestseller,
                       b.name AS brand, b.slug AS brand_slug,
                       COALESCE((SELECT COUNT(*) FROM product_reviews pr WHERE pr.product_id = p.id AND pr.status = 'approved'), 0) AS reviews_count,
                       COALESCE((SELECT ROUND(AVG(rating), 2) FROM product_reviews pr WHERE pr.product_id = p.id AND pr.status = 'approved'), 0.00) AS rating_avg
                FROM products p
                LEFT JOIN brands b ON p.brand_id = b.id
                WHERE p.status = 'published' AND p.title LIKE ? ESCAPE '\\\\'
                ORDER BY (p.title LIKE ? ESCAPE '\\\\') DESC, p.title ASC
                LIMIT $limit
            ");
            $stmt->execute([$contains, $starts]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Exception $e) {
            error_log("Product::searchByTitle error: " . $e->getMessage());
            return [];
        }
    }
}
