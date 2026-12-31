<?php
require __DIR__ . '/inc/bootstrap.php';
page_head('For parents · Leap Discovery Studio', 'parents', 'What your child gains at Leap Discovery Studio: skills, how we teach, levels, a sample progress report, prices and safety.');
$skills = [
  ['Curiosity', 92, 'Asks "why" and "what if" more often, and looks for answers.'],
  ['Problem solving', 88, 'Breaks a big task into steps and tries again when stuck.'],
  ['Creativity', 85, 'Comes up with their own designs instead of copying one.'],
  ['Confidence', 80, 'Explains their build to a group at show-and-tell.'],
  ['Teamwork', 76, 'Shares tools, divides jobs and listens to ideas.'],
  ['Digital sense', 82, 'Uses technology to make things, and questions what AI says.'],
];
?>
<section class="hero" style="background:#0b3b33">
  <canvas class="stars" aria-hidden="true"></canvas>
  <div class="wrap hero-row">
    <div style="display:grid;gap:20px">
      <span class="kicker" style="color:#7fe0c6">For parents</span>
      <h1>A place to build, fail, fix and <span class="y">shine.</span></h1>
      <p class="lede" style="color:#bfe8dc">Children aged 6-14 come every week to make real things with their hands: circuits, robots, experiments and their own inventions. You get a short progress note every week and see the work at every term's show-and-tell.</p>
      <div class="cta"><?= enquiry_cta('trial', 'Book a free trial session') ?><a class="btn" href="#value">See prices</a></div>
      <div class="chips"><span>Groups of 12</span><span>Weekly parent note</span><span>Verified staff</span><span>Mostly off-screen</span></div>
    </div>
    <svg viewBox="0 0 420 340" class="scene" aria-hidden="true">
      <rect x="20" y="40" width="380" height="250" rx="28" fill="#0f5446"/>
      <rect x="0" y="282" width="420" height="20" rx="8" fill="#ffc53d"/>
      <circle cx="130" cy="130" r="30" fill="#b9805a"/><path d="M100 124 q30 -44 60 0 q-8 -24 -30 -24 q-22 0 -30 24z" fill="#2a1d14"/>
      <path d="M78 282 q0 -110 52 -110 q52 0 52 110z" fill="#7fe0c6"/>
      <circle cx="270" cy="170" r="24" fill="#8a5a3c"/><path d="M248 166 q22 -34 44 0 q-6 -18 -22 -18 q-16 0 -22 18z" fill="#1d130c"/>
      <path d="M232 282 q0 -84 38 -84 q38 0 38 84z" fill="#ff5a36"/>
      <g class="float"><rect x="176" y="222" width="70" height="44" rx="10" fill="#f3f7ff"/><circle cx="196" cy="242" r="6" fill="#0f2440"/><circle cx="226" cy="242" r="6" fill="#0f2440"/><path d="M211 222 v-12" stroke="#f3f7ff" stroke-width="4"/><circle cx="211" cy="206" r="6" fill="#ffc53d" class="blink"/></g>
      <path d="M160 214 q20 -6 26 10 M288 218 q-20 -8 -42 8" stroke="#f3f7ff" stroke-width="7" fill="none" stroke-linecap="round"/>
      <path d="M330 80 q8 -10 16 0 q8 -10 16 0 q0 12 -16 22 q-16 -10 -16 -22z" fill="#ff5a36" class="pulse"/>
      <g font-family="JetBrains Mono, monospace" font-size="13" font-weight="700" fill="#7fe0c6"><text x="44" y="70">Week 6 · Builders</text></g>
    </svg>
  </div>
</section>

