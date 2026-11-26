<?php
/**
 * Homepage — Hinckley Community Shed
 */
$config = require __DIR__ . '/config.php';
$page_title = 'Home';
require __DIR__ . '/includes/header.php';

// Load latest 3 news posts for preview (once news system is built)
$news_posts = [];
$news_dir = $config['news_dir'];
if (is_dir($news_dir)) {
    $files = glob($news_dir . '/*.json');
    // Sort by display date descending
    usort($files, function($a, $b) {
        $da = json_decode(file_get_contents($a), true);
        $db = json_decode(file_get_contents($b), true);
        return strtotime($db['display_date'] ?? '0') - strtotime($da['display_date'] ?? '0');
    });
    $news_posts = array_slice($files, 0, 3);
}
?>

<!-- HERO -->
<section class="hero">
  <div class="hero-inner">
    <div class="hero-text">
      <h1>A place to <span>make, mend</span> and belong</h1>
      <p>An informal social space in Hinckley where people come together to build skills, repair things, and look out for one another. Everyone's welcome.</p>
      <a href="contact.php" class="hero-cta"><span class="golden">Come along on Wednesday</span> →</a>
    </div>
    <div class="hero-photos">
      <div class="hero-photo tall">
        <img src="assets/images/hero-group.jpg" alt="Group photo at the Shed" onerror="this.parentElement.innerHTML='<div class=hero-photo-placeholder>Group photo</div>'">
      </div>
      <div class="hero-photo">
        <img src="assets/images/hero-workshop.jpg" alt="Workshop activity" onerror="this.parentElement.innerHTML='<div class=hero-photo-placeholder>Workshop activity</div>'">
      </div>
      <div class="hero-photo">
        <img src="assets/images/hero-social.jpg" alt="Social time at the Shed" onerror="this.parentElement.innerHTML='<div class=hero-photo-placeholder>Social time</div>'">
      </div>
    </div>
  </div>
</section>

<!-- WHAT WE DO -->
<section class="section">
  <p class="section-label">What we're about</p>
  <h2>Building connection, one project at a time</h2>
  <p>The Hinckley Community Shed is an informal social space where people make, repair and repurpose items together — building connection and reducing loneliness and isolation in our community.</p>

  <div class="aims-grid">
    <div class="aim-card">
      <div class="aim-icon">🤝</div>
      <div>
        <h3>Safe, welcoming space</h3>
        <p>Open to everyone regardless of background, experience, or ability.</p>
      </div>
    </div>
    <div class="aim-card">
      <div class="aim-icon red-bg">🔧</div>
      <div>
        <h3>Skills and purpose</h3>
        <p>Learn something new, share what you know, and work on projects that matter.</p>
      </div>
    </div>
    <div class="aim-card">
      <div class="aim-icon">💚</div>
      <div>
        <h3>Health and wellbeing</h3>
        <p>A weekly reason to get out, have a cuppa, and be part of something.</p>
      </div>
    </div>
    <div class="aim-card">
      <div class="aim-icon">🏘️</div>
      <div>
        <h3>Community spirit</h3>
        <p>Fostering connections across generations and backgrounds in Hinckley.</p>
      </div>
    </div>
    <div class="aim-card">
      <div class="aim-icon red-bg">🌱</div>
      <div>
        <h3>Serving our community</h3>
        <p>Repair, repurpose, and reduce waste — good for people and the planet.</p>
      </div>
    </div>
    <div class="aim-card">
      <div class="aim-icon">🧭</div>
      <div>
        <h3>A lifeline</h3>
        <p>For those who need somewhere to go, someone to talk to, or something to do.</p>
      </div>
    </div>
  </div>
</section>

<!-- NEWS PREVIEW -->
<section class="news-band">
  <div class="news-band-inner">
    <p class="section-label red">Latest news</p>
    <h2>What's been happening</h2>
    <p>Updates from our Wednesday sessions and community events.</p>

    <div class="news-grid">
<?php if (!empty($news_posts)): ?>
  <?php foreach ($news_posts as $file):
    $post = json_decode(file_get_contents($file), true);
    if (!$post) continue;
    $slug = pathinfo($file, PATHINFO_FILENAME);
    $title = htmlspecialchars($post['title'] ?? 'Untitled');
    $date  = htmlspecialchars($post['display_date'] ?? '');
    $body  = htmlspecialchars(mb_strimwidth(strip_tags($post['body'] ?? ''), 0, 180, '…'));
    $img   = $post['images'][0] ?? '';
  ?>
      <article class="news-card">
        <?php if ($img): ?>
        <div class="news-card-img">
          <img src="news/posts/<?= htmlspecialchars($slug) ?>/<?= htmlspecialchars($img) ?>" alt="" loading="lazy">
        </div>
        <?php else: ?>
        <div class="news-card-img"></div>
        <?php endif; ?>
        <div class="news-card-body">
          <p class="news-card-date"><?= $date ?></p>
          <h3><a href="news.php?post=<?= urlencode($slug) ?>"><?= $title ?></a></h3>
          <p><?= $body ?></p>
        </div>
      </article>
  <?php endforeach; ?>
