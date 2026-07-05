<?php
require_once __DIR__ . '/../../backend/config/db.php';
require_once __DIR__ . '/../../backend/config/settings.php';
require_once __DIR__ . '/../lang/loader.php';

$houseId = filter_input(INPUT_GET, 'house_id', FILTER_VALIDATE_INT);
$house   = null;
if ($houseId) {
    $s = $pdo->prepare('SELECT title, city, area FROM houses WHERE id = ?');
    $s->execute([$houseId]);
    $house = $s->fetch();
}

$siteSettings    = getSiteSettings($pdo);
$pageTitle       = t('success_title');
$metaDescription = 'Your rental request has been received. The admin will contact you shortly.';
require_once __DIR__ . '/../components/header.php';
?>

<div class="success-container">
  <div class="success-card">
    <div class="success-icon">✅</div>

    <h1 class="success-title"><?= t('success_title') ?></h1>
    <p class="success-message">
      <?= t('success_msg') ?>
      <?php if ($house): ?>
      <?= t('success_you_req') ?> <strong><?= htmlspecialchars($house['title']) ?></strong>
      <?= t('success_in') ?> <?= htmlspecialchars($house['city']) ?>, <?= htmlspecialchars($house['area']) ?>.
      <?php endif; ?>
    </p>

    <div class="next-steps">
      <h4><?= t('next_steps') ?></h4>
      <ul>
        <li><?= t('next_1') ?></li>
        <li><?= t('next_2') ?></li>
        <li><?= t('next_3') ?></li>
        <li><?= t('next_4') ?></li>
      </ul>
    </div>

    <!-- Contact Admin links -->
    <?php
    $hasContact = (!empty($siteSettings['contact_telegram']) && $siteSettings['contact_telegram'] !== '@your_telegram')
               || (!empty($siteSettings['contact_whatsapp']) && $siteSettings['contact_whatsapp'] !== '+0000000000')
               || (!empty($siteSettings['contact_imo'])      && $siteSettings['contact_imo']      !== '+0000000000');
    if ($hasContact): ?>
    <div style="background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.08);border-radius:12px;padding:20px;margin:20px 0;text-align:left">
      <h4 style="margin:0 0 8px;font-size:.95rem;text-align:center"><?= t('contact_wait') ?></h4>
      <p style="color:var(--text-muted);font-size:.82rem;text-align:center;margin:0 0 14px"><?= t('contact_wait_sub') ?></p>
      <div style="display:flex;flex-direction:column;gap:10px">

        <?php if (!empty($siteSettings['contact_telegram']) && $siteSettings['contact_telegram'] !== '@your_telegram'): ?>
        <a href="https://t.me/<?= ltrim(htmlspecialchars($siteSettings['contact_telegram']), '@') ?>"
           target="_blank" rel="noopener"
           style="display:flex;align-items:center;gap:12px;padding:10px 14px;border-radius:8px;background:rgba(37,99,235,.12);border:1px solid rgba(37,99,235,.25);color:var(--text-primary);text-decoration:none;font-size:.86rem">
          <span>✈️</span>
          <span><strong>Telegram:</strong> <?= htmlspecialchars($siteSettings['contact_telegram']) ?></span>
        </a>
        <?php endif; ?>

        <?php if (!empty($siteSettings['contact_whatsapp']) && $siteSettings['contact_whatsapp'] !== '+0000000000'): ?>
        <a href="https://wa.me/<?= preg_replace('/[^\d]/', '', $siteSettings['contact_whatsapp']) ?>"
           target="_blank" rel="noopener"
           style="display:flex;align-items:center;gap:12px;padding:10px 14px;border-radius:8px;background:rgba(37,211,102,.08);border:1px solid rgba(37,211,102,.22);color:var(--text-primary);text-decoration:none;font-size:.86rem">
          <span>💬</span>
          <span><strong>WhatsApp:</strong> <?= htmlspecialchars($siteSettings['contact_whatsapp']) ?></span>
        </a>
        <?php endif; ?>

        <?php if (!empty($siteSettings['contact_imo']) && $siteSettings['contact_imo'] !== '+0000000000'): ?>
        <div style="display:flex;align-items:center;gap:12px;padding:10px 14px;border-radius:8px;background:rgba(139,92,246,.08);border:1px solid rgba(139,92,246,.22);color:var(--text-primary);font-size:.86rem">
          <span>📱</span>
          <span><strong>IMO:</strong> <?= htmlspecialchars($siteSettings['contact_imo']) ?></span>
        </div>
        <?php endif; ?>

      </div>
    </div>
    <?php endif; ?>

    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap">
      <a href="houses.php" class="btn btn-primary"><?= t('btn_browse') ?></a>
      <a href="index.php"  class="btn btn-ghost"><?= t('btn_home') ?></a>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../components/footer.php'; ?>