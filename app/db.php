<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;

    $path = getenv('DB_PATH') ?: STORAGE . '/portfolio.sqlite';
    $fresh = !is_file($path);
    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON; PRAGMA journal_mode = WAL; PRAGMA busy_timeout = 5000;');
    migrate($pdo);
    if ($fresh) seed($pdo);
    run_upgrades($pdo);
    return $pdo;
}

function migrate(PDO $pdo): void
{
    $pdo->exec(<<<SQL
    CREATE TABLE IF NOT EXISTS admins (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        email TEXT NOT NULL UNIQUE,
        password_hash TEXT NOT NULL,
        created_at TEXT NOT NULL
    );
    CREATE TABLE IF NOT EXISTS login_attempts (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        ip TEXT NOT NULL,
        created_at TEXT NOT NULL
    );
    CREATE TABLE IF NOT EXISTS settings (
        key TEXT PRIMARY KEY,
        value TEXT NOT NULL DEFAULT ''
    );
    CREATE TABLE IF NOT EXISTS projects (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        title TEXT NOT NULL,
        slug TEXT NOT NULL UNIQUE,
        summary TEXT NOT NULL DEFAULT '',
        description TEXT NOT NULL DEFAULT '',
        architecture TEXT NOT NULL DEFAULT '',
        challenges TEXT NOT NULL DEFAULT '',
        tags TEXT NOT NULL DEFAULT '',
        image_url TEXT,
        live_url TEXT,
        github_url TEXT,
        featured INTEGER NOT NULL DEFAULT 0,
        sort_order INTEGER NOT NULL DEFAULT 0,
        views INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL,
        updated_at TEXT NOT NULL
    );
    CREATE TABLE IF NOT EXISTS posts (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        title TEXT NOT NULL,
        slug TEXT NOT NULL UNIQUE,
        excerpt TEXT NOT NULL DEFAULT '',
        content TEXT NOT NULL DEFAULT '',
        cover_url TEXT,
        categories TEXT NOT NULL DEFAULT '',
        reading_time INTEGER NOT NULL DEFAULT 1,
        views INTEGER NOT NULL DEFAULT 0,
        published INTEGER NOT NULL DEFAULT 1,
        published_at TEXT,
        created_at TEXT NOT NULL,
        updated_at TEXT NOT NULL
    );
    CREATE TABLE IF NOT EXISTS skills (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        category TEXT NOT NULL DEFAULT 'General',
        proficiency INTEGER NOT NULL DEFAULT 50 CHECK (proficiency BETWEEN 0 AND 100),
        sort_order INTEGER NOT NULL DEFAULT 0
    );
    CREATE TABLE IF NOT EXISTS timeline (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        type TEXT NOT NULL CHECK (type IN ('experience','education')),
        title TEXT NOT NULL,
        organization TEXT NOT NULL,
        location TEXT NOT NULL DEFAULT '',
        start_date TEXT NOT NULL,
        end_date TEXT,
        summary TEXT NOT NULL DEFAULT '',
        details TEXT NOT NULL DEFAULT ''
    );
    CREATE TABLE IF NOT EXISTS messages (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        email TEXT NOT NULL,
        subject TEXT NOT NULL DEFAULT '',
        body TEXT NOT NULL,
        ip TEXT NOT NULL DEFAULT '',
        is_read INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL
    );
    CREATE TABLE IF NOT EXISTS page_views (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        path TEXT NOT NULL,
        ip_hash TEXT NOT NULL DEFAULT '',
        created_at TEXT NOT NULL
    );
    CREATE INDEX IF NOT EXISTS idx_pv_created ON page_views(created_at);
    CREATE INDEX IF NOT EXISTS idx_pv_path ON page_views(path);
    CREATE INDEX IF NOT EXISTS idx_msg_read ON messages(is_read);
    SQL);
}

