<?php
require __DIR__ . '/inc/bootstrap.php';
$child = active_child();
$startBand = $child['band'] ?? 'builders';

/* What each zone holds in the real studio (same facts as the floor plan on the parents page). */
$zones = [
    'all'      => ['Whole studio', 'Five zones in 3,000 sq ft', 'Drag to look around. Tap a glowing bench to step up to it and start the lab.'],
    'discover' => ['Discover', 'Science stations that change every month', 'Light, sound, magnets, motion and safe chemistry. 12 hands-on stations with microscopes, sensors and a live demo bench.'],
    'build'    => ['Build', 'Robotics and making', 'Circuits, motors, sensors and 3D printing. 30 robotics kits, enclosed 3D printers and eye protection for everyone. Children build first and code second.'],
    'think'    => ['Think', 'Logic, code and AI', 'Unplugged logic games, block coding and training small AI models, on 16 managed laptops with child-safe filtering.'],
    'launch'   => ['Launch', 'Where ideas become prototypes', 'Mentor pods and a small stage where Young Inventors pitch, test and present their work.'],
    'lounge'   => ['Parent lounge', 'Watch the work happen', 'A comfortable space with a glass wall into the studio and this term\'s projects on display.'],
];
$labs = [];
foreach (LABS as $id => [$t, $b, $max, $d, $skill, $zone, $real, $kit]) {
    $labs[] = ['id' => $id, 'title' => $t, 'band' => $b, 'max' => $max, 'desc' => $d, 'skill' => $skill, 'zone' => $zone, 'real' => $real, 'kit' => $kit,
               'bandName' => BANDS[$b]['name'], 'ages' => BANDS[$b]['ages'], 'color' => BANDS[$b]['color'], 'ink' => BANDS[$b]['ink']];
}

page_head('3D Discovery Labs · Leap Discovery Studio', 'labs', 'Step inside a 3D model of the Leap Discovery Studio and try six hands-on labs in light, forces, circuits, robots and AI. Free, for ages 6-14.');
?>
<section class="hero labs-hero">
  <canvas class="stars" aria-hidden="true"></canvas>
  <div class="wrap labs-hero-in">
    <div class="labs-hero-text">
      <span class="kicker" style="color:var(--yellow)">New · 3D Discovery Labs</span>
      <h1>Step inside the studio. <span class="y">Try it for real.</span></h1>
      <p class="lede">Six benches from our studio, rebuilt in 3D. Grab the torch, wire the bulb, program the robot, train the AI. Everything moves, lights up and answers back, right in your browser.</p>
      <div class="cta">
        <a class="btn hot" href="#labs">Pick a lab</a>
        <a class="btn" href="#real">How the real studio compares</a>
      </div>
      <div class="chips"><span>6 labs · 18 missions</span><span>Ages 6-14</span><span>Phone, tablet or laptop</span><span>No app, no headset</span></div>
    </div>
    <div class="hub" id="tour">
      <div class="hub-view"><canvas id="hub-canvas" aria-label="3D model of the Leap Discovery Studio with a bench for each lab"></canvas></div>
      <div class="hub-zones" role="group" aria-label="Tour the zones">
        <?php foreach ($zones as $k => $z): ?><button type="button" data-zone="<?= h($k) ?>" aria-pressed="<?= $k === 'all' ? 'true' : 'false' ?>"><?= h($z[0]) ?></button><?php endforeach; ?>
      </div>
      <div class="hub-cap" id="hub-cap" aria-live="polite"><b><?= h($zones['all'][1]) ?></b><span><?= h($zones['all'][2]) ?></span></div>
      <p class="hub-fallback" id="hub-fallback" hidden>This device could not start 3D graphics. Try a newer browser, or open this page on another phone or laptop.</p>
    </div>
  </div>
</section>

