#!/usr/bin/env php
<?php
/**
 * Email-to-post pipe script
 * -------------------------
 * cPanel → "Pipe to a Program" → /home/<user>/public_html/news/pipe.php
 *
 * Receives an email on stdin, verifies the sender is approved,
 * strips HTML to plain text, resizes images, and saves a JSON post.
 *
 * Subject line format:
 *   Post Title — Display Date
 *   e.g. "Tea and Chat — 4th November 2026"
 *
 * IMPORTANT: This script must produce NO stdout output on success
 *            to avoid generating a bounce reply.
 */

// Errors to log, never to stdout (stdout → bounce)
ini_set('display_errors', '0');
error_reporting(E_ALL);

$config = require dirname(__DIR__) . '/config.php';
$news_dir = $config['news_dir'];

// ---- Read raw email from stdin ----
$raw = file_get_contents('php://stdin');
if (empty($raw)) {
    exit(0); // nothing to process, exit silently
}

// ---- Parse email ----
$headers = [];
$header_block = '';
$body_raw = '';

// Split headers from body at the first blank line
$parts = preg_split('/\r?\n\r?\n/', $raw, 2);
$header_block = $parts[0] ?? '';
$body_raw = $parts[1] ?? '';

// Unfold continued header lines
$header_block = preg_replace('/\r?\n[ \t]+/', ' ', $header_block);

foreach (explode("\n", $header_block) as $line) {
    $line = trim($line);
    if (preg_match('/^([A-Za-z0-9\-]+):\s*(.*)$/', $line, $m)) {
        $key = strtolower($m[1]);
        $headers[$key] = $m[2];
    }
}

// ---- Verify sender ----
$from = $headers['from'] ?? '';
// Extract email address from "Name <email>" format
if (preg_match('/<([^>]+)>/', $from, $m)) {
    $sender_email = strtolower(trim($m[1]));
} else {
    $sender_email = strtolower(trim($from));
}

$approved = array_map('strtolower', $config['approved_senders']);
if (!in_array($sender_email, $approved, true)) {
    // Not approved — exit silently (no bounce)
    error_log("Shed pipe: rejected email from unapproved sender: $sender_email");
    exit(0);
}

// ---- Parse subject: "Title — Date" or "Title - Date" ----
$subject = $headers['subject'] ?? 'Untitled';
// Decode MIME-encoded subject
$subject = mb_decode_mimeheader($subject);

$title = $subject;
$display_date = date('jS F Y'); // fallback to today

if (preg_match('/^(.+?)\s*[—–\-]\s*(.+)$/', $subject, $m)) {
    $title = trim($m[1]);
    $display_date = trim($m[2]);
}

// ---- Determine MIME structure ----
$content_type = $headers['content-type'] ?? 'text/plain';
$boundary = '';
$is_multipart = false;

if (preg_match('/boundary="?([^";]+)"?/i', $content_type, $m)) {
    $boundary = $m[1];
    $is_multipart = true;
}

// ---- Extract text and images from MIME parts ----
$text_body = '';
$html_body = '';
$images = []; // ['filename' => ..., 'data' => ..., 'content_id' => ...]

if ($is_multipart) {
    $mime_parts = parse_mime_parts($body_raw, $boundary);

    foreach ($mime_parts as $part) {
        $ptype = strtolower($part['content-type'] ?? 'text/plain');
        $encoding = strtolower($part['content-transfer-encoding'] ?? '7bit');
        $data = decode_part($part['body'], $encoding);

        if (strpos($ptype, 'multipart/') === 0) {
            // Nested multipart — parse recursively
            if (preg_match('/boundary="?([^";]+)"?/i', $part['content-type'] ?? '', $bm)) {
                $sub_parts = parse_mime_parts($part['body'], $bm[1]);
                foreach ($sub_parts as $sp) {
                    $sptype = strtolower($sp['content-type'] ?? 'text/plain');
                    $sencoding = strtolower($sp['content-transfer-encoding'] ?? '7bit');
                    $sdata = decode_part($sp['body'], $sencoding);
                    process_part($sptype, $sdata, $sp, $text_body, $html_body, $images);
                }
            }
        } else {
            process_part($ptype, $data, $part, $text_body, $html_body, $images);
        }
    }
} else {
    // Simple non-multipart message
    $encoding = strtolower($headers['content-transfer-encoding'] ?? '7bit');
    $decoded = decode_part($body_raw, $encoding);

    if (stripos($content_type, 'text/html') !== false) {
        $html_body = $decoded;
    } else {
        $text_body = $decoded;
    }
}

