<?php
/* Inline illustrations (hand-drawn SVG, no external images). */

function art_scene(): string { return <<<'SVG'
<svg class="scene" viewBox="0 0 520 440" role="img" aria-label="Illustration of a workbench with a robot, gears, a bubbling flask, a lightbulb, a rocket and a child building">
  <rect x="20" y="20" width="480" height="300" rx="22" fill="#183559" stroke="#2c4c78" stroke-width="2"/>
  <g stroke="#2c4c78" stroke-width="1"><path d="M20 80 H500 M20 140 H500 M20 200 H500 M20 260 H500 M80 20 V320 M140 20 V320 M200 20 V320 M260 20 V320 M320 20 V320 M380 20 V320 M440 20 V320"/></g>
  <g class="rocket"><path d="M410 70 q22 26 0 78 h-20 q-22 -52 0 -78 z" fill="#f3f7ff"/><circle cx="400" cy="100" r="8" fill="#2f6fe0"/><path d="M390 148 l-14 18 l18 -6 z M410 148 l14 18 l-18 -6 z" fill="#ff5a36"/><path d="M394 150 q6 22 12 0 z" fill="#ffc53d"/></g>
  <g font-family="JetBrains Mono, monospace" font-weight="700" font-size="15">
    <g class="float"><rect x="48" y="44" width="92" height="34" rx="10" fill="#0e9f7e"/><text x="94" y="66" text-anchor="middle" fill="#fff">if → then</text></g>
    <g class="float f2"><rect x="212" y="40" width="80" height="34" rx="10" fill="#6a52d9"/><text x="252" y="62" text-anchor="middle" fill="#fff">V = IR</text></g>
    <g class="float f3"><rect x="56" y="232" width="94" height="34" rx="10" fill="#2f6fe0"/><text x="103" y="254" text-anchor="middle" fill="#fff">repeat 4</text></g>
  </g>
  <g class="gear g1"><circle cx="300" cy="190" r="34" fill="#ffc53d"/><g fill="#ffc53d"><rect x="294" y="146" width="12" height="14" rx="2"/><rect x="294" y="220" width="12" height="14" rx="2"/><rect x="256" y="184" width="14" height="12" rx="2"/><rect x="330" y="184" width="14" height="12" rx="2"/><rect x="266" y="156" width="12" height="12" rx="2" transform="rotate(45 272 162)"/><rect x="322" y="212" width="12" height="12" rx="2" transform="rotate(45 328 218)"/><rect x="322" y="156" width="12" height="12" rx="2" transform="rotate(45 328 162)"/><rect x="266" y="212" width="12" height="12" rx="2" transform="rotate(45 272 218)"/></g><circle cx="300" cy="190" r="12" fill="#183559"/></g>
  <g class="gear g2"><circle cx="356" cy="246" r="22" fill="#ff5a36"/><g fill="#ff5a36"><rect x="351" y="216" width="10" height="10" rx="2"/><rect x="351" y="266" width="10" height="10" rx="2"/><rect x="326" y="241" width="10" height="10" rx="2"/><rect x="376" y="241" width="10" height="10" rx="2"/></g><circle cx="356" cy="246" r="8" fill="#183559"/></g>
  <rect x="0" y="330" width="520" height="22" rx="8" fill="#ffc53d"/><rect x="30" y="352" width="18" height="80" fill="#c98a00"/><rect x="472" y="352" width="18" height="80" fill="#c98a00"/>
  <g><path d="M70 250 v34 l-26 40 q-4 8 6 8 h64 q10 0 6 -8 l-26 -40 v-34 z" fill="#dcf5ea" stroke="#f3f7ff" stroke-width="3"/><path d="M52 312 h60 l10 16 q2 4 -4 4 h-72 q-6 0 -4 -4 z" fill="#0e9f7e"/><circle class="bub" cx="78" cy="306" r="4" fill="#fff"/><circle class="bub b2" cx="88" cy="310" r="3" fill="#fff"/><circle class="bub b3" cx="72" cy="312" r="3" fill="#fff"/></g>
  <g><circle cx="168" cy="282" r="22" fill="#ffc53d" class="blink"/><rect x="158" y="302" width="20" height="16" rx="3" fill="#b8c7e0"/><path d="M150 318 h36 v12 h-36 z" fill="#2c4c78"/><path d="M186 324 h40" stroke="#f3f7ff" stroke-width="3"/></g>
  <g><rect x="226" y="262" width="92" height="66" rx="14" fill="#f3f7ff"/><rect x="238" y="206" width="68" height="52" rx="14" fill="#f3f7ff"/><circle cx="258" cy="230" r="8" fill="#0f2440"/><circle cx="286" cy="230" r="8" fill="#0f2440"/><circle cx="260" cy="228" r="3" fill="#fff"/><circle cx="288" cy="228" r="3" fill="#fff"/><path d="M262 246 q10 7 20 0" stroke="#0f2440" stroke-width="3" fill="none" stroke-linecap="round"/><path d="M272 206 v-16" stroke="#f3f7ff" stroke-width="4"/><circle cx="272" cy="186" r="7" fill="#ff5a36" class="blink"/><rect x="244" y="276" width="56" height="26" rx="6" fill="#2f6fe0"/><circle cx="256" cy="289" r="4" fill="#ffc53d" class="blink"/><circle cx="272" cy="289" r="4" fill="#0e9f7e"/><circle cx="288" cy="289" r="4" fill="#ff5a36"/><rect class="arm" x="316" y="272" width="40" height="12" rx="6" fill="#f3f7ff"/><rect x="190" y="272" width="38" height="12" rx="6" fill="#f3f7ff"/></g>
  <g><circle cx="430" cy="252" r="20" fill="#b9805a"/><path d="M410 248 q20 -30 40 0 q-6 -16 -20 -16 q-14 0 -20 16z" fill="#2a1d14"/><path d="M402 330 q0 -54 28 -54 q28 0 28 54 z" fill="#0e9f7e"/><rect x="380" y="292" width="34" height="10" rx="5" fill="#0e9f7e" transform="rotate(-18 396 297)"/></g>
</svg>
SVG; }

