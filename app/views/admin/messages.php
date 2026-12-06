<div class="toolbar">
  <div class="seg">
    <a href="/admin/messages" class="<?= $filter !== 'unread' ? 'active' : '' ?>">All</a>
    <a href="/admin/messages?filter=unread" class="<?= $filter === 'unread' ? 'active' : '' ?>">Unread (<?= $unread ?>)</a>
  </div>
</div>
<?php if (!$rows): ?>
  <div class="card empty"><p class="muted">No messages<?= $filter === 'unread' ? ' left to read' : ' yet' ?>.</p></div>
<?php endif; ?>
<ul class="inbox">
  <?php foreach ($rows as $m): ?>
    <li class="card msg<?= $m['is_read'] ? '' : ' unread' ?>" data-id="<?= (int)$m['id'] ?>">
      <details>
        <summary>
          <span class="msg-dot" aria-hidden="true"></span>
          <span class="msg-from"><strong><?= e($m['name']) ?></strong> <small class="muted"><?= e($m['email']) ?></small></span>
          <span class="msg-subj"><?= e($m['subject'] ?: mb_substr($m['body'], 0, 80)) ?></span>
          <time class="mono"><?= e(date('M j, Y H:i', strtotime($m['created_at']))) ?></time>
        </summary>
        <div class="msg-body">
          <?php if ($m['subject']): ?><p><strong><?= e($m['subject']) ?></strong></p><?php endif; ?>
          <p><?= nl2br(e($m['body'])) ?></p>
          <div class="msg-actions">
            <a class="btn btn-sm btn-primary" href="mailto:<?= e($m['email']) ?>?subject=<?= e(rawurlencode('Re: ' . ($m['subject'] ?: 'Your message'))) ?>">Reply by email</a>
            <form method="post" action="/admin/messages/<?= (int)$m['id'] ?>/toggle"><?= csrf_field() ?>
              <input type="hidden" name="read" value="<?= $m['is_read'] ? 0 : 1 ?>">
              <button class="btn btn-sm btn-ghost" type="submit"><?= $m['is_read'] ? 'Mark as unread' : 'Mark as read' ?></button></form>
            <form method="post" action="/admin/messages/<?= (int)$m['id'] ?>/delete" data-confirm="Delete this message from <?= e($m['name']) ?>?"><?= csrf_field() ?><button class="btn btn-sm btn-danger" type="submit">Delete</button></form>
          </div>
        </div>
      </details>
    </li>
  <?php endforeach; ?>
</ul>