// ---- Derive plain text ----
if (empty($text_body) && !empty($html_body)) {
    // Outlook often sends HTML only — convert to plain text
    $text_body = html_to_plain($html_body);
}

// Clean up the text
$text_body = trim($text_body);

// Join line-wrapped text: single newlines → spaces, preserve paragraph breaks (double newlines)
$text_body = preg_replace('/(?<!\n)\n(?!\n)/', ' ', $text_body);
$text_body = preg_replace('/  +/', ' ', $text_body);

// Remove common email signatures (lines starting with --)
$text_body = preg_replace('/^--\s*$.*/ms', '', $text_body);
$text_body = trim($text_body);

if (empty($text_body)) {
    $text_body = '(No text content)';
}

// ---- Generate slug ----
$slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $title), '-'));
$slug = date('Y-m-d') . '-' . $slug;

// Ensure uniqueness
$base_slug = $slug;
$counter = 1;
while (file_exists($news_dir . '/' . $slug . '.json')) {
    $slug = $base_slug . '-' . $counter;
    $counter++;
}

// ---- Save images ----
$image_dir = $news_dir . '/' . $slug;
$saved_images = [];

if (!empty($images)) {
    if (!is_dir($image_dir)) {
        mkdir($image_dir, 0755, true);
    }

    foreach ($images as $i => $img) {
        $ext = 'jpg';
        if (preg_match('/\.(png|jpg|jpeg|gif|webp|heic)$/i', $img['filename'] ?? '', $em)) {
            $ext = strtolower($em[1]);
        }

        $img_filename = 'image-' . ($i + 1) . '.' . $ext;
        $img_path = $image_dir . '/' . $img_filename;

        file_put_contents($img_path, $img['data']);

        // Convert HEIC to JPEG if ImageMagick is available
        if (strtolower($ext) === 'heic') {
            $jpeg_path = $image_dir . '/image-' . ($i + 1) . '.jpg';
            exec('convert ' . escapeshellarg($img_path) . ' ' . escapeshellarg($jpeg_path) . ' 2>&1', $out, $ret);
            if ($ret === 0 && file_exists($jpeg_path)) {
                unlink($img_path);
                $img_filename = 'image-' . ($i + 1) . '.jpg';
                $img_path = $jpeg_path;
            }
        }

        // Resize if too large
        $max_w = $config['image_max_width'];
        $quality = $config['image_quality'];
        resize_image($img_path, $max_w, $quality);

        $saved_images[] = $img_filename;
    }
}

// ---- Save post as JSON ----
if (!is_dir($news_dir)) {
    mkdir($news_dir, 0755, true);
}

$post = [
    'title'        => $title,
    'display_date' => $display_date,
    'body'         => $text_body,
    'images'       => $saved_images,
    'from'         => $sender_email,
    'received'     => date('c'),
];

// Ensure valid UTF-8 (emoji or bad encoding can break json_encode)
$post['body'] = mb_convert_encoding($post['body'], 'UTF-8', 'UTF-8');
$post['title'] = mb_convert_encoding($post['title'], 'UTF-8', 'UTF-8');