/* Door art for the four audiences */
function art_door(string $k): string {
    switch ($k) {
        case 'kids': return '<svg class="art" viewBox="0 0 240 120" aria-hidden="true"><rect x="70" y="30" width="100" height="70" rx="16" fill="#6a52d9"/><rect x="88" y="44" width="64" height="34" rx="8" fill="#0f2440"/><circle cx="105" cy="61" r="6" fill="#ffc53d"/><circle cx="135" cy="61" r="6" fill="#ffc53d"/><path d="M120 30 v-14" stroke="#6a52d9" stroke-width="5"/><circle cx="120" cy="12" r="7" fill="#ff5a36" class="blink"/><circle cx="92" cy="104" r="9" fill="#0f2440"/><circle cx="148" cy="104" r="9" fill="#0f2440"/><path d="M28 70 l10 -20 l10 20 l-20 -12 h20 z" fill="#ffc53d" class="float"/><path d="M196 46 l7 -14 l7 14 l-14 -9 h14 z" fill="#ff5a36" class="float f2"/></svg>';
        case 'parents': return '<svg class="art" viewBox="0 0 240 120" aria-hidden="true"><circle cx="90" cy="44" r="18" fill="#b9805a"/><path d="M60 118 q0 -52 30 -52 q30 0 30 52z" fill="#0e9f7e"/><circle cx="150" cy="62" r="13" fill="#8a5a3c"/><path d="M128 118 q0 -38 22 -38 q22 0 22 38z" fill="#ff5a36"/><path d="M112 96 q20 -14 30 -4" stroke="#0f2440" stroke-width="4" fill="none" stroke-linecap="round"/><path d="M180 30 q8 -10 16 0 q8 -10 16 0 q0 12 -16 22 q-16 -10 -16 -22z" fill="#ff5a36" class="pulse"/></svg>';
        case 'schools': return '<svg class="art" viewBox="0 0 240 120" aria-hidden="true"><path d="M50 50 L120 18 L190 50 Z" fill="#2f6fe0"/><rect x="60" y="50" width="120" height="58" fill="#fff" stroke="#2f6fe0" stroke-width="4"/><rect x="108" y="78" width="24" height="30" fill="#2f6fe0"/><rect x="74" y="62" width="20" height="16" fill="#ffc53d"/><rect x="146" y="62" width="20" height="16" fill="#ffc53d"/><circle cx="120" cy="38" r="7" fill="#ffc53d"/><path d="M200 70 h22 M211 59 v22" stroke="#0e9f7e" stroke-width="5" stroke-linecap="round"/><path d="M14 84 l12 -12 l12 12" stroke="#6a52d9" stroke-width="5" fill="none" stroke-linecap="round"/></svg>';
        default: return '<svg class="art" viewBox="0 0 240 120" aria-hidden="true"><path d="M60 100 q-10 -40 30 -50 q-4 -26 30 -30 q34 4 30 30 q40 10 30 50z" fill="#0f2440" opacity=".12"/><path d="M120 22 v76" stroke="#0f2440" stroke-width="5"/><path d="M120 50 q-30 -6 -40 -30 q30 0 40 30z" fill="#0e9f7e"/><path d="M120 66 q30 -6 40 -30 q-30 0 -40 30z" fill="#0e9f7e"/><rect x="78" y="96" width="84" height="18" rx="6" fill="#0f2440"/><circle cx="56" cy="40" r="12" fill="#fff" stroke="#0f2440" stroke-width="3"/><text x="56" y="45" text-anchor="middle" font-family="Bricolage Grotesque, sans-serif" font-weight="800" font-size="14" fill="#0f2440">₹</text><circle cx="186" cy="30" r="10" fill="#fff" stroke="#0f2440" stroke-width="3" class="float"/></svg>';
    }
}

