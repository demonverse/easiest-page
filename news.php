<?php
/**
 * News — lists posts or shows a single post.
 *
 * Posts live as JSON files in news/posts/<slug>.json
 * with optional images in   news/posts/<slug>/
 *
 * URL patterns:
 *   news.php           → paginated list
 *   news.php?post=slug → single post view
 */
$config = require __DIR__ . '/config.php';
$news_dir = $config['news_dir'];

// ---- Single post view ----
if (isset($_GET['post'])) {
    $slug = basename($_GET['post']); // prevent directory traversal
    $file = $news_dir . '/' . $slug . '.json';

    if (!file_exists($file)) {
        $page_title = 'Post not found';
        require __DIR__ . '/includes/header.php';
        echo '<div class="page-header"><h1>Post not found</h1></div>';
        echo '<div class="page-content"><p>Sorry, that post doesn\'t exist. <a href="news.php">Back to news</a>.</p></div>';
        require __DIR__ . '/includes/footer.php';
        exit;
    }

    $post = json_decode(file_get_contents($file), true);
    $page_title = $post['title'] ?? 'News';
    require __DIR__ . '/includes/header.php';
?>
<div class="page-header">
  <h1><?= htmlspecialchars($post['title'] ?? 'Untitled') ?></h1>
  <p><?= htmlspecialchars($post['display_date'] ?? '') ?></p>
</div>
<div class="page-content">
  <?php
  // Render images
  if (!empty($post['images'])):
    foreach ($post['images'] as $img): ?>
      <p><img src="news/posts/<?= htmlspecialchars($slug) ?>/<?= htmlspecialchars($img) ?>" alt="" loading="lazy" style="border-radius:var(--radius)"></p>
  <?php endforeach;
  endif;

  // Render body — stored as plain text, convert line breaks to paragraphs
  $body = $post['body'] ?? '';
  // Fix older posts saved with line-wrapping instead of spaces
  $body = preg_replace('/(?<!\n)\n(?!\n)/', ' ', $body);
  $body = preg_replace('/  +/', ' ', $body);
  $paragraphs = preg_split('/\n{2,}/', trim($body));
  foreach ($paragraphs as $p):
    $p = nl2br(htmlspecialchars(trim($p)));
    // Auto-link URLs
    $p = preg_replace('/(https?:\/\/[^\s<]+)/', '<a href="$1" target="_blank" rel="noopener">$1</a>', $p);
    if ($p): ?>
      <p><?= $p ?></p>
  <?php endif;
  endforeach; ?>

  <p style="margin-top:2rem"><a href="news.php" class="view-all-link">← Back to news</a></p>
</div>
<?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

// ---- News listing ----
$page_title = 'News';
require __DIR__ . '/includes/header.php';

// Load all posts
$posts = [];
if (is_dir($news_dir)) {
    foreach (glob($news_dir . '/*.json') as $file) {
        $data = json_decode(file_get_contents($file), true);
        if ($data) {
            $data['_slug'] = pathinfo($file, PATHINFO_FILENAME);
            $posts[] = $data;
        }
    }
}

// Sort by display date, newest first
usort($posts, function($a, $b) {
    return strtotime($b['display_date'] ?? '0') - strtotime($a['display_date'] ?? '0');
});

// Pagination
$per_page = $config['news_per_page'];
$page_num = max(1, intval($_GET['page'] ?? 1));
$total    = count($posts);
$pages    = max(1, ceil($total / $per_page));
$page_num = min($page_num, $pages);
$offset   = ($page_num - 1) * $per_page;
$visible  = array_slice($posts, $offset, $per_page);
?>

<div class="page-header">
  <h1>News</h1>
  <p>Updates from the Shed</p>
</div>

<div class="page-content">
<?php if (empty($visible)): ?>
  <p>No news posts yet. Once committee members start sending updates, they'll appear here automatically.</p>
<?php else: ?>
  <div class="news-grid" style="margin-bottom:2rem">
  <?php foreach ($visible as $post):
    $slug  = htmlspecialchars($post['_slug']);
    $title = htmlspecialchars($post['title'] ?? 'Untitled');
    $date  = htmlspecialchars($post['display_date'] ?? '');
    $body  = htmlspecialchars(mb_strimwidth(strip_tags($post['body'] ?? ''), 0, 180, '…'));
    $img   = $post['images'][0] ?? '';
  ?>
    <article class="news-card">
      <?php if ($img): ?>
      <div class="news-card-img">
        <img src="news/posts/<?= $slug ?>/<?= htmlspecialchars($img) ?>" alt="" loading="lazy">
      </div>
      <?php else: ?>
      <div class="news-card-img"></div>
      <?php endif; ?>
      <div class="news-card-body">
        <p class="news-card-date"><?= $date ?></p>
        <h3><a href="news.php?post=<?= urlencode($post['_slug']) ?>"><?= $title ?></a></h3>
        <p><?= $body ?></p>
      </div>
    </article>
  <?php endforeach; ?>
  </div>

  <?php if ($pages > 1): ?>
  <nav aria-label="News pages" style="display:flex;gap:8px;flex-wrap:wrap">
    <?php for ($i = 1; $i <= $pages; $i++): ?>
      <?php if ($i === $page_num): ?>
        <strong style="padding:6px 12px;background:var(--green-light);border-radius:var(--radius)"><?= $i ?></strong>
      <?php else: ?>
        <a href="news.php?page=<?= $i ?>" style="padding:6px 12px;border-radius:var(--radius);text-decoration:none;border:1px solid var(--border)"><?= $i ?></a>
      <?php endif; ?>
    <?php endfor; ?>
  </nav>
  <?php endif; ?>
<?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