<section class="band bg-mint">
  <div class="wrap grid2" style="align-items:center">
    <div>
      <div class="head" style="margin-bottom:22px">
        <span class="kicker">What your child gains</span>
        <h2>Six skills we build every week</h2>
        <p class="lede">School tests what children remember. The studio grows how they think. These are the skills each session is designed around, and what you are likely to notice at home.</p>
      </div>
      <div style="display:grid;gap:10px">
        <?php foreach ($skills as [$n, $v, $d]): ?>
          <div style="display:grid;grid-template-columns:150px 1fr;gap:12px;align-items:start"><b><?= h($n) ?></b><span class="muted" style="font-size:15.5px"><?= h($d) ?></span></div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="panel">
      <svg class="radar" viewBox="-70 -6 540 392" role="img" aria-label="Radar diagram of the six skills the studio builds">
        <?php
        $cx = 200; $cy = 190; $R = 140; $n = count($skills);
        $pt = function ($i, $r) use ($cx, $cy, $n) { $a = -M_PI / 2 + 2 * M_PI * $i / $n; return [round($cx + $r * cos($a), 1), round($cy + $r * sin($a), 1)]; };
        foreach ([0.25, 0.5, 0.75, 1] as $f) { $pts = []; for ($i = 0; $i < $n; $i++) $pts[] = implode(',', $pt($i, $R * $f)); echo '<polygon points="' . implode(' ', $pts) . '" fill="none" stroke="#b9e7d3" stroke-width="1.5"/>'; }
        for ($i = 0; $i < $n; $i++) { [$x, $y] = $pt($i, $R); echo "<line x1=\"$cx\" y1=\"$cy\" x2=\"$x\" y2=\"$y\" stroke=\"#b9e7d3\"/>"; }
        $pts = []; foreach ($skills as $i => $s) $pts[] = implode(',', $pt($i, $R * $s[1] / 100));
        echo '<polygon points="' . implode(' ', $pts) . '" fill="rgba(14,159,126,.28)" stroke="#0e9f7e" stroke-width="3"/>';
        foreach ($skills as $i => $s) { [$x, $y] = $pt($i, $R * $s[1] / 100); echo "<circle cx=\"$x\" cy=\"$y\" r=\"5\" fill=\"#0e9f7e\"/>"; [$lx, $ly] = $pt($i, $R + 26); $anchor = abs($lx - $cx) < 10 ? 'middle' : ($lx > $cx ? 'start' : 'end'); echo '<text x="' . $lx . '" y="' . ($ly + 5) . '" text-anchor="' . $anchor . '" font-family="Bricolage Grotesque, sans-serif" font-weight="700" font-size="15" fill="#14233d">' . h($s[0]) . '</text>'; }
        ?>
      </svg>
      <p class="hint" style="text-align:center">Illustration of our focus areas, not a measurement of any child.</p>
    </div>
  </div>
</section>

