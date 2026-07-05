<?php
require_once __DIR__ . '/../../backend/config/db.php';
require_once __DIR__ . '/../../backend/config/settings.php';
require_once __DIR__ . '/../lang/loader.php';

// ── Filters from GET ──────────────────────────────────────────────────────
$area      = trim($_GET['area']      ?? '');
$minPrice  = trim($_GET['min_price'] ?? '');
$maxPrice  = trim($_GET['max_price'] ?? '');
$rooms     = trim($_GET['rooms']     ?? '');
$status    = trim($_GET['status']    ?? '');

// Build query — city is ALWAYS Jimma
$where  = ["city = 'Jimma'"];
$params = [];

if ($area)                             { $where[] = 'area LIKE ?';  $params[] = "%{$area}%"; }
if ($minPrice !== '' && is_numeric($minPrice)) { $where[] = 'price >= ?';  $params[] = (float)$minPrice; }
if ($maxPrice !== '' && is_numeric($maxPrice)) { $where[] = 'price <= ?';  $params[] = (float)$maxPrice; }
if ($status)                           { $where[] = 'status = ?';   $params[] = $status; }
if ($rooms) {
  if ($rooms == '4') { $where[] = 'rooms >= 4'; }
  else               { $where[] = 'rooms = ?'; $params[] = (int)$rooms; }
}

$sql   = 'SELECT * FROM houses WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC';
$stmt  = $pdo->prepare($sql);
$stmt->execute($params);
$houses = $stmt->fetchAll();

// ── Smart fallback: if filters return 0 results, show all available Jimma houses ──
$isFallback = false;
$hasFilters = $area || $minPrice !== '' || $maxPrice !== '' || $rooms || $status;
if ($hasFilters && empty($houses)) {
    $isFallback = true;
    $fallback   = $pdo->query("SELECT * FROM houses WHERE city='Jimma' AND status='available' ORDER BY created_at DESC")->fetchAll();
} else {
    $fallback = [];
}
$displayHouses = $isFallback ? $fallback : $houses;

$pageTitle       = t('houses_title');
$metaDescription = 'Search available rental houses in Jimma, Ethiopia by area, price, and room count.';

require_once __DIR__ . '/../components/header.php';
?>

<?php
$heroBreadcrumbs = [
  ['label' => t('nav_home'), 'href' => 'index.php'],
  ['label' => t('nav_houses'), 'href' => null]
];
$heroTitle = t('houses_title');
$heroSubtitle = t('results_found') . ' <strong>' . count($displayHouses) . '</strong> ' .
  (count($displayHouses) === 1 ? t('result_found') : t('results_found')) .
  ($area ? ' &bull; ' . htmlspecialchars($area) : '');
require __DIR__ . '/../components/page-hero.php';
?>

