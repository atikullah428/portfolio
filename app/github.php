<?php
declare(strict_types=1);

/**
 * GitHub integration: public repos (REST API) and the contribution calendar.
 * With a token saved in Settings the calendar comes from the official GraphQL API;
 * without one it falls back to a public contributions proxy. Results are cached for 1 hour.
 */

function http_get_json(string $url, array $headers = [], ?string $postBody = null): ?array
{
    $ch = curl_init($url);
    $h = array_merge(['User-Agent: atikullah-portfolio', 'Accept: application/json'], $headers);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_HTTPHEADER     => $h,
        CURLOPT_FOLLOWLOCATION => true,
    ]);
    if ($postBody !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postBody);
    }
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($body === false || $code >= 400) return null;
    $data = json_decode((string)$body, true);
    return is_array($data) ? $data : null;
}

function cache_get(string $key, int $ttl, callable $fn)
{
    $dir = STORAGE . '/cache';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $file = $dir . '/' . preg_replace('/[^a-z0-9_-]/i', '_', $key) . '.json';
    if (is_file($file) && time() - filemtime($file) < $ttl) {
        return json_decode((string)file_get_contents($file), true);
    }
    $fresh = $fn();
    if ($fresh !== null) {
        file_put_contents($file, json_encode($fresh), LOCK_EX);
        return $fresh;
    }
    // Serve stale data if the API is down.
    return is_file($file) ? json_decode((string)file_get_contents($file), true) : null;
}

function github_auth_headers(): array
{
    $t = setting('github_token');
    return $t ? ['Authorization: Bearer ' . $t] : [];
}

function github_repos(string $user, int $limit = 6): array
{
    $data = cache_get('gh_repos_' . $user, 3600, function () use ($user) {
        $repos = http_get_json('https://api.github.com/users/' . rawurlencode($user) . '/repos?sort=updated&per_page=30&type=owner', github_auth_headers());
        if ($repos === null) return null;
        return array_map(fn($r) => [
            'name' => $r['name'], 'description' => $r['description'], 'url' => $r['html_url'],
            'homepage' => $r['homepage'], 'language' => $r['language'], 'stars' => $r['stargazers_count'],
            'forks' => $r['forks_count'], 'updated_at' => $r['pushed_at'], 'fork' => $r['fork'],
        ], $repos);
    });
    $data = array_values(array_filter($data ?? [], fn($r) => empty($r['fork'])));
    return array_slice($data, 0, $limit);
}

function github_profile(string $user): ?array
{
    return cache_get('gh_profile_' . $user, 3600, function () use ($user) {
        $p = http_get_json('https://api.github.com/users/' . rawurlencode($user), github_auth_headers());
        if (!$p) return null;
        return ['login' => $p['login'], 'avatar' => $p['avatar_url'], 'url' => $p['html_url'],
            'public_repos' => $p['public_repos'], 'followers' => $p['followers']];
    });
}

/** Returns ['total' => int, 'days' => [['date' => 'Y-m-d', 'count' => int, 'level' => 0-4], ...]] for the last year. */
function github_contributions(string $user): ?array
{
    return cache_get('gh_contrib_' . $user, 3600, function () use ($user) {
        $token = setting('github_token');
        if ($token) {
            $q = json_encode(['query' => 'query($l:String!){user(login:$l){contributionsCollection{contributionCalendar{totalContributions weeks{contributionDays{date contributionCount contributionLevel}}}}}}', 'variables' => ['l' => $user]]);
            $r = http_get_json('https://api.github.com/graphql', ['Authorization: Bearer ' . $token, 'Content-Type: application/json'], $q);
            $cal = $r['data']['user']['contributionsCollection']['contributionCalendar'] ?? null;
            if ($cal) {
                $map = ['NONE' => 0, 'FIRST_QUARTILE' => 1, 'SECOND_QUARTILE' => 2, 'THIRD_QUARTILE' => 3, 'FOURTH_QUARTILE' => 4];
                $days = [];
                foreach ($cal['weeks'] as $w) foreach ($w['contributionDays'] as $d) {
                    $days[] = ['date' => $d['date'], 'count' => $d['contributionCount'], 'level' => $map[$d['contributionLevel']] ?? 0];
                }
                return ['total' => $cal['totalContributions'], 'days' => $days];
            }
        }
        $r = http_get_json('https://github-contributions-api.jogruber.de/v4/' . rawurlencode($user) . '?y=last');
        if (!$r || empty($r['contributions'])) return null;
        return ['total' => array_sum($r['total'] ?? []) ?: array_sum(array_column($r['contributions'], 'count')),
            'days' => array_map(fn($d) => ['date' => $d['date'], 'count' => $d['count'], 'level' => $d['level']], $r['contributions'])];
    });
}
