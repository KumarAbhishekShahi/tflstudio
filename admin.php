<?php
require __DIR__ . '/inc/bootstrap.php';
$hash = (string)cfg('admin_password_hash');
$tab = $_GET['tab'] ?? 'overview';

/* login / logout */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'login') {
    $_SESSION['admin_tries'] = array_filter($_SESSION['admin_tries'] ?? [], fn($t) => $t > time() - 900);
    if (count($_SESSION['admin_tries']) >= 5) flash('Too many attempts. Wait 15 minutes.', 'err');
    elseif ($hash && csrf_ok() && password_verify((string)($_POST['password'] ?? ''), $hash)) { session_regenerate_id(true); $_SESSION['is_admin'] = true; }
    else { $_SESSION['admin_tries'][] = time(); flash('Wrong password.', 'err'); }
    redirect('admin.php');
}
if (($_GET['logout'] ?? '') === '1') { unset($_SESSION['is_admin']); redirect('admin.php'); }

/* CSV export */
if (is_admin() && isset($_GET['export'])) {
    $map = ['enquiries' => 'SELECT * FROM enquiries ORDER BY id DESC', 'pledges' => 'SELECT * FROM pledges ORDER BY id DESC', 'families' => 'SELECT id, name, email, phone, city, created_at FROM parents ORDER BY id DESC'];
    $k = $_GET['export']; if (!isset($map[$k])) exit;
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="leap-' . $k . '-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w'); $rows = db()->query($map[$k])->fetchAll();
    if ($rows) { fputcsv($out, array_keys($rows[0])); foreach ($rows as $r) fputcsv($out, array_map(fn($v) => preg_match('/^[=+\-@]/', (string)$v) ? "'" . $v : $v, $r)); }
    exit;
}

/* actions */
if (is_admin() && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { flash('Session expired.', 'err'); redirect('admin.php?tab=' . urlencode($tab)); }
    $id = (int)($_POST['id'] ?? 0);
    switch ($_POST['act'] ?? '') {
        case 'enq_done': db()->prepare("UPDATE enquiries SET status = CASE WHEN status='done' THEN 'new' ELSE 'done' END WHERE id=?")->execute([$id]); break;
        case 'q_save': db()->prepare('UPDATE questions SET answer=?, approved=? WHERE id=?')->execute([post('answer', 1000), !empty($_POST['approved']) ? 1 : 0, $id]); flash('Question saved.'); break;
        case 'q_del': db()->prepare('DELETE FROM questions WHERE id=?')->execute([$id]); break;
        case 'score_del': db()->prepare('DELETE FROM scores WHERE id=?')->execute([$id]); flash('Score removed.'); break;
        case 'hide_child': db()->prepare('UPDATE children SET show_on_board=0 WHERE id=?')->execute([$id]); flash('Explorer hidden from leaderboards.'); break;
    }
    redirect('admin.php?tab=' . urlencode($tab));
}

page_head('Admin · Leap Discovery Studio', 'home');
echo '<section class="band bg-cloud" style="padding-top:40px"><div class="wrap">';

