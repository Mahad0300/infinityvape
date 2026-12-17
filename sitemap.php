<?php
/**
 * Dynamic XML Sitemap & Sitemap Index Generator
 * - /sitemap.xml or /sitemap.php            -> Sitemap Index (<sitemapindex>)
 * - /sitemap-pages.xml                      -> Core & Static Pages
 * - /sitemap-collections.xml                -> Active Collections
 * - /sitemap-brands.xml                     -> Active Brands
 * - /sitemap-products.xml                   -> Published Products
 * - /sitemap-blog-categories.xml            -> Blog Index & Blog Categories
 * - /sitemap-blogs.xml                      -> Active Blog Posts
 */

if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', __DIR__);
}

require_once ROOT_PATH . '/app/Core/Autoloader.php';

@date_default_timezone_set(config('app.timezone', 'Asia/Karachi'));

if (!headers_sent()) {
    header('Content-Type: application/xml; charset=UTF-8');
    header('X-Robots-Tag: index, follow', true);
}

$db = \App\Core\Database::getConnection();
$type = strtolower(trim((string)($_GET['type'] ?? '')));
$seenUrls = [];

$escapeXml = static function (string $value): string {
    return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
};

$formatLastMod = static function ($dateVal): ?string {
    if (empty($dateVal) || $dateVal === '0000-00-00 00:00:00' || $dateVal === '0000-00-00') {
        return null;
    }
    $ts = strtotime((string)$dateVal);
    return $ts !== false ? date('c', $ts) : null;
};

$hasColumn = static function (\PDO $db, string $table, string $column): bool {
    try {
        $stmt = $db->prepare("SHOW COLUMNS FROM `{$table}` LIKE ?");
        $stmt->execute([$column]);
        return (bool)$stmt->fetch();
    } catch (\Throwable $e) {
        return false;
    }
};

$renderUrlNode = static function (string $path, $lastmod = null, string $changefreq = 'weekly', string $priority = '0.8') use (&$seenUrls, $escapeXml, $formatLastMod): string {
    $cleanPath = ltrim($path, '/');
    $fullUrl = $cleanPath === '' ? rtrim(url(), '/') . '/' : url($cleanPath);

    if (isset($seenUrls[$fullUrl])) {
        return '';
    }
    $seenUrls[$fullUrl] = true;

    $xml  = "  <url>\n";
    $xml .= "    <loc>" . $escapeXml($fullUrl) . "</loc>\n";

    $formattedDate = $formatLastMod($lastmod) ?? date('c');
    $xml .= "    <lastmod>" . $escapeXml($formattedDate) . "</lastmod>\n";

    $xml .= "    <changefreq>" . $escapeXml($changefreq) . "</changefreq>\n";
    $xml .= "    <priority>" . $escapeXml($priority) . "</priority>\n";
    $xml .= "  </url>\n";

    return $xml;
};

$allowedTypes = ['pages', 'collections', 'brands', 'products', 'blog-categories', 'blogs'];

