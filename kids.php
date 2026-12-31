<?php
require __DIR__ . '/inc/bootstrap.php';
$child = active_child();

/* Why? Wall submission */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'why') {
    if (!csrf_ok() || honeypot_tripped()) { flash('Something went wrong. Please try again.', 'err'); redirect('kids.php#why'); }
    if (!$child) { flash('Ask a grown-up to register and add your explorer profile first.', 'warn'); redirect('kids.php#why'); }
    $q = post('question', 280);
    if (mb_strlen($q) < 8) { flash('Please write a full question, like "Why is the sky blue?"', 'warn'); redirect('kids.php#why'); }
    db()->prepare('INSERT INTO questions (child_id, nickname, band, question, approved, created_at) VALUES (?, ?, ?, ?, 0, ?)')
        ->execute([$child['id'], $child['nickname'], $child['band'], $q, now()]);
    flash('Thanks! Someone from our team checks every question before it goes on the wall.');
    redirect('kids.php#why');
}

$wall = db()->query('SELECT nickname, band, question, answer FROM questions WHERE approved = 1 ORDER BY id DESC LIMIT 12')->fetchAll();
$startBand = $child['band'] ?? 'builders';
$games = [];
foreach (GAMES as $id => [$t, $b, $max, $d, $skill]) $games[] = compact('id', 't', 'b', 'max', 'd', 'skill');

page_head('Discovery Arcade · Leap Discovery Studio', 'kids', 'Free science, coding and AI games for kids aged 6-14, with leaderboards and a Curiosity Passport.');
?>
<section class="hero">
  <canvas class="stars" aria-hidden="true"></canvas>
  <div class="wrap hero-row g-wide">
    <div style="display:grid;gap:20px">
      <span class="kicker" style="color:var(--yellow)">The Discovery Arcade</span>
      <h1>Play it. Build it. <span class="y">Beat it.</span></h1>
      <p class="lede">Ten free games made for your age. Drag, sort, code, crack and launch your way to the top of the leaderboard, and fill your Curiosity Passport with stamps.</p>
      <?php if ($child): ?>
        <p class="chips"><span>Playing as <b><?= h($child['nickname']) ?></b></span><span><?= h(BANDS[$child['band']]['name']) ?></span><span><?= (int)$child['show_on_board'] ? 'On the leaderboard' : 'Leaderboard hidden by parent' ?></span></p>
      <?php else: ?>
        <p class="chips"><span>Playing as a guest</span><span>Scores are not saved</span></p>
        <div class="cta"><a class="btn hot" href="register.php">Grown-ups: register to save scores</a></div>
      <?php endif; ?>
    </div>
    <svg viewBox="0 0 300 260" class="scene" aria-hidden="true">
      <rect x="40" y="40" width="220" height="170" rx="26" fill="#6a52d9"/>
      <rect x="62" y="62" width="176" height="110" rx="14" fill="#0f2440"/>
      <g class="float"><path d="M150 84 l7 15 16 2 -12 11 3 16 -14 -8 -14 8 3 -16 -12 -11 16 -2z" fill="#ffc53d"/></g>
      <rect x="84" y="140" width="24" height="12" rx="3" fill="#0e9f7e"/><rect x="190" y="136" width="26" height="16" rx="3" fill="#ff5a36" class="blink"/>
      <circle cx="100" cy="194" r="11" fill="#ffc53d"/><circle cx="200" cy="194" r="11" fill="#ff5a36"/><rect x="130" y="188" width="40" height="12" rx="6" fill="#ece8ff"/>
      <path d="M150 40 v-20" stroke="#6a52d9" stroke-width="6"/><circle cx="150" cy="16" r="9" fill="#ff5a36" class="blink"/>
    </svg>
  </div>
</section>

<section class="band bg-sun" style="padding-block:26px">
  <div class="wrap" style="display:flex;flex-wrap:wrap;gap:16px;align-items:center;justify-content:space-between">
    <div style="display:flex;gap:14px;align-items:center;min-width:0"><span style="width:64px;height:64px;flex:none;display:block"><?= art_lab('line-robot') ?></span><div><span class="kicker" style="color:var(--coral)">New</span><h3 style="font-size:24px">3D Discovery Labs: grab it, wire it, program it</h3><p class="muted">Six benches from the real studio, in 3D. Earn stars and fill your Lab Notebook.</p></div></div>
    <a class="btn hot" href="labs.php">Enter the 3D Labs</a>
  </div>
</section>

<section class="band bg-lilac" id="arcade">
  <div class="wrap">
    <div class="bandtabs" role="tablist" aria-label="Age band">
      <?php foreach (BANDS as $k => $b): ?>
        <button role="tab" type="button" data-band="<?= $k ?>" aria-selected="<?= $k === $startBand ? 'true' : 'false' ?>"><i style="background:<?= $b['color'] ?>"></i><?= h($b['name']) ?> <small>ages <?= h($b['ages']) ?></small></button>
      <?php endforeach; ?>
    </div>
    <div class="arcade" id="arcade-grid">
      <?php foreach ($games as $g): $bb = BANDS[$g['b']]; ?>
        <button class="gcard" type="button" data-game="<?= h($g['id']) ?>" data-band="<?= h($g['b']) ?>" data-max="<?= (int)$g['max'] ?>" data-title="<?= h($g['t']) ?>"<?= $g['b'] !== $startBand ? ' hidden' : '' ?>>
          <span class="thumb" style="background:<?= $bb['color'] ?>22"><?= art_game($g['id']) ?></span>
          <span class="gbody">
            <h3><?= h($g['t']) ?></h3>
            <p><?= h($g['d']) ?></p>
            <span class="gmeta"><?= band_chip($g['b']) ?><span>Skill: <?= h($g['skill']) ?></span><span>Max <?= (int)$g['max'] ?></span><span class="best" data-best="<?= h($g['id']) ?>"></span></span>
          </span>
        </button>
      <?php endforeach; ?>
    </div>
    <p class="fine">Any child can play any band. Bands are a guide: try the next one up when you are ready.</p>
  </div>
