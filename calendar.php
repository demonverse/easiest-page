<?php
/**
 * Calendar — fetches a public Google Calendar's iCal feed
 * and renders upcoming events as a styled list.
 *
 * The feed is cached to a local JSON file to avoid hammering
 * Google on every page load.
 */
$config = require __DIR__ . '/config.php';
$page_title = 'Calendar';
require __DIR__ . '/includes/header.php';

$calendar_id  = $config['calendar_id'];
$cache_file   = __DIR__ . '/calendar_cache.json';
$cache_max    = ($config['calendar_cache_minutes'] ?? 60) * 60;

// ---- Fetch or use cache ----
$events = [];

if ($calendar_id !== 'YOUR_CALENDAR_ID@group.calendar.google.com') {
    $use_cache = false;

    if (file_exists($cache_file)) {
        $age = time() - filemtime($cache_file);
        if ($age < $cache_max) {
            $cached = json_decode(file_get_contents($cache_file), true);
            if (is_array($cached)) {
                $events = $cached;
                $use_cache = true;
            }
        }
    }

    if (!$use_cache) {
        // Public iCal feed URL
        $ical_url = 'https://calendar.google.com/calendar/ical/'
                   . urlencode($calendar_id)
                   . '/public/basic.ics';

        $ical = @file_get_contents($ical_url);

        if ($ical !== false) {
            $events = parse_ical($ical);

            // Cache the parsed events
            file_put_contents($cache_file, json_encode($events, JSON_PRETTY_PRINT));
        }
    }
}

// Filter to future events only, sort by start date
$now = time();
$events = array_filter($events, function($ev) use ($now) {
    return strtotime($ev['start'] ?? '') >= $now;
});
usort($events, function($a, $b) {
    return strtotime($a['start'] ?? '') - strtotime($b['start'] ?? '');
});
?>

<div class="page-header">
  <h1>Calendar</h1>
  <p>Upcoming events and regular meetups</p>
</div>

<div class="page-content">

<?php if ($calendar_id === 'YOUR_CALENDAR_ID@group.calendar.google.com'): ?>
  <p>The calendar hasn't been connected yet. Once the Google Calendar ID is added to the site configuration, upcoming events will appear here automatically.</p>
  <p>In the meantime — we meet <strong>every Wednesday at 10 am</strong> at Green Towers, Hinckley. No booking needed.</p>

<?php elseif (empty($events)): ?>
  <p>No upcoming events at the moment. Check back soon, or join our <a href="<?= htmlspecialchars($config['facebook_url']) ?>" target="_blank" rel="noopener">Facebook group</a> for the latest.</p>

<?php else: ?>
  <div class="events-list">
  <?php
  $current_month = '';
  foreach ($events as $ev):
    $start = strtotime($ev['start']);
    $month_label = date('F Y', $start);

    // Print month header when it changes
    if ($month_label !== $current_month):
      $current_month = $month_label;
  ?>
    <h2 style="margin-top:2rem;margin-bottom:0.5rem"><?= htmlspecialchars($month_label) ?></h2>
  <?php endif; ?>

    <div class="event-row">
      <div class="event-date-badge">
        <span class="month"><?= strtoupper(date('M', $start)) ?></span>
        <span class="day"><?= date('j', $start) ?></span>
      </div>
      <div class="event-info">
        <h3><?= htmlspecialchars($ev['summary'] ?? 'Event') ?></h3>
        <?php if (!empty($ev['description'])): ?>
        <p><?= nl2br(htmlspecialchars(mb_strimwidth($ev['description'], 0, 300, '…'))) ?></p>
        <?php endif; ?>
        <p class="event-time">
          <?= date('g:i a', $start) ?>
          <?php if (!empty($ev['end'])): ?>
            – <?= date('g:i a', strtotime($ev['end'])) ?>
          <?php endif; ?>
          <?php if (!empty($ev['location'])): ?>
            · <?= htmlspecialchars($ev['location']) ?>
          <?php endif; ?>
        </p>
      </div>
    </div>

  <?php endforeach; ?>
  </div>
<?php endif; ?>

  <h2>Add our calendar</h2>
  <p>Want these events in your own calendar app? Use the button below to subscribe — you'll get updates automatically whenever we add or change events.</p>
  <?php if ($calendar_id !== 'YOUR_CALENDAR_ID@group.calendar.google.com'): ?>
  <p><a href="https://calendar.google.com/calendar/r?cid=<?= urlencode($calendar_id) ?>" target="_blank" rel="noopener" class="hero-cta" style="display:inline-flex;margin-top:0.5rem">Add to Google Calendar →</a></p>
  <?php endif; ?>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

<?php
// ==================================================
// iCal parser — extracts VEVENT blocks into an array
// ==================================================
function parse_ical(string $ical): array {
    $events = [];
    $lines = preg_split('/\r?\n/', $ical);

    // Unfold continued lines
    $unfolded = [];
    foreach ($lines as $line) {
        if (isset($line[0]) && ($line[0] === ' ' || $line[0] === "\t")) {
            if (!empty($unfolded)) {
                $unfolded[count($unfolded) - 1] .= ltrim($line);
            }
        } else {
            $unfolded[] = $line;
        }
    }

    $in_event = false;
    $event = [];

    foreach ($unfolded as $line) {
        if ($line === 'BEGIN:VEVENT') {
            $in_event = true;
            $event = [];
        } elseif ($line === 'END:VEVENT') {
            $in_event = false;
            if (!empty($event)) {
                $events[] = $event;
            }
        } elseif ($in_event) {
            // Parse "KEY;params:value" or "KEY:value"
            if (preg_match('/^([A-Z\-]+)(?:;[^:]*)?:(.*)$/', $line, $m)) {
                $key = $m[1];
                $val = $m[2];

                // Unescape iCal values
                $val = str_replace(['\\n', '\\,', '\\;'], ["\n", ',', ';'], $val);

                switch ($key) {
                    case 'SUMMARY':
                        $event['summary'] = $val;
                        break;
                    case 'DTSTART':
                        $event['start'] = ical_date_to_iso($val);
                        break;
                    case 'DTEND':
                        $event['end'] = ical_date_to_iso($val);
                        break;
                    case 'LOCATION':
                        $event['location'] = $val;
                        break;
                    case 'DESCRIPTION':
                        $event['description'] = $val;
                        break;
                }
            }
        }
    }

    return $events;
}

function ical_date_to_iso(string $val): string {
    // "20261204T100000Z" or "20261204T100000" or "20261204"
    $val = trim($val);

    if (preg_match('/^(\d{4})(\d{2})(\d{2})T(\d{2})(\d{2})(\d{2})Z?$/', $val, $m)) {
        $utc = $m[1].'-'.$m[2].'-'.$m[3].'T'.$m[4].':'.$m[5].':'.$m[6].'Z';
        // Convert to local time
        $dt = new DateTime($utc);
        $dt->setTimezone(new DateTimeZone('Europe/London'));
        return $dt->format('c');
    } elseif (preg_match('/^(\d{4})(\d{2})(\d{2})$/', $val, $m)) {
        return $m[1].'-'.$m[2].'-'.$m[3].'T00:00:00+00:00';
    }

    return $val;
}
?>