<section class="band bg-cloud">
  <div class="wrap">
    <div class="head">
      <span class="kicker">How we teach</span>
      <h2>Hands first, screens second</h2>
      <p class="lede">Our approach draws on "learning by making", the idea from MIT's Seymour Papert that children learn best when they build something they care about. It also follows the experiential learning that India's NEP 2020 and NCF-SE 2023 call for.</p>
    </div>
    <div class="compare">
      <div class="panel"><h3>The usual route</h3><p class="muted">One way, one attempt, then forgotten.</p><?= art_linear() ?></div>
      <div class="panel dark"><h3>The studio loop</h3><p class="muted">Round and round, a little better each time.</p><?= art_loop() ?></div>
    </div>
    <div class="grid3" style="margin-top:22px">
      <div class="card"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="#0e9f7e" stroke-width="2.2" stroke-linecap="round"><path d="M14 7l3-3 3 3-3 3M17 4v9a4 4 0 0 1-4 4H4"/></svg></div><h3>Mistakes are data</h3><p>A robot that crashes tells you what to fix. We praise the fix, so children stop fearing wrong answers.</p></div>
      <div class="card"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="#0e9f7e" stroke-width="2.2" stroke-linecap="round"><path d="M3 20h18M6 20V10M12 20V4M18 20v-7"/></svg></div><h3>Low floor, high ceiling</h3><p>Every project has an easy start and a stretch goal, so a beginner and a fast learner both stay challenged.</p></div>
      <div class="card"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="#0e9f7e" stroke-width="2.2" stroke-linecap="round"><circle cx="8" cy="8" r="3"/><circle cx="16" cy="8" r="3"/><path d="M3 20c0-3 2.5-5 5-5s5 2 5 5M11 20c0-3 2.5-5 5-5s5 2 5 5"/></svg></div><h3>Small groups of 12</h3><p>One facilitator for every 12 children, plus a helper in the Sparks band, so nobody waits for a turn.</p></div>
      <div class="card"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="#0e9f7e" stroke-width="2.2" stroke-linecap="round"><path d="M4 19V5a2 2 0 0 1 2-2h12v18H6a2 2 0 0 1-2-2zM8 7h6"/></svg></div><h3>Linked to school</h3><p>Projects follow CBSE's Computational Thinking &amp; AI outcomes and the science your child studies in class.</p></div>
      <div class="card"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="#0e9f7e" stroke-width="2.2" stroke-linecap="round"><path d="M12 3v3M5 12H2M22 12h-3M6 6l2 2M18 6l-2 2"/><circle cx="12" cy="14" r="5"/></svg></div><h3>Show, don't tell</h3><p>Every term ends in a show-and-tell. Children explain their build to an audience, which builds real confidence.</p></div>
      <div class="card"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="#0e9f7e" stroke-width="2.2" stroke-linecap="round"><rect x="4" y="4" width="16" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg></div><h3>Screens with a purpose</h3><p>About 20% screen time for Sparks, 35% for Builders and 50% for Inventors, always for making, never for scrolling.</p></div>
    </div>
  </div>
</section>

<section class="band bg-mint" id="finder">
  <div class="wrap">
    <div class="head"><span class="kicker">Find the right band</span><h2>Slide to your child's age</h2><p class="lede">Each band has four levels, Yellow, Green, Blue and Black, earned by finishing a portfolio of builds.</p></div>
    <div class="grid2 g-left" style="align-items:stretch">
      <div class="panel" style="display:grid;gap:12px">
        <label for="age">Child's age</label>
        <div class="age-out"><span id="age-val" class="num">9</span><small>years</small></div>
        <input type="range" id="age" min="6" max="14" step="1" value="9" style="accent-color:var(--teal)">
        <div style="display:flex;gap:6px"><span id="p0" style="flex:1;height:12px;border-radius:6px"></span><span id="p1" style="flex:1;height:12px;border-radius:6px"></span><span id="p2" style="flex:1;height:12px;border-radius:6px"></span></div>
        <div style="display:flex;justify-content:space-between;font:500 12px var(--mono);color:var(--ink-soft)"><span>Sparks</span><span>Builders</span><span>Inventors</span></div>
      </div>
      <div class="panel" style="display:grid;gap:14px">
        <span class="kicker" id="age-band"></span>
        <h3 id="age-title"></h3>
        <p id="age-desc" class="muted"></p>
        <div><b style="font-size:15px">Example projects</b><div class="projects" id="age-proj" style="margin-top:8px"></div></div>
        <div><div style="display:flex;justify-content:space-between;font-size:15px"><b>Screen time in a session</b><span id="age-screen"></span></div><div class="meter" style="margin-top:6px"><i id="age-meter"></i></div></div>
      </div>
    </div>
  </div>
</section>

