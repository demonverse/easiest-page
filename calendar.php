<?php
/**
 * Calendar — fetches a public Google Calendar's iCal feed
 * and renders upcoming events as a styled list.
 *
 * How it works:
 *  1. Google's feed is saved to calendar_cache.json, so we only ask
 *     Google about once an hour.
 *  2. If Google can't be reached (or the calendar address is wrong),
 *     we show the last saved copy with a "last updated" note.
 *  3. If there is no saved copy either, we say so honestly instead of
 *     claiming there are no events.
 *
 * Something wrong? Visit calendar.php?debug to see the reason.
 */
date_default_timezone_set('Europe/London');

$config = require __DIR__ . '/config.php';
$page_title = 'Calendar';
require __DIR__ . '/includes/header.php';

$calendar_id  = trim($config['calendar_id']);
$cache_file   = __DIR__ . '/calendar_cache.json';
$cache_max    = ($config['calendar_cache_minutes'] ?? 60) * 60;
$is_connected = $calendar_id !== 'YOUR_CALENDAR_ID@group.calendar.google.com';

$events       = [];
$fetch_failed = false;   // true if we asked Google and it didn't work
$saved_at     = null;    // when the saved copy was last refreshed
$status       = 'Calendar not connected yet';

// ---- Load the events ----
if ($is_connected) {
    // Read the saved copy, however old it is
    $saved = null;
    if (file_exists($cache_file)) {
        $decoded = json_decode(file_get_contents($cache_file), true);
        if (is_array($decoded)) {
            $saved    = $decoded;
            $saved_at = filemtime($cache_file);
        }
    }

    if ($saved !== null && (time() - $saved_at) < $cache_max) {
        // The saved copy is recent enough
        $events = $saved;
        $status = 'Using saved copy (still fresh)';
    } else {
        // Time to ask Google for a new one
        [$ical, $status] = fetch_ical($calendar_id);

        if ($ical !== null) {
            $events = parse_ical($ical);
            file_put_contents($cache_file, json_encode($events, JSON_PRETTY_PRINT), LOCK_EX);
        } else {
            // Google failed: fall back to the saved copy if we have one
            $fetch_failed = true;
            $events = $saved ?? [];
        }
    }
}

// Keep events from now until 3 months ahead, soonest first
$now    = time();
$cutoff = strtotime('+3 months');
$events = array_filter($events, function ($ev) use ($now, $cutoff) {
    $start = strtotime($ev['start'] ?? '');
    return $start >= $now && $start <= $cutoff;
});
usort($events, 'compare_events');
?>

<div class="page-header">
  <h1>Calendar</h1>
  <p>Upcoming events and regular meetups</p>
</div>

<div class="page-content">

<?php if (isset($_GET['debug'])): ?>
  <div style="background:#FFF3CD;color:#2C2015;padding:12px;margin:0 0 16px;border-radius:6px">
    <strong>Calendar check</strong><br>
    Calendar address: <?= htmlspecialchars($calendar_id) ?><br>
    Result: <?= htmlspecialchars($status) ?><br>
    Saved copy from: <?= $saved_at ? date('j F Y, g:i a', $saved_at) : 'none' ?><br>
    Events showing: <?= count($events) ?>
  </div>
<?php endif; ?>

<?php if (!$is_connected): ?>
  <p>The calendar hasn't been connected yet. Once the Google Calendar ID is added to the site configuration, upcoming events will appear here automatically.</p>
  <p>In the meantime — we meet <strong>every Wednesday at 10 am</strong> at Green Towers, Hinckley. No booking needed.</p>

<?php elseif (empty($events) && $fetch_failed): ?>
  <p>Sorry, we can't load our calendar right now. Please try again later, or see our <a href="<?= htmlspecialchars($config['facebook_url']) ?>" target="_blank" rel="noopener">Facebook group</a> for the latest.</p>

<?php elseif (empty($events)): ?>
  <p>No upcoming events at the moment. Check back soon, or join our <a href="<?= htmlspecialchars($config['facebook_url']) ?>" target="_blank" rel="noopener">Facebook group</a> for the latest.</p>

<?php else: ?>
  <?php if ($fetch_failed): ?>
  <p><strong>Last updated <?= date('j F Y', $saved_at) ?>.</strong> We can't get the newest dates right now, so please check our <a href="<?= htmlspecialchars($config['facebook_url']) ?>" target="_blank" rel="noopener">Facebook group</a> before setting out.</p>
  <?php endif; ?>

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
        <span class="month"><?= strtoupper(date('D', $start)) ?></span>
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
  <?php if ($is_connected): ?>
  <p><a href="https://calendar.google.com/calendar/r?cid=<?= urlencode($calendar_id) ?>" target="_blank" rel="noopener" class="hero-cta" style="display:inline-flex;margin-top:0.5rem">Add to Google Calendar →</a></p>
  <?php endif; ?>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

