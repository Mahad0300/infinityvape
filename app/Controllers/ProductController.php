<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Product;

class ProductController extends Controller
{
    public function index()
    {
        $identifier = $_GET['slug'] ?? ($_GET['p'] ?? ($_GET['id'] ?? null));
        
        $product = null;
        if (!empty($identifier)) {
            $product = Product::find($identifier);
            if (!$product) {
                http_response_code(404);
                $this->render('errors.404', ['uri' => 'Product Not Found: ' . htmlspecialchars($identifier)]);
                return;
            }
        } else {
            // Only if accessed via bare /product route without slug, load first published product
            $db = Product::getDB();
            if ($db) {
                $stmt = $db->query("SELECT id FROM products WHERE status = 'published' ORDER BY id ASC LIMIT 1");
                $first = $stmt->fetch(\PDO::FETCH_ASSOC);
                if ($first) {
                    $product = Product::find($first['id']);
                }
            }
        }

        if (!$product) {
            http_response_code(404);
            $this->render('errors.404', ['uri' => 'Product Not Found']);
            return;
        }

        // Product Status Access Control:
        // 1. Draft: Forbidden on storefront even via direct URL (returns 404).
        //    Only authenticated admins with explicit ?preview=admin can preview.
        $prodStatus = strtolower(trim($product['status'] ?? 'published'));
        $isAdminPreview = (!empty($_GET['preview']) && class_exists('\\App\\Core\\AdminAuth') && \App\Core\AdminAuth::check());

        if ($prodStatus === 'draft' && !$isAdminPreview) {
            http_response_code(404);
            $this->render('errors.404', ['uri' => 'Product Not Found: ' . htmlspecialchars($identifier ?? '')]);
            return;
        }

        // Clean URL & Case-Canonical Enforcement:
        // Redirect ?slug= / ?id= / ?p=, /products/..., or uppercase slug variants (e.g. 40K -> 40k) to clean canonical /product/{slug}
        $rawUri = $_SERVER['REQUEST_URI'] ?? '';
        $cleanSlug = !empty($product['slug']) ? $product['slug'] : $product['id'];
        $targetBaseUrl = url('product/' . urlencode($cleanSlug));
        $canonicalPath = rtrim(urldecode((string)parse_url($targetBaseUrl, PHP_URL_PATH)), '/');
        $currentPath   = rtrim(urldecode((string)parse_url($rawUri, PHP_URL_PATH)), '/');

        $hasLegacyQuery = (strpos($rawUri, '?slug=') !== false || strpos($rawUri, '?id=') !== false || strpos($rawUri, '?p=') !== false);
        if ($hasLegacyQuery || ($canonicalPath !== '' && $currentPath !== $canonicalPath)) {
            $queryPart = '';
            if (($qPos = strpos($rawUri, '?')) !== false) {
                parse_str(substr($rawUri, $qPos + 1), $params);
                unset($params['slug'], $params['id'], $params['p']);
                if (!empty($params)) {
                    $queryPart = '?' . http_build_query($params);
                }
            }
            header("HTTP/1.1 301 Moved Permanently");
            header("Location: " . $targetBaseUrl . $queryPart);
            exit;
        }

        $id = $product['id'];

        // Dynamic Product Specifications, Highlights & Content
        $productHighlights = Product::getHighlights($id, $product);
        $productSpecs      = Product::getSpecifications($id, $product);
        $productVariants   = Product::getVariants($id, $product);
        $productFaqs       = Product::getFaqs($id, $product);
        $productReviews    = Product::getReviews($id);
        $relatedPosts      = Product::getRelatedPosts($id);
        $productImages     = Product::getImages($id, $product);
        $relatedProducts   = Product::getRelatedProducts($id, $product['brand_id'] ?? null, $product['collection_id'] ?? null, 6);
        $fbtProducts       = Product::getFrequentlyBoughtProducts($product);

        $cleanLongDesc = !empty($product['long_desc']) ? trim(preg_replace('/\s+/', ' ', strip_tags($product['long_desc']))) : '';
        if (mb_strlen($cleanLongDesc) > 160) {
            $cleanLongDesc = mb_substr($cleanLongDesc, 0, 157) . '...';
        }
        $cleanShortDesc = !empty($product['short_desc']) ? trim(preg_replace('/\s+/', ' ', strip_tags($product['short_desc']))) : '';
        if (mb_strlen($cleanShortDesc) > 160) {
            $cleanShortDesc = mb_substr($cleanShortDesc, 0, 157) . '...';
        }

        $pageTitle = !empty($product['seo_title']) 
            ? trim($product['seo_title']) 
            : trim($product['title'] ?? ($product['name'] ?? 'Product'));

        $metaDesc = !empty($product['seo_description']) 
            ? trim($product['seo_description']) 
            : (!empty($cleanShortDesc) ? $cleanShortDesc : $cleanLongDesc);
        $canonicalUrl = url('product/' . urlencode(!empty($product['slug']) ? $product['slug'] : $product['id']));
        $breadcrumbCategory = $this->resolveBreadcrumbCategory($product);
        $contextualBrand = $this->resolveContextualBrand($product);

        $this->render('front.product.index', [
            'page_title'         => $pageTitle,
            'meta_description'   => $metaDesc,
            'canonical_url'      => $canonicalUrl,
            'page_js'            => 'product',
            'product'            => $product,
            'breadcrumbCategory' => $breadcrumbCategory,
            'contextualBrand'    => $contextualBrand,
            'productImages'      => $productImages,
            'relatedProducts'    => $relatedProducts,
            'productHighlights'  => $productHighlights,
            'productSpecs'       => $productSpecs,
            'productVariants'    => $productVariants,
            'productFaqs'        => $productFaqs,
            'productReviews'     => $productReviews,
            'relatedPosts'       => $relatedPosts,
            'fbtProducts'        => $fbtProducts,
            'isArchived'         => ($prodStatus === 'archived'),
            'isDraftPreview'     => $isAdminPreview
        ]);
    }

