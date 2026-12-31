<?php
require __DIR__ . '/inc/bootstrap.php';
$stats = site_stats();
page_head('Leap Discovery Studio', 'home');
?>
<section class="hero">
  <canvas class="stars" aria-hidden="true"></canvas>
  <div class="wrap hero-row">
    <div style="display:grid;gap:22px">
      <span class="kicker" style="color:var(--yellow)">Science · Robotics · AI · Ages 6-14</span>
      <h1>Hands on.<br>Screens off.<br><span class="y">Ideas up.</span></h1>
      <p class="lede">A weekly studio where children build real things: circuits that light up, robots that follow lines, small AI models they train themselves, and inventions of their own. Start today in our free online Discovery Arcade. The studio opens in April 2027.</p>
      <div class="cta">
        <a class="btn hot" href="kids.php">Play in the Discovery Arcade</a>
        <a class="btn" href="enquire.php?type=trial">Book a free trial session</a>
      </div>
      <div class="chips"><span>10 free online games</span><span>6 new 3D labs</span><span>Groups of 12</span><span>CBSE CT &amp; AI aligned</span><span>Opening April 2027</span></div>
    </div>
    <?= art_scene() ?>
  </div>
</section>

<section class="band bg-cloud">
  <div class="wrap">
    <div class="head">
      <span class="kicker" style="color:var(--coral)">Choose your way in</span>
      <h2>One studio, four doors</h2>
      <p class="lede">Each door leads to a page made for you, with games, tools and plans that matter to you.</p>
    </div>
    <div class="doors">
      <a class="door k" href="kids.php"><?= art_door('kids') ?><span class="kicker" style="color:var(--violet)">For kids</span><h3>Play, build, climb the leaderboard</h3><p>Ten games for your age: drag-and-drop science, robot coding, teach an AI, crack binary locks and launch rockets.</p><span class="go">Enter the Arcade →</span></a>
      <a class="door p" href="parents.php"><?= art_door('parents') ?><span class="kicker" style="color:var(--teal)">For parents</span><h3>See what your child gains</h3><p>Skills we build, how we teach, a sample progress report, prices, safety and Build-at-Home cards.</p><span class="go">Explore for parents →</span></a>
      <a class="door s" href="schools.php"><?= art_door('schools') ?><span class="kicker" style="color:var(--blue)">For schools</span><h3>Deliver CBSE's CT &amp; AI with us</h3><p>A readiness check, the class-by-class plan, School Cup competitions and a free demo period.</p><span class="go">Explore for schools →</span></a>
      <a class="door sp" href="sponsors.php"><?= art_door('sponsors') ?><span class="kicker" style="color:var(--night)">For sponsors</span><h3>Put a lab within every child's reach</h3><p>See the impact of every rupee, the partnership tiers and the plan behind the studio.</p><span class="go">Explore for sponsors →</span></a>
    </div>
  </div>
</section>

<section class="band bg-night" id="labs-teaser">
  <div class="wrap grid2 g-wide" style="align-items:center">
    <div style="display:grid;gap:16px">
      <span class="kicker">New · 3D Discovery Labs</span>
      <h2>Step inside the studio before it opens</h2>
      <p class="lede">Walk round a 3D model of our five zones, then try six real studio benches on screen: cast shadows with a torch, roll marbles, wire a circuit, program a line-following robot, teach a robot arm and train an AI. Each one is a preview of something your child will do with their own hands.</p>
      <div class="cta"><a class="btn hot" href="labs.php">Enter the 3D Labs</a><a class="btn" href="labs.php#real">How the real studio compares</a></div>
    </div>
    <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px">
      <?php foreach (LABS as $id => $l): ?>
        <a href="labs.php?lab=<?= h($id) ?>" style="display:grid;gap:6px;justify-items:center;text-align:center;text-decoration:none;background:var(--night-2);border:1px solid var(--night-line);border-radius:16px;padding:14px 8px">
          <span style="width:74px;height:74px;display:block"><?= art_lab($id) ?></span>
          <b style="font:700 15px/1.2 var(--display)"><?= h($l[0]) ?></b>
          <span style="font:500 11.5px/1 var(--mono);color:var(--on-night-soft)">ages <?= h(BANDS[$l[1]]['ages']) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="strip" aria-label="Key facts">
  <div class="wrap">
    <div class="stat"><b>Classes 3-8</b><span>covered by CBSE's new Computational Thinking &amp; AI curriculum from 2026-27</span></div>
    <div class="stat"><b>50,000</b><span>new Atal Tinkering Labs planned by the Government of India over five years</span></div>
    <div class="stat"><b>2 in 3</b><span>urban parents say their child is hooked on screens (LocalCircles, Dec 2025)</span></div>
    <div class="stat"><b>12</b><span>children per group at most, so every child gets hands-on time</span></div>
  </div>
