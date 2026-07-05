<?php
/**
 * Page hero with breadcrumbs.
 * Required: $heroBreadcrumbs — array of ['label' => string, 'href' => string|null]
 * Optional: $heroTitle, $heroSubtitle, $heroSectionStyle
 */
$heroSectionStyle = $heroSectionStyle ?? '';
?>
<section class="page-hero"<?= $heroSectionStyle ? ' style="' . htmlspecialchars($heroSectionStyle) . '"' : '' ?>>
  <div class="container page-hero-content">
    <div class="breadcrumb">
      <?php foreach ($heroBreadcrumbs as $i => $crumb): ?>
        <?php if ($i > 0): ?><span>›</span><?php endif; ?>
        <?php if (!empty($crumb['href'])): ?>
          <a href="<?= htmlspecialchars($crumb['href']) ?>"><?= htmlspecialchars($crumb['label']) ?></a>
        <?php else: ?>
          <span><?= htmlspecialchars($crumb['label']) ?></span>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
    <?php if (!empty($heroTitle)): ?>
    <h1><?= htmlspecialchars($heroTitle) ?></h1>
    <?php endif; ?>
    <?php if (!empty($heroSubtitle)): ?>
    <p><?= $heroSubtitle ?></p>
    <?php endif; ?>
  </div>
</section>