<section class="band bg-cloud">
  <div class="wrap grid2">
    <div>
      <div class="head" style="margin-bottom:18px"><span class="kicker">One session, minute by minute</span><h2>What happens in 90 minutes</h2></div>
      <div class="timeline">
        <div class="tl"><b>0-10 min</b><div><h3>Wonder</h3><p class="muted">A surprising demo or question starts the session. "Why did the balloon stick to the wall?"</p></div></div>
        <div class="tl"><b>10-55 min</b><div><h3>Build</h3><p class="muted">Children plan and build in pairs, with a stretch goal for those who finish early.</p></div></div>
        <div class="tl"><b>55-75 min</b><div><h3>Test and fix</h3><p class="muted">Things break. Children find out why and improve their build.</p></div></div>
        <div class="tl"><b>75-90 min</b><div><h3>Show</h3><p class="muted">Two-minute show-and-tell, level check, and a photo of the build for the parent note (only with your permission).</p></div></div>
      </div>
    </div>
    <div>
      <span class="kicker">Sample weekly parent note</span>
      <div class="report" style="margin-top:14px">
        <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap"><b>Aarav's week · Builders, Green level</b><span class="pill">Sample</span></div>
        <p class="muted" style="font-size:15px">Built a light-up greeting card with a parallel circuit. Found a loose connection on his own and fixed it.</p>
        <?php foreach ([['Problem solving', 80], ['Creativity', 70], ['Teamwork', 60], ['Level progress', 55]] as [$k, $v]): ?>
          <div class="row"><span><?= h($k) ?></span><div class="bar"><i style="width:<?= $v ?>%"></i></div><span class="num"><?= $v ?>%</span></div>
        <?php endforeach; ?>
        <div style="background:var(--mint);border-radius:12px;padding:12px;font-size:15px"><b>Try at home:</b> ask him which wire he would cut to make only one bulb go out, and why.</div>
      </div>
      <p class="hint" style="margin-top:8px">Sent on WhatsApp or email every week. The name and figures here are an example.</p>
    </div>
  </div>
</section>

<section class="band bg-sun" id="studio">
  <div class="wrap">
    <div class="head"><span class="kicker" style="color:var(--coral)">Inside the studio</span><h2>Five zones in 3,000 sq ft</h2><p class="lede">Tap a zone to see what happens there. The studio opens in April 2027; pop-up workshops start in December 2026.</p></div>
    <div class="grid2 g-wide">
      <div class="panel" style="padding:14px">
        <svg viewBox="0 0 600 390" role="group" aria-label="Floor plan of the studio" style="width:100%;height:auto;display:block">
          <rect x="0" y="0" width="600" height="390" rx="14" fill="#fff8e1"/>
          <g class="zone" data-z="discover" tabindex="0" role="button" aria-label="Discover zone"><rect x="10" y="10" width="290" height="200" rx="12" fill="#0e9f7e" stroke="#fff" stroke-width="6"/><text x="30" y="48" font-size="26" fill="#fff" font-family="Bricolage Grotesque, sans-serif" font-weight="700">Discover</text><text x="30" y="72" font-size="12" fill="#fff" font-family="JetBrains Mono, monospace">800 sq ft · science</text></g>
          <g class="zone" data-z="build" tabindex="0" role="button" aria-label="Build zone"><rect x="300" y="10" width="290" height="160" rx="12" fill="#ff5a36" stroke="#fff" stroke-width="6"/><text x="320" y="48" font-size="26" fill="#fff" font-family="Bricolage Grotesque, sans-serif" font-weight="700">Build</text><text x="320" y="72" font-size="12" fill="#fff" font-family="JetBrains Mono, monospace">650 sq ft · robotics</text></g>
          <g class="zone" data-z="think" tabindex="0" role="button" aria-label="Think zone"><rect x="300" y="170" width="200" height="210" rx="12" fill="#2f6fe0" stroke="#fff" stroke-width="6"/><text x="320" y="208" font-size="26" fill="#fff" font-family="Bricolage Grotesque, sans-serif" font-weight="700">Think</text><text x="320" y="232" font-size="12" fill="#fff" font-family="JetBrains Mono, monospace">500 sq ft · code &amp; AI</text></g>
          <g class="zone" data-z="launch" tabindex="0" role="button" aria-label="Launch zone"><rect x="10" y="210" width="150" height="170" rx="12" fill="#6a52d9" stroke="#fff" stroke-width="6"/><text x="28" y="248" font-size="26" fill="#fff" font-family="Bricolage Grotesque, sans-serif" font-weight="700">Launch</text><text x="28" y="272" font-size="12" fill="#fff" font-family="JetBrains Mono, monospace">350 sq ft</text></g>
          <g class="zone" data-z="lounge" tabindex="0" role="button" aria-label="Parent lounge"><rect x="160" y="210" width="140" height="170" rx="12" fill="#c98a00" stroke="#fff" stroke-width="6"/><text x="176" y="248" font-size="22" fill="#fff" font-family="Bricolage Grotesque, sans-serif" font-weight="700">Parent</text><text x="176" y="274" font-size="22" fill="#fff" font-family="Bricolage Grotesque, sans-serif" font-weight="700">lounge</text></g>
          <rect x="500" y="170" width="90" height="210" rx="12" fill="#c9d6ea"/><text x="545" y="278" text-anchor="middle" font-family="JetBrains Mono, monospace" font-size="12" fill="#4b5a76">Store &amp;</text><text x="545" y="294" text-anchor="middle" font-family="JetBrains Mono, monospace" font-size="12" fill="#4b5a76">first aid</text>
        </svg>
      </div>
      <div class="panel" id="zone-detail" aria-live="polite" style="display:grid;gap:12px;align-content:start"></div>
    </div>
    <div class="panel" style="margin-top:18px;display:flex;flex-wrap:wrap;gap:14px;align-items:center;justify-content:space-between">
      <div style="min-width:0;flex:1 1 380px"><h3>See it in 3D, and let your child try the benches</h3><p class="muted">Walk through a 3D model of these zones and try six studio activities on screen, from shadow puppets to training an AI. Each one previews what your child will do by hand in the studio.</p></div>
      <a class="btn hot" href="labs.php">Open the 3D Discovery Labs</a>
    </div>
  </div>
