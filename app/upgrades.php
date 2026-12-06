<?php
declare(strict_types=1);

/**
 * Versioned data/schema upgrades. Each runs once, on fresh installs and on the live database alike.
 * The current version is stored in settings.schema_version.
 */

const SCHEMA_VERSION = 3;

function run_upgrades(PDO $pdo): void
{
    $v = (int)($pdo->query("SELECT value FROM settings WHERE key = 'schema_version'")->fetchColumn() ?: 1);
    if ($v >= SCHEMA_VERSION) return;
    if ($v < 2) upgrade_v2($pdo);
    if ($v < 3) upgrade_v3($pdo);
    $pdo->prepare("INSERT OR REPLACE INTO settings (key, value) VALUES ('schema_version', ?)")->execute([(string)SCHEMA_VERSION]);
}

function column_exists(PDO $pdo, string $table, string $col): bool
{
    foreach ($pdo->query("PRAGMA table_info($table)") as $c) if ($c['name'] === $col) return true;
    return false;
}

/** Copy a remote image into /uploads/brand so the site doesn't depend on another host. Falls back to the remote URL. */
function import_remote_image(string $url): string
{
    $dir = UPLOADS . '/brand';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $name = preg_replace('/[^a-z0-9._-]/i', '-', basename(parse_url($url, PHP_URL_PATH)));
    $target = $dir . '/' . $name;
    if (is_file($target)) return '/uploads/brand/' . $name;
    if (!function_exists('curl_init')) return $url;
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_FOLLOWLOCATION => true, CURLOPT_USERAGENT => 'portfolio-setup']);
    $data = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($data === false || $code !== 200 || strlen((string)$data) < 100) return $url;
    $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($data);
    if (!str_starts_with((string)$mime, 'image/')) return $url;
    return file_put_contents($target, $data) ? '/uploads/brand/' . $name : $url;
}

