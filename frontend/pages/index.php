<?php
require_once __DIR__ . '/../../backend/config/db.php';
require_once __DIR__ . '/../../backend/config/settings.php';
// Lang loader is called inside header.php, but we need t() here, so load it first
require_once __DIR__ . '/../lang/loader.php';

$pageTitle       = t('hero_eyebrow') . ' – RentEthio';
$metaDescription = 'Find your perfect rental home in Jimma, Ethiopia. Search houses by area, price, and rooms. Fast, secure and efficient rental process.';

// Fetch featured available houses in Jimma (limit 6)
$stmt = $pdo->query("SELECT * FROM houses WHERE city='Jimma' AND status='available' ORDER BY created_at DESC LIMIT 6");
$featuredHouses = $stmt->fetchAll();

// Stats (Jimma only)
$totalHouses     = $pdo->query("SELECT COUNT(*) FROM houses WHERE city='Jimma'")->fetchColumn();
$availableHouses = $pdo->query("SELECT COUNT(*) FROM houses WHERE city='Jimma' AND status='available'")->fetchColumn();
$totalRequests   = $pdo->query("SELECT COUNT(*) FROM rental_requests")->fetchColumn();

require_once __DIR__ . '/../components/header.php';
?>

<!-- ── Hero ─────────────────────────────────────────────────────── -->
<section class="hero">
  <div class="hero-bg"></div>
  <div class="hero-particles"></div>

  <div class="container">
    <div class="hero-content">
      <div class="hero-eyebrow">
        <span>🏠</span> <?= t('hero_eyebrow') ?>
      </div>
      <h1 class="hero-title">
        <?= t('hero_title') ?>
      </h1>
      <p class="hero-subtitle"><?= t('hero_subtitle') ?></p>

      <!-- Search Box -->
      <div class="search-box">
        <form class="search-grid" id="searchForm" action="houses.php" method="GET">
          <div class="search-field">
            <label><?= t('search_city') ?></label>
            <div style="padding:10px 14px;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.15);border-radius:var(--radius-sm);color:var(--text-primary);font-size:.9rem;display:flex;align-items:center;gap:8px">
              📍 <strong>Jimma</strong>
            </div>
            <input type="hidden" name="city" value="Jimma">
          </div>
          <div class="search-field">
            <label for="s_area"><?= t('search_area') ?></label>
            <select name="area" id="s_area">
              <option value=""><?= t('search_all_areas') ?></option>
              <?php foreach (JIMMA_AREAS as $a): ?>
              <option value="<?= htmlspecialchars($a) ?>"><?= htmlspecialchars($a) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <!-- live area count preview badge -->
          <div id="heroAreaBadge" style="display:none;grid-column:1/-1;padding:8px 16px;background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.3);border-radius:8px;font-size:.85rem;color:#34d399;align-items:center;gap:8px" aria-live="polite">
            <span id="heroAreaIcon">🏠</span><span id="heroAreaText"></span>
          </div>
          <div class="search-field">
            <label for="s_price"><?= t('search_max_price') ?></label>
            <input type="number" name="max_price" id="s_price" placeholder="e.g. 5000" min="0">
          </div>
          <div class="search-field">
            <label for="s_rooms"><?= t('search_rooms') ?></label>
            <select name="rooms" id="s_rooms">
              <option value=""><?= t('search_any') ?></option>
              <option value="1"><?= t('rooms_1') ?></option>
              <option value="2"><?= t('rooms_2') ?></option>
              <option value="3"><?= t('rooms_3') ?></option>
              <option value="4"><?= t('rooms_4') ?></option>
            </select>
          </div>
          <button type="submit" class="btn btn-primary btn-lg" style="white-space:nowrap;">
            <?= t('hero_search_btn') ?>
          </button>
        </form>
      </div>

      <!-- Stats -->
      <div class="stats-row">
        <div class="stat-item">
          <div class="stat-number"><span data-count="<?= $totalHouses ?>">0</span></div>
          <div class="stat-label"><?= t('stat_total') ?></div>
        </div>
        <div class="stat-item">
          <div class="stat-number"><span data-count="<?= $availableHouses ?>">0</span><span style="color:var(--accent-light)">+</span></div>
          <div class="stat-label"><?= t('stat_available') ?></div>
        </div>
        <div class="stat-item">
          <div class="stat-number"><span data-count="<?= $totalRequests ?>">0</span></div>
          <div class="stat-label"><?= t('stat_requests') ?></div>
        </div>
        <div class="stat-item">
          <div class="stat-number">1</div>
          <div class="stat-label"><?= t('stat_city') ?></div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ── Featured Houses ─────────────────────────────────────────── -->
