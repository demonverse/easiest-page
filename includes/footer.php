<?php
/**
 * Shared footer — included at the bottom of every page.
 * Expects $config (from config.php) to be set.
 */
$de = $config['designer_email']; // ['user', 'domain', 'tld']
?>

<!-- CTA BAND -->
<section class="cta-band">
  <div class="cta-band-inner">
    <h2>Come and find us</h2>
    <p>Every Wednesday, 10 am at Green Towers, Hinckley. No need to book — just turn up. Tea provided.</p>
    <div class="cta-band-buttons">
      <a href="contact.php" class="btn-primary">Get directions →</a>
      <a href="<?= htmlspecialchars($config['facebook_url']) ?>" class="btn-secondary" target="_blank" rel="noopener">Join our Facebook group</a>
    </div>
  </div>
</section>

<!-- FOOTER -->
<footer class="site-footer">
  <div class="footer-inner">
    <div class="footer-left">
      <p style="margin:0">© <?= date('Y') ?> <?= htmlspecialchars($config['site_name']) ?></p>
      <p style="margin:4px 0 0"><a href="mailto:<?= htmlspecialchars($config['contact_email']) ?>"><?= htmlspecialchars($config['contact_email']) ?></a></p>
    </div>
    <ul class="footer-links">
      <li><a href="safety.php">Safety &amp; Policies</a></li>
      <li><a href="contact.php">Contact</a></li>
      <li><a href="<?= htmlspecialchars($config['facebook_url']) ?>" target="_blank" rel="noopener">Facebook</a></li>
    </ul>
    <div class="footer-credit">
      Built by <a class="db-name" id="db-link"><?= htmlspecialchars($config['designer_name']) ?></a> · <span class="db-tagline"><?= htmlspecialchars($config['designer_tagline']) ?></span>
    </div>
  </div>
</footer>

<script>
// Obfuscated designer email — assembled at runtime so bots can't scrape it
(function() {
  var p = <?= json_encode($de) ?>;
  var el = document.getElementById('db-link');
  if (el) {
    el.addEventListener('click', function(e) {
      e.preventDefault();
      window.location.href = 'mai' + 'lto:' + p[0] + '@' + p[1] + '.' + p[2];
    });
    el.title = 'Get in touch';
    el.style.cursor = 'pointer';
  }
})();
</script>

</body>
</html>