<?php
// ==================================================
// Fetching from Google
// ==================================================

/**
 * Returns [feed text, status message]. Feed text is null if it failed.
 */
function fetch_ical(string $calendar_id): array {
    $url = 'https://calendar.google.com/calendar/ical/'
         . urlencode($calendar_id)
         . '/public/basic.ics';

    // Give up after 8 seconds so visitors aren't left waiting
    $context = stream_context_create(['http' => ['timeout' => 8, 'ignore_errors' => true]]);
    $body = @file_get_contents($url, false, $context);

    if ($body === false) {
        return [null, 'FAILED: could not reach Google'];
    }
    // A real calendar feed always starts with this line
    if (strpos($body, 'BEGIN:VCALENDAR') !== 0) {
        $reply = $http_response_header[0] ?? 'unknown reply';
        return [null, 'FAILED: Google said "' . $reply . '". Check the calendar address in config.php, and that the calendar is public.'];
    }
    return [$body, 'Fetched fresh from Google'];
}

function compare_events(array $a, array $b): int {
    return strtotime($a['start'] ?? '') <=> strtotime($b['start'] ?? '');
}

// ==================================================
// iCal parser — extracts VEVENT blocks, expands RRULE
// ==================================================
function parse_ical(string $ical): array {
    // Long lines are split in the feed; continuation lines start with
    // one space or tab. Join them back together.
    $ical  = preg_replace('/\r?\n[ \t]/', '', $ical);
    $lines = preg_split('/\r?\n/', $ical);

    // Step 1: collect the raw events
    $raw = [];
    $in_event = false;
    $event = [];

    foreach ($lines as $line) {
        if ($line === 'BEGIN:VEVENT') {
            $in_event = true;
            $event = [];
        } elseif ($line === 'END:VEVENT') {
            $in_event = false;
            if (!empty($event['start'])) {
                $raw[] = $event;
            }
        } elseif ($in_event && preg_match('/^([A-Z\-]+)(?:;[^:]*)?:(.*)$/', $line, $m)) {
            // "KEY;params:value" or "KEY:value"
            $key = $m[1];
            $val = str_replace(['\\n', '\\,', '\\;'], ["\n", ',', ';'], $m[2]);

            switch ($key) {
                case 'UID':         $event['_uid'] = $val; break;
                case 'STATUS':      $event['_status'] = $val; break;
                case 'SUMMARY':     $event['summary'] = $val; break;
                case 'LOCATION':    $event['location'] = $val; break;
                case 'DESCRIPTION': $event['description'] = $val; break;
                case 'RRULE':       $event['_rrule'] = $val; break;
                case 'DTSTART':     $event['start'] = ical_date_to_iso($val); break;
                case 'DTEND':       $event['end'] = ical_date_to_iso($val); break;
                case 'RECURRENCE-ID':
                    // This is one edited date from a repeating event
                    $event['_replaces'] = ical_date_to_iso($val);
                    break;
                case 'EXDATE':
                    // Skipped dates (e.g. Christmas week)
                    foreach (explode(',', $val) as $exd) {
                        $event['_exdates'][] = ical_date_to_iso($exd);
                    }
                    break;
            }
        }
    }

    // Step 2: where one date of a repeating event was edited, skip the
    // original on that date so it isn't listed twice
    $replaced = [];
    foreach ($raw as $ev) {
        if (isset($ev['_replaces'], $ev['_uid'])) {
            $replaced[$ev['_uid']][] = $ev['_replaces'];
        }
    }

    // Step 3: expand repeating events into individual dates
    $events = [];
    foreach ($raw as $ev) {
        if (($ev['_status'] ?? '') === 'CANCELLED') continue;

        if (!empty($ev['_rrule'])) {
            $ev['_exdates'] = array_merge($ev['_exdates'] ?? [], $replaced[$ev['_uid'] ?? ''] ?? []);
            array_push($events, ...expand_rrule($ev));
        } else {
            $events[] = strip_internal($ev);
        }
    }

    // Sorted here so the homepage preview is in the right order too
    usort($events, 'compare_events');
    return $events;
}

/** Remove our own working fields (the ones starting with _). */
function strip_internal(array $event): array {
    return array_filter($event, fn($key) => $key[0] !== '_', ARRAY_FILTER_USE_KEY);
}

