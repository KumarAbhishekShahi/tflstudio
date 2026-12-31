<?php
require __DIR__ . '/inc/bootstrap.php';
$p = require_parent();
$pid = (int)$p['id'];

function own_child(int $pid, int $cid): ?array {
    $st = db()->prepare('SELECT * FROM children WHERE id = ? AND parent_id = ?'); $st->execute([$cid, $pid]);
    return $st->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { flash('Your session expired. Please try again.', 'err'); redirect('account.php'); }
    $act = $_POST['act'] ?? '';
    $nickOk = fn($n) => (bool)preg_match('/^[\p{L}\p{N} _-]{2,24}$/u', $n);
    if ($act === 'add') {
        $nick = post('nickname', 24); $band = post('band', 20); $school = post('school', 120); $board = !empty($_POST['show_on_board']) ? 1 : 0;
        if (count(children_of($pid)) >= 4) flash('A family can have up to four explorer profiles.', 'warn');
        elseif (!$nickOk($nick) || !isset(BANDS[$band])) flash('Please add a nickname (2-24 letters or numbers) and choose a band.', 'warn');
        else {
            db()->prepare('INSERT INTO children (parent_id, nickname, band, school, show_on_board, created_at) VALUES (?,?,?,?,?,?)')->execute([$pid, $nick, $band, $school, $board, now()]);
            $_SESSION['child_id'] = (int)db()->lastInsertId();
            flash("$nick is ready to explore.");
        }
    } elseif ($act === 'update' && ($c = own_child($pid, (int)$_POST['child']))) {
        $nick = post('nickname', 24); $band = post('band', 20); $school = post('school', 120); $board = !empty($_POST['show_on_board']) ? 1 : 0;
        if (!$nickOk($nick) || !isset(BANDS[$band])) flash('Please use a nickname of 2-24 letters or numbers and choose a band.', 'warn');
        else { db()->prepare('UPDATE children SET nickname=?, band=?, school=?, show_on_board=? WHERE id=?')->execute([$nick, $band, $school, $board, $c['id']]); flash('Saved.'); }
    } elseif ($act === 'play' && ($c = own_child($pid, (int)$_POST['child']))) {
        $_SESSION['child_id'] = (int)$c['id']; flash('Now playing as ' . $c['nickname'] . '.'); redirect('kids.php');
    } elseif ($act === 'remove' && ($c = own_child($pid, (int)$_POST['child']))) {
        db()->prepare('DELETE FROM scores WHERE child_id = ?')->execute([$c['id']]);
        db()->prepare('UPDATE questions SET child_id = NULL WHERE child_id = ?')->execute([$c['id']]);
        db()->prepare('DELETE FROM children WHERE id = ?')->execute([$c['id']]);
        unset($_SESSION['child_id']); flash($c['nickname'] . "'s profile and scores were deleted.");
    } elseif ($act === 'export') {
        $kids = children_of($pid); $data = ['parent' => $p, 'children' => []];
        foreach ($kids as $k) { $st = db()->prepare('SELECT game, score, created_at FROM scores WHERE child_id = ? ORDER BY created_at'); $st->execute([$k['id']]); $k['scores'] = $st->fetchAll(); $data['children'][] = $k; }
        header('Content-Type: application/json'); header('Content-Disposition: attachment; filename="leap-family-data.json"');
        echo json_encode($data, JSON_PRETTY_PRINT); exit;
    } elseif ($act === 'delete_account') {
        if (trim((string)($_POST['confirm'] ?? '')) !== 'DELETE') flash('Type DELETE in capitals to confirm.', 'warn');
        else {
            foreach (children_of($pid) as $k) { db()->prepare('DELETE FROM scores WHERE child_id = ?')->execute([$k['id']]); db()->prepare('UPDATE questions SET child_id = NULL WHERE child_id = ?')->execute([$k['id']]); }
            db()->prepare('DELETE FROM children WHERE parent_id = ?')->execute([$pid]);
            db()->prepare('DELETE FROM parents WHERE id = ?')->execute([$pid]);
            $_SESSION = []; session_regenerate_id(true); flash('Your family account and all scores have been deleted.'); redirect('index.php');
        }
    }
    redirect('account.php');
}

$kids = children_of($pid);
$active = active_child();
$best = [];
foreach ($kids as $k) { $st = db()->prepare('SELECT game, MAX(score) AS b FROM scores WHERE child_id = ? GROUP BY game'); $st->execute([$k['id']]); foreach ($st->fetchAll() as $r) $best[$k['id']][$r['game']] = (int)$r['b']; }
$bandOpts = fn($sel) => implode('', array_map(fn($k, $b) => '<option value="' . $k . '"' . ($k === $sel ? ' selected' : '') . '>' . h($b['name'] . ' · ages ' . $b['ages']) . '</option>', array_keys(BANDS), BANDS));