/* Thumbnails for arcade cards */
function art_game(string $id): string {
    $m = [
        'sink-float' => '<svg viewBox="0 0 100 100"><rect x="10" y="40" width="80" height="50" rx="10" fill="#7fb6f5"/><rect x="10" y="40" width="80" height="10" fill="#b8d8ff"/><circle cx="35" cy="44" r="9" fill="#ff5a36"/><rect x="58" y="72" width="16" height="12" rx="3" fill="#4b5a76"/></svg>',
        'pattern-train' => '<svg viewBox="0 0 100 100"><rect x="6" y="40" width="22" height="22" rx="5" fill="#ff5a36"/><circle cx="45" cy="51" r="11" fill="#2f6fe0"/><rect x="62" y="40" width="22" height="22" rx="5" fill="#ff5a36"/><circle cx="17" cy="70" r="5" fill="#0f2440"/><circle cx="73" cy="70" r="5" fill="#0f2440"/><text x="92" y="58" font-size="20" font-weight="800" fill="#6a52d9">?</text></svg>',
        'living-sort' => '<svg viewBox="0 0 100 100"><path d="M30 80 v-30" stroke="#0e9f7e" stroke-width="5"/><path d="M30 55 q-18 -4 -18 -22 q18 2 18 22z" fill="#0e9f7e"/><path d="M30 60 q18 -4 18 -22 q-18 2 -18 22z" fill="#0e9f7e"/><rect x="58" y="44" width="30" height="36" rx="6" fill="#4b5a76"/><circle cx="73" cy="56" r="5" fill="#ffc53d"/></svg>',
        'robot-path' => '<svg viewBox="0 0 100 100"><rect x="22" y="30" width="56" height="44" rx="12" fill="#0f2440"/><circle cx="40" cy="50" r="6" fill="#ffc53d"/><circle cx="60" cy="50" r="6" fill="#ffc53d"/><path d="M50 30 v-12" stroke="#0f2440" stroke-width="4"/><circle cx="50" cy="14" r="5" fill="#ff5a36"/><path d="M14 88 h20 l-6 -5 M34 88 l-6 5" stroke="#ff5a36" stroke-width="4" fill="none"/></svg>',
        'teach-ai' => '<svg viewBox="0 0 100 100"><ellipse cx="38" cy="58" rx="20" ry="26" fill="#f5b700" transform="rotate(-20 38 58)"/><ellipse cx="68" cy="52" rx="16" ry="21" fill="#7cc24a" transform="rotate(20 68 52)"/><path d="M38 32 q4 -8 10 -8" stroke="#0e9f7e" stroke-width="4" fill="none"/></svg>',
        'quiz-builders' => '<svg viewBox="0 0 100 100"><circle cx="50" cy="50" r="34" fill="#ff5a36"/><text x="50" y="64" text-anchor="middle" font-size="42" font-weight="800" fill="#fff" font-family="Bricolage Grotesque, sans-serif">?</text></svg>',
        'logic-gates' => '<svg viewBox="0 0 100 100"><path d="M20 30 h24 a20 20 0 0 1 0 40 h-24z" fill="#6a52d9"/><path d="M6 40 h14 M6 60 h14 M64 50 h16" stroke="#0f2440" stroke-width="4"/><circle cx="88" cy="50" r="8" fill="#ffc53d"/></svg>',
        'binary-lock' => '<svg viewBox="0 0 100 100"><rect x="22" y="44" width="56" height="44" rx="8" fill="#0f2440"/><path d="M34 44 v-10 a16 16 0 0 1 32 0 v10" stroke="#0f2440" stroke-width="7" fill="none"/><text x="50" y="72" text-anchor="middle" font-size="16" font-weight="800" fill="#ffc53d" font-family="JetBrains Mono, monospace">1011</text></svg>',
        'rocket-launch' => '<svg viewBox="0 0 100 100"><path d="M10 86 q40 -80 78 -60" stroke="#6a52d9" stroke-width="3" stroke-dasharray="5 5" fill="none"/><path d="M70 16 q14 6 8 22 l-10 0 q-10 -14 2 -22z" fill="#ff5a36"/><rect x="72" y="84" width="22" height="6" rx="3" fill="#0e9f7e"/></svg>',
        'quiz-inventors' => '<svg viewBox="0 0 100 100"><circle cx="50" cy="50" r="34" fill="#6a52d9"/><path d="M38 42 q12 -12 24 0 M38 58 q12 12 24 0" stroke="#ffc53d" stroke-width="5" fill="none"/><circle cx="50" cy="50" r="5" fill="#fff"/></svg>',
    ];
    return $m[$id] ?? '';
}

