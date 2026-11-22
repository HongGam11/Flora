<?php
final class AdminProductController
{
    private ProductModel $products;
    private CategoryModel $categories;
    private ProductVariantModel $variants;
    private ProductImageModel $images;

    public function __construct()
    {
        Auth::requireRole(['admin', 'staff']);
        require APP_ROOT . '/database.php';
        $this->products = new ProductModel($conn);
        $this->categories = new CategoryModel($conn);
        $this->variants = new ProductVariantModel($conn);
        $this->images = new ProductImageModel($conn);
    }

    public function index(): void
    {
        $keyword = is_string($_GET['q'] ?? null) ? substr(trim($_GET['q']), 0, 100) : '';
        flora_catalog_page('products/index', $this->products->getAdminList($keyword) + compact('keyword'));
    }
    public function form(): void
    {
        $id = isset($_GET['id']) && $_GET['id'] !== '' ? flora_catalog_queryId('id') : null;
        $item = $id ? $this->products->findById($id) : null;
        if ($id && !$item) flora_catalog_notFound();
        flora_catalog_page('products/form', ['item'=>$item, 'categories'=>$this->categories->childCategories()]);
    }
    public function save(): void
    {
        flora_catalog_handle(function () {
            $id = $this->products->save(flora_catalog_optionalId($_POST['id'] ?? null), flora_catalog_id('category_id'), flora_catalog_text('name'), flora_catalog_text('description'));
            flora_catalog_success('Đã lưu sản phẩm. Sản phẩm mới cần ảnh chính và biến thể trước khi mở bán.');
            flora_catalog_redirect('admin_products_form', ['id'=>$id]);
        }, 'admin_products');
    }
    public function publish(): void
    {
        flora_catalog_handle(function () {
            $status = flora_catalog_text('status');
            if (!in_array($status, ['active','inactive'], true)) throw new DomainException('Trạng thái không hợp lệ.');
            $this->products->setStatus(flora_catalog_id('id'), $status === 'active');
            flora_catalog_success($status === 'active' ? 'Đã mở bán sản phẩm.' : 'Đã ẩn sản phẩm khỏi cửa hàng.');
            flora_catalog_redirect('admin_products');
        }, 'admin_products');
    }
    public function images(): void
    {
        $id = flora_catalog_queryId('id');
        $product = $this->products->findById($id);
        if (!$product) flora_catalog_notFound();
        flora_catalog_page('products/images', ['product'=>$product, 'images'=>$this->images->getByProductId($id), 'colors'=>$this->variants->colors()]);
    }
    public function addImage(): void
    {
        flora_catalog_handle(function () {
            $id = flora_catalog_id('product_id');
            $this->images->add($id, flora_catalog_optionalId($_POST['color_id'] ?? null), flora_catalog_text('image_path'), isset($_POST['is_main']));
            flora_catalog_success('Đã thêm ảnh sản phẩm.');
            flora_catalog_redirect('admin_products_images', ['id'=>$id]);
        }, 'admin_products');
    }
    public function updateImage(): void
    {
        flora_catalog_handle(function () {
            $id = flora_catalog_id('product_id');
            $this->images->update($id, flora_catalog_id('image_id'), flora_catalog_optionalId($_POST['color_id'] ?? null), flora_catalog_text('image_path'), flora_catalog_integer($_POST['sort_order'] ?? 0, 0, 1000000));
            flora_catalog_success('Đã lưu URL ảnh.');
            flora_catalog_redirect('admin_products_images', ['id'=>$id]);
        }, 'admin_products');
    }
    public function mainImage(): void
    {
        flora_catalog_handle(function () {
            $id = flora_catalog_id('product_id');
            $this->images->setMain($id, flora_catalog_id('image_id'));
            flora_catalog_success('Đã chọn ảnh chính.');
            flora_catalog_redirect('admin_products_images', ['id'=>$id]);
        }, 'admin_products');
    }
    public function uploadImage(): void
    {
        flora_catalog_handle(function () {
            $id = flora_catalog_id('product_id');
            $color = flora_catalog_optionalId($_POST['color_id'] ?? null);
            $files = $_FILES['images'] ?? $_FILES['image'] ?? null;
            if (!is_array($files)) throw new DomainException('Vui lòng chọn ảnh');

            // Chuẩn hóa form nhiều ảnh; vẫn nhận form một ảnh của bản cũ.
            if (!is_array($files['tmp_name'] ?? null)) {
                foreach (['tmp_name','error','size','name'] as $key) {
                    $files[$key] = [$files[$key] ?? null];
                }
            }
            $count = count($files['tmp_name']);
            if ($count < 1 || $count > 10) throw new DomainException('Mỗi lần tải từ 1 đến 10 ảnh');
            foreach (['tmp_name','error','size','name'] as $key) {
                if (!is_array($files[$key] ?? null) || array_keys($files[$key]) !== range(0, $count - 1)) {
                    throw new DomainException('Danh sách ảnh không hợp lệ');
                }
            }
            $validated = [];
            $mimeReader = new finfo(FILEINFO_MIME_TYPE);
            for ($i = 0; $i < $count; $i++) {
                $tmp = $files['tmp_name'][$i];
                $error = $files['error'][$i];
                $size = $files['size'][$i];
                $label = 'Ảnh số ' . ($i + 1) . ': ';
                if (!is_string($tmp) || !is_int($error) || !is_int($size)) throw new DomainException($label . 'dữ liệu không hợp lệ');
                if ($error !== UPLOAD_ERR_OK) throw new DomainException($label . 'không thể tải lên (mã lỗi ' . $error . ')');
                if (!is_uploaded_file($tmp)) throw new DomainException($label . 'file tải lên không hợp lệ');
                if ($size <= 0 || $size > 5 * 1024 * 1024) throw new DomainException($label . 'dung lượng phải từ 1 byte đến 5 MB');
                $mime = $mimeReader->file($tmp);
                $ext = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime] ?? null;
                $svg = null;
                if ($ext === null) {
                    $svg = $this->validatedSvg($tmp);
                    $ext = 'svg';
                } elseif (@getimagesize($tmp) === false) {
                    throw new DomainException($label . 'ảnh JPG, PNG hoặc WebP không hợp lệ');
                }
                $validated[] = ['tmp'=>$tmp, 'ext'=>$ext, 'svg'=>$svg];
            }

            $dir = APP_ROOT . '/uploads/products';
            if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) throw new DomainException('Không thể tạo thư mục lưu ảnh');
            $paths = [];
            try {
                foreach ($validated as $file) {
                    $name = bin2hex(random_bytes(16)) . '.' . $file['ext'];
                    $relative = 'uploads/products/' . $name;
                    if (!move_uploaded_file($file['tmp'], APP_ROOT . '/' . $relative)) throw new DomainException('Không thể lưu file ảnh');
                    $paths[] = $relative;
                    if ($file['svg'] !== null && file_put_contents(APP_ROOT . '/' . $relative, $file['svg'], LOCK_EX) === false) {
                        throw new DomainException('Không thể lưu SVG đã kiểm tra');
                    }
                }
                $this->images->addImages($id, $color, $paths, isset($_POST['is_main']));
            } catch (Throwable $error) {
                foreach ($paths as $path) @unlink(APP_ROOT . '/' . $path);
                throw $error;
            }
            flora_catalog_success('Đã tải ' . count($paths) . ' ảnh sản phẩm.');
            flora_catalog_redirect('admin_products_images', ['id'=>$id]);
        }, 'admin_products');
    }

    /** Chỉ nhận SVG tĩnh; không tải tài nguyên ngoài hoặc chạy mã trong SVG. */
    private function validatedSvg(string $path): string
    {
        if (!class_exists('DOMDocument')) throw new DomainException('PHP cần extension DOM/XML để kiểm tra ảnh SVG.');
        $xml = file_get_contents($path);
        if ($xml === false || stripos($xml, '<!DOCTYPE') !== false || stripos($xml, '<!ENTITY') !== false) {
            throw new DomainException('SVG không được chứa DOCTYPE hoặc ENTITY.');
        }
        $previous = libxml_use_internal_errors(true);
        try {
            $document = new DOMDocument();
            $document->resolveExternals = false;
            $document->substituteEntities = false;
            if (!$document->loadXML($xml, LIBXML_NONET) || $document->doctype !== null) {
                throw new DomainException('File SVG/XML không hợp lệ.');
            }
            $root = $document->documentElement;
            $svgNamespace = 'http://www.w3.org/2000/svg';
            if (!$root || $root->localName !== 'svg' || $root->namespaceURI !== $svgNamespace) {
                throw new DomainException('Chỉ hỗ trợ JPG, PNG, WebP hoặc SVG đúng định dạng.');
            }
            $tags = ['svg','g','defs','path','rect','circle','ellipse','line','polyline','polygon','text','tspan','title','desc','linearGradient','radialGradient','stop','clipPath','mask'];
            $attributes = ['id','x','y','x1','x2','y1','y2','cx','cy','r','rx','ry','fx','fy','width','height','viewBox','preserveAspectRatio','d','points','transform','fill','fill-rule','fill-opacity','stroke','stroke-width','stroke-opacity','stroke-linecap','stroke-linejoin','stroke-miterlimit','stroke-dasharray','stroke-dashoffset','opacity','clip-path','clip-rule','mask','offset','stop-color','stop-opacity','gradientUnits','gradientTransform','spreadMethod','clipPathUnits','maskUnits','maskContentUnits','font-family','font-size','font-weight','font-style','text-anchor','dominant-baseline','dx','dy','rotate','version','style'];
            $styleProperties = ['fill','fill-rule','fill-opacity','stroke','stroke-width','stroke-opacity','stroke-linecap','stroke-linejoin','stroke-miterlimit','stroke-dasharray','stroke-dashoffset','opacity','stop-color','stop-opacity','font-family','font-size','font-weight','font-style','text-anchor','dominant-baseline'];
            $stack = [$document];
            $count = 0;
            while ($stack) {
                $node = array_pop($stack);
                if (++$count > 20000) throw new DomainException('SVG quá phức tạp.');
                if ($node->nodeType === XML_PI_NODE || $node->nodeType === XML_ENTITY_REF_NODE || $node->nodeType === XML_DOCUMENT_TYPE_NODE) {
                    throw new DomainException('SVG chứa chỉ dẫn hoặc thực thể không được hỗ trợ.');
                }
                if ($node instanceof DOMElement) {
                    if ($node->namespaceURI !== $svgNamespace || !in_array($node->localName, $tags, true)) {
                        throw new DomainException('SVG chỉ được chứa hình vẽ tĩnh; không hỗ trợ script, animation, ảnh nhúng hoặc HTML.');
                    }
                    foreach ($node->attributes as $attribute) {
                        if ($attribute->namespaceURI !== null && $attribute->namespaceURI !== '') {
                            throw new DomainException('SVG chứa thuộc tính namespace không được hỗ trợ.');
                        }
                        if (!in_array($attribute->name, $attributes, true)) throw new DomainException('SVG chứa thuộc tính không được hỗ trợ: ' . $attribute->name);
                        $value = $attribute->value;
                        // Chỉ cho phép tham chiếu nội bộ dạng url(#id); cấm URL ngoài, CSS escape và @import.
                        $check = preg_replace('/url\(\s*#[a-zA-Z_][a-zA-Z0-9_.-]*\s*\)/i', '', $value);
                        if (preg_match('~url\s*\(|[\\\\@<>]|(?:javascript|data|https?|file):~i', $check)) throw new DomainException('SVG không được tham chiếu tài nguyên ngoài hoặc chứa mã chạy.');
                        if ($attribute->name === 'style') {
                            foreach (explode(';', $value) as $declaration) {
                                if (trim($declaration) === '') continue;
                                $pair = explode(':', $declaration, 2);
                                if (count($pair) !== 2 || !in_array(trim($pair[0]), $styleProperties, true)) throw new DomainException('SVG chứa CSS không được hỗ trợ.');
                            }
                        }
                    }
                }
                foreach ($node->childNodes as $child) $stack[] = $child;
            }
            $safe = $document->saveXML($root);
            if ($safe === false) throw new DomainException('Không thể chuẩn hóa SVG.');
            return $safe;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    public function promotion(): void
    {
        flora_catalog_handle(function () {
            $id = flora_catalog_id('product_id');
            $this->products->savePromotion($id, flora_catalog_text('discount_percent'), flora_catalog_text('discount_start_at'), flora_catalog_text('discount_end_at'), isset($_POST['is_featured']));
            flora_catalog_success('Đã lưu giảm giá và sản phẩm nổi bật.');
            flora_catalog_redirect('admin_products_form', ['id'=>$id]);
        }, 'admin_products');
    }
    public function deleteImage(): void
    {
        flora_catalog_handle(function () {
            $id = flora_catalog_id('product_id');
            $this->images->delete($id, flora_catalog_id('image_id'));
            flora_catalog_success('Đã xóa bản ghi ảnh.');
            flora_catalog_redirect('admin_products_images', ['id'=>$id]);
        }, 'admin_products');
    }
}
