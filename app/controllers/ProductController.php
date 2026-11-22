<?php
final class ProductController {
 public function home(): void { $this->render('home'); }
 public function index(): void { $this->render('shop'); }
 public function show(): void { $this->render('detail'); }
    public function suggest(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $search = $this->searchTerm();
        $suggestions = [];
        if ($search !== '') {
            require APP_ROOT . '/database.php';
            $catalog = ProductModel::search($conn, ['category' => 'nu', 'search' => $search], 'new', 5);
            foreach ($catalog['products'] as $product) {
                $suggestions[] = [
                    'id' => (int) $product['id'],
                    'name' => $product['name'],
                    'image' => $product['main_image'] ?: ($product['shared_image'] ?: 'assets/images/no-image.svg'),
                    'price' => flora_money($product['price']),
                ];
            }
        }

        echo json_encode($suggestions, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    private function searchTerm(): string
    {
        $query = $_GET['q'] ?? '';
        return is_string($query) && preg_match('/\A.{0,100}/us', trim($query), $match) === 1 ? $match[0] : '';
    }

 private function render(string $mode): void {
 require APP_ROOT.'/database.php';
$groups = flora_catalog_groups();
$group = $_GET['group'] ?? '';
if (!is_string($group) || ($group !== 'sale' && !isset($groups[$group]))) {
    $group = '';
}
$banner = $_GET['banner'] ?? '';
$initialBanner = in_array($banner, ['1', '2', '3'], true) ? (int) $banner : 1;
$collectionName = $mode === 'home'
    ? ([2 => 'Thu Đông', 3 => 'Xuân Nhiên'][$initialBanner] ?? null)
    : null;
$search = $this->searchTerm();
$saleOptions = $group === 'sale' ? flora_sale_options() : [];
$saleCategory = $_GET['sale_category'] ?? '';
if (!is_string($saleCategory) || !isset($groups[$saleCategory]) || $group !== 'sale') {
    $saleCategory = '';
}
$sort = $_GET['sort'] ?? '';
if ($group === 'sale') {
    $sort = is_string($sort) && isset($saleOptions[$sort]) ? $sort : 'price_asc';
} elseif (!in_array($sort, ['new', 'price_asc', 'price_desc'], true)) {
    $sort = 'new';
}
$minPrice = isset($_GET['min_price']) && is_scalar($_GET['min_price']) && ctype_digit((string) $_GET['min_price'])
    ? (int) $_GET['min_price'] : null;
$maxPrice = isset($_GET['max_price']) && is_scalar($_GET['max_price']) && ctype_digit((string) $_GET['max_price'])
    ? (int) $_GET['max_price'] : null;
$page = isset($_GET['page']) && is_scalar($_GET['page']) && ctype_digit((string) $_GET['page'])
    ? max(1, (int) $_GET['page']) : 1;
$page = min($page, 100000);
$perPage = 8;
$productId = $mode === 'detail' && isset($_GET['id']) && is_scalar($_GET['id']) && ctype_digit((string) $_GET['id'])
    ? (int) $_GET['id'] : null;
$view = $mode === 'home' ? 'home' : 'shop';
$currentUser = Auth::user();
$cartCount = ProductModel::cartCount($conn, (int) ($currentUser['id'] ?? 0));
$categoryId = isset($_GET['category_id']) && is_scalar($_GET['category_id']) && ctype_digit((string)$_GET['category_id']) ? (int)$_GET['category_id'] : null;
$detail = null;
$relatedProducts = [];
$variants = [];
$images = [];
if ($productId !== null) {
    $detailResult = ProductModel::search($conn, ['id' => $productId, 'category' => 'nu'], 'new', 1);
    $detail = $detailResult['products'][0] ?? null;
    if ($detail !== null) {
        $variants = ProductModel::variants($conn, $productId);
        $images = ProductModel::images($conn, $productId);
        $relatedProducts = ProductModel::search($conn, [
            'category_id' => (int) $detail['category_id'],
            'category' => 'nu',
            'exclude_id' => $productId,
        ], 'new', 5)['products'];
        $this->recordEvent($conn, 'view_product', $productId);
    }
}

$category = 'nu';
$catalogGroup = $group === 'sale' ? $saleCategory : $group;
$saleOption = $saleOptions[$sort] ?? [];
$filterValues = [
    'category_id' => $categoryId,
    'category' => $category,
    'category_names' => $groups[$catalogGroup]['categories'] ?? [],
    'on_sale' => $group === 'sale',
    'search' => $search,
    'min_price' => isset($saleOption['minimum_price']) ? max($minPrice ?? 0, $saleOption['minimum_price']) : $minPrice,
    'max_price' => $maxPrice,
    'discount_percent' => $saleOption['percent'] ?? null,
];
if ($mode === 'shop' && $search !== '') {
    $this->recordEvent($conn, 'search', null, $search);
}
$featured = $newest = $collectionProducts = [];
if ($collectionName !== null) {
    $collectionProducts = ProductModel::search($conn, [
        'category' => 'nu',
        'collection' => $collectionName,
    ], 'new')['products'];
} elseif ($mode === 'home') {
    $featured = ProductModel::search($conn, ['category' => 'nu', 'featured' => true], 'new', 6)['products'];
    $newest = ProductModel::search($conn, ['category' => 'nu'], 'new', 4)['products'];
}
$catalog = ['total' => 0, 'products' => []];
$pageCount = 1;
if ($mode === 'shop') {
    $catalog = ProductModel::search($conn, $filterValues, $sort, $perPage, ($page - 1) * $perPage);
    $pageCount = max(1, (int) ceil($catalog['total'] / $perPage));
    if ($page > $pageCount) {
        $page = $pageCount;
        $catalog = ProductModel::search($conn, $filterValues, $sort, $perPage, ($page - 1) * $perPage);
    }
}

$quickVariants = [];
$quickBuyEnabled = !in_array($currentUser['role'] ?? '', ['admin', 'carrier'], true);
if ($quickBuyEnabled) {
    $quickProducts = match ($mode) {
        'home' => array_merge($featured, $newest, $collectionProducts),
        'detail' => $relatedProducts,
        'shop' => $catalog['products'],
    };
    $productIds = array_values(array_unique(array_column($quickProducts, 'id')));
    $quickVariants = ProductModel::variantsByProduct($conn, $productIds);
}

$queryParams = array_filter([
    'route' => 'products',
    'category_id' => $categoryId,
    'category' => $category,
    'group' => $group,
    'sale_category' => $saleCategory,
    'q' => $search,
    'min_price' => $minPrice,
    'max_price' => $maxPrice,
    'sort' => $sort !== 'new' ? $sort : null,
], static function ($value): bool {
    return $value !== null && $value !== '';
});

if ($mode === 'detail' && $detail === null) { http_response_code(404); require APP_ROOT.'/app/views/errors/404.php'; return; }
$title = $detail !== null ? $detail['name'] . ' | Flora'
    : ($collectionName !== null ? $collectionName . ' | Flora'
        : ($mode === 'home' ? 'Flora | Thời trang nữ' : 'Cửa hàng | Flora'));
require APP_ROOT.'/app/views/storefront/page.php';

}

private function recordEvent(mysqli $conn, string $event, ?int $productId, string $keyword = ''): void
{
    if (empty($_SESSION['tracking_session_key'])) {
        $_SESSION['tracking_session_key'] = bin2hex(random_bytes(16));
    }

    $user = Auth::user();
    $userId = isset($user['id']) ? (int) $user['id'] : null;
    $events = new UserEventModel($conn);

    try {
        if ($event === 'view_product' && $productId !== null) {
            $events->logProductView($userId, (string) $_SESSION['tracking_session_key'], $productId);
        } elseif ($event === 'search') {
            $events->logSearch($userId, (string) $_SESSION['tracking_session_key'], $keyword);
        }
    } catch (mysqli_sql_exception | InvalidArgumentException $error) {
        error_log('Flora user event write failed (' . $event . '): ' . $error->getCode());
    }
}
}
