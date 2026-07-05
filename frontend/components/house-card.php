<?php
/**
 * House listing card — used on index and houses pages.
 * Required: $h (house row array)
 * Optional: $cardFadeIn, $cardShowDescription, $cardShowDate
 */
$cardFadeIn          = $cardFadeIn ?? false;
$cardShowDescription = $cardShowDescription ?? false;
$cardShowDate        = $cardShowDate ?? false;
$cardClass           = 'house-card' . ($cardFadeIn ? ' fade-in' : '');
?>
<div class="<?= $cardClass ?>" onclick="window.location='house-detail.php?id=<?= $h['id'] ?>'">
  <div class="house-card-image">
    <?php if ($h['image']): ?>
      <img src="<?= UPLOAD_URL . htmlspecialchars($h['image']) ?>" alt="<?= htmlspecialchars($h['title']) ?>" loading="lazy">
    <?php else: ?>
      <div class="no-image">🏠<span><?= $cardShowDescription ? 'No Image' : t('no_houses_yet') ?></span></div>
    <?php endif; ?>
    <div class="card-status">
      <span class="badge badge-<?= $h['status'] ?>"><?= $h['status'] === 'available' ? t('filter_available') : t('filter_rented') ?></span>
    </div>
    <div class="card-price-tag">
      <?= number_format($h['price']) ?> Birr<span style="font-size:.7rem;font-weight:400;color:var(--text-muted)"><?= t('per_month') ?></span>
    </div>
  </div>
  <div class="house-card-body">
    <h3 class="house-card-title"><?= htmlspecialchars($h['title']) ?></h3>
    <div class="house-card-location">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg>
      <?= htmlspecialchars($cardShowDescription ? 'Jimma' : $h['city']) ?>, <?= htmlspecialchars($h['area']) ?>
    </div>
    <div class="house-card-meta">
      <div class="meta-item">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        <?= $h['rooms'] ?> <?= $h['rooms'] > 1 ? t('rooms_label') : t('room_label') ?>
      </div>
      <?php if ($cardShowDate): ?>
      <div class="meta-item">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        <?= t('added') ?> <?= date('M Y', strtotime($h['created_at'])) ?>
      </div>
      <?php endif; ?>
    </div>
    <?php if ($cardShowDescription && $h['description']): ?>
    <p class="house-card-excerpt">
      <?= htmlspecialchars(mb_strimwidth($h['description'], 0, 100, '…')) ?>
    </p>
    <?php endif; ?>
    <div class="house-card-footer">
      <a href="house-detail.php?id=<?= $h['id'] ?>" class="btn btn-primary btn-sm" onclick="event.stopPropagation()"><?= t('view_details') ?></a>
    </div>
  </div>
</div>
