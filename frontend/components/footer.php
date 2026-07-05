<?php // Shared footer ?>
<footer>
  <div class="container">
    <div class="footer-grid">
      <div class="footer-brand">
        <div class="nav-logo">
          <div class="logo-icon" style="width:34px;height:34px;background:linear-gradient(135deg,#3b82f6,#1d4ed8);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:.9rem;">🏠</div>
          <span style="font-family:'Outfit',sans-serif;font-size:1.2rem;font-weight:700;color:#f1f5f9;">Rent<span style="color:#60a5fa">Ethio</span></span>
        </div>
        <p><?= t('footer_desc') ?></p>
      </div>

      <div class="footer-col">
        <h4><?= t('footer_links') ?></h4>
        <ul>
          <li><a href="<?= BASE_URL ?>/"><?= t('nav_home') ?></a></li>
          <li><a href="<?= BASE_URL ?>/houses.php"><?= t('footer_browse') ?></a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h4><?= t('footer_info') ?></h4>
        <ul>
          <li><a href="#how-it-works"><?= t('footer_how') ?></a></li>
        </ul>
      </div>
    </div>

    <div class="footer-bottom">
      <p>© <?= date('Y') ?> RentEthio. <?= t('footer_rights') ?></p>
      <p><?= t('footer_built') ?></p>
    </div>
  </div>
</footer>

<script src="<?= FRONTEND_URL ?>/scripts/main.js"></script>
</body>
</html>