</section>

<section class="band bg-night">
  <div class="wrap grid2">
    <div class="daily" id="daily" data-band="<?= h($startBand) ?>" style="background:var(--night-2)">
      <span class="kicker">Daily Challenge</span>
      <p class="qtext" data-q></p>
      <div class="choices" data-choices></div>
      <p class="gmsg" data-msg aria-live="polite"></p>
      <span class="streak" data-streak></span>
    </div>
    <div style="display:grid;gap:14px;align-content:start">
      <span class="kicker">Your Curiosity Passport</span>
      <h2>Collect a stamp for every game</h2>
      <p class="lede">Finish a game to earn its stamp. Collect all ten to become a Leap Legend. <?= $child ? '' : 'Guest stamps are kept on this device only.' ?></p>
      <div class="passport" id="passport">
        <?php foreach (GAMES as $id => $g): ?>
          <div class="pstamp" data-stamp="<?= h($id) ?>"><?= art_stamp(BANDS[$g[1]]['color']) ?><b><?= h($g[0]) ?></b><span data-stamp-score>Not yet</span></div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<section class="band bg-sun" id="why">
  <div class="wrap">
    <div class="head">
      <span class="kicker" style="color:var(--coral)">The Why? Wall</span>
      <h2>Big questions from young explorers</h2>
      <p class="lede">Every great invention starts with a question. Post yours. Our team answers the best ones here and turns some into studio experiments.</p>
    </div>
    <div class="grid2 g-wide">
      <div class="wall">
        <?php if (!$wall): ?>
          <div class="qcard"><q>Why do magnets only stick to some metals?</q><p class="a">Our scientists will answer the first questions here in November. This sample shows how it looks.</p><span class="who">Sample question</span></div>
          <div class="qcard"><q>How does a phone know it's my face?</q><p class="a">Answer coming soon.</p><span class="who">Sample question</span></div>
        <?php endif; ?>
        <?php foreach ($wall as $w): ?>
          <div class="qcard"><q><?= h($w['question']) ?></q><?php if ($w['answer']): ?><p class="a"><?= h($w['answer']) ?></p><?php endif; ?><span class="who"><?= h($w['nickname']) ?> · <?= h(BANDS[$w['band']]['name'] ?? '') ?></span></div>
        <?php endforeach; ?>
      </div>
      <div class="form-card">
        <?php if ($child): ?>
          <form method="post" class="f" style="grid-template-columns:1fr">
            <?= csrf_field() . honeypot_field() ?><input type="hidden" name="form" value="why">
            <div class="field"><label for="q">Your question, <?= h($child['nickname']) ?></label><textarea id="q" name="question" rows="3" maxlength="280" placeholder="Why does ice float?" required></textarea></div>
            <p class="hint">No names, schools or addresses in questions please.</p>
            <button class="btn hot" type="submit">Post my question</button>
          </form>
        <?php else: ?>
          <h3>Want to ask a question?</h3>
          <p class="muted" style="margin:8px 0 14px">A grown-up needs to register and add your explorer profile first. It takes two minutes.</p>
          <a class="btn hot" href="register.php">Register with a grown-up</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<section class="band bg-cloud">
  <div class="wrap">
    <div class="head">
      <span class="kicker">Top explorers this week</span>
      <h2>Leaderboard snapshot</h2>
      <p class="lede">Explorers whose parents have switched on the leaderboard appear here with their nickname only.</p>
    </div>
    <div class="lb-filters">
      <label>Game<select id="lb-game"><?php foreach (GAMES as $id => $g): ?><option value="<?= h($id) ?>"<?= $id === 'robot-path' ? ' selected' : '' ?>><?= h($g[0]) ?></option><?php endforeach; ?></select></label>
      <a class="btn sm" href="leaderboard.php">All leaderboards and the School Cup</a>
    </div>
    <div class="table-wrap"><table class="t" id="lb-table" data-period="week" data-limit="5"><thead><tr><th>Rank</th><th>Explorer</th><th>Band</th><th class="r">Best score</th></tr></thead><tbody></tbody></table></div>
  </div>
</section>

<div class="gmodal" id="gmodal" hidden role="dialog" aria-modal="true" aria-labelledby="gtitle">
  <div class="gbox">
    <div class="ghead"><h3 id="gtitle">Game</h3><button type="button" id="gclose">Close ✕</button></div>
    <div class="gstage" id="gstage"></div>
  </div>
</div>
<script src="assets/js/games.js?v=3" defer></script>
<?php page_foot();