<section class="band bg-lilac" id="labs">
  <div class="wrap">
    <div class="head">
      <span class="kicker" style="color:var(--violet)">Choose your bench</span>
      <h2>Six labs, three missions each</h2>
      <p class="lede">Every lab starts easy and gets cleverer. Earn up to three stars a mission, unlock a discovery for your Lab Notebook, and come back to beat your own score.</p>
    </div>
    <div class="bandtabs" role="tablist" aria-label="Age band">
      <button role="tab" type="button" data-band="all" aria-selected="false"><i style="background:var(--night)"></i>All labs</button>
      <?php foreach (BANDS as $k => $b): ?>
        <button role="tab" type="button" data-band="<?= $k ?>" aria-selected="<?= $k === $startBand ? 'true' : 'false' ?>"><i style="background:<?= $b['color'] ?>"></i><?= h($b['name']) ?> <small>ages <?= h($b['ages']) ?></small></button>
      <?php endforeach; ?>
    </div>
    <div class="arcade labgrid">
      <?php foreach ($labs as $l): ?>
        <button class="gcard labcard" type="button" data-lab="<?= h($l['id']) ?>" data-band="<?= h($l['band']) ?>"<?= $l['band'] !== $startBand ? ' hidden' : '' ?>>
          <span class="thumb" style="background:<?= $l['color'] ?>22"><?= art_lab($l['id']) ?><span class="labtoday" hidden>Today's experiment</span></span>
          <span class="gbody">
            <h3><?= h($l['title']) ?></h3>
            <p><?= h($l['desc']) ?></p>
            <span class="gmeta"><?= band_chip($l['band']) ?><span><?= h($l['skill']) ?></span></span>
            <span class="labstars" data-stars="<?= h($l['id']) ?>" aria-label="Stars earned"></span>
          </span>
        </button>
      <?php endforeach; ?>
    </div>
    <p class="fine">Any child can try any lab. The age bands are a guide. <?= $child ? 'Scores save for ' . h($child['nickname']) . ' when you finish a lab.' : 'Stars are kept on this device. A grown-up can <a href="register.php">register</a> to save scores to the leaderboard.' ?></p>
  </div>
</section>

<section class="band bg-night" id="notebook">
  <div class="wrap grid2">
    <div style="display:grid;gap:16px;align-content:start">
      <span class="kicker">Your progress</span>
      <h2 id="lab-rank">Lab Rookie</h2>
      <p class="lede">Earn XP for every star. Fill the bar to reach the next rank, all the way to Leap Legend.</p>
      <div class="xpbar" role="img" aria-label="XP progress"><i id="lab-xpfill"></i></div>
      <p class="streak"><span id="lab-xp">0</span> XP · <span id="lab-starcount">0</span> of 54 stars · <span id="lab-streak">Finish a mission today to start a streak</span></p>
    </div>
    <div style="display:grid;gap:14px;align-content:start">
      <span class="kicker">Lab Notebook</span>
      <h3 style="font-size:26px">18 discoveries to unlock</h3>
      <ol class="notebook" id="lab-notes"></ol>
    </div>
  </div>
</section>

<section class="band bg-sun" id="real">
  <div class="wrap">
    <div class="head">
      <span class="kicker" style="color:var(--coral)">On screen today, in your hands at the studio</span>
      <h2>Every lab here is a real bench there</h2>
      <p class="lede">These 3D labs are a taste of the studio, built from the same activities our facilitators run. On screen you click and drag. In the studio the torch is warm, the wires are real, the robot is one you built, and there is no screen in the way. The flagship studio opens in April 2027, with pop-up workshops and a winter camp from December 2026.</p>
    </div>
    <div class="realgrid">
      <?php foreach ($labs as $l): ?>
        <article class="realcard">
          <header><?= art_lab($l['id']) ?><div><h3><?= h($l['title']) ?></h3><?= band_chip($l['band']) ?></div></header>
          <dl>
            <dt>Online, in 3D</dt><dd><?= h($l['desc']) ?></dd>
            <dt>In the <?= h($zones[$l['zone']][0]) ?> zone</dt><dd><?= h($l['real']) ?></dd>
            <dt>Real kit</dt><dd><?= h($l['kit']) ?></dd>
          </dl>
        </article>
      <?php endforeach; ?>
    </div>
    <div class="cta" style="margin-top:30px">
      <?= enquiry_cta('trial', 'Book a free trial session') ?>
      <a class="btn" href="enquire.php?type=popup">Join the pop-up and winter camp waitlist</a>
      <a class="btn" href="parents.php">See the studio plan for parents</a>
    </div>
  </div>