function upgrade_v2(PDO $pdo): void
{
    $up = 'https://atikullah.net/wp-content/uploads/';

    // --- Schema ---
    if (!column_exists($pdo, 'timeline', 'sort_order')) $pdo->exec('ALTER TABLE timeline ADD COLUMN sort_order INTEGER NOT NULL DEFAULT 0');
    if (!column_exists($pdo, 'timeline', 'logo_url')) $pdo->exec('ALTER TABLE timeline ADD COLUMN logo_url TEXT');

    // --- Brand assets from atikullah.net ---
    $logo = import_remote_image($up . '2026/02/cropped-Atikullah-ICon-1.png');
    $photo = import_remote_image($up . '2026/02/atttik.png');
    $clientLogos = [
        'Allshob' => '2026/11/Allshob-Logo-44-01.png',
        'Rushda Prokash' => '2026/11/Rushda-logo.webp',
        'Natorer Gur' => '2026/11/Natorer-Gur-Logo1-2048x1637-1.png',
        'Tekzo' => '2026/11/TEKZO-Logo-for-website.avif',
        'Truman' => '2026/11/truman-black-logo-03-1.webp',
        'Boimart' => '2026/11/Boimart-logo.webp',
        'Etann' => '2026/11/etann-logo.webp',
        'Feshko' => '2026/11/feshko-logo.webp',
        'Baniz' => '2026/11/Baniz_Black_Logo-removebg-preview.svg',
    ];
    $clients = [];
    foreach ($clientLogos as $name => $path) $clients[$name] = import_remote_image($up . $path);

    // --- New settings (only added if missing, so admin edits are never overwritten) ---
    $new = [
        'logo_url' => $logo,
        'favicon_url' => $logo,
        'photo_url' => $photo,
        'tagline' => 'AI-Powered Leading Marketing Solution',
        'clients' => implode("\n", array_map(fn($n, $u) => "$n|$u", array_keys($clients), $clients)),
        'services' => implode("\n", [
            'Meta, TikTok & Google Ads|Strategy, creative testing and scaling across all three platforms, built around your margins, not vanity metrics.|ads',
            'Server-Side Tracking|Meta CAPI, TikTok Events API and server-side GTM (Stape) so every sale is counted, even when browsers block pixels.|server',
            'GTM, GA4 & Reporting|Clean event setup in Tag Manager and GA4, plus automated daily reports so you always know your numbers.|chart',
            'E-commerce Development|WooCommerce, Shopify, landing pages and CartFlows checkouts that load fast and convert the traffic your ads buy.|cart',
        ]),
        'process' => implode("\n", [
            'Audit|I review your ad account, campaigns, creatives and tracking to find exactly where money is being wasted.|Audit report',
            'Fix Tracking|Server-side tracking, pixel and event deduplication set up, so the algorithm learns from accurate data.|Clean tracking stack',
            'Launch|New campaign structure, audiences and creative tests on Meta, TikTok and Google, built to find winners fast.|Live campaigns',
            'Optimize|Scale budgets on what\'s working, cut what isn\'t, with daily reports so you always know your numbers.|Daily reports',
        ]),
        'testimonials' => implode("\n", [
            'Rokib Rohit Raju|CEO, Allshob|Since February 2025, Atik has handled our entire digital side: Facebook and Google Ads, the website, tracking and strategy. Having one person who understands both the ads and the data has made our growth far more predictable.',
            'Badhon Rohabi|CEO, Rushda Prokash|For the past year and a half Atik has managed our ads, website and content ideas. He understands how book buyers think, and every new release now reaches the right readers.',
            'Yousuf Ali|CEO, Natorer Gur|Atik has been with us since 2022. From Facebook ads to our website and growth planning, he helped take our organic gur from local sales to customers all over the country.',
            'Atick Sojib|CEO, Tekzo|Atik runs our Facebook, TikTok and Google Ads with proper CAPI tracking. For the first time we can clearly see which platform is actually bringing sales.',
        ]),
        'ai_tools' => 'ChatGPT, Claude, Gemini, Meta Advantage+, Midjourney, Perplexity',
        'terms' => "Fixed-price projects or monthly retainers\nPayments via Payoneer, Wise or bank transfer\nHappy to sign an NDA\nReplies within 24 hours",
    ];
    $ins = $pdo->prepare('INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)');
    foreach ($new as $k => $val) $ins->execute([$k, $val]);
    $pdo->exec("UPDATE settings SET value = '3–10x|ROAS delivered (6x+ BD, 3x+ international)' || char(10) || value WHERE key = 'stats' AND value NOT LIKE '%ROAS%'");

    // --- Experience: exactly Allshob, Rushda Prokash, Natorer Gur, Tekzo in that order ---
    $pdo->exec("DELETE FROM timeline WHERE type = 'experience' AND title = 'Freelance Performance Marketer' AND organization = 'Self-employed / Newro IT'");
    $exp = [
        ['Allshob', 'Digital Marketer (In-house)', 'Allshob · Fashion & Clothing', 'Dhaka', '2025-02-01', null,
            'Running the full digital growth of a clothing brand: ads, store, tracking and strategy.',
            "- Facebook and Google Ads: planning, creative testing and scaling\n- WordPress/WooCommerce store development and front-end work\n- CAPI tracking and GA4 analysis\n- Overall marketing strategy and reporting\n- Also supporting Allshob's sister brand **Truman**"],
        ['Rushda Prokash', 'Digital Marketing Consultant', 'Rushda Prokash · Book Publishing', 'Remote', '2025-06-01', null,
            'Turning readers into repeat book buyers.',
            "- Facebook Ads for new titles and the back catalogue\n- WordPress website management\n- CAPI tracking and GA4 analysis\n- Content ideas and marketing strategy"],
        ['Natorer Gur', 'Digital Marketing Consultant', 'Natorer Gur · Organic Food', 'Remote', '2022-01-01', null,
            'Bringing organic date and sugarcane molasses online since 2022.',
            "- Facebook Ads for khejurer gur and akher gur\n- WordPress store and landing pages\n- CAPI tracking and GA4 analysis\n- Content ideas and business growth plans"],
        ['Tekzo', 'Performance Marketing Consultant', 'Tekzo · Mobile & Gadgets', 'Remote', '2026-06-01', null,
            'Multi-platform ads for a gadget retailer.',
            "- Facebook, TikTok and Google Ads run side by side\n- CAPI setup so each platform's sales are measured\n- Growth plan to sell more phones and gadgets profitably"],
    ];
    $find = $pdo->prepare("SELECT id FROM timeline WHERE type = 'experience' AND organization LIKE ? LIMIT 1");
    $upd = $pdo->prepare('UPDATE timeline SET title=?, organization=?, location=?, start_date=?, end_date=?, summary=?, details=?, sort_order=?, logo_url=? WHERE id=?');
    $add = $pdo->prepare("INSERT INTO timeline (type, title, organization, location, start_date, end_date, summary, details, sort_order, logo_url) VALUES ('experience',?,?,?,?,?,?,?,?,?)");
    foreach ($exp as $i => [$key, $title, $org, $loc, $start, $end, $sum, $det]) {
        $find->execute([$key . '%']);
        $id = $find->fetchColumn();
        $logoUrl = $clients[$key] ?? null;
        if ($id) $upd->execute([$title, $org, $loc, $start, $end, $sum, $det, $i + 1, $logoUrl, $id]);
        else $add->execute([$title, $org, $loc, $start, $end, $sum, $det, $i + 1, $logoUrl]);
    }

    // --- Case studies from the main site as projects (skipped if a project with that slug exists) ---
    $cases = [
        ['Rushda Prokash: Turning Readers into Repeat Book Buyers', 'Facebook Ads, website, tracking and content for a book publisher, so every new title reaches the right readers.',
            "For Rushda Prokash I manage Facebook Ads, the WordPress website, CAPI tracking, GA4 analysis, content ideas and marketing strategy.\n\n**Duration:** 1.5 years",
            "- Facebook Ads structured around new releases and evergreen titles\n- WordPress store with Pixel + Conversions API\n- GA4 to see which titles and audiences actually convert",
            "- Book buyers behave differently from typical e-commerce shoppers\n- Keeping each launch visible without burning the audience",
            'Meta Ads, Meta CAPI, GA4, WordPress, Content, Case Study', 'https://rushdaprokash.com', $clients['Rushda Prokash'] ?? null],
        ['Tekzo: Multi-Platform Ads for a Gadget Retailer', 'Facebook, TikTok and Google Ads side by side, backed by CAPI and a growth plan.',
            "For Tekzo I run Facebook, TikTok and Google Ads side by side, backed by a CAPI setup and a clear growth plan to sell more phones and gadgets profitably.\n\n**Duration:** 6 months and ongoing",
            "- Three ad platforms, one source of truth for sales\n- Meta CAPI + TikTok Events API with deduplication\n- Google Ads for high-intent search",
            "- Comparing platforms fairly when each one claims the same sale\n- Thin margins on phones and gadgets",
            'Meta Ads, TikTok Ads, Google Ads, Meta CAPI, TikTok Events API, Case Study', null, $clients['Tekzo'] ?? null],
    ];
    $exists = $pdo->prepare('SELECT COUNT(*) FROM projects WHERE slug = ?');
    $insP = $pdo->prepare('INSERT INTO projects (title, slug, summary, description, architecture, challenges, tags, image_url, live_url, featured, sort_order, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,0,?,?,?)');
    $now = date('Y-m-d H:i:s');
    foreach ($cases as $i => [$t, $sum, $desc, $arch, $chal, $tags, $live, $img]) {
        $slug = slugify($t);
        $exists->execute([$slug]);
        if ((int)$exists->fetchColumn() === 0) $insP->execute([$t, $slug, $sum, $desc, $arch, $chal, $tags, null, $live, 20 + $i, $now, $now]);
    }
}