</section>

<section class="band bg-sun" id="roadmap">
  <div class="wrap">
    <div class="head">
      <span class="kicker" style="color:var(--coral)">What you can do with us</span>
      <h2>Live now, coming in December, and opening in 2027</h2>
      <p class="lede">We start online today, move into pop-up workshops and a winter camp in December, and open the flagship studio and school programme in 2027.</p>
    </div>
    <?php roadmap_block(); ?>
  </div>
</section>

<section class="band bg-sky">
  <div class="wrap">
    <div class="head">
      <span class="kicker" style="color:var(--blue)">Learning that sticks</span>
      <h2>Children remember what they build</h2>
      <p class="lede">Most science reaches children as facts to memorise for a test. At the studio every idea goes round a loop: a question, a build, a test that fails, a fix, and a proud show-and-tell.</p>
    </div>
    <div class="compare">
      <div class="panel"><h3>The usual route</h3><p class="muted">One way, one attempt, then forgotten.</p><?= art_linear() ?></div>
      <div class="panel dark"><h3>The studio loop</h3><p class="muted">Round and round, a little better each time. This is how engineers and scientists work.</p><?= art_loop() ?></div>
    </div>
  </div>
</section>

<section class="band bg-lilac">
  <div class="wrap grid2">
    <div class="daily" id="daily" data-band="all">
      <span class="kicker" style="color:var(--yellow)">Daily Challenge</span>
      <p class="qtext" data-q></p>
      <div class="choices" data-choices></div>
      <p class="gmsg" data-msg aria-live="polite"></p>
      <span class="streak" data-streak></span>
    </div>
    <div style="display:grid;gap:16px;align-content:start">
      <span class="kicker" style="color:var(--violet)">Kids, start here</span>
      <h2>A new question every day</h2>
      <p class="lede">Answer the Daily Challenge, keep your streak going, then head to the Arcade for ten games in your age band. Register with a grown-up to save scores, collect passport stamps and appear on the leaderboards.</p>
      <div class="cta"><a class="btn acc" style="background:var(--violet);border-color:var(--violet)" href="kids.php">Open the Arcade</a><a class="btn" href="leaderboard.php">See the leaderboards</a></div>
    </div>
  </div>
</section>

<section class="band bg-night">
  <div class="wrap">
    <div class="head">
      <span class="kicker">Growing every day</span>
      <h2><?= $stats['plays'] < 100 ? 'Be one of our 500 founding families' : 'The Discovery Arcade so far' ?></h2>
    </div>
    <?php if ($stats['plays'] < 100): ?>
    <div class="counters">
      <div class="counter"><b>10</b><span>free games in three age bands</span></div>
      <div class="counter"><b>3</b><span>leaderboards per game: week, all-time and School Cup</span></div>
      <div class="counter"><b>500</b><span>founding families we're welcoming before the studio opens</span></div>
      <div class="counter"><b>Apr 2027</b><span>flagship studio opening</span></div>
    </div>
    <?php else: ?>
    <div class="counters" data-stats>
      <div class="counter"><b class="num" data-k="plays"><?= inr($stats['plays']) ?></b><span>games played</span></div>
      <div class="counter"><b class="num" data-k="families"><?= inr($stats['families']) ?></b><span>families registered</span></div>
      <div class="counter"><b class="num" data-k="explorers"><?= inr($stats['explorers']) ?></b><span>young explorers</span></div>
      <div class="counter"><b class="num" data-k="schools"><?= inr($stats['schools']) ?></b><span>schools represented</span></div>
    </div>
    <?php endif; ?>
    <div class="cta" style="margin-top:30px">
      <a class="btn hot" href="register.php">Register your family</a>
      <a class="btn" href="enquire.php">Enquire or join the waitlist</a>
    </div>
  </div>
</section>
<?php page_foot();
