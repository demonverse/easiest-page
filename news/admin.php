<?php
/**
 * News Admin — simple password-protected page to edit and delete posts.
 */
session_start();
$config = require dirname(__DIR__) . '/config.php';
$news_dir = $config['news_dir'];
$password = $config['admin_password'] ?? '';

// Stay switched off until a real password has been set
if ($password === '' || $password === 'CHANGE-ME') {
    exit('News admin is switched off. Set admin_password in config.php first.');
}

// ---- Brute-force lockout ----
$lockout_file = sys_get_temp_dir() . '/shed_admin_lockout.json';
$lockout_window = 900;  // 15-minute window
$max_attempts = 5;      // lock after 5 wrong tries

function get_attempts(string $file, int $window): array {
    if (!file_exists($file)) return [];
    $data = json_decode(@file_get_contents($file), true) ?: [];
    $cutoff = time() - $window;
    return array_values(array_filter($data, fn($t) => $t > $cutoff));
}
function record_attempt(string $file, array $attempts): void {
    $attempts[] = time();
    @file_put_contents($file, json_encode($attempts));
}

$attempts = get_attempts($lockout_file, $lockout_window);
$locked_out = count($attempts) >= $max_attempts;

// ---- Auth ----
if (isset($_POST['logout'])) {
    unset($_SESSION['shed_admin']);
    header('Location: admin.php');
    exit;
}

if (isset($_POST['password']) && !$locked_out) {
    if ($_POST['password'] === $password) {
        $_SESSION['shed_admin'] = true;
        // Clear failed attempts on success
        @unlink($lockout_file);
    } else {
        record_attempt($lockout_file, $attempts);
        $attempts[] = time();
        $locked_out = count($attempts) >= $max_attempts;
        $login_error = $locked_out
            ? 'Too many wrong attempts. Try again in 15 minutes.'
            : 'Wrong password.';
    }
} elseif (isset($_POST['password']) && $locked_out) {
    $login_error = 'Too many wrong attempts. Try again in 15 minutes.';
}