</section>

<section class="band bg-peach" id="value">
  <div class="wrap">
    <div class="head"><span class="kicker" style="color:var(--coral)">Programmes and prices</span><h2>Clear prices, everything included</h2><p class="lede">All prices include GST, kits and materials. The first trial session is free. Siblings get 10% off and annual prepayment gets 5% off.</p></div>
    <div class="grid2" style="align-items:stretch">
      <div class="calc" id="value-calc">
        <b>What will it cost my family?</b>
        <div class="grid2" style="gap:12px">
          <label>Children<select id="vc-kids"><option>1</option><option>2</option><option>3</option></select></label>
          <label>Plan<select id="vc-plan"><option value="club">Discovery Club, monthly</option><option value="annual">Discovery Club, annual prepay</option></select></label>
        </div>
        <div class="amt num" id="vc-total" style="color:var(--teal)"></div>
        <span class="hint" id="vc-label"></span>
        <div class="outs">
          <div class="out" style="background:var(--mint)"><b class="num" id="vc-hours"></b><span>hands-on hours</span></div>
          <div class="out" style="background:var(--mint)"><b class="num" id="vc-hour"></b><span>per child per hour, with kits included</span></div>
        </div>
      </div>
      <div class="grid2" style="gap:12px">
        <?php foreach (PROGRAMMES as [$t, $p, $u, $d]): ?>
          <div class="card" style="padding:16px"><h3 style="font-size:18px"><?= h($t) ?></h3><p style="font-size:14.5px"><?= h($d) ?></p><div class="price" style="font-size:18px"><?= h($p) ?> <small><?= h($u) ?></small></div></div>
        <?php endforeach; ?>
        <div class="card" style="padding:16px;background:var(--night);color:#fff;border-color:var(--night)"><h3 style="font-size:18px">Free right now</h3><p style="font-size:14.5px;color:var(--on-night-soft)">The online Discovery Arcade with ten games, the Daily Challenge and Build-at-Home cards.</p><a class="btn hot sm" href="kids.php">Open the Arcade</a></div>
      </div>
    </div>
  </div>