    /**
     * Resolve contextual brand for product detail page based on the brand page
     * the user navigated from (strictly validated against the product's assigned brands).
     */
    private function resolveContextualBrand(array $product): ?array
    {
        $productId = (int)($product['id'] ?? 0);
        if ($productId <= 0) {
            return null;
        }

        $assignedBrands = Product::getProductBrands($productId);
        if (empty($assignedBrands)) {
            return null;
        }

        $validBySlug = [];
        foreach ($assignedBrands as $bRow) {
            $bSlug = strtolower(trim((string)($bRow['slug'] ?? '')));
            $bName = trim((string)($bRow['name'] ?? ''));
            if ($bSlug !== '' && $bName !== '') {
                $validBySlug[$bSlug] = [
                    'id'   => (int)($bRow['id'] ?? 0),
                    'name' => $bName,
                    'slug' => (string)$bRow['slug'],
                ];
            }
        }

        if (empty($validBySlug)) {
            return null;
        }

        if (function_exists('session_init')) {
            session_init();
        }

        $referer = trim((string)($_SERVER['HTTP_REFERER'] ?? ''));
        $rawHost = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
        $currentHost = $rawHost !== '' ? strtolower((string)(parse_url('http://' . $rawHost, PHP_URL_HOST) ?? '')) : '';
        $matched = null;
        $isSameProductRefresh = false;

        if ($referer !== '') {
            $refHost = strtolower((string)(parse_url($referer, PHP_URL_HOST) ?? ''));
            if ($refHost !== '' && ($currentHost === '' || $refHost === $currentHost)) {
                $basePath = trim((string)(parse_url(base_url(), PHP_URL_PATH) ?? ''), '/');
                $refPath = trim((string)(parse_url($referer, PHP_URL_PATH) ?? ''), '/');

                if ($basePath !== '') {
                    if (stripos($refPath, $basePath . '/') === 0) {
                        $refPath = substr($refPath, strlen($basePath) + 1);
                    } elseif (strcasecmp($refPath, $basePath) === 0) {
                        $refPath = '';
                    }
                }
                $refPath = trim($refPath, '/');

                $prodSlug = strtolower(trim((string)($product['slug'] ?? '')));
                $lowerRefPath = strtolower($refPath);
                if (
                    $lowerRefPath === 'product/' . $prodSlug ||
                    $lowerRefPath === 'product/' . $productId
                ) {
                    $isSameProductRefresh = true;
                } elseif ($refPath !== '') {
                    $segments = array_values(array_filter(explode('/', $refPath), static fn($s) => $s !== ''));
                    $firstSeg = strtolower(urldecode($segments[0] ?? ''));
                    $candidateSlugs = [];

                    if (($firstSeg === 'brand' || $firstSeg === 'brands') && isset($segments[1])) {
                        $candidateSlugs[] = strtolower(urldecode($segments[1]));
                    } elseif (count($segments) === 1 && $firstSeg !== '') {
                        $candidateSlugs[] = $firstSeg;
                    }

                    $refQuery = parse_url($referer, PHP_URL_QUERY);
                    if (!empty($refQuery)) {
                        parse_str($refQuery, $qParams);
                        foreach (['brand', 'b'] as $qKey) {
                            if (!empty($qParams[$qKey]) && is_string($qParams[$qKey])) {
                                $candidateSlugs[] = strtolower(trim($qParams[$qKey]));
                            }
                        }
                    }

                    foreach (array_unique($candidateSlugs) as $candSlug) {
                        if ($candSlug !== '' && isset($validBySlug[$candSlug])) {
                            $matched = $validBySlug[$candSlug];
                            break;
                        }
                    }
                }
            }
        }

        if ($matched !== null) {
            $_SESSION['product_brand_ctx'][$productId] = $matched;
            return $matched;
        }

        if ($isSameProductRefresh && !empty($_SESSION['product_brand_ctx'][$productId])) {
            $cached = $_SESSION['product_brand_ctx'][$productId];
            $cachedSlug = strtolower(trim((string)($cached['slug'] ?? '')));
            if ($cachedSlug !== '' && isset($validBySlug[$cachedSlug])) {
                return $validBySlug[$cachedSlug];
            }
        }

        if ($referer !== '' && !$isSameProductRefresh) {
            unset($_SESSION['product_brand_ctx'][$productId]);
        }

        return null;
    }

