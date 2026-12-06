<?php $max = max(1, max($daily)); ?>
<div class="kpi-grid">
  <div class="card kpi"><span>Total page views</span><strong><?= number_format($stats['views_total']) ?></strong><small><?= number_format($stats['views_today']) ?> today</small></div>
  <div class="card kpi"><span>Unique visitors (30 days)</span><strong><?= number_format($stats['visitors_30']) ?></strong><small>by daily hashed IP</small></div>
  <div class="card kpi"><span>Unread messages</span><strong><?= number_format($stats['unread']) ?></strong><small><a href="/admin/messages?filter=unread">Open inbox →</a></small></div>
  <div class="card kpi"><span>Most-viewed project</span>
    <?php if ($topProject): ?><strong class="kpi-text"><a href="/projects/<?= e($topProject['slug']) ?>" target="_blank"><?= e($topProject['title']) ?></a></strong><small><?= number_format((int)$topProject['views']) ?> views</small>
    <?php else: ?><strong>–</strong><?php endif; ?>
  </div>
  <div class="card kpi"><span>Most-read post</span>
    <?php if ($topPost): ?><strong class="kpi-text"><a href="/blog/<?= e($topPost['slug']) ?>" target="_blank"><?= e($topPost['title']) ?></a></strong><small><?= number_format((int)$topPost['views']) ?> views</small>
    <?php else: ?><strong>–</strong><?php endif; ?>
  </div>
  <div class="card kpi"><span>Content</span><strong><?= $stats['projects'] ?> / <?= $stats['posts'] ?></strong><small>projects / posts</small></div>
</div>

<div class="dash-grid">
  <section class="card">
    <h2>Page views, last 14 days</h2>
    <div class="chart" role="img" aria-label="Daily page views for the last 14 days">
      <?php foreach ($daily as $d => $c): ?>
        <div class="chart-col" title="<?= e(date('M j', strtotime($d))) ?>: <?= $c ?> views">
          <span class="chart-val"><?= $c ?: '' ?></span>
          <span class="chart-bar" style="height: <?= round($c / $max * 100) ?>%"></span>
          <span class="chart-label"><?= e(date('j', strtotime($d))) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
  <section class="card">
    <h2>Top pages</h2>
    <?php if ($topPages): ?>
      <ol class="rank">
        <?php foreach ($topPages as $p): ?><li><a href="<?= e($p['path']) ?>" target="_blank"><?= e($p['path']) ?></a><span class="mono"><?= number_format((int)$p['c']) ?></span></li><?php endforeach; ?>
      </ol>
    <?php else: ?><p class="muted">No views yet.</p><?php endif; ?>
  </section>
</div>

<section class="card">
  <div class="card-head"><h2>Recent messages</h2><a href="/admin/messages">View all →</a></div>
  <?php if ($recent): ?>
    <ul class="msg-mini">
      <?php foreach ($recent as $m): ?>
        <li class="<?= $m['is_read'] ? '' : 'unread' ?>"><strong><?= e($m['name']) ?></strong> <span class="muted"><?= e($m['subject'] ?: mb_substr($m['body'], 0, 60)) ?></span><time class="mono"><?= e(date('M j, H:i', strtotime($m['created_at']))) ?></time></li>
      <?php endforeach; ?>
    </ul>
  <?php else: ?><p class="muted">No messages yet.</p><?php endif; ?>
</section>
