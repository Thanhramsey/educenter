<?php
use CodeIgniter\Pager\PagerRenderer;

/** @var PagerRenderer $pager */
$pager->setSurroundCount(1);
$total = (int) ($pager->getTotal() ?? 0);
$perPage = max(1, (int) ($pager->getPerPage() ?? 20));
$current = $pager->getCurrentPageNumber();
$pages = $pager->getPageCount();
$start = $total === 0 ? 0 : (($current - 1) * $perPage + 1);
$end = min($total, $current * $perPage);
$links = $pager->links();
$firstShown = $pager->getFirstPageNumber();
$lastShown = $pager->getLastPageNumber();
?>
<div class="ec-pagination">
    <div class="ec-pagination-meta"><strong><?= number_format($start) ?>–<?= number_format($end) ?></strong><span>trên <?= number_format($total) ?> kết quả</span></div>
    <?php if ($pages > 1): ?>
    <nav aria-label="Phân trang">
        <ul class="pagination">
            <li class="page-item ec-page-prev <?= $pager->hasPreviousPage() ? '' : 'disabled' ?>">
                <?php if ($pager->hasPreviousPage()): ?><a class="page-link" href="<?= esc($pager->getPreviousPage(), 'attr') ?>" aria-label="Trang trước"><span aria-hidden="true">‹</span><span class="ec-page-word">Trước</span></a><?php else: ?><span class="page-link" aria-disabled="true"><span aria-hidden="true">‹</span><span class="ec-page-word">Trước</span></span><?php endif ?>
            </li>
            <?php if ($firstShown > 1): ?><li class="page-item ec-page-number"><a class="page-link" href="<?= esc($pager->getFirst(), 'attr') ?>">1</a></li><?php if ($firstShown > 2): ?><li class="page-item ec-page-gap" aria-hidden="true"><span>…</span></li><?php endif ?><?php endif ?>
            <?php foreach ($links as $link): ?>
                <li class="page-item ec-page-number <?= $link['active'] ? 'active' : '' ?>"><?php if ($link['active']): ?><span class="page-link" aria-current="page"><?= esc($link['title']) ?></span><?php else: ?><a class="page-link" href="<?= esc($link['uri'], 'attr') ?>"><?= esc($link['title']) ?></a><?php endif ?></li>
            <?php endforeach ?>
            <?php if ($lastShown < $pages): ?><?php if ($lastShown < $pages - 1): ?><li class="page-item ec-page-gap" aria-hidden="true"><span>…</span></li><?php endif ?><li class="page-item ec-page-number"><a class="page-link" href="<?= esc($pager->getLast(), 'attr') ?>"><?= number_format($pages) ?></a></li><?php endif ?>
            <li class="page-item ec-page-next <?= $pager->hasNextPage() ? '' : 'disabled' ?>">
                <?php if ($pager->hasNextPage()): ?><a class="page-link" href="<?= esc($pager->getNextPage(), 'attr') ?>" aria-label="Trang sau"><span class="ec-page-word">Sau</span><span aria-hidden="true">›</span></a><?php else: ?><span class="page-link" aria-disabled="true"><span class="ec-page-word">Sau</span><span aria-hidden="true">›</span></span><?php endif ?>
            </li>
        </ul>
        <span class="ec-page-position">Trang <?= number_format($current) ?> / <?= number_format($pages) ?></span>
    </nav>
    <?php endif ?>
</div>