if (!$hash) { ?>
  <div class="panel" style="max-width:720px"><h2>Admin panel is locked</h2><p class="muted" style="margin:10px 0">Set an admin password first. On your server, run:</p>
  <pre style="background:#0f2440;color:#fff;padding:14px;border-radius:12px;white-space:pre-wrap">php -r "echo password_hash('choose-a-strong-password', PASSWORD_DEFAULT), PHP_EOL;"</pre>
  <p class="muted">Paste the output into <code>admin_password_hash</code> in <code>config.php</code>, then reload this page.</p></div>
<?php } elseif (!is_admin()) { ?>
  <div class="form-card auth"><h2>Admin log in</h2>
    <form method="post" class="f" style="grid-template-columns:1fr;margin-top:12px"><?= csrf_field() ?><input type="hidden" name="act" value="login">
      <div class="field"><label for="ap">Password</label><input id="ap" type="password" name="password" autocomplete="current-password" required></div>
      <button class="btn hot" type="submit">Log in</button></form></div>
<?php } else {
    $d = db();
    $c = fn($sql) => (int)$d->query($sql)->fetchColumn();
    $tabs = ['overview' => 'Overview', 'enquiries' => 'Enquiries', 'pledges' => 'Pledges', 'families' => 'Families', 'questions' => 'Why? Wall', 'scores' => 'Scores'];
    echo '<div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;align-items:center;margin-bottom:16px"><h1 style="font-size:40px">Admin</h1><a class="btn sm" href="admin.php?logout=1">Log out</a></div><nav class="admin-tabs">';
    foreach ($tabs as $k => $l) echo '<a class="' . ($tab === $k ? 'on' : '') . '" href="admin.php?tab=' . $k . '">' . $l . '</a>';
    echo '</nav>';

    if ($tab === 'overview') {
        $s = site_stats();
        $cards = [
            ['New enquiries', $c("SELECT COUNT(*) FROM enquiries WHERE status='new'")], ['All enquiries', $c('SELECT COUNT(*) FROM enquiries')],
            ['Families', $s['families']], ['Explorers', $s['explorers']], ['Games played', $s['plays']], ['Scores saved', $c('SELECT COUNT(*) FROM scores')],
            ['Pledges', $c('SELECT COUNT(*) FROM pledges')], ['Pledged (Rs)', inr($c('SELECT COALESCE(SUM(amount),0) FROM pledges'))], ['Questions waiting', $c('SELECT COUNT(*) FROM questions WHERE approved=0')],
        ];
        echo '<div class="grid3">'; foreach ($cards as [$l, $v]) echo '<div class="kpi"><b class="num">' . h((string)$v) . '</b><span>' . h($l) . '</span></div>'; echo '</div>';
        $byType = $d->query('SELECT type, COUNT(*) n FROM enquiries GROUP BY type ORDER BY n DESC')->fetchAll();
        $byGame = $d->query('SELECT game, COUNT(*) n FROM plays GROUP BY game ORDER BY n DESC')->fetchAll();
        echo '<div class="grid2" style="margin-top:20px"><div class="table-wrap"><table class="t" style="min-width:0"><thead><tr><th>Enquiry type</th><th class="r">Count</th></tr></thead><tbody>';
        foreach ($byType as $r) echo '<tr><td>' . h(ENQUIRY_TYPES[$r['type']] ?? $r['type']) . '</td><td class="r">' . (int)$r['n'] . '</td></tr>';
        if (!$byType) echo '<tr><td colspan="2" class="empty">No enquiries yet</td></tr>';
        echo '</tbody></table></div><div class="table-wrap"><table class="t" style="min-width:0"><thead><tr><th>Game</th><th class="r">Plays</th></tr></thead><tbody>';
        foreach ($byGame as $r) echo '<tr><td>' . h(game_def($r['game'])[0] ?? $r['game']) . '</td><td class="r">' . (int)$r['n'] . '</td></tr>';
        if (!$byGame) echo '<tr><td colspan="2" class="empty">No plays yet</td></tr>';
        echo '</tbody></table></div></div>';
    }
    if ($tab === 'enquiries') {
        $rows = $d->query('SELECT * FROM enquiries ORDER BY id DESC LIMIT 300')->fetchAll();
        echo '<p><a class="btn sm" href="admin.php?export=enquiries">Download CSV</a></p><div class="table-wrap" style="margin-top:12px"><table class="t"><thead><tr><th>Date</th><th>Type</th><th>Name</th><th>Contact</th><th>Details</th><th>Status</th></tr></thead><tbody>';
        foreach ($rows as $r) echo '<tr><td>' . h(substr($r['created_at'], 0, 16)) . '</td><td>' . h(ENQUIRY_TYPES[$r['type']] ?? $r['type']) . '</td><td><b>' . h($r['name']) . '</b><br>' . h($r['org']) . '</td><td>' . h($r['phone']) . '<br>' . h($r['email']) . '</td><td>' . h($r['child_age']) . ' ' . h($r['area']) . '<br><span class="muted">' . nl2br(h($r['message'])) . '</span></td><td><form method="post">' . csrf_field() . '<input type="hidden" name="act" value="enq_done"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><button class="pill ' . h($r['status']) . '" style="border:0;cursor:pointer" type="submit">' . h($r['status']) . '</button></form></td></tr>';
        if (!$rows) echo '<tr><td colspan="6" class="empty">No enquiries yet</td></tr>';
        echo '</tbody></table></div>';
    }
    if ($tab === 'pledges') {
        $rows = $d->query('SELECT * FROM pledges ORDER BY id DESC')->fetchAll();
        echo '<p><a class="btn sm" href="admin.php?export=pledges">Download CSV</a></p><div class="table-wrap" style="margin-top:12px"><table class="t"><thead><tr><th>Date</th><th>Organisation</th><th>Contact</th><th class="r">Amount</th><th>Focus</th><th>Message</th></tr></thead><tbody>';
        foreach ($rows as $r) echo '<tr><td>' . h(substr($r['created_at'], 0, 10)) . '</td><td><b>' . h($r['org']) . '</b></td><td>' . h($r['name']) . '<br>' . h($r['email']) . '<br>' . h($r['phone']) . '</td><td class="r">Rs ' . inr($r['amount']) . '</td><td>' . h($r['focus']) . '</td><td class="muted">' . nl2br(h($r['message'])) . '</td></tr>';
        if (!$rows) echo '<tr><td colspan="6" class="empty">No pledges yet</td></tr>';
        echo '</tbody></table></div>';
    }
    if ($tab === 'families') {
        $rows = $d->query('SELECT p.id, p.name, p.email, p.phone, p.city, p.created_at, COUNT(c.id) kids FROM parents p LEFT JOIN children c ON c.parent_id = p.id GROUP BY p.id, p.name, p.email, p.phone, p.city, p.created_at ORDER BY p.id DESC LIMIT 500')->fetchAll();
        echo '<p><a class="btn sm" href="admin.php?export=families">Download CSV</a></p><div class="table-wrap" style="margin-top:12px"><table class="t"><thead><tr><th>Joined</th><th>Parent</th><th>Contact</th><th>City</th><th class="r">Explorers</th></tr></thead><tbody>';
        foreach ($rows as $r) echo '<tr><td>' . h(substr($r['created_at'], 0, 10)) . '</td><td>' . h($r['name']) . '</td><td>' . h($r['email']) . '<br>' . h($r['phone']) . '</td><td>' . h($r['city']) . '</td><td class="r">' . (int)$r['kids'] . '</td></tr>';
        if (!$rows) echo '<tr><td colspan="5" class="empty">No families yet</td></tr>';
        echo '</tbody></table></div>';
    }
    if ($tab === 'questions') {
        $rows = $d->query('SELECT * FROM questions ORDER BY approved ASC, id DESC LIMIT 200')->fetchAll();
        echo '<div style="display:grid;gap:12px">';
        foreach ($rows as $r) echo '<form method="post" class="panel" style="display:grid;gap:8px">' . csrf_field() . '<input type="hidden" name="act" value="q_save"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><b>' . h($r['question']) . '</b><span class="hint">' . h($r['nickname']) . ' · ' . h($r['band']) . ' · ' . h($r['created_at']) . '</span><textarea name="answer" rows="2" placeholder="Short, friendly answer">' . h($r['answer']) . '</textarea><label class="consent"><input type="checkbox" name="approved" value="1"' . ($r['approved'] ? ' checked' : '') . '> <span>Show on the Why? Wall</span></label><div class="cta"><button class="btn hot sm" type="submit">Save</button><button class="btn sm" type="submit" name="act" value="q_del">Delete</button></div></form>';
        if (!$rows) echo '<p class="empty">No questions yet.</p>';
        echo '</div>';
    }
    if ($tab === 'scores') {
        $rows = $d->query('SELECT s.id, s.game, s.score, s.created_at, c.id cid, c.nickname, c.show_on_board FROM scores s JOIN children c ON c.id = s.child_id ORDER BY s.id DESC LIMIT 200')->fetchAll();
        echo '<div class="table-wrap"><table class="t"><thead><tr><th>Date</th><th>Explorer</th><th>Game</th><th class="r">Score</th><th>Moderate</th></tr></thead><tbody>';
        foreach ($rows as $r) echo '<tr><td>' . h(substr($r['created_at'], 0, 16)) . '</td><td>' . h($r['nickname']) . ($r['show_on_board'] ? '' : ' <span class="pill">hidden</span>') . '</td><td>' . h(game_def($r['game'])[0] ?? $r['game']) . '</td><td class="r">' . (int)$r['score'] . '</td><td><form method="post" style="display:flex;gap:6px">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$r['id'] . '"><button class="btn sm" name="act" value="score_del" type="submit">Remove score</button></form><form method="post" style="margin-top:6px">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$r['cid'] . '"><button class="btn sm" name="act" value="hide_child" type="submit">Hide explorer</button></form></td></tr>';
        if (!$rows) echo '<tr><td colspan="5" class="empty">No scores yet</td></tr>';
        echo '</tbody></table></div>';
    }
}
echo '</div></section>';
page_foot();