    /**
     * Resolve parent category for product breadcrumb based on the collection/sub-collection
     * page the user navigated from (strictly validated against the product's assigned collections).
     */
    private function resolveBreadcrumbCategory(array $product): ?array
    {
        $productId = (int)($product['id'] ?? 0);
        if ($productId <= 0) {
            return null;
        }

        $assigned = Product::getProductBreadcrumbCategories($productId);
        if (empty($assigned)) {
            return null;
        }

        $validParentsBySlug = [];
        $validByCollectionSlug = [];
        $validParentsById = [];
        $validByCollectionId = [];
        foreach ($assigned as $row) {
            $pSlug = strtolower(trim((string)($row['parent_slug'] ?? '')));
            $pName = trim((string)($row['parent_name'] ?? ''));
            $cSlug = strtolower(trim((string)($row['collection_slug'] ?? '')));
            $pId = (int)($row['parent_id'] ?? 0);
            $cId = (int)($row['collection_id'] ?? 0);

            if ($pSlug !== '' && $pName !== '') {
                $entry = ['name' => $pName, 'slug' => (string)$row['parent_slug']];
                $validParentsBySlug[$pSlug] = $entry;
                if ($cSlug !== '') {
                    $validByCollectionSlug[$cSlug] = $entry;
                }
                if ($pId > 0) {
                    $validParentsById[$pId] = $entry;
                }
                if ($cId > 0) {
                    $validByCollectionId[$cId] = $entry;
                }
            }
        }

        if (empty($validParentsBySlug)) {
            return null;
        }

        if (function_exists('session_init')) {
            session_init();
        }

        $referer = trim((string)($_SERVER['HTTP_REFERER'] ?? ''));
        $rawHost = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
        $currentHost = $rawHost !== '' ? strtolower((string)(parse_url('http://' . $rawHost, PHP_URL_HOST) ?? '')) : '';
        $matched = null;
        $isSameProductRefresh = false;
        $isHomeReferrer = false;

        if ($referer !== '') {
            $refHost = strtolower((string)(parse_url($referer, PHP_URL_HOST) ?? ''));
            if ($refHost !== '' && ($currentHost === '' || $refHost === $currentHost)) {
                $basePath = trim((string)(parse_url(base_url(), PHP_URL_PATH) ?? ''), '/');
                $refPath = trim((string)(parse_url($referer, PHP_URL_PATH) ?? ''), '/');

                if ($basePath !== '') {
                    if (stripos($refPath, $basePath . '/') === 0) {
                        $refPath = substr($refPath, strlen($basePath) + 1);
                    } elseif (strcasecmp($refPath, $basePath) === 0) {
                        $refPath = '';
                    }
                }
                $refPath = trim($refPath, '/');

                $prodSlug = strtolower(trim((string)($product['slug'] ?? '')));
                $lowerRefPath = strtolower($refPath);
                if ($lowerRefPath === '' || $lowerRefPath === 'index.php' || $lowerRefPath === 'home') {
                    $isHomeReferrer = true;
                } elseif (
                    $lowerRefPath === 'product/' . $prodSlug ||
                    $lowerRefPath === 'product/' . $productId
                ) {
                    $isSameProductRefresh = true;
                } elseif ($refPath !== '') {
                    $segments = array_values(array_filter(explode('/', $refPath), static fn($s) => $s !== ''));
                    $firstSeg = strtolower(urldecode($segments[0] ?? ''));
                    $ignoredPrefixes = [
                        'product', 'products', 'brand', 'brands', 'blog', 'page', 'pages',
                        'admin', 'account', 'my-account', 'cart', 'checkout', 'search', 'tag',
                        'api', 'contact-us', 'about-us', 'faqs', 'track-order'
                    ];

                    $candidateSlugs = [];
                    if (!in_array($firstSeg, $ignoredPrefixes, true)) {
                        if (($firstSeg === 'collection' || $firstSeg === 'collections') && isset($segments[1])) {
                            $candidateSlugs[] = strtolower(urldecode($segments[1]));
                        } elseif (count($segments) === 1) {
                            $candidateSlugs[] = $firstSeg;
                        } elseif (count($segments) >= 2) {
                            // Prefer child slug first, then parent slug
                            $candidateSlugs[] = strtolower(urldecode($segments[1]));
                            $candidateSlugs[] = $firstSeg;
                        }
                    }

                    // Also check legacy query params if present
                    $refQuery = parse_url($referer, PHP_URL_QUERY);
                    if (!empty($refQuery)) {
                        parse_str($refQuery, $qParams);
                        foreach (['collection', 'cat', 'c'] as $qKey) {
                            if (!empty($qParams[$qKey]) && is_string($qParams[$qKey])) {
                                $candidateSlugs[] = strtolower(trim($qParams[$qKey]));
                            }
                        }
                    }

                    foreach (array_unique($candidateSlugs) as $candSlug) {
                        if ($candSlug === '' || $candSlug === 'all' || $candSlug === 'shop') {
                            continue;
                        }
                        if (isset($validByCollectionSlug[$candSlug])) {
                            $matched = $validByCollectionSlug[$candSlug];
                            break;
                        }
                        if (isset($validParentsBySlug[$candSlug])) {
                            $matched = $validParentsBySlug[$candSlug];
                            break;
                        }
                        if (class_exists('\\App\\Models\\Collection')) {
                            $refCol = \App\Models\Collection::findBySlug($candSlug);
                            if ($refCol) {
                                $refParentSlug = !empty($refCol['parent_slug'])
                                    ? strtolower(trim((string)$refCol['parent_slug']))
                                    : strtolower(trim((string)($refCol['slug'] ?? '')));
                                if ($refParentSlug !== '' && isset($validParentsBySlug[$refParentSlug])) {
                                    $matched = $validParentsBySlug[$refParentSlug];
                                    break;
                                }
                            }
                        }
                    }
                }
            }
        }

        // Home showcase section click context (short-lived cookie set on click, strictly validated)
        $cookieCid = isset($_COOKIE['iv_bc_cid']) ? (int)$_COOKIE['iv_bc_cid'] : 0;
        if (isset($_COOKIE['iv_bc_cid']) && !headers_sent()) {
            setcookie('iv_bc_cid', '', time() - 3600, '/');
        }
        if ($matched === null && $cookieCid > 0 && ($isHomeReferrer || $referer === '')) {
            if (isset($validByCollectionId[$cookieCid])) {
                $matched = $validByCollectionId[$cookieCid];
            } elseif (isset($validParentsById[$cookieCid])) {
                $matched = $validParentsById[$cookieCid];
            }
        }

        if ($matched !== null) {
            if (session_status() === PHP_SESSION_ACTIVE) {
                if (!isset($_SESSION['product_breadcrumb_parent']) || !is_array($_SESSION['product_breadcrumb_parent'])) {
                    $_SESSION['product_breadcrumb_parent'] = [];
                }
                $_SESSION['product_breadcrumb_parent'][$productId] = $matched;
            }
            return $matched;
        }

        if (($referer === '' || $isSameProductRefresh) && session_status() === PHP_SESSION_ACTIVE) {
            $saved = $_SESSION['product_breadcrumb_parent'][$productId] ?? null;
            if (is_array($saved) && !empty($saved['slug'])) {
                $savedSlug = strtolower(trim((string)$saved['slug']));
                if (isset($validParentsBySlug[$savedSlug])) {
                    return $validParentsBySlug[$savedSlug];
                }
            }
        } elseif (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['product_breadcrumb_parent'][$productId])) {
            unset($_SESSION['product_breadcrumb_parent'][$productId]);
        }

