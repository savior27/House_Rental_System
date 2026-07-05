<?php
/**
 * Contact admin links block.
 * Required: $siteSettings
 * Optional: $contactVariant ('card'|'compact'), $contactTitle, $contactDesc
 */
if (!function_exists('hasContactInfo')) {
    require_once __DIR__ . '/../../backend/config/settings.php';
}

$contactVariant = $contactVariant ?? 'card';
if (!hasContactInfo($siteSettings)) return;

$contactTitle = $contactTitle ?? ($contactVariant === 'compact' ? t('contact_wait') : t('contact_admin'));
$contactDesc  = $contactDesc  ?? ($contactVariant === 'compact' ? t('contact_wait_sub') : t('contact_desc'));
$wrapperClass = $contactVariant === 'compact' ? 'contact-admin-compact' : 'contact-admin-card';
?>
<div class="<?= $wrapperClass ?>">
  <h4 class="contact-admin-title"><?= htmlspecialchars($contactTitle) ?></h4>
  <?php if ($contactDesc): ?>
  <p class="contact-admin-desc"><?= htmlspecialchars($contactDesc) ?></p>
  <?php endif; ?>
  <div class="contact-admin-links">
    <?php if (contactChannelSet($siteSettings, 'contact_telegram', '@your_telegram')): ?>
    <a href="https://t.me/<?= ltrim(htmlspecialchars($siteSettings['contact_telegram']), '@') ?>"
       target="_blank" rel="noopener" class="contact-channel contact-channel-telegram">
      <span class="contact-channel-icon">✈️</span>
      <?php if ($contactVariant === 'card'): ?>
      <div>
        <div class="contact-channel-label">Telegram</div>
        <div><?= htmlspecialchars($siteSettings['contact_telegram']) ?></div>
      </div>
      <?php else: ?>
      <span><strong>Telegram:</strong> <?= htmlspecialchars($siteSettings['contact_telegram']) ?></span>
      <?php endif; ?>
    </a>
    <?php endif; ?>

    <?php if (contactChannelSet($siteSettings, 'contact_whatsapp', '+0000000000')): ?>
    <a href="https://wa.me/<?= preg_replace('/[^\d]/', '', $siteSettings['contact_whatsapp']) ?>"
       target="_blank" rel="noopener" class="contact-channel contact-channel-whatsapp">
      <span class="contact-channel-icon">💬</span>
      <?php if ($contactVariant === 'card'): ?>
      <div>
        <div class="contact-channel-label">WhatsApp</div>
        <div><?= htmlspecialchars($siteSettings['contact_whatsapp']) ?></div>
      </div>
      <?php else: ?>
      <span><strong>WhatsApp:</strong> <?= htmlspecialchars($siteSettings['contact_whatsapp']) ?></span>
      <?php endif; ?>
    </a>
    <?php endif; ?>

    <?php if (contactChannelSet($siteSettings, 'contact_imo', '+0000000000')): ?>
    <div class="contact-channel contact-channel-imo">
      <span class="contact-channel-icon">📱</span>
      <?php if ($contactVariant === 'card'): ?>
      <div>
        <div class="contact-channel-label">IMO</div>
        <div><?= htmlspecialchars($siteSettings['contact_imo']) ?></div>
      </div>
      <?php else: ?>
      <span><strong>IMO:</strong> <?= htmlspecialchars($siteSettings['contact_imo']) ?></span>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
