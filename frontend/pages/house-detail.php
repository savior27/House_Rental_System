<?php
require_once __DIR__ . '/../../backend/config/db.php';
require_once __DIR__ . '/../../backend/config/settings.php';
require_once __DIR__ . '/../lang/loader.php';

// Validate house ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) { header('Location: houses.php'); exit; }

// Fetch house
$stmt = $pdo->prepare('SELECT * FROM houses WHERE id = ?');
$stmt->execute([$id]);
$house = $stmt->fetch();
if (!$house) { header('Location: houses.php'); exit; }

// Fetch gallery images
$imgStmt = $pdo->prepare('SELECT * FROM house_images WHERE house_id = ? ORDER BY id');
$imgStmt->execute([$id]);
$gallery = $imgStmt->fetchAll();

// Handle rental request submission
$successMsg = '';
$errorMsg   = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_request'])) {
    $fullName = trim($_POST['full_name']    ?? '');
    $phone    = trim($_POST['phone_number'] ?? '');
    $email    = trim($_POST['email']        ?? '');
    $telegram = trim($_POST['telegram']     ?? '');
    $whatsapp = trim($_POST['whatsapp']     ?? '');
    $message  = trim($_POST['message']      ?? '');

    if (!$fullName || !$phone) {
        $errorMsg = t('request_name') . ' & ' . t('request_phone') . ' are required.';
    } elseif (!preg_match('/^[\d\s\+\-]{7,20}$/', $phone)) {
        $errorMsg = 'Please enter a valid phone number.';
    } else {
        $ins = $pdo->prepare('INSERT INTO rental_requests (house_id, full_name, phone_number, email, telegram, whatsapp, message) VALUES (?,?,?,?,?,?,?)');
        $ins->execute([$id, $fullName, $phone, $email ?: null, $telegram ?: null, $whatsapp ?: null, $message ?: null]);
        header('Location: request-success.php?house_id=' . $id);
        exit;
    }
}

$pageTitle       = htmlspecialchars($house['title']) . ' – House Details';
$metaDescription = 'Rental details for ' . $house['title'] . ' in ' . $house['city'] . ', ' . $house['area'] . '. ' . mb_strimwidth($house['description'] ?? '', 0, 120);

// Load admin contact info from DB
$siteSettings = getSiteSettings($pdo);

require_once __DIR__ . '/../components/header.php';
?>

<!-- Page Hero -->
<section class="page-hero" style="padding-bottom:40px">
  <div class="container page-hero-content">
    <div class="breadcrumb">
      <a href="index.php"><?= t('nav_home') ?></a><span>›</span>
      <a href="houses.php"><?= t('nav_houses') ?></a><span>›</span>
      <span><?= htmlspecialchars($house['title']) ?></span>
    </div>
  </div>
</section>