// Default: Sitemap Index (/sitemap.xml or /sitemap.php)
if ($type === '' || !in_array($type, $allowedTypes, true)) {
    $now = date('c');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

    foreach ($allowedTypes as $subType) {
        $subUrl = url('sitemap-' . $subType . '.xml');
        echo "  <sitemap>\n";
        echo "    <loc>" . $escapeXml($subUrl) . "</loc>\n";
        echo "    <lastmod>" . $escapeXml($now) . "</lastmod>\n";
        echo "  </sitemap>\n";
    }

    echo '</sitemapindex>' . "\n";
    exit;
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

if ($type === 'pages') {
    echo $renderUrlNode('', date('Y-m-d'), 'daily', '1.0');
    echo $renderUrlNode('shop', date('Y-m-d'), 'daily', '0.9');
    echo $renderUrlNode('collections', date('Y-m-d'), 'daily', '0.9');
    echo $renderUrlNode('brands', date('Y-m-d'), 'daily', '0.9');
    echo $renderUrlNode('blog', date('Y-m-d'), 'daily', '0.8');

    $staticPages = [
        'page/shipping-policy',
        'page/refund-policy',
        'page/fda-disclaimer',
        'page/terms-and-conditions',
        'page/privacy-policy',
        'page/contact-us',
        'page/faqs',
        'page/track-order',
    ];
    foreach ($staticPages as $pagePath) {
        $slug = basename($pagePath);
        $viewFile = ROOT_PATH . '/views/front/page/' . $slug . '.php';
        $pageLastMod = file_exists($viewFile) ? date('c', filemtime($viewFile)) : date('c');
        echo $renderUrlNode($pagePath, $pageLastMod, 'monthly', '0.4');
    }
}

if ($db) {
    if ($type === 'collections') {
        try {
            $colExtra = [];
            if ($hasColumn($db, 'collections', 'updated_at')) $colExtra[] = 'c.updated_at';
            if ($hasColumn($db, 'collections', 'created_at')) $colExtra[] = 'c.created_at';
            $colUpdatedSel = !empty($colExtra) ? (implode(', ', $colExtra) . ', ') : '';
            $colStmt = $db->query("
                SELECT c.slug, c.custom_url_path, {$colUpdatedSel}parent.slug AS parent_slug
                FROM collections c
                LEFT JOIN collections parent ON c.parent_id = parent.id
                WHERE c.is_active = 1 AND c.slug IS NOT NULL AND c.slug != ''
                ORDER BY c.sort_order ASC, c.id ASC
            ");
            while ($row = $colStmt->fetch(PDO::FETCH_ASSOC)) {
                $customPath = trim((string)($row['custom_url_path'] ?? ''));
                if ($customPath !== '' && strpos($customPath, '/collections/') !== 0) {
                    $path = ltrim($customPath, '/');
                } elseif (!empty($row['parent_slug'])) {
                    $path = rawurlencode($row['parent_slug']) . '/' . rawurlencode($row['slug']);
                } else {
                    $path = rawurlencode($row['slug']);
                }
                $lastmod = $row['updated_at'] ?? ($row['created_at'] ?? null);
                echo $renderUrlNode($path, $lastmod, 'weekly', '0.85');
            }
        } catch (\Throwable $e) {
            error_log('Sitemap collections error: ' . $e->getMessage());
        }
    }

    if ($type === 'brands') {
        try {
            $brandCols = ['slug'];
            if ($hasColumn($db, 'brands', 'updated_at')) $brandCols[] = 'updated_at';
            if ($hasColumn($db, 'brands', 'created_at')) $brandCols[] = 'created_at';
            $brandStmt = $db->query("
                SELECT " . implode(', ', $brandCols) . "
                FROM brands
                WHERE is_active = 1 AND slug IS NOT NULL AND slug != ''
                ORDER BY sort_order ASC, id ASC
            ");
            while ($row = $brandStmt->fetch(PDO::FETCH_ASSOC)) {
                $lastmod = $row['updated_at'] ?? ($row['created_at'] ?? null);
                echo $renderUrlNode('brand/' . rawurlencode($row['slug']), $lastmod, 'weekly', '0.8');
            }
        } catch (\Throwable $e) {
            error_log('Sitemap brands error: ' . $e->getMessage());
        }
    }

    if ($type === 'products') {
        try {
            $prodCols = ['id', 'slug'];
            if ($hasColumn($db, 'products', 'updated_at')) $prodCols[] = 'updated_at';
            if ($hasColumn($db, 'products', 'created_at')) $prodCols[] = 'created_at';
            $prodStmt = $db->query("
                SELECT " . implode(', ', $prodCols) . "
                FROM products
                WHERE status = 'published'
                ORDER BY id DESC
            ");
            while ($row = $prodStmt->fetch(PDO::FETCH_ASSOC)) {
                $slugOrId = !empty($row['slug']) ? $row['slug'] : (string)$row['id'];
                $lastmod = $row['updated_at'] ?? ($row['created_at'] ?? null);
                echo $renderUrlNode('product/' . rawurlencode($slugOrId), $lastmod, 'weekly', '0.9');
            }
        } catch (\Throwable $e) {
            error_log('Sitemap products error: ' . $e->getMessage());
        }
    }

    if ($type === 'blog-categories') {
        echo $renderUrlNode('blog', date('Y-m-d'), 'daily', '0.8');
        try {
            $catCols = ['slug'];
            if ($hasColumn($db, 'blog_categories', 'updated_at')) $catCols[] = 'updated_at';
            if ($hasColumn($db, 'blog_categories', 'created_at')) $catCols[] = 'created_at';
            $blogCatStmt = $db->query("
                SELECT " . implode(', ', $catCols) . "
                FROM blog_categories
                WHERE slug IS NOT NULL AND slug != ''
                ORDER BY id ASC
            ");
            while ($row = $blogCatStmt->fetch(PDO::FETCH_ASSOC)) {
                $lastmod = $row['updated_at'] ?? ($row['created_at'] ?? null);
                echo $renderUrlNode(rawurlencode($row['slug']), $lastmod, 'weekly', '0.7');
            }
        } catch (\Throwable $e) {
            error_log('Sitemap blog categories error: ' . $e->getMessage());
        }
    }

    if ($type === 'blogs') {
        try {
            $blogCols = ['slug'];
            if ($hasColumn($db, 'blog_posts', 'updated_at')) $blogCols[] = 'updated_at';
            if ($hasColumn($db, 'blog_posts', 'published_at')) $blogCols[] = 'published_at';
            $orderCol = $hasColumn($db, 'blog_posts', 'published_at') ? 'published_at DESC, id DESC' : 'id DESC';
            $blogStmt = $db->query("
                SELECT " . implode(', ', $blogCols) . "
                FROM blog_posts
                WHERE is_active = 1 AND slug IS NOT NULL AND slug != ''
                ORDER BY {$orderCol}
            ");
            while ($row = $blogStmt->fetch(PDO::FETCH_ASSOC)) {
                $lastmod = $row['updated_at'] ?? ($row['published_at'] ?? null);
                echo $renderUrlNode(rawurlencode($row['slug']), $lastmod, 'monthly', '0.7');
            }
        } catch (\Throwable $e) {
            error_log('Sitemap blog posts error: ' . $e->getMessage());
        }
    }
}

echo '</urlset>' . "\n";