<?php else: ?>
      <!-- Placeholder cards shown until news posts arrive -->
      <article class="news-card">
        <div class="news-card-img"></div>
        <div class="news-card-body">
          <p class="news-card-date">Coming soon</p>
          <h3><a href="news.php">News posts will appear here</a></h3>
          <p>Once committee members start emailing updates, the latest posts will show up automatically.</p>
        </div>
      </article>
<?php endif; ?>
    </div>

    <a href="news.php" class="view-all-link">All news →</a>
  </div>
</section>

<!-- CALENDAR PREVIEW -->
<section class="section">
  <p class="section-label red">Coming up</p>
  <h2>Upcoming events</h2>
  <p>Our regular Wednesday meetups and special events. Add our calendar to stay in the loop.</p>

  <?php
  // Try to load upcoming events from the calendar cache
  $events = [];
  $cache_file = __DIR__ . '/calendar_cache.json';
  if (file_exists($cache_file)) {
      $cached = json_decode(file_get_contents($cache_file), true);
      if ($cached && is_array($cached)) {
          $now = time();
          foreach ($cached as $ev) {
              if (strtotime($ev['start'] ?? '') >= $now) {
                  $events[] = $ev;
              }
              if (count($events) >= 3) break;
          }
      }
  }
  ?>

  <div class="events-list">
  <?php if (!empty($events)): ?>
    <?php foreach ($events as $ev):
      $start = strtotime($ev['start']);
      $month = strtoupper(date('M', $start));
      $day   = date('j', $start);
      $time  = date('g:i a', $start);
    ?>
    <div class="event-row">
      <div class="event-date-badge">
        <span class="month"><?= $month ?></span>
        <span class="day"><?= $day ?></span>
      </div>
      <div class="event-info">
        <h3><?= htmlspecialchars($ev['summary'] ?? 'Event') ?></h3>
        <?php if (!empty($ev['description'])): ?>
        <p><?= htmlspecialchars(mb_strimwidth($ev['description'], 0, 120, '…')) ?></p>
        <?php endif; ?>
        <p class="event-time"><?= $time ?><?php if (!empty($ev['location'])): ?> · <?= htmlspecialchars($ev['location']) ?><?php endif; ?></p>
      </div>
    </div>
    <?php endforeach; ?>
  <?php else: ?>
    <!-- Placeholder events shown until Google Calendar is connected -->
    <div class="event-row">
      <div class="event-date-badge">
        <span class="month">WED</span>
        <span class="day">—</span>
      </div>
      <div class="event-info">
        <h3>Wednesday Tea &amp; Chat</h3>
        <p>Weekly meetup at Green Towers — tea, conversation, and whatever's on the workbench.</p>
        <p class="event-time">10:00 am · Green Towers, Hinckley</p>
      </div>
    </div>
  <?php endif; ?>
  </div>

  <a href="calendar.php" class="view-all-link">Full calendar →</a>
</section>

<!-- OUR STORY -->
<section class="section">
  <p class="section-label">Our story</p>
  <h2>How the Shed started</h2>

  <div class="story-content">
    <div class="story-text">
      <p>The Hinckley Community Shed grew out of a simple idea: that people do better when they have somewhere to go, something to do, and someone to talk to.</p>
      <p>Our first meeting took place in June 2025, guided by local coordinators from Leicestershire County Council and the Rural Community Council. Around a dozen people turned up — and kept turning up.</p>
      <p>By October, we had a committee, a constitution, and a £1,500 start-up grant from Hinckley Borough Council. The search for premises led us to a plot beside Green Towers, where we've secured space for a portacabin workshop.</p>
      <p>Meanwhile, we meet every Wednesday at 10 am at Green Towers for tea, chat, and plans. The kettle's always on.</p>
      <div class="member-badge">
        🇬🇧 Member of the UK Men's Sheds Association
      </div>
    </div>
    <div class="story-sidebar">
      <h3>Milestones</h3>
      <div class="milestone">
        <div class="milestone-dot"></div>
        <p><strong>June 2025</strong> — First meeting at The Queen's Head, guided by County Council coordinators</p>
      </div>
      <div class="milestone">
        <div class="milestone-dot"></div>
        <p><strong>Summer 2025</strong> — Monthly meetings established, averaging a dozen attendees</p>
      </div>
      <div class="milestone">
        <div class="milestone-dot"></div>
        <p><strong>October 2025</strong> — Constitution adopted, committee formed</p>
      </div>
      <div class="milestone">
        <div class="milestone-dot"></div>
        <p><strong>Late 2025</strong> — £1,500 start-up grant from Hinckley Borough Council</p>
      </div>
      <div class="milestone">
        <div class="milestone-dot"></div>
        <p><strong>2026</strong> — Portacabin plot secured beside Green Towers. Weekly Wednesday meetups ongoing.</p>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