function seed(PDO $pdo): void
{
    $now = date('Y-m-d H:i:s');
    $pdo->beginTransaction();

    $settings = [
        'site_name'      => 'Atikullah',
        'hero_name'      => 'Atikullah',
        'hero_title'     => 'Ads That Scale Your Sales & Drive Revenue',
        'hero_roles'     => 'Meta Ads Expert, TikTok Ads Expert, Google Ads Expert, Server-Side Tracking Specialist, WooCommerce Developer',
        'hero_intro'     => 'I plan, launch and scale ad campaigns on Meta, TikTok and Google, and back them with server-side tracking so every sale is counted. One person handles the ads, the tracking and the store, so nothing gets lost in hand-offs.',
        'about'          => "I'm Atik, a performance marketer based in Dhaka, Bangladesh (GMT+6), working remotely with brands at home and abroad.\n\nFor 4+ years I've run paid campaigns and built the tracking behind them: Meta Conversions API, TikTok Events API, server-side GTM, GA4 and automated reporting. I also build and fix the stores those ads send traffic to, mostly on WordPress/WooCommerce, with Shopify, Laravel and React sites in the mix.\n\nI use AI for research, creative testing and data analysis, but a human makes the calls.",
        'location'       => 'Dhaka, Bangladesh (GMT+6)',
        'email'          => 'contact@atikullah.net',
        'whatsapp'       => '+8801821913326',
        'linkedin'       => 'https://www.linkedin.com/in/atikullah428',
        'facebook'       => 'https://www.facebook.com/atikullah428',
        'website'        => 'https://atikullah.net',
        'github_username'=> 'atikullah428',
        'github_token'   => '',
        'resume_url'     => '',
        'stats'          => "4+|Years in performance marketing\n20+|Brands served\n\$1M+|Ad spend handled\n8+|Event Match Quality on CAPI",
    ];
    $st = $pdo->prepare('INSERT OR REPLACE INTO settings (key, value) VALUES (?, ?)');
    foreach ($settings as $k => $v) $st->execute([$k, $v]);

    $skills = [
        ['Meta Ads', 'Advertising', 95], ['TikTok Ads', 'Advertising', 85], ['Google Ads (Search, PMax, Shopping)', 'Advertising', 85],
        ['Creative testing & scaling', 'Advertising', 90],
        ['Meta Conversions API', 'Tracking & Analytics', 95], ['TikTok Events API', 'Tracking & Analytics', 85],
        ['Server-side GTM (Stape)', 'Tracking & Analytics', 90], ['Google Tag Manager', 'Tracking & Analytics', 92],
        ['GA4 & Looker Studio', 'Tracking & Analytics', 85], ['Google Apps Script reporting', 'Tracking & Analytics', 80],
        ['WordPress / WooCommerce', 'Development', 90], ['PHP', 'Development', 78], ['HTML / CSS / JavaScript', 'Development', 80],
        ['Shopify', 'Development', 70], ['Laravel & React (tracking work)', 'Development', 60], ['Server & hosting management', 'Development', 75],
    ];
    $st = $pdo->prepare('INSERT INTO skills (name, category, proficiency, sort_order) VALUES (?, ?, ?, ?)');
    foreach ($skills as $i => $s) $st->execute([$s[0], $s[1], $s[2], $i]);

    $timeline = [
        ['experience', 'Digital Marketer (In-house)', 'Allshob', 'Dhaka', '2025-02-01', null,
            'Running the full digital growth of a clothing brand.',
            "- Facebook and Google Ads: planning, creative testing, scaling\n- WordPress/WooCommerce store development and front-end work\n- Meta CAPI and GA4 setup and analysis\n- Overall marketing strategy and reporting\n- Also supporting Allshob's sister brand **Truman**"],
        ['experience', 'Marketing Consultant', 'Tekzo (phones & gadgets)', 'Remote', '2026-06-01', null,
            'Facebook, TikTok and Google Ads with CAPI tracking and a growth plan.',
            "- Multi-platform ad accounts: Meta, TikTok, Google\n- Conversions API setup\n- Growth plan and regular reporting"],
        ['experience', 'Marketing Consultant', 'Rushda Prokash (books)', 'Remote', '2025-05-01', null,
            'Facebook Ads, website, CAPI, GA4 and content ideas for a book publisher.',
            "- Facebook Ads for book launches and catalogue sales\n- Website improvements\n- CAPI + GA4 tracking\n- Content ideas and marketing plans"],
        ['experience', 'Marketing Consultant', 'Natorer Gur (organic food)', 'Remote', '2022-01-01', null,
            'Long-running client: Facebook Ads, website, CAPI, GA4 and growth plan.',
            "- Seasonal Facebook campaigns for date-palm jaggery (khejurer gur)\n- Landing pages on natorergur.com\n- CAPI + GA4 tracking\n- Growth planning"],
        ['experience', 'Freelance Performance Marketer', 'Self-employed / Newro IT', 'Dhaka · Remote', '2022-01-01', null,
            'Ads, server-side tracking and e-commerce builds for 20+ brands.',
            "- Meta, TikTok and Google Ads for local and international brands\n- Server-side tracking: Meta CAPI, TikTok Events API, sGTM\n- WooCommerce, Shopify and landing-page builds (CartFlows checkouts)\n- Hosting, domains and server management under Newro IT"],
    ];
    $st = $pdo->prepare('INSERT INTO timeline (type, title, organization, location, start_date, end_date, summary, details) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    foreach ($timeline as $t) $st->execute($t);

    foreach (seed_projects() as $i => $p) {
        $st = $pdo->prepare('INSERT INTO projects (title, slug, summary, description, architecture, challenges, tags, image_url, live_url, github_url, featured, sort_order, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $st->execute([$p['title'], slugify($p['title']), $p['summary'], $p['description'], $p['architecture'], $p['challenges'],
            $p['tags'], $p['image'] ?? null, $p['live'] ?? null, $p['github'] ?? null, $p['featured'] ?? 0, $i, $now, $now]);
    }

    foreach (seed_posts() as $i => $p) {
        $when = date('Y-m-d H:i:s', strtotime('-' . (($i + 1) * 9) . ' days'));
        $st = $pdo->prepare('INSERT INTO posts (title, slug, excerpt, content, categories, reading_time, published, published_at, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?, ?)');
        $st->execute([$p['title'], slugify($p['title']), $p['excerpt'], $p['content'], $p['categories'], reading_time($p['content']), $when, $when, $when]);
    }

    $pdo->commit();
}

