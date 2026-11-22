<?php
$page = $pagination['page'];
$pages = $pagination['pages'];
$pageUrl = static fn (int $number): string => 'index.php?' . http_build_query(
    ['route' => $route, 'page' => $number] + array_filter($filters, static fn ($value) => $value !== '')
);
?>
<nav class="admin-pagination flora-list-pagination" aria-label="Phân trang">
    <?php if ($page > 1): ?><a href="<?= e($pageUrl($page - 1)) ?>" rel="prev">← Trang trước</a><?php endif; ?>
    <span>Trang <?= $page ?> / <?= $pages ?></span>
    <?php if ($page < $pages): ?><a href="<?= e($pageUrl($page + 1)) ?>" rel="next">Trang sau →</a><?php endif; ?>
</nav>
