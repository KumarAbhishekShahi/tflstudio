<?php
require __DIR__ . '/inc/bootstrap.php';
page_head('For schools · Leap Discovery Studio', 'schools', 'Deliver CBSE\'s Computational Thinking and AI curriculum for Classes 3-8 with trained facilitators, kits, reports and the School Cup.');
$checks = [
  'We have a teacher trained to teach Computational Thinking and AI.',
  'Classes 3-8 have a timetabled period for CT & AI this year.',
  'We have robotics or electronics kits for at least one class at a time.',
  'Our teachers have lesson plans mapped to the CBSE CT & AI outcomes.',
  'We can assess and report CT & AI progress to parents.',
  'Students take part in science or innovation competitions every year.',
  'We have a tinkering lab or maker space that is used every week.',
  'Students can test their own ideas, not only follow worksheets.',
];
?>
<section class="hero" style="background:#0f2a5c">
  <canvas class="stars" aria-hidden="true"></canvas>
  <div class="wrap hero-row">
    <div style="display:grid;gap:20px">
      <span class="kicker" style="color:#a9c7ff">For schools</span>
      <h1>CBSE's new CT &amp; AI curriculum, <span class="y">taught for you.</span></h1>
      <p class="lede" style="color:#c7d8f7">CBSE introduced Computational Thinking and AI for Classes 3-8 from the 2026-27 session. We bring trained facilitators, kits, lesson plans and reports to your school, or you bring your classes to our studio.</p>
      <div class="cta"><?= enquiry_cta('school', 'Book a free demo period') ?><a class="btn" href="#ready">Check your readiness</a></div>
      <div class="chips"><span>Classes 3-8</span><span>No lab to build</span><span>Reports for parents</span><span>School Cup</span></div>
    </div>
    <svg viewBox="0 0 440 340" class="scene" aria-hidden="true">
      <rect x="20" y="30" width="400" height="250" rx="22" fill="#183f80"/>
      <rect x="44" y="54" width="250" height="150" rx="10" fill="#0e9f7e"/>
      <g font-family="JetBrains Mono, monospace" font-weight="700" fill="#fff" font-size="15"><text x="62" y="86">CT &amp; AI · Class 5</text><text x="62" y="114" font-size="13" fill="#dcf5ea">1. Find the pattern</text><text x="62" y="136" font-size="13" fill="#dcf5ea">2. Write the steps</text><text x="62" y="158" font-size="13" fill="#dcf5ea">3. Test with a robot</text><text x="62" y="184" font-size="13" fill="#ffc53d">✓ Outcome met</text></g>
      <g class="float"><rect x="314" y="80" width="84" height="64" rx="14" fill="#f3f7ff"/><circle cx="338" cy="110" r="7" fill="#0f2440"/><circle cx="374" cy="110" r="7" fill="#0f2440"/><path d="M356 80 v-14" stroke="#f3f7ff" stroke-width="4"/><circle cx="356" cy="62" r="7" fill="#ff5a36" class="blink"/></g>
      <g><rect x="60" y="232" width="60" height="40" rx="8" fill="#ffc53d"/><rect x="140" y="232" width="60" height="40" rx="8" fill="#ffc53d"/><rect x="220" y="232" width="60" height="40" rx="8" fill="#ffc53d"/><rect x="300" y="232" width="60" height="40" rx="8" fill="#ffc53d"/></g>
      <g fill="#8a5a3c"><circle cx="90" cy="222" r="12"/><circle cx="170" cy="222" r="12" fill="#b9805a"/><circle cx="250" cy="222" r="12"/><circle cx="330" cy="222" r="12" fill="#b9805a"/></g>
      <rect x="0" y="296" width="440" height="18" rx="8" fill="#ffc53d"/>
    </svg>
  </div>
</section>