function upgrade_v3(PDO $pdo): void
{
    // Education entries (added only if that institution isn't already in the timeline)
    $edu = [
        ['BSc in Computer Science & Engineering', 'Uttara University', 'Dhaka', '2025-05-01', null,
            'Currently studying · Expected graduation: May 2029',
            "- Bachelor of Science in **Computer Science & Engineering (CSE)**\n- Studying alongside full-time work in performance marketing\n- Expected completion: **May 2029**", 1],
        ['Diploma in Engineering, Electrical Technology', 'Jhenaidah Polytechnic Institute', 'Jhenaidah', '2020-05-01', '2024-12-01',
            'CGPA 3.74 out of 4.00',
            "- Diploma in Engineering, **Electrical Technology**\n- Result: **CGPA 3.74 / 4.00**", 2],
        ['SSC, Science', 'Rangamularkandi Hazi Abdullah Academy', 'Boalmari, Faridpur', '2018-01-01', '2020-12-01',
            'GPA 4.44 out of 5.00',
            "- Secondary School Certificate, **Science** group\n- Result: **GPA 4.44 / 5.00**", 3],
    ];
    $find = $pdo->prepare("SELECT COUNT(*) FROM timeline WHERE organization LIKE ?");
    $add = $pdo->prepare("INSERT INTO timeline (type, title, organization, location, start_date, end_date, summary, details, sort_order) VALUES ('education',?,?,?,?,?,?,?,?)");
    foreach ($edu as $row) {
        $find->execute([$row[1] . '%']);
        if ((int)$find->fetchColumn() === 0) $add->execute($row);
    }
}
