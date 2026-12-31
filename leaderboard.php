<?php
require __DIR__ . '/inc/bootstrap.php';
$since = date('Y-m-d H:i:s', strtotime('-30 days'));
$cup = db()->prepare("SELECT TRIM(c.school) AS school, COUNT(DISTINCT c.id) AS explorers, SUM(b.best) AS points
    FROM children c JOIN (SELECT child_id, game, MAX(score) AS best FROM scores WHERE created_at >= ? GROUP BY child_id, game) b ON b.child_id = c.id
    WHERE c.show_on_board = 1 AND c.school IS NOT NULL AND TRIM(c.school) <> ''
    GROUP BY LOWER(TRIM(c.school)), TRIM(c.school) ORDER BY points DESC LIMIT 10");
$cup->execute([$since]);
$cup = $cup->fetchAll();
$champ = db()->prepare("SELECT c.nickname, c.band, COUNT(DISTINCT s.game) AS games, SUM(s.score) AS pts FROM scores s JOIN children c ON c.id = s.child_id
    WHERE c.show_on_board = 1 AND s.created_at >= ? GROUP BY c.id, c.nickname, c.band ORDER BY games DESC, pts DESC LIMIT 3");
$champ->execute([date('Y-m-d H:i:s', strtotime('-7 days'))]);
$champ = $champ->fetchAll();

page_head('Leaderboards · Leap Discovery Studio', 'leaderboard', 'Top scores in every Discovery Arcade game, plus the inter-school School Cup.');
?>
<section class="band bg-night" style="padding-bottom:40px">
  <div class="wrap">
    <div class="head" style="margin-bottom:24px">
      <span class="kicker">Leaderboards</span>
      <h1 style="font-size:clamp(38px,5.6vw,68px)">Who's on top this week?</h1>
      <p class="lede">Every game has its own leaderboard. Explorers appear by nickname only, and only when a parent switches it on.</p>
    </div>
    <div class="grid3">
      <?php if ($champ): foreach ($champ as $i => $c): ?>
        <div class="counter"><b><?= ['Gold', 'Silver', 'Bronze'][$i] ?> explorer</b><span style="font-size:20px;color:#fff;font-weight:700"><?= h($c['nickname']) ?></span><br><span><?= (int)$c['games'] ?> games played this week · <?= h(BANDS[$c['band']]['name'] ?? '') ?></span></div>
      <?php endforeach; else: ?>
        <div class="counter" style="grid-column:1/-1"><b>Explorer of the Week</b><span>The most curious explorers (most different games played in 7 days) appear here. Play a few games and save your scores to claim the spot.</span></div>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="band bg-lilac">
  <div class="wrap">
    <div class="lb-filters">
      <label>Game
        <select id="lb-game">
          <?php foreach (BANDS as $bk => $b): ?><optgroup label="<?= h($b['name'] . ' (' . $b['ages'] . ')') ?>">
            <?php foreach (GAMES + LABS as $id => $g) if ($g[1] === $bk): ?><option value="<?= h($id) ?>"<?= $id === ($_GET['game'] ?? 'robot-path') ? ' selected' : '' ?>><?= h($g[0]) ?><?= isset(LABS[$id]) ? ' (3D lab)' : '' ?></option><?php endif; ?>
          </optgroup><?php endforeach; ?>
        </select></label>
      <label>Period<select id="lb-period"><option value="week">This week</option><option value="all">All time</option></select></label>
      <label>Band<select id="lb-band"><option value="">All bands</option><?php foreach (BANDS as $k => $b): ?><option value="<?= $k ?>"><?= h($b['name']) ?></option><?php endforeach; ?></select></label>
      <a class="btn hot" href="kids.php">Play now</a>
    </div>
    <div class="table-wrap"><table class="t" id="lb-table" data-limit="20"><thead><tr><th>Rank</th><th>Explorer</th><th>Band</th><th class="r">Best score</th></tr></thead><tbody></tbody></table></div>
  </div>
</section>

<section class="band bg-sky" id="cup">
  <div class="wrap grid2">
    <div class="head">
      <span class="kicker" style="color:var(--blue)">The School Cup</span>
      <h2>Which school has the most curious explorers?</h2>
      <p class="lede">Every explorer whose parent adds a school name earns points for that school: their best score in each game over the last 30 days. Season 0 runs online in December 2026. Schools can enter whole classes from 2027.</p>
      <div class="cta"><a class="btn acc" style="background:var(--blue);border-color:var(--blue)" href="schools.php">Enter your school</a><a class="btn" href="register.php">Register and add a school</a></div>
    </div>
    <div class="table-wrap">
      <table class="t"><thead><tr><th>Rank</th><th>School</th><th class="r">Explorers</th><th class="r">Points</th></tr></thead><tbody>
      <?php if (!$cup): ?><tr><td colspan="4" class="empty">No schools on the board yet. Be the first to put yours there.</td></tr><?php endif; ?>
      <?php foreach ($cup as $i => $r): ?><tr><td><span class="medal <?= $i < 3 ? 'm' . ($i + 1) : '' ?>"><?= $i + 1 ?></span></td><td><b><?= h($r['school']) ?></b></td><td class="r"><?= (int)$r['explorers'] ?></td><td class="r"><b><?= inr($r['points']) ?></b></td></tr><?php endforeach; ?>
      </tbody></table>
    </div>
  </div>
</section>

<section class="band bg-cloud">
  <div class="wrap">
    <div class="head"><span class="kicker">Fair play</span><h2>How the leaderboards work</h2></div>
    <div class="grid4">
      <div class="card"><h3>Best score counts</h3><p>Each explorer appears once per game with their highest saved score.</p></div>
      <div class="card"><h3>Ties go to the earliest</h3><p>If two explorers have the same score, the one who reached it first ranks higher.</p></div>
      <div class="card"><h3>Nicknames only</h3><p>No real names, photos or ages are shown. Parents choose the nickname.</p></div>
      <div class="card"><h3>Parents decide</h3><p>Leaderboards are off by default. A parent switches them on in the account page.</p></div>
    </div>
  </div>
</section>
<?php page_foot();
