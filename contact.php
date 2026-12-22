<?php
/**
 * Contact — how to find the Shed
 */
$config = require __DIR__ . '/config.php';
$page_title = 'Contact';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <h1>Contact Us</h1>
  <p>Come along — no need to book, just turn up</p>
</div>

<div class="page-content">

  <h2>When and where</h2>
  <p><strong>Every Wednesday, 10:00 am</strong></p>
  <p>Green Towers<br>
  Richmond Road<br>
  Hinckley, Leicestershire<br>
  LE10 0DZ</p>
  <p>No booking needed. Just walk in. The kettle's on from 10.</p>

  <h2>Get in touch</h2>
  <p>Email us at <a href="mailto:<?= htmlspecialchars($config['contact_email']) ?>"><?= htmlspecialchars($config['contact_email']) ?></a></p>
  <p>Or find us on <a href="<?= htmlspecialchars($config['facebook_url']) ?>" target="_blank" rel="noopener">Facebook</a> — that's where most of the chat happens between sessions.</p>

  <h2>Getting here</h2>
  <p>Green Towers is on the north side of Hinckley town centre. If you're coming by car, there's parking on site. The venue is accessible — if you have specific access needs, drop us an email and we'll make sure everything's sorted.</p>

  <h2>First visit?</h2>
  <p>You don't need to bring anything or know anyone. Turn up, grab a tea, say hello. Most people come on their own the first time. Within half an hour you'll know everyone's name and have opinions about biscuits.</p>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