function seed_projects(): array
{
    return [
        [
            'title' => 'Ad Result Report System',
            'summary' => 'A PHP tool that lets clients search their own campaign results by ID instead of waiting for manual reports.',
            'description' => "Clients kept asking for campaign numbers on WhatsApp. This tool, live at atikullah.net/ad-result, lets each client look up their campaigns themselves.\n\nA client ID is embedded in every campaign name, so one ad account can serve many clients while each client only ever sees their own rows.",
            'architecture' => "- **Backend:** plain PHP, reads campaign insights from the Meta Marketing API\n- **Matching:** client ID parsed out of the campaign name with a fixed naming convention\n- **Frontend:** one search page, server-rendered table, mobile-first\n- **Caching:** results cached for a short window to stay within API rate limits",
            'challenges' => "- Designing a naming convention that ad managers actually follow\n- Never leaking one client's campaigns to another\n- Keeping API calls low on shared hosting",
            'tags' => 'PHP, Meta Marketing API, Reporting, Automation',
            'live' => 'https://atikullah.net/ad-result',
            'featured' => 1,
        ],
        [
            'title' => 'Server-Side Tracking Stack (Meta CAPI + TikTok Events API)',
            'summary' => 'Browser + server event tracking for WooCommerce stores, deduplicated, with high Event Match Quality.',
            'description' => "A repeatable tracking setup I deploy for e-commerce clients. Browser pixels and server events fire together and are deduplicated with a shared event ID, so ad platforms see every purchase even when browsers block pixels.",
            'architecture' => "```\nBrowser (GTM web container)\n   │  dataLayer: view_item, add_to_cart, begin_checkout, purchase\n   ▼\nServer GTM (Stape)  ──►  Meta Conversions API\n                    ──►  TikTok Events API\n                    ──►  GA4\n```\n- Shared `event_id` for browser/server deduplication\n- Hashed customer data (email, phone, name, city) for match quality\n- First-party subdomain for the tagging server",
            'challenges' => "- Getting purchase data reliably on stores with custom checkouts (CartFlows)\n- Deduplication mismatches between pixel and server\n- Keeping Event Match Quality above 8",
            'tags' => 'Meta CAPI, TikTok Events API, sGTM, GTM, GA4, WooCommerce',
            'featured' => 1,
        ],
        [
            'title' => 'WooCommerce Product Sync Plugin',
            'summary' => 'A custom WordPress plugin that keeps products in sync between two WooCommerce stores over the REST API.',
            'description' => "Allshob and its sister brand Truman share part of their catalogue. Instead of editing products twice, this plugin pushes product changes from one store to the other.",
            'architecture' => "- WordPress plugin with a settings page for the remote store URL and API keys\n- Hooks on product save → builds a payload → calls the remote WooCommerce REST API\n- SKU used as the shared key between stores\n- Sync log for debugging failed pushes",
            'challenges' => "- Variable products and their variations\n- Image handling without duplicating media\n- Avoiding infinite sync loops between the two stores",
            'tags' => 'WordPress, WooCommerce, PHP, REST API, Plugin',
        ],
        [
            'title' => 'Facebook Ads Daily Reporting Automation',
            'summary' => 'Google Apps Script that pulls Meta Ads results into Google Sheets every day.',
            'description' => "Daily client reports used to be copy-pasted by hand. This script pulls spend, results and cost per result from the Meta Ads API into a Google Sheet on a schedule.",
            'architecture' => "- Google Apps Script with a time-driven trigger\n- Meta Marketing API insights endpoint\n- One tab per account; formulas and charts read from the raw data tab",
            'challenges' => "- Token expiry and refresh\n- Different attribution settings per account\n- Keeping the sheet fast as rows grow",
            'tags' => 'Google Apps Script, Google Sheets, Meta Marketing API, Automation, Reporting',
        ],
        [
            'title' => 'Allshob: Full Digital Growth for a Clothing Brand',
            'summary' => 'In-house marketing for a fashion brand: ads, store, tracking, analytics and strategy.',
            'description' => "As Allshob's in-house digital marketer I handle everything online: Facebook and Google Ads, the WordPress store, CAPI tracking, GA4 analysis and the overall marketing strategy.",
            'architecture' => "- WooCommerce store on a dedicated VPS\n- Meta Pixel + CAPI, GA4 through GTM\n- Daily product sales report in Google Sheets feeding ad decisions",
            'challenges' => "- Database lock contention on a busy WooCommerce store during sales\n- Seasonal demand swings (winter collections)\n- Scaling spend without losing ROAS",
            'tags' => 'Meta Ads, Google Ads, WooCommerce, Meta CAPI, GA4, Case Study',
            'live' => 'https://allshob.com',
            'featured' => 1,
        ],
        [
            'title' => 'Natorer Gur: Seasonal Campaigns & Landing Pages',
            'summary' => 'Facebook Ads, landing pages and tracking for an organic date-palm jaggery brand since 2022.',
            'description' => "A long-running client selling khejurer gur and other organic food. Work covers seasonal Facebook campaigns, product and combo landing pages, CAPI/GA4 tracking and a growth plan.",
            'architecture' => "- Reusable landing-page kit (single HTML widget per product)\n- Order form connected to WooCommerce\n- Pixel + CAPI purchase tracking",
            'challenges' => "- Very short peak season\n- Building trust for a food product sold online",
            'tags' => 'Meta Ads, Landing Page, WooCommerce, Meta CAPI, Case Study',
            'live' => 'https://natorergur.com',
        ],
    ];
}