page_head('Family account · Leap Discovery Studio', 'home');
?>
<section class="band bg-lilac">
  <div class="wrap">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:16px;align-items:end;margin-bottom:28px">
      <div class="head" style="margin:0"><span class="kicker">Family account</span><h1 style="font-size:clamp(34px,5vw,56px)">Hello, <?= h(explode(' ', $p['name'])[0]) ?></h1><p class="muted"><?= h($p['email']) ?> · <?= h($p['phone']) ?></p></div>
      <form method="post" action="logout.php"><?= csrf_field() ?><button class="btn" type="submit">Log out</button></form>
    </div>

    <?php if (!$kids): ?><p class="flash warn">Add an explorer profile below so your child can save scores and collect stamps.</p><?php endif; ?>

    <div class="grid2" style="margin-top:10px">
      <?php foreach ($kids as $k): $kb = $best[$k['id']] ?? []; ?>
        <div class="panel" style="display:grid;gap:14px">
          <div style="display:flex;justify-content:space-between;gap:10px;align-items:center;flex-wrap:wrap">
            <h3><?= h($k['nickname']) ?> <?= band_chip($k['band']) ?></h3>
            <?php if ($active && (int)$active['id'] === (int)$k['id']): ?><span class="pill done">Playing now</span><?php else: ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="play"><input type="hidden" name="child" value="<?= (int)$k['id'] ?>"><button class="btn acc sm" style="background:var(--violet);border-color:var(--violet)" type="submit">Play as <?= h($k['nickname']) ?></button></form><?php endif; ?>
          </div>
          <div class="passport" style="grid-template-columns:repeat(auto-fill,minmax(96px,1fr))">
            <?php foreach (GAMES as $gid => $g): $got = isset($kb[$gid]); ?>
              <div class="pstamp<?= $got ? ' got' : '' ?>" style="padding:8px"><?= art_stamp(BANDS[$g[1]]['color']) ?><b style="font-size:12px"><?= h($g[0]) ?></b><span><?= $got ? 'Best ' . $kb[$gid] : '—' ?></span></div>
            <?php endforeach; ?>
          </div>
          <p class="muted"><?= count($kb) ?> of <?= count(GAMES) ?> stamps collected<?= count($kb) === count(GAMES) ? ' · Leap Legend!' : '' ?></p>
          <details>
            <summary style="cursor:pointer;font-weight:700">Edit profile and privacy</summary>
            <form method="post" class="f" style="margin-top:12px">
              <?= csrf_field() ?><input type="hidden" name="act" value="update"><input type="hidden" name="child" value="<?= (int)$k['id'] ?>">
              <div class="field"><label for="n<?= (int)$k['id'] ?>">Nickname</label><input id="n<?= (int)$k['id'] ?>" name="nickname" value="<?= h($k['nickname']) ?>" maxlength="24"></div>
              <div class="field"><label for="b<?= (int)$k['id'] ?>">Band</label><select id="b<?= (int)$k['id'] ?>" name="band"><?= $bandOpts($k['band']) ?></select></div>
              <div class="field full"><label for="s<?= (int)$k['id'] ?>">School (optional)</label><input id="s<?= (int)$k['id'] ?>" name="school" value="<?= h($k['school']) ?>"></div>
              <div class="field full"><label class="consent"><input type="checkbox" name="show_on_board" value="1"<?= (int)$k['show_on_board'] ? ' checked' : '' ?>> <span>Show on public leaderboards and the School Cup</span></label></div>
              <div class="field full"><button class="btn hot sm" type="submit">Save</button></div>
            </form>
            <form method="post" style="margin-top:10px"><?= csrf_field() ?><input type="hidden" name="act" value="remove"><input type="hidden" name="child" value="<?= (int)$k['id'] ?>"><button class="btn sm" type="submit">Delete this profile and its scores</button></form>
          </details>
        </div>
      <?php endforeach; ?>

      <?php if (count($kids) < 4): ?>
      <div class="panel">
        <h3>Add an explorer</h3>
        <p class="muted" style="margin:6px 0 12px">Use a nickname, not a real name.</p>
        <form method="post" class="f">
          <?= csrf_field() ?><input type="hidden" name="act" value="add">
          <div class="field"><label for="a-nick">Nickname</label><input id="a-nick" name="nickname" maxlength="24" placeholder="e.g. CircuitKabir" required></div>
          <div class="field"><label for="a-band">Band</label><select id="a-band" name="band"><?= $bandOpts('') ?></select></div>
          <div class="field full"><label for="a-school">School (optional, for the School Cup)</label><input id="a-school" name="school"></div>
          <div class="field full"><label class="consent"><input type="checkbox" name="show_on_board" value="1"> <span>Show on public leaderboards and the School Cup</span></label></div>
          <div class="field full"><button class="btn hot" type="submit">Add explorer</button></div>
        </form>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="band bg-cloud">
  <div class="wrap grid2">
    <div class="panel">
      <h3>Your data</h3>
      <p class="muted" style="margin:8px 0 14px">Download everything we hold about your family, or delete your account and all scores. Read the <a href="privacy.php">privacy notice</a>.</p>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="export"><button class="btn sm" type="submit">Download my family's data</button></form>
    </div>
    <div class="panel">
      <h3>Delete account</h3>
      <form method="post" class="f" style="grid-template-columns:1fr;margin-top:10px">
        <?= csrf_field() ?><input type="hidden" name="act" value="delete_account">
        <div class="field"><label for="del">Type DELETE to permanently remove your account, explorers and scores</label><input id="del" name="confirm" autocomplete="off"></div>
        <button class="btn sm" type="submit">Delete everything</button>
      </form>
    </div>
  </div>
</section>
<?php page_foot();