        return null;
    }

    /**
     * Handle Customer Review Submission
     */
    public function submitReview()
    {
        $input = [];
        $rawJson = file_get_contents('php://input');
        if (!empty($rawJson)) {
            $decoded = json_decode($rawJson, true);
            if (is_array($decoded)) {
                $input = $decoded;
            }
        }
        if (empty($input)) {
            $input = $_POST;
        }

        $productId    = (int)($input['product_id'] ?? 0);
        $customerName = trim($input['nickname'] ?? ($input['customer_name'] ?? ''));
        $title        = trim($input['title'] ?? '');
        $comment      = trim($input['comment'] ?? ($input['body'] ?? ''));
        $rating       = max(1, min(5, (int)($input['rating'] ?? 5)));

        if (!$productId || empty($customerName) || empty($title) || empty($comment)) {
            http_response_code(400);
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'All fields (Nickname, Rating, Title, and Review) are required.'
            ]);
            return;
        }

        $reviewId = \App\Models\Review::create([
            'product_id'    => $productId,
            'customer_name' => $customerName,
            'rating'        => $rating,
            'title'         => $title,
            'comment'       => $comment,
            'status'        => 'pending'
        ]);

        if ($reviewId) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'status'  => 'pending',
                'message' => 'Thank you! Your review has been submitted and is pending moderation. It will be published once approved by our team.'
            ]);
            return;
        }

        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Unable to save review. Please try again.'
        ]);
    }
}
