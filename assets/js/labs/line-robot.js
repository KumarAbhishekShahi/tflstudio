/* Line Robot (Builders, 9-11): sensing + if-then rules = a robot that follows a line.
   The two sensors really read the track drawn on the mat, pixel by pixel. */
import { THREE, C, G, V3, add, group, mat, room, canvasTex, label, bolt, lerp } from "./core.js";

export default function (stage, ui) {
  const { scene } = stage;
  room(scene, { zone: C.coral, sign: "BUILD ZONE", bench: [12.4, 8.6] });
  const HOME = { target: [0, 0.2, 0.4], r: 16.5, th: 0, ph: 0.62 };
  stage.view(HOME, true);

  const PX = 100, W = 10, D = 7, mt = canvasTex(W * PX, D * PX);
  add(scene, G.plane(W, D), mat(0xffffff, { map: mt.tex, rough: 0.9 }), [0, 0.012, 0], { rot: [-Math.PI / 2, 0, 0], cast: false });
  const flag = group(scene); add(flag, G.cyl(0.04, 0.04, 1.5), C.white, [0, 0.75, 0]); add(flag, G.box(0.7, 0.42, 0.04), C.coral, [0.36, 1.26, 0]); flag.visible = false;
  let img = null, pts = [], closedTrack = false;
  const TR = {
    s: { closed: false, p: [[-4.3, 2.2], [-2.8, 2.2], [-1.3, 1.2], [-0.2, -0.4], [1.2, -1.9], [2.8, -2.1], [4.2, -1.2]] },
    eight: { closed: true, fn: (t) => [4.0 * Math.cos(t), 2.7 * Math.sin(2 * t)] },
    twisty: { closed: true, p: [[-4.0, 0.2], [-3.2, -2.3], [-0.9, -2.6], [0.6, -1.2], [2.2, -2.5], [4.1, -1.3], [3.7, 1.5], [1.7, 2.6], [0.1, 1.2], [-2.2, 2.6]] },
  };
  function setTrack(k) {
    const t = TR[k]; closedTrack = t.closed; pts = [];
    if (t.fn) for (let i = 0; i < 600; i++) pts.push(t.fn((i / 600) * Math.PI * 2 + Math.PI / 2 + 0.5));
    else { const c = new THREE.CatmullRomCurve3(t.p.map(([x, z]) => new V3(x, 0, z)), t.closed, "centripetal"); c.getSpacedPoints(600).forEach((p) => pts.push([p.x, p.z])); if (t.closed) pts.pop(); }
    const c = mt.cx; c.fillStyle = "#f8fafc"; c.fillRect(0, 0, W * PX, D * PX);
    c.strokeStyle = "#dfe7f3"; c.lineWidth = 2; for (let x = 0; x <= W * PX; x += PX) { c.beginPath(); c.moveTo(x, 0); c.lineTo(x, D * PX); c.stroke(); } for (let y = 0; y <= D * PX; y += PX) { c.beginPath(); c.moveTo(0, y); c.lineTo(W * PX, y); c.stroke(); }
    const P = ([x, z]) => [(x + W / 2) * PX, (z + D / 2) * PX];
    c.strokeStyle = "#000"; c.lineWidth = 0.34 * PX; c.lineJoin = c.lineCap = "round"; c.beginPath(); pts.forEach((p, i) => { const [a, b] = P(p); i ? c.lineTo(a, b) : c.moveTo(a, b); }); if (t.closed) c.closePath(); c.stroke();
    img = c.getImageData(0, 0, W * PX, D * PX).data;
    // start marker (drawn after sampling so sensors ignore it)
    const [sx, sy] = P(pts[0]); c.fillStyle = "#0e9f7e"; c.beginPath(); c.arc(sx, sy, 30, 0, 7); c.fill(); c.fillStyle = "#fff"; c.font = "800 22px system-ui"; c.textAlign = "center"; c.fillText("GO", sx, sy + 8);
    mt.tex.needsUpdate = true;
    const e = pts[pts.length - 1]; flag.visible = !t.closed; flag.position.set(e[0], 0, e[1]);
  }
  const black = (x, z) => { const px = Math.round((x + W / 2) * PX), py = Math.round((z + D / 2) * PX); if (px < 0 || py < 0 || px >= W * PX || py >= D * PX) return false; return img[(py * W * PX + px) * 4] < 110; };

  /* robot */
  const rob = group(scene); bolt(rob, 0.62);
  const led = [0.26, -0.26].map((x) => add(rob, G.sph(0.075, 12), new THREE.MeshBasicMaterial({ color: 0x2fb344 }), [x, 0.07, 0.47], { cast: false, receive: false }));
  const ACT = { F: "Go forward", L: "Turn left", R: "Turn right", S: "Stop" };
  let rules = ["F", "F", "F", "S"], speed = 2, S = null, running = false, runs = 0, acc = 0, ride = false;
  const K = { tv: 0.8, turn: 2.4 }, VEL = (s) => 0.9 + s * 0.55;
  function reset() { const a = pts[0], b = pts[4]; S = { x: a[0], z: a[1], a: Math.atan2(b[1] - a[1], b[0] - a[0]), prog: 0, t: 0, stuck: 0, seen: 0, st: 0, end: null }; pose(); }
  function pose() { rob.position.set(S.x, 0.02, S.z); rob.rotation.y = Math.PI / 2 - S.a; }
  function step(dt) {
    const fx = Math.cos(S.a), fz = Math.sin(S.a), lx = fz, lz = -fx;
    const L = black(S.x + fx * 0.45 + lx * 0.26, S.z + fz * 0.45 + lz * 0.26), R = black(S.x + fx * 0.45 - lx * 0.26, S.z + fz * 0.45 - lz * 0.26);
    const st = (L ? 1 : 0) + (R ? 2 : 0), act = rules[st], V = VEL(speed); S.st = st; if (st === 1 || st === 2) S.seen = st;
    let v = 0, w = 0; if (act === "F") v = V; else if (act === "L") { v = V * K.tv; w = -K.turn; } else if (act === "R") { v = V * K.tv; w = K.turn; }
    S.a += w * dt; S.x += Math.cos(S.a) * v * dt; S.z += Math.sin(S.a) * v * dt; S.t += dt;
    // progress along the track: look only a little ahead so crossings do not confuse it
    const N = pts.length; let best = 1e9, bi = S.prog;
    for (let k = -4; k <= 30; k++) { const i = S.prog + k; if (i < 0 || (!closedTrack && i >= N)) continue; const p = pts[i % N], d = (p[0] - S.x) ** 2 + (p[1] - S.z) ** 2; if (d < best) { best = d; bi = i; } }
    if (bi > S.prog) { S.prog = bi; S.stuck = 0; } else S.stuck += dt;
    if (best > 0.75) S.end = "lost"; else if (S.stuck > 3.5) S.end = "stuck"; else if (S.t > 90) S.end = "stuck";
    else if (closedTrack ? S.prog >= N : S.prog >= N - 6) S.end = "done";
  }
  const names = ["both sensors on white", "LEFT sensor on the black line", "RIGHT sensor on the black line", "both sensors on black"];
  function finish() {
    running = false; go.textContent = "Run Bolt"; lock(false);
    const m = ui.mission, time = S.t;
    if (S.end === "done") {
      ui.sfx.ding();
      if (m < 2) ui.win({ stars: runs <= 2 ? 3 : runs <= 4 ? 2 : 1, note: `Lap time ${time.toFixed(1)} s.` });
      else if (time <= 15) ui.win({ stars: time <= 12 ? 3 : 2, note: `Lap time ${time.toFixed(1)} s. ${time <= 12 ? "Blazing!" : "Under 12 s earns three stars."}` });
      else { ui.oops(`Lap complete in ${time.toFixed(1)} s, but the target is 15 s. Turn the speed up.`); }
      return;
    }
    ui.sfx.buzz();
    if (S.end === "stuck") ui.oops(S.st === 3 && rules[3] === "S" ? "Bolt stopped at the crossing: both sensors see black and your rule says Stop. What should Bolt do when it meets a crossing?" : `Bolt is stuck with ${names[S.st]}. Check the rule for that.`);
    else if (S.seen && rules[S.seen] !== (S.seen === 1 ? "L" : "R")) ui.oops(`Bolt's ${S.seen === 1 ? "LEFT" : "RIGHT"} sensor saw the line, but the rule said "${ACT[rules[S.seen]]}". If the line is on the ${S.seen === 1 ? "left" : "right"}, which way should Bolt steer?`);
    else ui.oops(m === 2 ? "Too fast! Bolt flew off a bend before it could turn. Ease the speed down a notch." : "Bolt lost the line. Look at which rule was active just before it left.");
  }
  stage.onTick((dt) => {
    if (running) { acc += dt; while (acc >= 1 / 120 && !S.end) { step(1 / 120); acc -= 1 / 120; } pose(); if (S.end) finish(); }
    const fx = Math.cos(S.a), fz = Math.sin(S.a);
    led[0].material.color.set(S.st & 1 ? 0xff3b30 : 0x2fb344); led[1].material.color.set(S.st & 2 ? 0xff3b30 : 0x2fb344);
    if (running) { ui.hud(`Sensors: <b>${names[S.st]}</b> → ${ACT[rules[S.st]]} · ${S.t.toFixed(1)} s`); ui.panel.querySelectorAll(".lr-rule").forEach((r, i) => r.classList.toggle("now", i === S.st)); }
    if (ride) { camT.set(S.x - fx * 3.2, 2.3, S.z - fz * 3.2); camL.set(S.x + fx * 2.2, 0.1, S.z + fz * 2.2); }
  });
  const camT = new V3(), camL = new V3(), camLs = new V3();
  function setRide(v) { ride = v; stage.orb.override = v ? (cam, dt) => { cam.position.lerp(camT, Math.min(1, dt * 5)); camLs.lerp(camL, Math.min(1, dt * 6)); cam.lookAt(camLs); } : null; rideBtn.setAttribute("aria-pressed", v); rideBtn.textContent = v ? "Back to bench view" : "Ride on Bolt (robot-eye view)"; }

  const dot = (b) => `<i class="lr-dot${b ? " k" : ""}"></i>`;
  ui.panel.innerHTML = `
    <span class="lab-cap">Bolt's program: IF the sensors see… THEN…</span>
    <div class="lr-rules">${[0, 1, 2, 3].map((i) => `<label class="lr-rule"><span class="lr-eyes" title="${names[i]}">${dot(i & 1)}${dot(i & 2)}</span><span class="lr-if">${["both white", "left black", "right black", "both black"][i]}</span><select data-r="${i}" aria-label="When ${names[i]}">${Object.entries(ACT).map(([k, v]) => `<option value="${k}">${v}</option>`).join("")}</select></label>`).join("")}</div>
    <div class="lab-row" id="lr-speed" hidden><label>Speed <b id="lr-sv">2</b><input type="range" min="1" max="5" step="1" value="2" id="lr-s"></label></div>
    <button type="button" class="lab-btn go" id="lr-go">Run Bolt</button>
    <button type="button" class="lab-btn" id="lr-ride" aria-pressed="false">Ride on Bolt (robot-eye view)</button>`;
  const go = ui.panel.querySelector("#lr-go"), rideBtn = ui.panel.querySelector("#lr-ride"), sels = [...ui.panel.querySelectorAll("select")];
  const lock = (v) => sels.forEach((s) => (s.disabled = v));
  const sync = () => sels.forEach((s, i) => (s.value = rules[i]));
  sels.forEach((s) => (s.onchange = () => { rules[+s.dataset.r] = s.value; ui.sfx.click(); }));
  ui.panel.querySelector("#lr-s").oninput = (e) => { speed = +e.target.value; ui.panel.querySelector("#lr-sv").textContent = speed; };
  go.onclick = () => { if (running) { running = false; go.textContent = "Run Bolt"; lock(false); reset(); return; } reset(); runs++; acc = 0; running = true; go.textContent = "Stop and reset"; lock(true); ui.sfx.whoosh(); };
  rideBtn.onclick = () => setRide(!ride);
  function begin(track, withSpeed) {
    running = false; runs = 0; setTrack(track); reset(); setRide(false); stage.view(HOME); lock(false); sync(); go.textContent = "Run Bolt";
    ui.panel.querySelector("#lr-speed").hidden = !withSpeed; if (!withSpeed) speed = 2; else { speed = 1; ui.panel.querySelector("#lr-s").value = 1; ui.panel.querySelector("#lr-sv").textContent = 1; }
    ui.hud("Green light = sensor sees white · Red light = sensor sees the black line");
  }
  /* test hook: run a whole lap instantly */
  stage.dbg = { K, sim(r, sp, track) { if (track) setTrack(track); rules = r.slice(); speed = sp; sync(); reset(); while (!S.end) step(1 / 120); pose(); return { end: S.end, t: +S.t.toFixed(2), st: S.st }; }, finish: () => finish(), run: () => runs++ };

  return {
    missions: [
      { title: "Follow the bend", goal: "Bolt drives straight off the track at the first bend. Fix its rules so it follows the black line to the flag.", hint: "If the LEFT sensor sees black, the line is on Bolt's left, so Bolt should turn left. Do the same for the right.",
        start: () => { rules = ["F", "F", "F", "S"]; begin("s"); },
        fact: "A robot follows a line with just two rules: steer towards whichever sensor sees the line. Sense, decide, act, repeat." },
      { title: "Figure of eight", goal: "This track crosses itself. Get Bolt all the way round the figure of eight and back to GO.", hint: "At the crossing both sensors see black at once. Bolt should just keep going forward.",
        start: () => begin("eight"),
        fact: "Engineers test for special cases. A rule that works on a simple track can fail the first time something unexpected, like a crossing, shows up." },
      { title: "Speed lap", goal: "Finish a lap of the twisty track in under 15 seconds. Too slow misses the target, too fast and Bolt flies off the bends.", hint: "Raise the speed one step at a time and watch which bend causes trouble.",
        start: () => begin("twisty", true),
        fact: "Faster is not always better. Engineers tune speed against control, a trade-off found in every real robot and self-driving car." },
    ],
    dispose() {},
  };
}