function art_stamp(string $color = '#6a52d9'): string {
    return '<svg viewBox="0 0 60 60" aria-hidden="true"><circle cx="30" cy="30" r="26" fill="none" stroke="' . $color . '" stroke-width="4" stroke-dasharray="4 3"/><path d="M30 14 l4.7 10 10.8 1.2 -8 7.3 2.3 10.7 -9.8 -5.6 -9.8 5.6 2.3 -10.7 -8 -7.3 10.8 -1.2z" fill="' . $color . '"/></svg>';
}

function art_loop(): string { return <<<'SVG'
<svg viewBox="0 0 400 320" role="img" aria-label="Diagram: a loop of wonder, build, test and fix, show and share">
  <circle cx="200" cy="160" r="110" fill="none" stroke="#2c4c78" stroke-width="14"/>
  <g class="orbit"><circle cx="200" cy="50" r="9" fill="#ffc53d"/></g>
  <g font-family="Bricolage Grotesque, sans-serif" font-weight="700" font-size="18" text-anchor="middle">
    <circle cx="200" cy="50" r="40" fill="#ffc53d"/><text x="200" y="56" fill="#0f2440">Wonder</text>
    <circle cx="310" cy="160" r="40" fill="#ff5a36"/><text x="310" y="166" fill="#fff">Build</text>
    <circle cx="200" cy="270" r="40" fill="#0e9f7e"/><text x="200" y="266" fill="#fff">Test</text><text x="200" y="286" fill="#fff" font-size="15">&amp; fix</text>
    <circle cx="90" cy="160" r="40" fill="#2f6fe0"/><text x="90" y="166" fill="#fff">Show</text>
  </g>
  <g font-family="Atkinson Hyperlegible, sans-serif" font-size="14" fill="#b8c7e0" text-anchor="middle"><text x="200" y="150">Every session</text><text x="200" y="170">goes round once</text></g>
</svg>
SVG; }

