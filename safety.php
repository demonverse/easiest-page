<?php
/**
 * Safety & Policies
 */
$config = require __DIR__ . '/config.php';
$page_title = 'Safety & Policies';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <h1>Safety &amp; Policies</h1>
  <p>Keeping everyone safe and welcome</p>
</div>

<div class="page-content">

  <h2>Our commitment</h2>
  <p>The Hinckley Community Shed is committed to providing a safe, inclusive, and welcoming environment for everyone. These policies apply to all members, visitors, and volunteers.</p>

  <h2>Health and safety</h2>
  <p>When using tools and equipment at the Shed:</p>
  <ul>
    <li>Follow all safety instructions given by session leaders</li>
    <li>Wear appropriate protective equipment (provided) when using power tools</li>
    <li>Report any accidents, near-misses, or hazards immediately</li>
    <li>Keep your workspace tidy — clean up as you go</li>
    <li>Don't use equipment you haven't been shown how to operate</li>
    <li>No alcohol or drugs on the premises</li>
  </ul>

  <h2>Code of conduct</h2>
  <p>We expect everyone at the Shed to:</p>
  <ul>
    <li>Treat others with respect and kindness</li>
    <li>Be inclusive — no discrimination of any kind</li>
    <li>Respect people's boundaries and personal space</li>
    <li>Keep conversations supportive — this is a safe space</li>
    <li>Report any concerns to a committee member</li>
  </ul>

  <h2>Safeguarding</h2>
  <p>The Shed follows safeguarding best practices. Any concerns about the welfare of a vulnerable adult should be raised with a committee member in confidence. We have designated safeguarding leads who can provide guidance and, where necessary, make referrals to appropriate agencies.</p>

  <h2>Data and privacy</h2>
  <p>We collect only the minimum information needed to run the Shed (name, contact details for membership). We don't share your information with anyone outside the committee. Photos taken at sessions may be used on our website and social media — let us know if you'd prefer not to be photographed.</p>

  <h2>Insurance</h2>
  <p>The Hinckley Community Shed holds public liability insurance through the UK Men's Sheds Association. Details are available on request from any committee member.</p>

  <h2>Questions?</h2>
  <p>If you have any concerns about safety or our policies, please speak to a committee member or email us at <a href="mailto:<?= htmlspecialchars($config['contact_email']) ?>"><?= htmlspecialchars($config['contact_email']) ?></a>.</p>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