<section style="padding:0 0 100px">
  <div class="container">
    <div class="detail-layout">

      <!-- ── Left Column ──────────────────────────────────────── -->
      <div>
        <!-- Gallery -->
        <div class="detail-gallery">
          <div class="gallery-main">
            <?php
            $mainImage = $house['image'] ? UPLOAD_URL . $house['image'] : null;
            if (!$mainImage && $gallery) $mainImage = UPLOAD_URL . $gallery[0]['image'];
            ?>
            <?php if ($mainImage): ?>
              <img id="galleryMain" src="<?= htmlspecialchars($mainImage) ?>" alt="<?= htmlspecialchars($house['title']) ?>">
            <?php else: ?>
              <div class="no-image">🏠<span>No Image Available</span></div>
            <?php endif; ?>
          </div>

          <?php if ($gallery): ?>
          <div class="gallery-thumbs">
            <?php foreach ($gallery as $gi => $img): ?>
            <div class="gallery-thumb <?= $gi === 0 ? 'active' : '' ?>"
                 data-full="<?= UPLOAD_URL . htmlspecialchars($img['image']) ?>">
              <img src="<?= UPLOAD_URL . htmlspecialchars($img['image']) ?>" alt="Gallery <?= $gi+1 ?>" loading="lazy">
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>

        <!-- Info -->
        <div class="detail-info">
          <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:12px">
            <h1 class="detail-title"><?= htmlspecialchars($house['title']) ?></h1>
            <span class="badge badge-<?= $house['status'] ?>" style="font-size:.85rem;padding:6px 16px">
              <?= $house['status'] === 'available' ? t('filter_available') : t('filter_rented') ?>
            </span>
          </div>

          <div class="detail-location">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg>
            <?= htmlspecialchars($house['city']) ?>, <?= htmlspecialchars($house['area']) ?>
            &nbsp;·&nbsp;<span style="color:var(--text-muted);font-size:.85rem"><?= t('address_hidden') ?></span>
          </div>

          <div class="detail-features">
            <div class="feature-item">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
              <div>
                <div style="font-size:.78rem;color:var(--text-muted)"><?= t('detail_rooms') ?></div>
                <div style="font-weight:700"><?= $house['rooms'] ?> <?= $house['rooms'] > 1 ? t('rooms_label') : t('room_label') ?></div>
              </div>
            </div>
            <div class="feature-item">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
              <div>
                <div style="font-size:.78rem;color:var(--text-muted)"><?= t('detail_listed') ?></div>
                <div style="font-weight:700"><?= date('M d, Y', strtotime($house['created_at'])) ?></div>
              </div>
            </div>
            <div class="feature-item">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
              <div>
                <div style="font-size:.78rem;color:var(--text-muted)"><?= t('detail_contact') ?></div>
                <div style="font-weight:700"><?= t('detail_admin') ?></div>
              </div>
            </div>
          </div>

          <?php if ($house['description']): ?>
          <div class="detail-description">
            <h4><?= t('detail_about') ?></h4>
            <p><?= nl2br(htmlspecialchars($house['description'])) ?></p>
          </div>
          <?php endif; ?>

          <!-- Privacy Notice -->
          <div class="alert alert-info" style="margin-top:24px">
            <?= t('detail_privacy') ?>
          </div>
        </div>
      </div>

      <!-- ── Request Form Card ─────────────────────────────────── -->
      <div>
        <div class="request-card">
          <div class="price"><?= number_format($house['price']) ?> Birr</div>
          <div class="price-period"><?= t('per_month') ?></div>

          <?php if ($house['status'] === 'rented'): ?>
          <div class="alert alert-error">
            <?= t('request_rented') ?>
          </div>
          <?php else: ?>

          <?php if ($errorMsg): ?>
          <div class="alert alert-error">⚠️ <?= htmlspecialchars($errorMsg) ?></div>
          <?php endif; ?>

          <h3><?= t('request_title') ?></h3>

          <!-- New-to-Jimma newcomer notice -->
          <div style="background:linear-gradient(135deg,rgba(139,92,246,.12),rgba(59,130,246,.08));border:1px solid rgba(139,92,246,.3);border-radius:10px;padding:14px 16px;margin-bottom:18px;font-size:.83rem;line-height:1.6">
            <div style="font-weight:700;color:#a78bfa;margin-bottom:4px;display:flex;align-items:center;gap:6px">
              <?= t('new_to_jimma') ?>
            </div>
            <div style="color:var(--text-secondary)">
              <?= t('new_to_jimma_desc') ?>
            </div>
          </div>

          <form method="POST" id="requestForm">
            <div class="form-group">
              <label for="full_name"><?= t('request_name') ?> <span class="required">*</span></label>
              <input type="text" name="full_name" id="full_name" placeholder="Your full name" required
                     value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
              <div class="field-error" style="display:none;color:var(--red);font-size:.78rem;margin-top:4px"><?= t('required') ?></div>
            </div>

            <div class="form-group">
              <label for="phone_number"><?= t('request_phone') ?> <span class="required">*</span></label>
              <input type="tel" name="phone_number" id="phone_number" placeholder="+251 9XX XXX XXX" required
                     value="<?= htmlspecialchars($_POST['phone_number'] ?? '') ?>">
              <div class="field-error" style="display:none;color:var(--red);font-size:.78rem;margin-top:4px"><?= t('required') ?></div>
            </div>

            <div class="form-group">
              <label for="email"><?= t('request_email') ?> <span style="color:var(--text-muted);font-weight:400"><?= t('request_email_opt') ?></span></label>
              <input type="email" name="email" id="email" placeholder="your@email.com"
                     value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>

            <div class="form-grid-2">
              <div class="form-group">
                <label for="telegram"><?= t('request_telegram') ?></label>
                <input type="text" name="telegram" id="telegram" placeholder="@username"
                       value="<?= htmlspecialchars($_POST['telegram'] ?? '') ?>">
              </div>
              <div class="form-group">
                <label for="whatsapp"><?= t('request_whatsapp') ?></label>
                <input type="text" name="whatsapp" id="whatsapp" placeholder="+251…"
                       value="<?= htmlspecialchars($_POST['whatsapp'] ?? '') ?>">
              </div>
            </div>

            <div class="form-group">
              <label for="message"><?= t('request_message') ?> <span style="color:var(--text-muted);font-weight:400"><?= t('request_msg_opt') ?></span></label>
              <textarea name="message" id="message" rows="3" placeholder="Any special requests or questions…"><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
            </div>

            <p class="form-note"><?= t('request_privacy') ?></p>

            <button type="submit" name="submit_request" class="btn btn-primary" style="width:100%;justify-content:center;margin-top:8px">
              <?= t('request_submit') ?>
            </button>
          </form>
          <?php endif; ?>
        </div>

        <!-- Contact Admin Card -->
        <div class="contact-admin-card" style="margin-top:20px;background:var(--glass-bg);border:1px solid var(--glass-border);border-radius:var(--radius);padding:24px">
          <h4 style="margin:0 0 6px;font-size:1rem;display:flex;align-items:center;gap:8px">
            <?= t('contact_admin') ?>
          </h4>
          <p style="color:var(--text-muted);font-size:.83rem;margin:0 0 16px">
            <?= t('contact_desc') ?>
          </p>

          <div style="display:flex;flex-direction:column;gap:10px">

            <?php if (!empty($siteSettings['contact_telegram']) && $siteSettings['contact_telegram'] !== '@your_telegram'): ?>
            <a href="https://t.me/<?= ltrim(htmlspecialchars($siteSettings['contact_telegram']), '@') ?>"
               target="_blank" rel="noopener"
               style="display:flex;align-items:center;gap:12px;padding:11px 16px;border-radius:var(--radius-sm);background:rgba(37,99,235,.12);border:1px solid rgba(37,99,235,.25);color:var(--text-primary);text-decoration:none;font-size:.88rem;transition:background .2s"
               onmouseover="this.style.background='rgba(37,99,235,.22)'" onmouseout="this.style.background='rgba(37,99,235,.12)'">
              <span style="font-size:1.25rem">✈️</span>
              <div>
                <div style="font-weight:600;font-size:.8rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:.05em">Telegram</div>
                <div><?= htmlspecialchars($siteSettings['contact_telegram']) ?></div>
              </div>
            </a>
            <?php endif; ?>

            <?php if (!empty($siteSettings['contact_whatsapp']) && $siteSettings['contact_whatsapp'] !== '+0000000000'): ?>
            <a href="https://wa.me/<?= preg_replace('/[^\d]/', '', $siteSettings['contact_whatsapp']) ?>"
               target="_blank" rel="noopener"
               style="display:flex;align-items:center;gap:12px;padding:11px 16px;border-radius:var(--radius-sm);background:rgba(37,211,102,.1);border:1px solid rgba(37,211,102,.25);color:var(--text-primary);text-decoration:none;font-size:.88rem;transition:background .2s"
               onmouseover="this.style.background='rgba(37,211,102,.2)'" onmouseout="this.style.background='rgba(37,211,102,.1)'">
              <span style="font-size:1.25rem">💬</span>
              <div>
                <div style="font-weight:600;font-size:.8rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:.05em">WhatsApp</div>
                <div><?= htmlspecialchars($siteSettings['contact_whatsapp']) ?></div>
              </div>
            </a>
            <?php endif; ?>

            <?php if (!empty($siteSettings['contact_imo']) && $siteSettings['contact_imo'] !== '+0000000000'): ?>
            <div style="display:flex;align-items:center;gap:12px;padding:11px 16px;border-radius:var(--radius-sm);background:rgba(139,92,246,.1);border:1px solid rgba(139,92,246,.25);color:var(--text-primary);font-size:.88rem">
              <span style="font-size:1.25rem">📱</span>
              <div>
                <div style="font-weight:600;font-size:.8rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:.05em">IMO</div>
                <div><?= htmlspecialchars($siteSettings['contact_imo']) ?></div>
              </div>
            </div>
            <?php endif; ?>

          </div>
        </div>

      </div>

    </div><!-- /detail-layout -->
  </div>
</section>

<?php require_once __DIR__ . '/../components/footer.php'; ?>