function art_linear(): string { return <<<'SVG'
<svg viewBox="0 0 400 230" role="img" aria-label="Diagram: read, memorise, write the exam, forget">
  <defs><marker id="ah" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="7" markerHeight="7" orient="auto"><path d="M0 0 L10 5 L0 10 z" fill="#8a96ad"/></marker></defs>
  <g font-family="Atkinson Hyperlegible, sans-serif" font-size="16" font-weight="700">
    <rect x="10" y="40" width="160" height="44" rx="12" fill="#e4efff"/><text x="90" y="68" text-anchor="middle" fill="#14233d">Read the chapter</text>
    <rect x="230" y="40" width="160" height="44" rx="12" fill="#e4efff"/><text x="310" y="68" text-anchor="middle" fill="#14233d">Memorise</text>
    <rect x="10" y="150" width="160" height="44" rx="12" fill="#e4efff"/><text x="90" y="178" text-anchor="middle" fill="#14233d">Write the exam</text>
    <rect x="230" y="150" width="160" height="44" rx="12" fill="#f1f3f7" stroke="#c9d6ea" stroke-dasharray="6 5"/><text x="310" y="178" text-anchor="middle" fill="#8a96ad">Forget</text>
  </g>
  <g stroke="#8a96ad" stroke-width="3" fill="none" marker-end="url(#ah)"><path d="M172 62 H224"/><path d="M310 88 Q310 120 180 150"/><path d="M172 172 H224"/></g>
</svg>
SVG; }

