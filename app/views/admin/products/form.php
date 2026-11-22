<?php
// Form nhận/hiển thị giờ Việt Nam; database giữ UTC theo quy ước chung.
$promotionLocalValue = static function (?string $utc, string $format = 'Y-m-d\TH:i'): string {
    if (!$utc) return '';
    return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'))
        ->format($format);
};
?>
<section class="tv3-catalog admin-card"><h1><?= e('Thông tin sản phẩm') ?></h1>
<p class="tv3-nav"><a href="index.php?route=admin_categories">Danh mục</a> · <a href="index.php?route=admin_products">Sản phẩm</a> · <a href="index.php?route=admin_variants">Biến thể và kho</a></p>
<form method="post" action="index.php?route=admin_products_save"><?php echo '<input type="hidden" name="csrf_token" value="' . e($csrf) . '">' ?><input type="hidden" name="id" value="<?=e($item['id']??'')?>"><label>Danh mục con <select name="category_id" required><?php foreach($categories as $c):?><option value="<?=e($c['id'])?>" <?=((int)($item['category_id']??0)===(int)$c['id'])?'selected':''?>><?=e($c['name'])?></option><?php endforeach?></select></label><label>Tên <input name="name" required maxlength="200" value="<?=e($item['name']??'')?>"></label><div data-description-editor>
    <label for="flora-product-description">Mô tả sản phẩm</label>
    <div class="admin-editor-controls">
        <button type="button" data-description-format="bold">In đậm</button>
        <button type="button" data-description-format="italic">In nghiêng</button>
        <button type="button" data-description-format="list">Danh sách</button>
    </div>
    <textarea id="flora-product-description" name="description" rows="7" aria-describedby="flora-description-help"><?= e($item['description'] ?? '') ?></textarea>
    <small id="flora-description-help">Chọn đoạn cần định dạng hoặc chọn các dòng muốn đưa vào danh sách.</small>
    <details class="admin-editor-preview">
        <summary>Xem trước mô tả</summary>
        <div data-description-preview><?= flora_product_description($item['description'] ?? '') ?></div>
    </details>
</div><button>Lưu</button></form><?php if($item):?>
<p>Ngày mở bán đầu tiên (giờ Việt Nam): <?=e(!empty($item['published_at'])?$promotionLocalValue($item['published_at'], 'd/m/Y H:i'):'Chưa mở bán')?></p>
<?php endif;?>
<?php if($item):?><p><a href="index.php?route=admin_variants&product_id=<?=e($item['id'])?>">Quản lý biến thể</a> | <a href="index.php?route=admin_products_images&id=<?=e($item['id'])?>">Quản lý ảnh</a></p><?php endif;echo '</section>';?>
<?php if ($item): ?>
<section class="tv3-catalog admin-card"><h2>Giảm giá và sản phẩm nổi bật</h2>
<form method="post" action="index.php?route=admin_products_promotion">
<input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>">
<label>Giảm giá (%) <input type="number" name="discount_percent" min="0" max="100" step="0.01" required value="<?=e($item['discount_percent']??0)?>"></label>
<label>Bắt đầu (giờ Việt Nam) <input type="datetime-local" name="discount_start_at" value="<?=e($promotionLocalValue($item['discount_start_at'] ?? null))?>"></label>
<label>Kết thúc (giờ Việt Nam) <input type="datetime-local" name="discount_end_at" value="<?=e($promotionLocalValue($item['discount_end_at'] ?? null))?>"></label>
<label><input type="checkbox" name="is_featured" value="1" <?=!empty($item['is_featured'])?'checked':''?>> Sản phẩm nổi bật</label><button>Lưu khuyến mãi</button>
</form></section>
<?php endif; ?>

<script src="assets/js/product-editor.js" defer></script>