<section class="band bg-sky">
  <div class="wrap">
    <div class="head"><span class="kicker">What your school gets</span><h2>Eight reasons schools partner with us</h2></div>
    <div class="grid4">
      <?php foreach ([
        ['The curriculum, delivered', 'Weekly CT & AI lessons for Classes 3-8, mapped to CBSE learning outcomes and taught by our facilitators.'],
        ['No lab to build', 'We bring the kits and consumables. Classes 3-5 are unplugged-first, so you need very few devices.'],
        ['Teachers who grow', 'Your teachers shadow our facilitators and get a full training day, so the skills stay in your school.'],
        ['Reports that count', 'Term reports per student and per class, ready for parents, inspections and holistic progress cards.'],
        ['A visible showcase', 'A year-end student showcase that parents remember and prospective families talk about.'],
        ['The School Cup', 'Inter-school challenges on our online Arcade, with a public leaderboard for your school.'],
        ['Field trips that teach', 'Three-hour studio visits with worksheets linked to what classes are studying.'],
        ['Free Arcade for students', 'Every student can use the online Discovery Arcade at home, free, all year.'],
      ] as $i => [$t, $d]): ?>
        <div class="card"><span class="dot" style="width:40px;height:40px;font-size:16px"><?= $i + 1 ?></span><h3><?= h($t) ?></h3><p><?= h($d) ?></p></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="band bg-cloud">
  <div class="wrap">
    <div class="head"><span class="kicker">Class-by-class plan</span><h2>How we map to CBSE CT &amp; AI</h2><p class="lede">CBSE weaves computational thinking into maths, languages and EVS for Classes 3-5 through puzzles, games and stories, and adds foundational AI for Classes 6-8. Our lessons follow the same shape.</p></div>
    <div class="table-wrap"><table class="t">
      <thead><tr><th>Classes</th><th>CBSE focus</th><th>What students do with us</th><th>Devices needed</th></tr></thead>
      <tbody>
        <tr><td><b>3</b></td><td>Patterns, sequences, sorting through play</td><td>Pattern trains, sorting games, "human robot" instructions</td><td>None</td></tr>
        <tr><td><b>4</b></td><td>Algorithms in everyday tasks</td><td>Recipe algorithms, floor-robot routes, simple loops</td><td>1 floor robot per 6 students</td></tr>
        <tr><td><b>5</b></td><td>Decomposition and debugging</td><td>Break a problem into steps, find and fix bugs in paper programs</td><td>Shared tablets, optional</td></tr>
        <tr><td><b>6</b></td><td>Intro to AI: what it is and where we see it</td><td>Teach-the-AI sorting, spotting AI in daily life</td><td>1 device per 3 students</td></tr>
        <tr><td><b>7</b></td><td>Data and how machines learn</td><td>Train a picture classifier, test it on new examples</td><td>1 device per 2 students</td></tr>
        <tr><td><b>8</b></td><td>AI ethics and building with AI</td><td>Bias detectives, sensor projects, design a fair AI helper</td><td>1 device per 2 students</td></tr>
      </tbody>
    </table></div>
    <p class="fine">Our mapping follows the CBSE CT &amp; AI curriculum released on 1 April 2026. We adjust to your timetable and to the latest CBSE material. We are independent and not affiliated with CBSE.</p>
  </div>
</section>

<section class="band bg-sky" id="ready">
  <div class="wrap grid2" style="align-items:start">
    <div id="readiness">
      <div class="head" style="margin-bottom:18px"><span class="kicker">2-minute readiness check</span><h2>How ready is your school?</h2><p class="lede">Answer eight quick questions. Nothing is sent anywhere; the result appears instantly.</p></div>
      <div class="check-q">
        <?php foreach ($checks as $i => $q): ?>
          <div class="yn"><span><?= h($q) ?></span><span class="tog"><button type="button" data-v="1" aria-pressed="false">Yes</button><button type="button" data-v="0" aria-pressed="false">No</button></span></div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="panel" style="position:sticky;top:90px;display:grid;gap:14px;text-align:center">
      <b>Your CT &amp; AI readiness</b>
      <svg class="gauge" viewBox="0 0 220 130" role="img" aria-label="Readiness gauge">
        <path d="M20 115 A90 90 0 0 1 200 115" fill="none" stroke="#e4efff" stroke-width="22" stroke-linecap="round"/>
        <path id="gauge-arc" d="M20 115 A90 90 0 0 1 200 115" fill="none" stroke="#2f6fe0" stroke-width="22" stroke-linecap="round" stroke-dasharray="0 283"/>
        <text id="gauge-val" x="110" y="104" text-anchor="middle" font-family="Bricolage Grotesque, sans-serif" font-weight="800" font-size="44" fill="#14233d">--</text>
      </svg>
      <span class="hint" id="rec-progress"></span>
      <p id="rec" style="font-weight:700"></p>
      <div class="cta" style="justify-content:center"><?= enquiry_cta('school', 'Get a plan for my school') ?></div>
    </div>
  </div>