<section class="section" style="padding-top:40px">
  <div class="container">

    <?php if ($isFallback): ?>
    <div class="alert alert-info fallback-notice" style="margin-bottom:24px">
      💡 <?= t('fallback_notice') ?>
    </div>
    <?php endif; ?>

    <div class="listing-layout">

      <!-- ── Filter Sidebar ────────────────────────────────────── -->
      <aside class="filter-sidebar">
        <h3><?= t('filter_title') ?></h3>

        <!-- Jimma-only city notice -->
        <div style="background:rgba(59,130,246,.08);border:1px solid rgba(59,130,246,.25);border-radius:8px;padding:10px 14px;margin-bottom:18px;font-size:.83rem;color:var(--accent-light);display:flex;align-items:center;gap:8px">
          <?= t('jimma_only') ?>
        </div>

        <form id="filterForm" method="GET" action="houses.php">
          <input type="hidden" name="city" value="Jimma">

          <div class="filter-group">
            <label for="area_select"><?= t('filter_area') ?></label>
            <!-- Live count badge -->
            <div id="areaCountBadge" style="display:none;margin-bottom:8px;padding:8px 12px;background:rgba(59,130,246,.1);border:1px solid rgba(59,130,246,.3);border-radius:8px;font-size:.82rem;color:var(--accent-light);display:flex;align-items:center;gap:6px" aria-live="polite">
              <span id="areaCountIcon">🏠</span>
              <span id="areaCountText"></span>
            </div>
            <select name="area" id="area_select">
              <option value=""><?= t('search_all_areas') ?></option>
              <?php foreach (JIMMA_AREAS as $a): ?>
              <option value="<?= htmlspecialchars($a) ?>" <?= $area === $a ? 'selected' : '' ?>>
                <?= htmlspecialchars($a) ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="filter-group">
            <label><?= t('filter_price') ?></label>
            <div class="price-range">
              <input type="number" name="min_price" value="<?= htmlspecialchars($minPrice) ?>" placeholder="<?= t('filter_price_min') ?>">
              <input type="number" name="max_price" value="<?= htmlspecialchars($maxPrice) ?>" placeholder="<?= t('filter_price_max') ?>">
            </div>
          </div>

          <div class="filter-group">
            <label><?= t('filter_rooms') ?></label>
            <select name="rooms">
              <option value=""><?= t('rooms_any') ?></option>
              <option value="1" <?= $rooms=='1'?'selected':'' ?>><?= t('rooms_1') ?></option>
              <option value="2" <?= $rooms=='2'?'selected':'' ?>><?= t('rooms_2') ?></option>
              <option value="3" <?= $rooms=='3'?'selected':'' ?>><?= t('rooms_3') ?></option>
              <option value="4" <?= $rooms=='4'?'selected':'' ?>><?= t('rooms_4') ?></option>
            </select>
          </div>

          <div class="filter-group">
            <label><?= t('filter_status') ?></label>
            <select name="status">
              <option value=""><?= t('filter_all') ?></option>
              <option value="available" <?= $status=='available'?'selected':'' ?>><?= t('filter_available') ?></option>
              <option value="rented"    <?= $status=='rented'?'selected':'' ?>><?= t('filter_rented') ?></option>
            </select>
          </div>

          <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;"><?= t('filter_apply') ?></button>
          <?php if ($hasFilters): ?>
          <a href="houses.php" class="btn btn-ghost" style="width:100%;justify-content:center;margin-top:8px;"><?= t('filter_clear') ?></a>
          <?php endif; ?>
        </form>
      </aside>

      <!-- ── Houses Grid ────────────────────────────────────────── -->
      <div>
        <div class="results-info">
          <div class="results-count"><strong><?= count($displayHouses) ?></strong> <?= count($displayHouses) === 1 ? t('result_found') : t('results_found') ?></div>
        </div>

        <?php if ($displayHouses): ?>
        <div class="houses-grid">
          <?php foreach ($displayHouses as $h): ?>
          <?php 
          $cardFadeIn = false;
          $cardShowDescription = true;
          $cardShowDate = false;
          require __DIR__ . '/../components/house-card.php'; 
          ?>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-state">
          <div class="empty-icon">🔍</div>
          <h3><?= t('no_results') ?></h3>
          <p><?= t('no_results_tip') ?> <a href="houses.php"><?= t('no_results_link') ?></a>.</p>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../components/footer.php'; ?>

<script>
// ── Live area count via AJAX ──────────────────────────────────────────────
(function () {
  var sel    = document.getElementById('area_select');
  var badge  = document.getElementById('areaCountBadge');
  var text   = document.getElementById('areaCountText');
  var icon   = document.getElementById('areaCountIcon');
  var timer  = null;

  if (!sel) return;

  function fetchCount(area) {
    if (!area) {
      badge.style.display = 'none';
      return;
    }
    fetch('<?= BASE_URL ?>/api/area-count.php?area=' + encodeURIComponent(area))
      .then(function(r){ return r.json(); })
      .then(function(data) {
        badge.style.display = 'flex';
        if (data.available === 0) {
          icon.textContent  = '🚧';
          text.textContent  = 'No available houses in ' + data.area;
          badge.style.background    = 'rgba(239,68,68,.08)';
          badge.style.borderColor   = 'rgba(239,68,68,.3)';
          badge.style.color         = '#f87171';
        } else {
          icon.textContent  = '🏠';
          text.textContent  = data.available + ' house' + (data.available !== 1 ? 's' : '') +
                              ' available in ' + data.area +
                              (data.total > data.available ? ' (' + data.total + ' total)' : '');
          badge.style.background    = 'rgba(16,185,129,.08)';
          badge.style.borderColor   = 'rgba(16,185,129,.3)';
          badge.style.color         = '#34d399';
        }
      })
      .catch(function() { badge.style.display = 'none'; });
  }

  fetchCount(sel.value);

  sel.addEventListener('change', function () {
    fetchCount(sel.value);
    clearTimeout(timer);
    if (sel.value) {
      timer = setTimeout(function () {
        sel.closest('form').submit();
      }, 900);
    }
  });
}());
</script>