</section>

<section class="band bg-cloud" id="home-cards">
  <div class="wrap">
    <div class="head noprint"><span class="kicker">Build at Home</span><h2>Three activities for this weekend</h2><p class="lede">No kit needed. Print them or open them on your phone. New cards arrive every week from December.</p><div class="cta"><button class="btn acc" type="button" data-print>Print the cards</button></div></div>
    <div class="homecards">
      <div class="homecard"><span class="band-chip" style="--c:#ffc53d;--ci:#0f2440">Sparks · 6-8</span><h3>Dancing raisins</h3><p class="muted">You need: a clear glass, fizzy water, 6 raisins.</p><ol><li>Fill the glass with fizzy water.</li><li>Drop the raisins in and watch for a minute.</li><li>Ask: why do they go up and down?</li></ol><p class="hint">Gas bubbles stick to the raisins and lift them, then pop at the top.</p></div>
      <div class="homecard"><span class="band-chip" style="--c:#ff5a36;--ci:#fff">Builders · 9-11</span><h3>Human robot</h3><p class="muted">You need: paper, a pencil, a family member.</p><ol><li>Write a program to make someone walk to the kitchen: "2 steps forward, turn right".</li><li>They follow it exactly, even the mistakes.</li><li>Debug and run it again.</li></ol><p class="hint">This is sequencing and debugging, the core of coding.</p></div>
      <div class="homecard"><span class="band-chip" style="--c:#6a52d9;--ci:#fff">Inventors · 12-14</span><h3>Is the AI fair?</h3><p class="muted">You need: 20 photos of shoes from a shopping site.</p><ol><li>Sort them into "sports" and "formal".</li><li>Imagine an AI trained only on men's shoes. Which photos might it get wrong?</li><li>Write one rule to make the training data fairer.</li></ol><p class="hint">AI learns from data, so gaps in data become gaps in the AI.</p></div>
    </div>
  </div>
</section>

<section class="band bg-mint">
  <div class="wrap">
    <div class="head"><span class="kicker">Safety and privacy</span><h2>How we look after your child</h2></div>
    <div class="grid4">
      <div class="card"><h3>Verified adults</h3><p>Police verification and reference checks for every staff member and mentor.</p></div>
      <div class="card"><h3>Two-adult rule</h3><p>No adult is alone with a child out of sight. CCTV in every zone except washrooms.</p></div>
      <div class="card"><h3>Safe tools</h3><p>Age-rated tools, eye protection, fume extraction and first-aid-trained staff.</p></div>
      <div class="card"><h3>Your data, your say</h3><p>Nicknames only online, leaderboards off by default, photos only with your consent, and you can delete your account any time.</p></div>
    </div>
    <div class="faq" style="margin-top:34px">
      <details><summary>Where is the studio?</summary><p>We are finalising the flagship location and will announce it in January 2027. Register and we'll tell you first, along with pop-up dates near you.</p></details>
      <details><summary>My child has never done robotics or coding. Is that fine?</summary><p>Yes. Every band starts at Yellow level and needs no experience. We place each child after a free trial session.</p></details>
      <details><summary>Will this help with school marks?</summary><p>Our projects follow CBSE's Computational Thinking &amp; AI outcomes and the science children study, and CBSE board papers now include many competency-based questions. We don't promise marks; we build the thinking those questions test.</p></details>
      <details><summary>What if my child misses a session?</summary><p>Club members can make up a missed session in another slot in the same month, subject to space.</p></details>
      <details><summary>Can I stay during the session?</summary><p>Yes. The parent lounge looks into the studio. Sparks also have parent-and-child workshops at weekends.</p></details>
    </div>
    <div class="cta" style="margin-top:28px"><?= enquiry_cta('trial', 'Book a free trial session') ?><a class="btn" href="register.php">Register your family</a></div>
  </div>
</section>
<?php page_foot();