$json = json_encode($post, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
if ($json === false) {
    error_log('Shed pipe: json_encode failed: ' . json_last_error_msg());
    // Fallback — strip non-UTF8 and retry
    $post['body'] = preg_replace('/[^\x{0000}-\x{FFFF}]/u', '', $post['body']);
    $json = json_encode($post, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}
file_put_contents($news_dir . '/' . $slug . '.json', $json);

// Success — exit silently (no stdout!)
exit(0);


// ==================================================
// Helper functions
// ==================================================

function parse_mime_parts(string $body, string $boundary): array {
    $parts = [];
    $sections = explode('--' . $boundary, $body);

    // Skip preamble (first) and epilogue (last if it's --)
    for ($i = 1; $i < count($sections); $i++) {
        $section = $sections[$i];
        if (strpos($section, '--') === 0) break; // closing boundary

        $section = ltrim($section, "\r\n");
        $split = preg_split('/\r?\n\r?\n/', $section, 2);
        $pheaders_raw = $split[0] ?? '';
        $pbody = $split[1] ?? '';

        // Unfold headers
        $pheaders_raw = preg_replace('/\r?\n[ \t]+/', ' ', $pheaders_raw);

        $pheaders = [];
        foreach (explode("\n", $pheaders_raw) as $line) {
            $line = trim($line);
            if (preg_match('/^([A-Za-z0-9\-]+):\s*(.*)$/i', $line, $m)) {
                $pheaders[strtolower($m[1])] = $m[2];
            }
        }

        $parts[] = array_merge($pheaders, ['body' => $pbody]);
    }

    return $parts;
}

function decode_part(string $data, string $encoding): string {
    switch ($encoding) {
        case 'base64':
            return base64_decode($data);
        case 'quoted-printable':
            return quoted_printable_decode($data);
        default:
            return $data;
    }
}

function process_part(string $type, string $data, array $headers,
                      string &$text_body, string &$html_body, array &$images): void {
    if (strpos($type, 'text/plain') === 0 && empty($text_body)) {
        // Handle charset conversion
        $charset = 'utf-8';
        if (preg_match('/charset="?([^";]+)"?/i', $type, $cm)) {
            $charset = strtolower(trim($cm[1]));
        }
        if ($charset !== 'utf-8') {
            $data = mb_convert_encoding($data, 'UTF-8', $charset);
        }
        $text_body = $data;
    } elseif (strpos($type, 'text/html') === 0 && empty($html_body)) {
        $charset = 'utf-8';
        if (preg_match('/charset="?([^";]+)"?/i', $type, $cm)) {
            $charset = strtolower(trim($cm[1]));
        }
        if ($charset !== 'utf-8') {
            $data = mb_convert_encoding($data, 'UTF-8', $charset);
        }
        $html_body = $data;
    } elseif (strpos($type, 'image/') === 0) {
        $filename = 'image';
        $disp = $headers['content-disposition'] ?? '';
        if (preg_match('/filename="?([^";]+)"?/i', $disp, $fm)) {
            $filename = $fm[1];
        } elseif (preg_match('/name="?([^";]+)"?/i', $type, $nm)) {
            $filename = $nm[1];
        }
        $content_id = $headers['content-id'] ?? '';
        $content_id = trim($content_id, '<> ');

        $images[] = [
            'filename'   => $filename,
            'data'       => $data,
            'content_id' => $content_id,
        ];
    }
}

function html_to_plain(string $html): string {
    // Remove style and script blocks
    $html = preg_replace('/<style[^>]*>.*?<\/style>/si', '', $html);
    $html = preg_replace('/<script[^>]*>.*?<\/script>/si', '', $html);

    // Convert some tags to structure
    $html = preg_replace('/<br\s*\/?\s*>/i', "\n", $html);
    $html = preg_replace('/<\/p>/i', "\n\n", $html);
    $html = preg_replace('/<\/div>/i', "\n", $html);
    $html = preg_replace('/<\/li>/i', "\n", $html);

    // Strip remaining tags
    $text = strip_tags($html);

    // Decode entities
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

    // Normalize whitespace
    $text = preg_replace('/[ \t]+/', ' ', $text);
    $text = preg_replace('/\n{3,}/', "\n\n", $text);

    return trim($text);
}

function resize_image(string $path, int $max_width, int $quality): void {
    $info = @getimagesize($path);
    if (!$info) return;

    list($w, $h, $type) = $info;
    if ($w <= $max_width) return; // already small enough

    $new_w = $max_width;
    $new_h = intval($h * ($max_width / $w));

    switch ($type) {
        case IMAGETYPE_JPEG:
            $src = @imagecreatefromjpeg($path);
            break;
        case IMAGETYPE_PNG:
            $src = @imagecreatefrompng($path);
            break;
        case IMAGETYPE_GIF:
            $src = @imagecreatefromgif($path);
            break;
        case IMAGETYPE_WEBP:
            $src = @imagecreatefromwebp($path);
            break;
        default:
            // Try ImageMagick for unsupported types
            $tmp = $path . '.resized.jpg';
            exec('convert ' . escapeshellarg($path) .
                 ' -resize ' . $max_width . 'x -quality ' . $quality .
                 ' ' . escapeshellarg($tmp) . ' 2>&1', $out, $ret);
            if ($ret === 0 && file_exists($tmp)) {
                rename($tmp, $path);
            }
            return;
    }

    if (!$src) return;

    $dst = imagecreatetruecolor($new_w, $new_h);

    // Preserve transparency for PNG
    if ($type === IMAGETYPE_PNG) {
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
    }

    imagecopyresampled($dst, $src, 0, 0, 0, 0, $new_w, $new_h, $w, $h);

    switch ($type) {
        case IMAGETYPE_PNG:
            imagepng($dst, $path, 8);
            break;
        case IMAGETYPE_GIF:
            imagegif($dst, $path);
            break;
        case IMAGETYPE_WEBP:
            imagewebp($dst, $path, $quality);
            break;
        default:
            imagejpeg($dst, $path, $quality);
    }

    imagedestroy($src);
    imagedestroy($dst);
}
