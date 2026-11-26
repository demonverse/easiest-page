<?php
/**
 * Site Configuration
 * ------------------
 * One file per site. Change these values for each community group.
 */

return [
    // Organisation
    'site_name'    => 'Hinckley Community Shed',
    'site_tagline' => 'A place to make, mend and belong',
    'site_url'     => 'https://www.hinckleyshed.org.uk',
    'contact_email'=> 'info@hinckleyshed.org.uk',
    'facebook_url' => 'https://www.facebook.com/groups/hinckleycommunityshed',

    // Designer credit (bottom of every page)
    'designer_name'    => 'DB',
    'designer_tagline' => 'the simplest web pages ever',
    'designer_email'   => ['demonbunny', 'tutamail', 'com'], // split to defeat bots

    // Google Calendar (public calendar ID)
    'calendar_id'  => 'YOUR_CALENDAR_ID@group.calendar.google.com',
    'calendar_cache_minutes' => 60,

    // Email-to-post: approved senders (lowercase)
    'approved_senders' => [
        'paulwilkinson@hinckleyshed.org.uk',
        // Add more as needed
    ],

    // News settings
    'news_dir'       => __DIR__ . '/news/posts',
    'news_per_page'  => 10,
    'image_max_width'=> 1200,
    'image_quality'  => 82,

    // Colours (CSS custom properties — change per site)
    'colours' => [
        'green'       => '#479D38',
        'green_light' => '#EAF4E8',
        'green_dark'  => '#2E6B25',
        'red'         => '#A30000',
        'red_light'   => '#F9EAEA',
        'amber'       => '#C8903A',
        'wood'        => '#8B6B42',
        'wood_light'  => '#D4B896',
        'bg'          => '#FDFAF6',
        'bg_warm'     => '#F5EDE0',
        'fg'          => '#2C2015',
        'fg_mid'      => '#6B5D4F',
        'fg_light'    => '#9A8B7A',
        'border'      => '#E5D9C9',
    ],

    // Fonts
    'font_display' => "'Fraunces', Georgia, 'Times New Roman', serif",
    'font_body'    => "'Valley Sans', system-ui, -apple-system, sans-serif",
    'font_url'     => 'https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,100..900;1,9..144,100..900&family=Valley+Sans:wght@100..900&display=swap',
];