function seed_posts(): array
{
    $capi = <<<'MD'
Browser pixels miss a lot of purchases now: ad blockers, iOS privacy rules and short cookie lifetimes all take a cut. Server-side tracking fixes most of that. This is the checklist I follow on every WooCommerce store.

## 1. Fire the same event twice, on purpose

Send every key event from **both** the browser pixel and the server. Meta keeps one and drops the other, as long as both carry the same `event_id`.

```javascript
// In the browser (GTM custom HTML or theme code)
const eventId = 'purchase_' + orderId;
fbq('track', 'Purchase', { value: total, currency: 'BDT' }, { eventID: eventId });
dataLayer.push({ event: 'purchase', event_id: eventId, value: total });
```

## 2. Send hashed customer data from the server

Event Match Quality depends on how much customer data you send. Hash it with SHA-256 first.

```php
<?php
function hash_user_data(array $u): array {
    $norm = fn($v) => hash('sha256', strtolower(trim($v)));
    return [
        'em' => [$norm($u['email'])],
        'ph' => [$norm(preg_replace('/\D/', '', $u['phone']))],
        'fn' => [$norm($u['first_name'])],
        'ct' => [$norm($u['city'])],
    ];
}
```

## 3. Check it in Events Manager

- Open **Test Events** and place a test order
- Each event should show **Browser** and **Server**, marked *Deduplicated*
- Aim for an Event Match Quality of 8 or more on Purchase

## Common mistakes

| Mistake | Fix |
|---|---|
| Different `event_id` on browser and server | Generate it once, pass it to both |
| Sending plain-text email | Hash with SHA-256 after lower-casing |
| Purchase fires on page refresh | Fire once per order, store a flag |
MD;

    $fake = <<<'MD'
Fake orders waste courier fees and distort your ad data. Here's a small snippet that blocks the most common pattern, repeat orders from the same phone number, without installing a plugin.

## The idea

Before WooCommerce creates an order, count how many orders that phone number placed in the last 24 hours. If it's over the limit, stop checkout with a friendly message.

```php
<?php
// Add to your child theme's functions.php or a code-snippets plugin
add_action('woocommerce_after_checkout_validation', function ($data, $errors) {
    $phone = preg_replace('/\D/', '', $data['billing_phone'] ?? '');
    if (strlen($phone) < 11) {
        $errors->add('phone', 'Please enter a valid 11-digit phone number.');
        return;
    }
    $recent = wc_get_orders([
        'billing_phone' => $phone,
        'date_created'  => '>' . (time() - DAY_IN_SECONDS),
        'return'        => 'ids',
        'limit'         => 5,
    ]);
    if (count($recent) >= 3) {
        $errors->add('limit', 'You have placed several orders today. Please call us to confirm.');
    }
}, 10, 2);
```

## Why it works

- Most fake orders reuse one phone number
- Validating the length catches random digits
- Real repeat buyers get a phone number to call, not a dead end

> Tip: keep your Purchase event firing only on real, confirmed orders so your ads optimise for buyers, not spammers.
MD;

    $utm = <<<'MD'
If you can't trust your numbers, you can't scale your ads. A clean campaign naming convention is the cheapest fix there is.

## My convention

```
{clientId}_{objective}_{audience}_{offer}_{yyyymmdd}
```

For example: `NG01_SALES_LAL2_COMBO_20261101`

## Why bother

1. **Reporting tools can parse it.** My report system reads the client ID straight from the campaign name.
2. **Anyone on the team can read it** without opening the campaign.
3. **Filtering in Ads Manager becomes trivial.**

## Parsing it in JavaScript

```javascript
function parseCampaign(name) {
  const [clientId, objective, audience, offer, date] = name.split('_');
  return { clientId, objective, audience, offer, date };
}

parseCampaign('NG01_SALES_LAL2_COMBO_20261101');
// { clientId: 'NG01', objective: 'SALES', ... }
```

Keep it short, keep it consistent, and write it down where the whole team can see it.
MD;

    return [
        ['title' => 'Meta CAPI on WooCommerce: My Server-Side Tracking Checklist', 'excerpt' => 'Deduplication, hashed customer data and Event Match Quality: the steps I follow on every store.', 'content' => $capi, 'categories' => 'Tracking, Meta Ads, WooCommerce'],
        ['title' => 'Stop Fake WooCommerce Orders Without a Plugin', 'excerpt' => 'A short PHP snippet that blocks repeat fake orders by phone number at checkout.', 'content' => $fake, 'categories' => 'WooCommerce, PHP'],
        ['title' => 'A Campaign Naming Convention That Makes Reporting Easy', 'excerpt' => 'How a simple naming pattern lets tools and teammates read your campaigns at a glance.', 'content' => $utm, 'categories' => 'Meta Ads, Reporting'],
    ];
}