/* Thumbnails for the 3D Discovery Labs */
function art_lab(string $id): string {
    $m = [
        'shadow-theatre' => '<svg viewBox="0 0 100 100" aria-hidden="true"><rect x="60" y="14" width="30" height="72" rx="4" fill="#fffdf5" stroke="#b98a52" stroke-width="4"/><path d="M14 56 L62 26 L62 80 Z" fill="#ffc53d" opacity=".45"/><rect x="6" y="50" width="18" height="12" rx="4" fill="#ff5a36"/><circle cx="42" cy="54" r="8" fill="#26324a"/><path d="M38 47 v-11 M45 47 v-12" stroke="#26324a" stroke-width="4" stroke-linecap="round"/><ellipse cx="75" cy="54" rx="9" ry="14" fill="#26324a" opacity=".8"/><path d="M71 40 v-16 M79 40 v-18" stroke="#26324a" stroke-width="5" stroke-linecap="round" opacity=".8"/></svg>',
        'marble-run' => '<svg viewBox="0 0 100 100" aria-hidden="true"><rect x="8" y="58" width="16" height="12" fill="#ff5a36"/><rect x="8" y="46" width="16" height="12" fill="#ffc53d"/><rect x="8" y="34" width="16" height="12" fill="#2f6fe0"/><path d="M10 32 L56 68 H92" fill="none" stroke="#b98a52" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/><rect x="8" y="70" width="84" height="6" rx="3" fill="#c9d6ea"/><circle cx="30" cy="38" r="8" fill="#6a52d9"/><circle cx="27" cy="35" r="2.5" fill="#fff"/><path d="M80 44 a8 8 0 0 1 16 0 z" fill="#ffc53d"/><path d="M88 44 v8" stroke="#b98a52" stroke-width="3"/></svg>',
        'circuit-bench' => '<svg viewBox="0 0 100 100" aria-hidden="true"><rect x="8" y="20" width="84" height="64" rx="10" fill="#1f7a5c"/><rect x="18" y="52" width="26" height="16" rx="5" fill="#ff5a36"/><rect x="40" y="56" width="6" height="8" fill="#ffc53d"/><circle cx="68" cy="42" r="13" fill="#fff3b0"/><circle cx="68" cy="42" r="19" fill="#ffc53d" opacity=".3"/><rect x="62" y="54" width="12" height="9" fill="#cfd8e6"/><path d="M22 52 V34 H56 M74 62 V74 H32 V68" fill="none" stroke="#ffc53d" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/></svg>',
        'line-robot' => '<svg viewBox="0 0 100 100" aria-hidden="true"><rect x="6" y="16" width="88" height="70" rx="10" fill="#fff" stroke="#c9d6ea" stroke-width="2"/><path d="M14 70 C34 70 30 34 52 34 S72 64 90 58" fill="none" stroke="#111" stroke-width="7" stroke-linecap="round"/><rect x="38" y="24" width="26" height="20" rx="6" fill="#f3f7ff" stroke="#0f2440" stroke-width="3"/><circle cx="46" cy="33" r="2.6" fill="#0f2440"/><circle cx="56" cy="33" r="2.6" fill="#0f2440"/><circle cx="45" cy="48" r="3" fill="#2fb344"/><circle cx="57" cy="48" r="3" fill="#ff3b30"/><path d="M51 24 v-7" stroke="#6a52d9" stroke-width="3"/><circle cx="51" cy="15" r="3.5" fill="#ff5a36"/></svg>',
        'robot-arm' => '<svg viewBox="0 0 100 100" aria-hidden="true"><rect x="6" y="80" width="88" height="6" rx="3" fill="#c9d6ea"/><path d="M16 80 h28 l-4 -12 h-20 z" fill="#0f2440"/><path d="M30 68 L44 30" stroke="#ff5a36" stroke-width="10" stroke-linecap="round"/><path d="M44 30 L74 44" stroke="#6a52d9" stroke-width="8" stroke-linecap="round"/><circle cx="44" cy="30" r="7" fill="#ffc53d"/><circle cx="30" cy="68" r="7" fill="#ffc53d"/><path d="M72 40 l10 6 M70 50 l10 2" stroke="#4b5a76" stroke-width="4" stroke-linecap="round"/><rect x="70" y="64" width="16" height="16" rx="3" fill="#2f6fe0"/></svg>',
        'ai-sorter' => '<svg viewBox="0 0 100 100" aria-hidden="true"><rect x="6" y="60" width="88" height="12" rx="6" fill="#25324b"/><rect x="42" y="18" width="6" height="42" fill="#0f2440"/><rect x="30" y="14" width="30" height="14" rx="5" fill="#0f2440"/><circle cx="45" cy="30" r="5" fill="#5ec8ff"/><path d="M45 34 L32 58 H58 Z" fill="#5ec8ff" opacity=".3"/><ellipse cx="20" cy="51" rx="10" ry="8" fill="#4c9a2a"/><ellipse cx="45" cy="50" rx="11" ry="9" fill="#ffb11b"/><ellipse cx="76" cy="52" rx="8" ry="7" fill="#d6a51f"/><path d="M66 82 l5 5 l9 -11" fill="none" stroke="#0e9f7e" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></svg>',
    ];
    return $m[$id] ?? '';
}