<section class="section">
  <div class="container">
    <div class="section-header fade-in">
      <div class="section-eyebrow"><?= t('featured_eyebrow') ?></div>
      <h2 class="section-title"><?= t('featured_title') ?></h2>
      <p class="section-subtitle"><?= t('featured_subtitle') ?></p>
    </div>

    <?php if ($featuredHouses): ?>
    <div class="houses-grid">
      <?php foreach ($featuredHouses as $h): ?>
<?php 
$cardFadeIn = true;
$cardShowDescription = false;
$cardShowDate = true;
require __DIR__ . '/../components/house-card.php'; 
?>
      <?php endforeach; ?>
    </div>

    <div class="text-center" style="margin-top:48px">
      <a href="houses.php" class="btn btn-outline btn-lg"><?= t('view_all') ?></a>
    </div>
    <?php else: ?>
    <div class="empty-state">
      <div class="empty-icon">🏚️</div>
      <h3><?= t('no_houses_yet') ?></h3>
      <p><?= t('no_houses_contact') ?></p>
    </div>
    <?php endif; ?>
  </div>
</section>

<!-- ── How It Works ───────────────────────────────────────────── -->
<section class="section how-it-works" id="how-it-works">
  <div class="container">
    <div class="section-header fade-in">
      <div class="section-eyebrow"><?= t('hiw_eyebrow') ?></div>
      <h2 class="section-title"><?= t('hiw_title') ?></h2>
      <p class="section-subtitle"><?= t('hiw_subtitle') ?></p>
    </div>

    <div class="steps-grid">
      <?php
      $steps = [
        ['🔍', t('hiw_step1_title'), t('hiw_step1_desc')],
        ['📋', t('hiw_step2_title'), t('hiw_step2_desc')],
        ['📞', t('hiw_step3_title'), t('hiw_step3_desc')],
        ['🏠', t('hiw_step4_title'), t('hiw_step4_desc')],
      ];
      foreach ($steps as $i => $s):
      ?>
      <div class="step-card fade-in">
        <div class="step-number"><?= $i + 1 ?></div>
        <div class="step-icon"><?= $s[0] ?></div>
        <h3 class="step-title"><?= $s[1] ?></h3>
        <p class="step-desc"><?= $s[2] ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ── CTA Banner ─────────────────────────────────────────────── -->
<section class="section" style="padding:60px 0">
  <div class="container">
    <div style="background:linear-gradient(135deg,rgba(59,130,246,0.12),rgba(139,92,246,0.08));border:1px solid rgba(59,130,246,0.25);border-radius:var(--radius-xl);padding:60px 48px;text-align:center;" class="fade-in">
      <div style="font-size:0.78rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--accent-light);margin-bottom:12px"><?= t('cta_eyebrow') ?></div>
      <h2 style="font-family:'Outfit',sans-serif;font-size:2rem;font-weight:800;margin-bottom:14px;"><?= t('cta_title') ?></h2>
      <p style="color:var(--text-secondary);max-width:480px;margin:0 auto 32px;"><?= t('cta_subtitle') ?></p>
      <a href="houses.php" class="btn btn-primary btn-lg"><?= t('cta_btn') ?></a>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../components/footer.php'; ?>

<script>
// ── Hero area live count ─────────────────────────────────────────────────
(function () {
  var sel   = document.getElementById('s_area');
  var badge = document.getElementById('heroAreaBadge');
  var text  = document.getElementById('heroAreaText');
  var icon  = document.getElementById('heroAreaIcon');
  if (!sel || !badge) return;

  sel.addEventListener('change', function () {
    var area = sel.value;
    if (!area) { badge.style.display = 'none'; return; }
    fetch('<?= BASE_URL ?>/api/area-count.php?area=' + encodeURIComponent(area))
      .then(function(r){ return r.json(); })
      .then(function(d) {
        badge.style.display = 'flex';
        if (d.available === 0) {
          icon.textContent = '🚧';
          text.textContent = 'No available houses in ' + d.area + ' right now.';
          badge.style.background   = 'rgba(239,68,68,.08)';
          badge.style.borderColor  = 'rgba(239,68,68,.3)';
          badge.style.color        = '#f87171';
        } else {
          icon.textContent = '🏠';
          text.textContent = d.available + ' house' + (d.available !== 1 ? 's' : '') +
                             ' available in ' + d.area + ' — click Search to view them!';
          badge.style.background   = 'rgba(16,185,129,.08)';
          badge.style.borderColor  = 'rgba(16,185,129,.3)';
          badge.style.color        = '#34d399';
        }
      })
      .catch(function() { badge.style.display = 'none'; });
  });
}());
</script>