/**
 * Expand an RRULE into individual event dates.
 * Handles DAILY, WEEKLY, MONTHLY (including "second Monday") and
 * YEARLY repeats with INTERVAL, COUNT, UNTIL and skipped dates.
 */
function expand_rrule(array $event): array {
    $rrule    = parse_rrule_string($event['_rrule']);
    $units    = ['DAILY' => 'days', 'WEEKLY' => 'weeks', 'MONTHLY' => 'months', 'YEARLY' => 'years'];
    $unit     = $units[$rrule['FREQ'] ?? ''] ?? null;
    $interval = max(1, intval($rrule['INTERVAL'] ?? 1));
    $count    = isset($rrule['COUNT']) ? intval($rrule['COUNT']) : null;

    // Unknown repeat type: just show the original event
    if ($unit === null) return [strip_internal($event)];

    // Don't generate more than 6 months ahead
    $until = strtotime('+6 months');
    if (isset($rrule['UNTIL'])) {
        $until = min($until, strtotime(ical_date_to_iso($rrule['UNTIL'])));
    }

    $first    = strtotime($event['start']);
    $duration = isset($event['end']) ? strtotime($event['end']) - $first : 3600;
    $skip     = array_map(fn($d) => date('Y-m-d', strtotime($d)), $event['_exdates'] ?? []);
    $template = strip_internal($event);

    // Weekly events on several days (e.g. Mon and Wed): one run per day
    $starts = [$first];
    if ($unit === 'weeks' && !empty($rrule['BYDAY'])) {
        $wanted = explode(',', $rrule['BYDAY']);
        $starts = [];
        for ($i = 0; $i < 7; $i++) {
            $day = strtotime("+$i days", $first);
            if (in_array(strtoupper(substr(date('D', $day), 0, 2)), $wanted)) $starts[] = $day;
        }
    }

    // Monthly events by weekday (e.g. "2MO" = second Monday)
    $nth = null;
    $month_start = strtotime(date('Y-m-01', $first));
    if ($unit === 'months' && preg_match('/^(-1|[1-5])(MO|TU|WE|TH|FR|SA|SU)$/', $rrule['BYDAY'] ?? '', $m)) {
        $words = ['1' => 'first', '2' => 'second', '3' => 'third', '4' => 'fourth', '5' => 'fifth', '-1' => 'last'];
        $names = ['MO' => 'monday', 'TU' => 'tuesday', 'WE' => 'wednesday', 'TH' => 'thursday', 'FR' => 'friday', 'SA' => 'saturday', 'SU' => 'sunday'];
        $nth = [null, $words[$m[1]], $names[$m[2]]];
    }

    $dates = [];
    foreach ($starts as $s) {
        for ($n = 0; $n < 2000; $n++) {
            $when = $nth
                ? strtotime("$nth[1] $nth[2] of +" . ($n * $interval) . ' months ' . date('H:i:s', $s), $month_start)
                : strtotime('+' . ($n * $interval) . " $unit", $s);
            if ($when > $until) break;
            $dates[] = $when;
        }
    }
    sort($dates);
    if ($count !== null) $dates = array_slice($dates, 0, $count);

    $instances = [];
    foreach ($dates as $when) {
        if (in_array(date('Y-m-d', $when), $skip)) continue;
        $instances[] = array_merge($template, [
            'start' => date('c', $when),
            'end'   => date('c', $when + $duration),
        ]);
    }
    return $instances;
}

/** Turn "FREQ=WEEKLY;BYDAY=WE" into ['FREQ' => 'WEEKLY', 'BYDAY' => 'WE']. */
function parse_rrule_string(string $rrule): array {
    $parts = [];
    foreach (explode(';', $rrule) as $pair) {
        $kv = explode('=', $pair, 2);
        if (count($kv) === 2) $parts[strtoupper($kv[0])] = $kv[1];
    }
    return $parts;
}

/**
 * "20261204T100000Z" (Z = UTC), "20261204T100000" (UK time) or
 * "20261204" (all day) → a standard date string in UK time.
 */
function ical_date_to_iso(string $val): string {
    $val = trim($val);
    $uk  = new DateTimeZone('Europe/London');

    if (preg_match('/^\d{8}T\d{6}(Z?)$/', $val, $m)) {
        $from = $m[1] === 'Z' ? new DateTimeZone('UTC') : $uk;
        $dt = DateTime::createFromFormat('Ymd\THis', rtrim($val, 'Z'), $from);
        return $dt->setTimezone($uk)->format('c');
    }
    if (preg_match('/^\d{8}$/', $val)) {
        return DateTime::createFromFormat('!Ymd', $val, $uk)->format('c');
    }
    return $val;
}
