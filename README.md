# Hinckley Community Shed — Website

Plain HTML/CSS site with PHP for dynamic parts. No WordPress, no frameworks, no build tools.

## What's in the box

```
├── config.example.php       ← Copy to config.php: all settings (colours, names, emails, admin password)
├── style.css                ← Main stylesheet
├── index.php                ← Homepage
├── vision.php               ← The Vision page
├── news.php                 ← News listing + single post view
├── calendar.php             ← Upcoming events from Google Calendar
├── contact.php              ← Contact & directions
├── safety.php               ← Safety & Policies
├── includes/
│   ├── header.php           ← Shared nav (included at top of every page)
│   └── footer.php           ← Shared footer with CTA band + designer credit
├── news/
│   ├── pipe.php             ← Email-to-post script (cPanel pipe target)
│   ├── admin.php            ← Password-protected post editor/deleter
│   └── posts/               ← Where news posts land (JSON + images)
└── assets/
    └── images/
        └── logo.jpg         ← Site logo (upload the real one here)
```

## Deploying to Krystal (or any cPanel host)

1. Upload everything to `public_html/` via FTP or cPanel File Manager
2. Upload the logo as `assets/images/logo.jpg`
3. Copy `config.example.php`, name the copy `config.php`, and edit it:
   - Set the admin password
   - Set the Google Calendar ID (see below)
   - Add approved email senders
   - Adjust colours/names if reusing for another group

### Setting up email-to-post

1. In cPanel, go to **Email** → **Forwarders** (or **Email Routing**)
2. Create an email address for posts, e.g. `news@hinckleyshed.org.uk`
3. Go to **Advanced** → **Pipe to a Program**
4. Set the destination to: `/home/<cpanel-user>/public_html/news/pipe.php`
5. Make the pipe script executable: `chmod +x news/pipe.php`

Committee members then email `news@hinckleyshed.org.uk` with:
- **Subject**: `Post Title — Display Date` (e.g. `Tea and Chat — 4th November 2026`)
- **Body**: The post text (plain text or HTML — both work)
- **Attachments**: Photos (they're resized automatically)

### Connecting Google Calendar

1. In Google Calendar, create a calendar for the group (or use an existing one)
2. Go to the calendar's **Settings** → **Access permissions** → tick **Make available to public**
3. Scroll down to **Integrate calendar** → copy the **Calendar ID** (looks like `abc123@group.calendar.google.com`)
4. Paste it into `config.php` as the `calendar_id` value
5. Events now show up on the Calendar page automatically (cached for 60 minutes)

If Google can't be reached, visitors see the last saved events with a "Last updated" date.

**Calendar not working?** Visit `calendar.php?debug` to see the address in use and the reason. After changing `calendar.php` or the calendar address, delete `calendar_cache.json` so it fetches fresh events.

## Reusing for another group

This is designed as a template. To set up a new community group site:

1. Copy all files to the new host
2. Copy `config.example.php` to `config.php` and edit it — change the site name, tagline, colours, contact email, Facebook URL, calendar ID, and approved senders
3. Upload the group's logo as `assets/images/logo.jpg`
4. Edit the content in `vision.php`, `contact.php`, and `safety.php` to match the new group
5. Update the milestones and "Our Story" section in `index.php`
6. Set up the email pipe (see above)

### News admin page

Go to `yoursite.org.uk/news/admin.php` to edit or delete posts.

- **Password**: set `admin_password` in `config.php`. The page stays switched off until you do. Use a long password that isn't used anywhere else
- **Edit**: fix typos in title, date, or body text
- **Delete**: removes the JSON file and any attached images (confirmation prompt first)
- **Brute-force protection**: locks out after 5 wrong passwords for 15 minutes
- **Session-based**: stays logged in while your browser tab is open; hit Log out when done

#### Security notes

The admin page is proportionate to the site — a small community page with no user accounts, no payments, no sensitive data. What it has:

- Password checked server-side (PHP sessions, not client-side JS)
- Brute-force lockout (5 attempts per 15 minutes) — bots can't just hammer passwords
- `config.php` can't be read via the web (it executes as PHP, doesn't display source)
- All user input is escaped with `htmlspecialchars` and `basename` (no injection or directory traversal)
- Delete uses POST with a confirmation dialog (can't be triggered by a stray GET request)

What it doesn't have (and doesn't need for this use case):

- HTTPS encryption — **make sure your Krystal hosting has SSL enabled** (it usually is by default). Without it, the password travels in plain text.
- Per-user accounts — there's one shared password. Change it in `config.php` if someone leaves the committee.
- CSRF tokens — low risk here since the worst a CSRF attack could do is delete a news post, and an attacker would need to know the exact post slug.

**Bottom line**: with a long password, a bot won't guess it in 5 tries before being locked out. The realistic risk is someone being careless with the password, so change it from time to time.

## Technical notes

- **PHP 7.4+** required (8.x recommended)
- Images are resized on arrival using GD (built into PHP) with ImageMagick fallback for HEIC
- Calendar uses the public iCal feed — no API key needed
- Only approved senders can post — check SPF/DKIM if you want to add verification
- The pipe script produces no stdout (to avoid bounce emails)
- Designer credit uses JS email obfuscation to prevent bot scraping