if (empty($_SESSION['shed_admin'])) {
    // Show login form
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>News Admin — <?= htmlspecialchars($config['site_name']) ?></title>
    <style>
      body { font-family: system-ui, sans-serif; max-width: 400px; margin: 80px auto; padding: 0 16px; }
      h1 { font-size: 1.3rem; }
      input[type=password] { width: 100%; padding: 10px; font-size: 1rem; border: 1px solid #ccc; border-radius: 6px; margin: 8px 0; box-sizing: border-box; }
      button { padding: 10px 24px; font-size: 1rem; background: #479D38; color: #fff; border: none; border-radius: 6px; cursor: pointer; }
      button:hover { background: #2E6B25; }
      .error { color: #A30000; margin-top: 8px; }
    </style>
    </head>
    <body>
      <h1>🔒 News Admin</h1>
      <form method="post">
        <label for="password">Password</label>
        <input type="password" name="password" id="password" autofocus>
        <button type="submit">Log in</button>
        <?php if (!empty($login_error)): ?>
          <p class="error"><?= htmlspecialchars($login_error) ?></p>
        <?php endif; ?>
      </form>
    </body>
    </html>
    <?php
    exit;
}

// ---- Handle actions ----
$message = '';

// Delete post
if (isset($_POST['delete']) && isset($_POST['slug'])) {
    $slug = basename($_POST['slug']);
    $json_file = $news_dir . '/' . $slug . '.json';
    $img_dir = $news_dir . '/' . $slug;

    if (file_exists($json_file)) {
        unlink($json_file);
        // Remove image directory if it exists
        if (is_dir($img_dir)) {
            foreach (glob($img_dir . '/*') as $f) { unlink($f); }
            rmdir($img_dir);
        }
        $message = 'Post deleted.';
    }
}

// Save edit
if (isset($_POST['save']) && isset($_POST['slug'])) {
    $slug = basename($_POST['slug']);
    $json_file = $news_dir . '/' . $slug . '.json';

    if (file_exists($json_file)) {
        $post = json_decode(file_get_contents($json_file), true);
        if ($post) {
            $post['title'] = trim($_POST['title'] ?? $post['title']);
            $post['display_date'] = trim($_POST['display_date'] ?? $post['display_date']);
            $post['body'] = trim($_POST['body'] ?? $post['body']);
            file_put_contents($json_file, json_encode($post, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
            $message = 'Post updated.';
        }
    }
}

// ---- Load posts ----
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
usort($posts, function($a, $b) {
    return strtotime($b['display_date'] ?? '0') - strtotime($a['display_date'] ?? '0');
});

// ---- Which post are we editing? ----
$editing = $_GET['edit'] ?? '';
$edit_post = null;
if ($editing) {
    $edit_file = $news_dir . '/' . basename($editing) . '.json';
    if (file_exists($edit_file)) {
        $edit_post = json_decode(file_get_contents($edit_file), true);
        $edit_post['_slug'] = basename($editing);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>News Admin — <?= htmlspecialchars($config['site_name']) ?></title>
<style>
  body { font-family: system-ui, sans-serif; max-width: 700px; margin: 0 auto; padding: 16px; color: #2C2015; }
  h1 { font-size: 1.3rem; display: flex; justify-content: space-between; align-items: center; }
  .logout { font-size: 0.85rem; background: none; border: 1px solid #ccc; padding: 4px 12px; border-radius: 4px; cursor: pointer; color: #6B5D4F; }
  .msg { background: #EAF4E8; padding: 10px 14px; border-radius: 6px; margin-bottom: 16px; color: #2E6B25; }
  table { width: 100%; border-collapse: collapse; }
  th, td { text-align: left; padding: 8px 6px; border-bottom: 1px solid #E5D9C9; }
  th { font-size: 0.8rem; text-transform: uppercase; color: #9A8B7A; }
  .actions { white-space: nowrap; }
  .actions a { color: #479D38; text-decoration: none; margin-right: 8px; }
  .actions a:hover { text-decoration: underline; }
  .del-btn { background: none; border: none; color: #A30000; cursor: pointer; font-size: 0.9rem; padding: 0; }
  .del-btn:hover { text-decoration: underline; }
  .edit-form { background: #F5EDE0; padding: 16px; border-radius: 8px; margin-bottom: 24px; }
  .edit-form label { display: block; font-weight: 600; margin-top: 12px; font-size: 0.85rem; }
  .edit-form label:first-child { margin-top: 0; }
  .edit-form input, .edit-form textarea { width: 100%; padding: 8px; font-size: 0.95rem; border: 1px solid #ccc; border-radius: 4px; margin-top: 4px; box-sizing: border-box; font-family: inherit; }
  .edit-form textarea { min-height: 200px; resize: vertical; }
  .btn-row { margin-top: 12px; display: flex; gap: 8px; }
  .save-btn { padding: 8px 20px; background: #479D38; color: #fff; border: none; border-radius: 6px; cursor: pointer; font-size: 0.95rem; }
  .save-btn:hover { background: #2E6B25; }
  .cancel-link { padding: 8px 16px; color: #6B5D4F; text-decoration: none; font-size: 0.95rem; }
  .preview { font-size: 0.85rem; color: #6B5D4F; max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .back { display: inline-block; margin-top: 16px; color: #479D38; text-decoration: none; font-size: 0.9rem; }
</style>
</head>
<body>

<h1>
  📰 News Admin
  <form method="post" style="display:inline"><button type="submit" name="logout" value="1" class="logout">Log out</button></form>
</h1>

<?php if ($message): ?>
  <div class="msg"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<?php if ($edit_post): ?>
  <h2>Editing: <?= htmlspecialchars($edit_post['title'] ?? 'Untitled') ?></h2>
  <form method="post" class="edit-form">
    <input type="hidden" name="slug" value="<?= htmlspecialchars($edit_post['_slug']) ?>">
    <label>Title
      <input type="text" name="title" value="<?= htmlspecialchars($edit_post['title'] ?? '') ?>">
    </label>
    <label>Display date
      <input type="text" name="display_date" value="<?= htmlspecialchars($edit_post['display_date'] ?? '') ?>">
    </label>
    <label>Body
      <textarea name="body"><?= htmlspecialchars($edit_post['body'] ?? '') ?></textarea>
    </label>
    <div class="btn-row">
      <button type="submit" name="save" value="1" class="save-btn">Save changes</button>
      <a href="admin.php" class="cancel-link">Cancel</a>
    </div>
  </form>
<?php endif; ?>

<h2><?= count($posts) ?> post<?= count($posts) !== 1 ? 's' : '' ?></h2>

<?php if (empty($posts)): ?>
  <p>No posts yet.</p>
<?php else: ?>
  <table>
    <thead><tr><th>Title</th><th>Date</th><th>Preview</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($posts as $p):
      $slug = htmlspecialchars($p['_slug']);
      $title = htmlspecialchars($p['title'] ?? 'Untitled');
      $date = htmlspecialchars($p['display_date'] ?? '');
      $preview = htmlspecialchars(mb_strimwidth($p['body'] ?? '', 0, 60, '…'));
      $has_images = !empty($p['images']) ? '📷 ' : '';
    ?>
    <tr>
      <td><strong><?= $has_images . $title ?></strong></td>
      <td><?= $date ?></td>
      <td class="preview"><?= $preview ?></td>
      <td class="actions">
        <a href="admin.php?edit=<?= urlencode($p['_slug']) ?>">Edit</a>
        <form method="post" style="display:inline" onsubmit="return confirm('Delete &quot;<?= $title ?>&quot;? This cannot be undone.')">
          <input type="hidden" name="slug" value="<?= $slug ?>">
          <button type="submit" name="delete" value="1" class="del-btn">Delete</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>

<a href="../news.php" class="back">← View news page</a>

</body>
</html>