</section>

<section class="band bg-cloud">
  <div class="wrap">
    <div class="head"><span class="kicker" style="color:var(--teal)">For grown-ups</span><h2>Why these labs teach, not just entertain</h2></div>
    <div class="grid3">
      <div class="card"><h3>Predict, test, explain</h3><p>Each mission asks the child to make a guess, try it, and see what really happens. Wrong guesses get a clue, never a penalty. That is the studio loop from our weekly sessions.</p></div>
      <div class="card"><h3>Real models, not animations</h3><p>The shadows come from a real light source, the circuit is solved with proper circuit maths, the robot's sensors read the track, and the AI is a real nearest-neighbour model.</p></div>
      <div class="card"><h3>Safe and private</h3><p>No adverts, no chat, no downloads. Guest progress stays on the device. Scores are saved only for explorer profiles a parent has created.</p></div>
    </div>
  </div>
</section>

<!-- lab overlay -->
<div class="labx" id="labx" hidden role="dialog" aria-modal="true" aria-labelledby="labx-title">
  <div class="labx-view" id="labx-view">
    <div class="labx-top">
      <div class="labx-name"><b id="labx-title">Lab</b><span id="labx-band"></span></div>
      <div class="labx-steps" id="labx-steps" role="group" aria-label="Missions"></div>
      <div class="labx-tools">
        <button type="button" id="labx-snd" aria-pressed="true">Sound on</button>
        <button type="button" id="labx-full" aria-pressed="false">Immersive view</button>
        <button type="button" id="labx-close">Close ✕</button>
      </div>
    </div>
    <div class="labx-hud" id="labx-hud"></div>
    <div class="labx-drag" id="labx-drag">Drag to look around · pinch or scroll to zoom</div>
    <div class="labx-load" id="labx-load">Setting up the bench…</div>
  </div>
  <aside class="labx-side" id="labx-side">
    <div class="labx-guide">
      <svg viewBox="0 0 60 60" aria-hidden="true"><rect x="12" y="20" width="36" height="28" rx="8" fill="#f3f7ff"/><circle cx="24" cy="33" r="4" fill="#0f2440"/><circle cx="36" cy="33" r="4" fill="#0f2440"/><path d="M24 41 q6 4 12 0" stroke="#0f2440" stroke-width="2.5" fill="none" stroke-linecap="round"/><path d="M30 20 v-8" stroke="#6a52d9" stroke-width="3"/><circle cx="30" cy="9" r="4" fill="#ff5a36"/></svg>
      <div><b id="labx-mt">Mission 1</b><p id="labx-goal"></p></div>
    </div>
    <p class="labx-say" id="labx-say" aria-live="polite"></p>
    <div class="labx-panel" id="labx-panel"></div>
    <div class="labx-foot"><button type="button" id="labx-hint">Need a hint?</button><button type="button" id="labx-restart">Restart mission</button></div>
    <p class="labx-real" id="labx-real"></p>
  </aside>
  <div class="labx-card" id="labx-card" hidden><div class="labx-cardbox" id="labx-cardbox"></div></div>
</div>

<script>window.LEAP_LABS = <?= json_encode($labs, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>; window.LEAP_ZONES = <?= json_encode($zones, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;</script>
<script type="module" src="assets/js/labs/main.js?v=1"></script>
<?php page_foot();
