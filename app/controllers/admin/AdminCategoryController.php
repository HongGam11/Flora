<?php
final class AdminCategoryController
{
    private CategoryModel $categories;

    public function __construct()
    {
        Auth::requireRole(['admin', 'staff']);
        require APP_ROOT . '/database.php';
        $this->categories = new CategoryModel($conn);
    }

    public function index(): void
    {
        $keyword = is_string($_GET['q'] ?? null) ? substr(trim($_GET['q']), 0, 100) : '';
        flora_catalog_page('categories/index', $this->categories->getAdminList($keyword) + compact('keyword'));
    }
    public function form(): void
    {
        $id = isset($_GET['id']) && $_GET['id'] !== '' ? flora_catalog_queryId('id') : null;
        $item = $id ? $this->categories->findById($id) : null;
        if ($id && (!$item || $item['parent_id'] === null)) flora_catalog_notFound();
        $roots = $this->categories->storefrontRoots();
        flora_catalog_page('categories/form', compact('item', 'roots'));
    }
    public function save(): void
    {
        flora_catalog_handle(function () {
            $this->categories->save(flora_catalog_optionalId($_POST['id'] ?? null), flora_catalog_id('parent_id'), flora_catalog_text('name'), flora_catalog_text('status'));
            flora_catalog_success('Đã lưu danh mục.');
            flora_catalog_redirect('admin_categories');
        }, 'admin_categories');
    }
    public function visibility(): void
    {
        flora_catalog_handle(function () {
            $status = flora_catalog_text('status');
            if (!in_array($status, ['active', 'inactive'], true)) {
                throw new DomainException('Trạng thái không hợp lệ.');
            }
            $this->categories->setVisibility(flora_catalog_id('id'), $status === 'active');
            flora_catalog_success($status === 'active' ? 'Danh mục đã được khôi phục.' : 'Danh mục đã được ẩn.');
            flora_catalog_redirect('admin_categories');
        }, 'admin_categories');
    }
}
