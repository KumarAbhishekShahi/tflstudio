/* Marble Run (Sparks, 6-8): higher ramp = more energy = faster marble.
   Stack blocks under the ramp, release the marble and watch real ramp, friction and jump physics. */
import { THREE, C, G, add, group, mat, room, canvasTex, label, lerp } from "./core.js";

export default function (stage, ui) {
  const { scene } = stage;
  room(scene, { zone: C.teal, sign: "DISCOVER ZONE" });
  const HOME = { target: [-0.1, 1.2, 0], r: 17, th: 0.12, ph: 1.2 };
  stage.view(HOME, true);

  const g = 9.8, TY = 1.0, X0 = -2.2, RUN = 2.4, BH = 0.45, R = 0.16, MU = 0.3;
  const BLOCKS = [C.coral, C.yellow, C.blue, C.violet, C.teal, C.coral];
  let rig = null, ramps = null, cfg = null, n = 2, balls = [], running = false, tries = 0, guess = null;

  function ballMat(a, b) {
    const t = canvasTex(64, 64); t.cx.fillStyle = a; t.cx.fillRect(0, 0, 64, 64); t.cx.fillStyle = b; t.cx.fillRect(0, 0, 32, 32); t.cx.fillRect(32, 32, 32, 32); t.tex.needsUpdate = true;
    return mat(0xffffff, { map: t.tex, rough: 0.25, metal: 0.1 });
  }
  function build(c) {
    if (rig) { scene.remove(rig); } rig = group(scene); cfg = c; balls = [];
    const depth = c.lanes.length > 1 ? 1.7 : 0.7, len = c.xe - X0;
    add(rig, G.box(len, 0.1, depth), mat(c.mu ? 0x2f9e6b : 0x7fb6f5, { rough: c.mu ? 1 : 0.2 }), [X0 + len / 2, TY - 0.05, 0]);
    for (const z of [-depth / 2, depth / 2]) add(rig, G.box(len, 0.14, 0.05), C.white, [X0 + len / 2, TY + 0.04, z]);
    for (let x = X0 + 0.3; x < c.xe; x += 1.5) add(rig, G.box(0.22, TY - 0.1, depth * 0.7), 0x8fa0bd, [x, (TY - 0.1) / 2, 0]);
    add(rig, G.box(0.6, TY, depth), 0x8fa0bd, [X0 - RUN, TY / 2, 0]);
    if (c.bell) {
      add(rig, G.box(c.bell[1] - c.bell[0], 0.012, depth), mat(C.yellow, { emissive: C.yellow, ei: 0.25 }), [(c.bell[0] + c.bell[1]) / 2, TY + 0.007, 0], { cast: false });
      const bx = (c.bell[0] + c.bell[1]) / 2; add(rig, G.cyl(0.04, 0.04, 1.2), C.woodDark, [bx, TY + 0.6, -depth / 2 - 0.2]);
      rig.userData.bell = add(rig, new THREE.SphereGeometry(0.3, 24, 12, 0, Math.PI * 2, 0, Math.PI / 2), mat(C.yellow, { metal: 0.7, rough: 0.25 }), [bx, TY + 1.05, -depth / 2 - 0.2]);
    }
    if (c.cup !== undefined) {
      const cup = group(rig, [c.cup, 0, 0]);
      add(cup, new THREE.CylinderGeometry(0.34, 0.27, 0.55, 32, 1, true), mat(C.coral, { side: THREE.DoubleSide }), [0, 0.275, 0]);
      add(cup, G.cyl(0.27, 0.27, 0.04), C.coral, [0, 0.02, 0]);
      const s = label("land here", { bg: "#ff5a36", size: 0.34 }); s.position.set(0, 1.0, 0); cup.add(s);
    }
    c.lanes.forEach((ln) => {
      const b = add(rig, G.sph(R, 32), ballMat(ln.a, ln.b), [0, 0, ln.z]);
      let tag = null; if (ln.name) { tag = label(ln.name, { size: 0.3 }); rig.add(tag); }
      balls.push({ mesh: b, tag, z: ln.z, ph: "wait", v: 0, s: 0, x: 0, y: 0, t: 0 });
    });
    setBlocks(c.n0 ?? 2);
  }
  function setBlocks(k) {
    n = k; if (ramps) rig.remove(ramps); ramps = group(rig);
    const h = n * BH, depth = cfg.lanes.length > 1 ? 1.7 : 0.7, L = Math.hypot(RUN, h), ang = Math.atan2(h, RUN);
    for (let i = 0; i < n; i++) add(ramps, G.box(0.56, BH - 0.03, depth * 0.9), BLOCKS[i % 6], [X0 - RUN, TY + BH * i + BH / 2, 0]);
    const r = add(ramps, G.box(L, 0.08, depth), mat(0xf3d9a8, { rough: 0.5 }), [X0 - RUN / 2, TY + h / 2 - 0.04, 0]); r.rotation.z = -ang;
    for (const z of [-depth / 2, depth / 2]) { const e = add(ramps, G.box(L, 0.14, 0.05), C.white, [X0 - RUN / 2, TY + h / 2 + 0.03, z]); e.rotation.z = -ang; }
    balls.forEach((b) => { b.ph = "wait"; b.mesh.position.set(X0 - RUN + 0.1, TY + h + R, b.z); place(b, 0); });
    const out = ui.panel.querySelector("#mr-n"); if (out) out.textContent = n;
    ui.hud(`Ramp: <b>${n} block${n > 1 ? "s" : ""}</b> high · speed at the bottom: <b>${Math.sqrt(2 * g * h).toFixed(1)}</b>`);
  }
  function place(b, s) {
    const h = n * BH, L = Math.hypot(RUN, h), k = s / L;
    b.mesh.position.set(lerp(X0 - RUN, X0, k) + (h / L) * R, lerp(TY + h, TY, k) + (RUN / L) * R, b.z);
    tags();
  }
  function tags() { for (const q of balls) if (q.tag) q.tag.position.set(q.mesh.position.x, q.mesh.position.y + 0.5, q.z);
  }
  function release() {
    if (running) return; running = true; tries++; ui.sfx.whoosh(); btn.disabled = true;
    balls.forEach((b) => { b.ph = "ramp"; b.v = 0; b.s = 0; b.t = 0; });
  }
  function done(b, x, how) {
    b.ph = "done"; if (b !== balls[0]) return;
    running = false; btn.disabled = false; stage.view(HOME);
    const m = ui.mission;
    if (m === 0) {
      if (how === "stop" && x >= cfg.bell[0] && x <= cfg.bell[1]) { ui.sfx.ding(); const bl = rig.userData.bell; stage.tween(900, (k) => (bl.rotation.z = Math.sin(k * 18) * 0.5 * (1 - k))); ui.win({ stars: tries <= 2 ? 3 : tries <= 4 ? 2 : 1 }); }
      else if (how === "fall") ui.oops("Whoa, too fast! It shot off the end of the track. Try fewer blocks.");
      else ui.oops(x < cfg.bell[0] ? "It stopped too early. The felt slowed it down. Give it more height!" : "So close! It rolled past the gold zone. Try a little less height.");
    } else if (m === 1) {
      if (how === "cup") { ui.sfx.ding(); ui.win({ stars: tries <= 2 ? 3 : tries <= 4 ? 2 : 1 }); }
      else ui.oops(x < cfg.cup ? "It landed short of the cup. A faster marble flies further." : "It flew right over the cup! Slow it down a little.");
    } else {
      ui.sfx.ding();
      if (guess === "tie") ui.win({ stars: 3, note: "You predicted it: they tie!" });
      else ui.win({ stars: 2, note: "Surprise! They reached the end together. Scientists love a surprise: it means there is something new to learn." });
    }
  }
  stage.onTick((dtRaw) => {
    if (!running) return; const dt = dtRaw * 0.85, h = n * BH, L = Math.hypot(RUN, h);
    for (const b of balls) {
      const m = b.mesh;
      if (b.ph === "ramp") { b.v += g * (h / L) * dt; b.s += b.v * dt; m.rotation.z -= (b.v * dt) / R; if (b.s >= L) { b.ph = "flat"; b.v = Math.sqrt(2 * g * h); b.x = X0; m.position.y = TY + R; } else place(b, b.s); }
      else if (b.ph === "flat") {
        b.v -= cfg.mu * g * dt; b.x += Math.max(0, b.v) * dt; m.position.x = b.x; m.rotation.z -= (Math.max(0, b.v) * dt) / R;
        if (b.v <= 0) done(b, b.x, "stop");
        else if (b.x >= cfg.xe) { if (cfg.cup === undefined && cfg.finish) done(b, b.x, "finish"); else { b.ph = "air"; b.t = 0; b.T = Math.sqrt((2 * TY) / g); } }
      } else if (b.ph === "air") {
        b.t += dt; const t = Math.min(b.t, b.T); m.position.x = cfg.xe + b.v * t; m.position.y = TY + R - 0.5 * g * t * t; m.rotation.z -= 0.2;
        if (b.t >= b.T) { const x = m.position.x; if (cfg.cup !== undefined && Math.abs(x - cfg.cup) < 0.24) { m.position.set(cfg.cup, R + 0.04, b.z); done(b, x, "cup"); } else { ui.sfx.pop(); done(b, x, cfg.cup !== undefined ? "miss" : "fall"); } }
      }
    }
    tags();
    if (running) stage.orb.target.x = lerp(stage.orb.target.x, balls[0].mesh.position.x * 0.6 - 0.1, 0.1);
  });

  ui.panel.innerHTML = `
    <div class="lab-row" id="mr-blocks"><span class="lab-cap">Blocks under the ramp</span><div class="lab-step"><button type="button" data-d="-1" aria-label="Remove a block">−</button><b id="mr-n">2</b><button type="button" data-d="1" aria-label="Add a block">+</button></div></div>
    <div class="lab-row" id="mr-guess" hidden><span class="lab-cap">Who wins the race?</span><div class="lab-seg"><button type="button" data-g="steel">Heavy steel</button><button type="button" data-g="wood">Light wood</button><button type="button" data-g="tie">It's a tie</button></div></div>
    <button type="button" class="lab-btn go" id="mr-go">Release the marble!</button>`;
  const btn = ui.panel.querySelector("#mr-go");
  ui.panel.querySelectorAll("#mr-blocks button").forEach((b) => (b.onclick = () => { if (running) return; const k = Math.min(6, Math.max(1, n + +b.dataset.d)); if (k !== n) { ui.sfx.snap(); setBlocks(k); } }));
  ui.panel.querySelectorAll("#mr-guess button").forEach((b) => (b.onclick = () => { guess = b.dataset.g; ui.panel.querySelectorAll("#mr-guess button").forEach((x) => x.setAttribute("aria-pressed", x === b)); btn.disabled = false; ui.sfx.click(); }));
  btn.onclick = release;
  function begin(c, race) {
    running = false; tries = 0; guess = null; build(c); stage.view(HOME);
    ui.panel.querySelector("#mr-guess").hidden = !race; ui.panel.querySelector("#mr-blocks").hidden = !!race;
    ui.panel.querySelectorAll("#mr-guess button").forEach((x) => x.setAttribute("aria-pressed", "false"));
    btn.disabled = !!race; btn.textContent = race ? "Start the race!" : "Release the marble!";
  }
  const one = [{ z: 0, a: "#6a52d9", b: "#ffc53d" }];
  return {
    missions: [
      { title: "Ring the bell", goal: "The green felt slows the marble down. Choose how many blocks to stack so the marble stops in the gold zone and rings the bell.", hint: "Two blocks stop too early and four roll too far. What is in between?",
        start: () => begin({ xe: 4.6, mu: MU, bell: [X0 + (3 * BH) / MU - 0.55, X0 + (3 * BH) / MU + 0.55], lanes: one, n0: 1 }),
        fact: "A higher ramp gives the marble more energy, so it rolls further before friction from the felt uses it all up." },
      { title: "Jump the gap", goal: "The track ends in mid-air! Pick the ramp height that makes the marble fly off the edge and land in the cup.", hint: "Taller ramp, faster marble, longer jump. Try 4 blocks and watch where it lands.",
        start: () => begin({ xe: 0.3, mu: 0, cup: 0.3 + 2 * Math.sqrt(4 * BH * TY), lanes: one, n0: 2 }),
        fact: "Once the marble leaves the track it keeps moving forward while gravity pulls it down. Faster marbles travel further before they land." },
      { title: "The great race", goal: "A heavy steel marble races a light wooden marble down the same ramp. Predict who wins, then start the race.", hint: "Make your best guess. There is no wrong prediction in science, only a test.",
        start: () => begin({ xe: 4.4, mu: 0, finish: true, lanes: [{ z: -0.42, a: "#9fb0c8", b: "#5b6f8f", name: "steel" }, { z: 0.42, a: "#e6c08a", b: "#b98a52", name: "wood" }], n0: 4 }, true),
        fact: "Heavy and light things fall and roll down a ramp at the same rate. Galileo showed this 400 years ago, and it still surprises people." },
    ],
    dispose() {},
  };
}
