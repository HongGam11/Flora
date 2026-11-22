<?php
declare(strict_types=1);

/**
 * Dữ liệu danh mục dùng chung cho cửa hàng và trang quản trị.
 * Phụ trách: TV3; TV2 sử dụng các hàm đọc ở đây.
 */
final class CategoryModel
{
    public const STOREFRONT_ROOT = 'Thời trang nữ';

    public function __construct(private mysqli $db) {}

    /** Danh mục con đang hoạt động, có kèm nhóm gốc. */
    public function getActiveChildren(?int $parentId = null): array
    {
        $sql = "SELECT c.id, c.parent_id, c.name, c.status, p.name AS parent_name
                FROM categories c
                INNER JOIN categories p ON p.id = c.parent_id
                WHERE c.parent_id IS NOT NULL AND c.status = 'active'
                  AND p.parent_id IS NULL AND p.status = 'active'";
        if ($parentId !== null) {
            $sql .= ' AND c.parent_id = ?';
        }
        $sql .= ' ORDER BY p.id, c.id';
        $stmt = $this->db->prepare($sql);
        if ($parentId !== null) $stmt->bind_param('i', $parentId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /** Cây hai cấp: nhóm gốc -> danh mục con. */
    public function getActiveTree(): array
    {
        $stmt = $this->db->prepare(
            "SELECT p.id AS parent_id, p.name AS parent_name,
                    c.id AS category_id, c.name AS category_name
             FROM categories p
             LEFT JOIN categories c ON c.parent_id = p.id AND c.status = 'active'
             WHERE p.parent_id IS NULL AND p.status = 'active'
             ORDER BY p.id, c.id"
        );
        $stmt->execute();
        $tree = [];
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
            $id = (int) $row['parent_id'];
            if (!isset($tree[$id])) {
                $tree[$id] = ['id' => $id, 'name' => $row['parent_name'], 'children' => []];
            }
            if ($row['category_id'] !== null) {
                $tree[$id]['children'][] = [
                    'id' => (int) $row['category_id'],
                    'name' => $row['category_name'],
                ];
            }
        }
        return array_values($tree);
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT c.id, c.parent_id, c.name, c.status,
                    p.name AS parent_name, p.status AS parent_status
             FROM categories c LEFT JOIN categories p ON p.id = c.parent_id
             WHERE c.id = ? LIMIT 1'
        );
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row ?: null;
    }

    // Giao tiếp TV2 đã ghép: giữ nguyên để cửa hàng tiếp tục hoạt động.

 public static function all(mysqli $conn): array {
  $result=$conn->query("SELECT c.id,c.name,r.name AS root_name FROM categories c JOIN categories r ON r.id=c.parent_id WHERE c.status='active' AND r.status='active' ORDER BY r.id,c.id");
  return $result->fetch_all(MYSQLI_ASSOC);
 }


    // TV3 đợt 1: nghiệp vụ quản trị đặt ngay trong model có sẵn.
    public function getAdminList(string $keyword): array
    {
        $from = ' FROM categories c LEFT JOIN categories p ON p.id=c.parent_id
            WHERE COALESCE(p.name,c.name)=?';
        $root = self::STOREFRONT_ROOT;
        $summary = $this->db->prepare("SELECT
            COALESCE(SUM(c.parent_id IS NULL),0) AS roots,
            COALESCE(SUM(c.parent_id IS NOT NULL),0) AS children,
            COALESCE(SUM(c.parent_id IS NOT NULL AND c.status='active'),0) AS active,
            COALESCE(SUM((SELECT COUNT(*) FROM products pr WHERE pr.category_id=c.id AND c.parent_id IS NOT NULL)),0) AS products"
            . $from);
        $summary->bind_param('s', $root);
        $summary->execute();
        $categoryStats = array_map('intval', $summary->get_result()->fetch_assoc());
        $summary->close();

        $from .= " AND (?='' OR LOCATE(?,c.name)>0 OR LOCATE(?,p.name)>0)";
        $select = "SELECT c.*,p.name AS parent_name,
            (SELECT COUNT(*) FROM products pr WHERE pr.category_id=c.id) AS product_count,
            (SELECT COUNT(*) FROM products pr WHERE pr.category_id=c.id AND pr.status='active') AS active_products";
        $pagination = flora_list_page($this->db, 'SELECT COUNT(*)' . $from, $select . $from
            . ' ORDER BY COALESCE(c.parent_id,c.id),c.parent_id IS NOT NULL,c.id', 'ssss', [$root, $keyword, $keyword, $keyword]);
        return ['pagination' => $pagination, 'rows' => $pagination['items'], 'categoryStats' => $categoryStats];
    }

    public function storefrontRoots(): array
    {
        $root = $this->adminOne('SELECT id,name FROM categories WHERE parent_id IS NULL AND name=?', 's', [self::STOREFRONT_ROOT]);
        return $root ? [$root] : [];
    }

    public function childCategories(): array
    {
        $stmt = $this->db->prepare("SELECT c.id,CONCAT(p.name,' / ',c.name) AS name FROM categories c
            JOIN categories p ON p.id=c.parent_id
            WHERE c.status='active' AND p.status='active' AND p.parent_id IS NULL AND p.name=? ORDER BY c.id");
        $root = self::STOREFRONT_ROOT;
        $stmt->bind_param('s', $root);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    private function categoryRow(int $id): ?array {return $this->adminOne('SELECT * FROM categories WHERE id=?','i',[$id]);}

    public function save(?int $id,int $parent,string $name,string $status): void {
        $name=trim($name); if($name==='' || preg_match('//u', $name)!==1 || preg_match_all('/./us', $name)>100 || !in_array($status,['active','inactive'],true))throw new DomainException('Danh mục không hợp lệ');
        $root=$this->categoryRow($parent);if(!$root || $root['parent_id']!==null || $root['name']!==self::STOREFRONT_ROOT)throw new DomainException('Chỉ chọn nhóm Thời trang nữ.');
        if($id){$old=$this->categoryRow($id);if(!$old || $old['parent_id']===null || (int)$old['parent_id']!==$parent)throw new DomainException('Không sửa nhóm gốc hoặc chuyển nhóm');$this->adminExecute('UPDATE categories SET name=?,status=? WHERE id=?','ssi',[$name,$status,$id]);}
        else $this->adminExecute('INSERT INTO categories(parent_id,name,status) VALUES(?,?,?)','iss',[$parent,$name,$status]);
    }


    public function setVisibility(int $id, bool $visible): void
    {
        $category = $this->categoryRow($id);
        if (!$category || $category['parent_id'] === null) {
            throw new DomainException('Chỉ có thể ẩn hoặc khôi phục danh mục con.');
        }
        $status = $visible ? 'active' : 'inactive';
        $this->adminExecute('UPDATE categories SET status = ? WHERE id = ? AND parent_id IS NOT NULL', 'si', [$status, $id]);
    }

    private function adminOne(string $sql, string $types = '', array $values = []): ?array
    {
        $stmt = $this->db->prepare($sql);
        if ($types !== '') $stmt->bind_param($types, ...$values);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }
    private function adminExecute(string $sql, string $types = '', array $values = []): int
    {
        $stmt = $this->db->prepare($sql);
        if ($types !== '') $stmt->bind_param($types, ...$values);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();
        return $affected;
    }
}