</section>

<section class="band bg-cloud">
  <div class="wrap">
    <div class="head"><span class="kicker">How a partnership starts</span><h2>From a free demo to a full programme</h2></div>
    <div class="flow">
      <div class="step"><div class="dot">1</div><h3>Free demo period</h3><p>We teach one class at no cost while your coordinator watches.</p></div>
      <div class="step"><div class="dot">2</div><h3>Pilot</h3><p>A short paid pilot with one or two sections, or a studio field trip.</p></div>
      <div class="step"><div class="dot">3</div><h3>Annual programme</h3><p>Lessons mapped to your timetable from July to April.</p></div>
      <div class="step"><div class="dot">4</div><h3>Reports &amp; showcase</h3><p>Term reports, a year-end showcase and School Cup results.</p></div>
    </div>
    <div class="grid2" style="margin-top:34px">
      <div style="display:grid;gap:12px">
        <div class="row-offer"><div><b>Field trip to the studio</b><span>3 hours: two stations and one build, with worksheets</span></div><span class="price">Rs 499<small>per student</small></span></div>
        <div class="row-offer"><div><b>In-school CT &amp; AI programme</b><span>Our facilitator teaches your periods, July to April, with kits and reports</span></div><span class="price">Rs 1,499<small>per student / year</small></span></div>
        <div class="row-offer"><div><b>Teacher training day</b><span>Hands-on CT, AI and tinkering-lab workshop with a starter kit</span></div><span class="price">Rs 1,999<small>per teacher</small></span></div>
        <div class="row-offer"><div><b>School Cup entry</b><span>Online inter-school challenge for any class size</span></div><span class="price">Free<small>Season 0, Dec 2026</small></span></div>
      </div>
      <div class="panel">
        <h3>Building your own lab vs. partnering with us</h3>
        <div class="table-wrap" style="margin-top:12px;border:0"><table class="t" style="min-width:420px">
          <thead><tr><th></th><th>On your own</th><th>With Leap</th></tr></thead>
          <tbody>
            <tr><td>Trained CT &amp; AI teacher</td><td>Hire or train</td><td>Included</td></tr>
            <tr><td>Kits and consumables</td><td>Buy and maintain</td><td>Included</td></tr>
            <tr><td>Lesson plans mapped to CBSE</td><td>Write your own</td><td>Included</td></tr>
            <tr><td>Assessment and reports</td><td>Design your own</td><td>Included</td></tr>
            <tr><td>Showcase and competitions</td><td>Organise yourself</td><td>Included</td></tr>
          </tbody>
        </table></div>
      </div>
    </div>
  </div>
</section>

<section class="band bg-night">
  <div class="wrap">
    <div class="head"><span class="kicker">For schools: now, December and 2027</span><h2>Book now for January pilots</h2></div>
    <div class="roadmap">
      <section class="rm rm-now" style="color:var(--ink)"><header><span class="rm-pill">Live now</span><h3>Oct-Nov 2026</h3></header><ul><li><b>Free demo periods</b><span>Booking for January 2027</span></li><li><b>Free Arcade for students</b><span>Share the link with parents today</span></li><li><b>Readiness check</b><span>On this page</span></li></ul></section>
      <section class="rm rm-dec" style="color:var(--ink)"><header><span class="rm-pill">By December 2026</span><h3>December 2026</h3></header><ul><li><b>School Cup, Season 0</b><span>Free online inter-school challenge</span></li><li><b>Teacher workshop pop-ups</b><span>Saturday CT &amp; AI sessions</span></li><li><b>Winter Camp</b><span>21-31 December</span></li></ul></section>
      <section class="rm rm-y27" style="color:var(--ink)"><header><span class="rm-pill">In 2027</span><h3>2027-28 session</h3></header><ul><li><b>January: pilots</b><span>In partner schools</span></li><li><b>February-June: agreements</b><span>Timetable mapping for 2027-28</span></li><li><b>April: studio field trips</b><span>Flagship studio opens</span></li><li><b>July: programme starts</b><span>In-school CT &amp; AI periods</span></li></ul></section>
    </div>
    <div class="cta" style="margin-top:28px"><?= enquiry_cta('school', 'Book a free demo period') ?><?= str_replace('btn hot', 'btn', enquiry_cta('teacher', 'Ask about teacher training')) ?></div>
  </div>
</section>
<?php page_foot();
