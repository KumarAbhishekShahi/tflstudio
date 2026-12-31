/* Circuit Bench (Builders, 9-11): complete loops, switches, series vs parallel, short circuits.
   Wires are joined post-to-post; a real nodal-analysis solver works out every current. */
import { THREE, C, G, V3, add, group, mat, room, label } from "./core.js";

export default function (stage, ui) {
  const { scene } = stage;
  room(scene, { zone: C.coral, sign: "BUILD ZONE" });
  stage.view({ target: [0, 0.5, 0.2], r: 14.5, th: 0.0, ph: 0.72 }, true);
  add(scene, G.box(9.4, 0.1, 5.4), mat(0x1f7a5c, { rough: 0.85 }), [0, 0.05, 0]);

  const E = 6, RI = 0.5, RB = 10, RW = 0.02, TOP = 0.62;
  /* terminals: 0 bat+  1 bat-  2,3 bulb A  4,5 bulb B  6,7 switch */
  const T = [[-3.3, -0.95], [-3.3, 0.95], [-0.75, -1.55], [0.75, -1.55], [-0.75, 1.55], [0.75, 1.55], [3.2, -0.8], [3.2, 0.8]];
  const posts = T.map(([x, z], i) => {
    const p = group(scene, [x, 0.1, z]);
    add(p, G.cyl(0.11, 0.14, 0.42), mat(i === 0 ? C.red : i === 1 ? 0x222a3a : 0xd9a441, { metal: 0.7, rough: 0.3 }), [0, 0.21, 0]);
    p.userData.ring = add(p, G.torus(0.24, 0.05), mat(C.yellow, { emissive: C.yellow, ei: 1.4 }), [0, 0.06, 0], { rot: [Math.PI / 2, 0, 0], cast: false }); p.userData.ring.visible = false;
    const hitbox = add(p, G.cyl(0.36, 0.36, 0.9), new THREE.MeshBasicMaterial({ transparent: true, opacity: 0, depthWrite: false }), [0, 0.4, 0], { cast: false, receive: false });
    stage.pick(hitbox, { click: () => tapPost(i) });
    return p;
  });
  // battery
  const bat = group(scene, [-3.3, 0.1, 0]);
  const batBody = add(bat, G.cyl(0.42, 0.42, 1.5), mat(C.coral), [0.75, 0.42, 0], { rot: [Math.PI / 2, 0, 0] });
  add(bat, G.cyl(0.43, 0.43, 0.4), C.yellow, [0.75, 0.42, -0.58], { rot: [Math.PI / 2, 0, 0] });
  add(bat, G.cyl(0.14, 0.14, 0.14), 0xcfd8e6, [0.75, 0.42, -0.84], { rot: [Math.PI / 2, 0, 0] });
  add(bat, G.box(0.9, 0.08, 0.2), 0x8fa0bd, [0.3, 0.06, -0.95]); add(bat, G.box(0.9, 0.08, 0.2), 0x8fa0bd, [0.3, 0.06, 0.95]);
  for (const [t, z, bg] of [["+", -0.95, "#e5484d"], ["−", 0.95, "#222a3a"]]) { const s = label(t, { bg, size: 0.42 }); s.position.set(-0.55, 0.75, z); bat.add(s); }
  // bulbs
  const bulbs = [-1.55, 1.55].map((z, i) => {
    const b = group(scene, [0, 0.1, z]);
    add(b, G.box(1.9, 0.12, 0.5), 0xf3f7ff, [0, 0.06, 0]); add(b, G.cyl(0.26, 0.3, 0.4), mat(0xcfd8e6, { metal: 0.6, rough: 0.35 }), [0, 0.3, 0]);
    const glass = add(b, G.sph(0.44, 32), mat(0xfff3b0, { emissive: 0xffc53d, ei: 0, opacity: 0.82, rough: 0.15 }), [0, 0.86, 0], { cast: false });
    const light = new THREE.PointLight(0xffd76a, 0, 7, 1.6); light.position.set(0, 0.9, 0); b.add(light);
    const s = label("Bulb " + "AB"[i], { size: 0.34 }); s.position.set(0, 1.7, 0); b.add(s);
    return { glass, light, lvl: 0 };
  });
  // switch
  const sw = group(scene, [3.2, 0.1, 0]);
  add(sw, G.box(0.6, 0.12, 2.1), 0xf3f7ff, [0, 0.06, 0]); add(sw, G.cyl(0.1, 0.1, 0.3), 0xd9a441, [0, 0.2, 0.62]);
  const lever = group(sw, [0, 0.3, 0.62]); lever.rotation.x = 0.62; add(lever, G.box(0.22, 0.08, 1.4), mat(0xd9a441, { metal: 0.7, rough: 0.3 }), [0, 0, -0.66]); add(lever, G.sph(0.17), C.violet, [0, 0.06, -1.3]);
  const swHit = add(sw, G.box(0.9, 1.3, 1.4), new THREE.MeshBasicMaterial({ transparent: true, opacity: 0, depthWrite: false }), [0, 0.6, -0.1], { cast: false, receive: false });
  const tagOff = label("switch: OFF", { size: 0.32 }), tagOn = label("switch: ON", { size: 0.32, bg: "#0e9f7e" });
  for (const t of [tagOff, tagOn]) { t.position.set(0.2, 1.75, 0); sw.add(t); } tagOn.visible = false;
  let closed = false, toggles = 0;
  function setSwitch(v, quiet) { closed = v; lever.rotation.x = v ? 0 : 0.62; tagOn.visible = v; tagOff.visible = !v; if (!quiet) { ui.sfx.snap(); toggles++; } refresh(); }
  stage.pick(swHit, { click: () => setSwitch(!closed) });

  /* ---- wires ---- */
  const wires = []; let sel = -1; const COL = [C.yellow, 0x5ec8ff, C.white, 0xff9ad1, 0x9dff8a, 0xffa94d];
  const short = label("SHORT CIRCUIT!", { bg: "#e5484d", size: 0.6 }); short.position.set(-2.4, 2.3, 0); short.visible = false; scene.add(short);
  function tapPost(i) {
    if (sel === -1) { sel = i; ui.sfx.click(); }
    else if (sel === i) sel = -1;
    else { const a = Math.min(sel, i), b = Math.max(sel, i); sel = -1; if (!wires.some((w) => w.a === a && w.b === b) && wires.length < 14) addWire(a, b); }
    posts.forEach((p, k) => (p.userData.ring.visible = k === sel));
  }
  function addWire(a, b, quiet) {
    const p1 = new V3(T[a][0], TOP, T[a][1]), p2 = new V3(T[b][0], TOP, T[b][1]), mid = p1.clone().add(p2).multiplyScalar(0.5);
    const d = p1.distanceTo(p2); mid.y += 0.5 + d * 0.16; mid.z += (wires.length % 3 - 1) * 0.25; mid.x += ((wires.length * 7) % 5 - 2) * 0.08;
    const curve = new THREE.QuadraticBezierCurve3(p1, mid, p2);
    const mesh = add(scene, new THREE.TubeGeometry(curve, 28, 0.055, 8), mat(COL[wires.length % COL.length], { rough: 0.5 }), [0, 0, 0]);
    const dots = Array.from({ length: Math.max(3, Math.round(d * 1.6)) }, () => add(scene, G.sph(0.085, 10), new THREE.MeshBasicMaterial({ color: 0xffffff }), [0, 0, 0], { cast: false, receive: false }));
    const w = { a, b, curve, mesh, dots, I: 0, ph: 0 }; wires.push(w);
    w.pick = stage.pick(mesh, { click: () => { removeWire(w); ui.sfx.pop(); refresh(); } });
    if (!quiet) { ui.sfx.snap(); refresh(); }
  }
  function removeWire(w) { scene.remove(w.mesh); w.dots.forEach((d) => scene.remove(d)); w.pick.on = false; w.mesh.geometry.dispose(); wires.splice(wires.indexOf(w), 1); }
  function clear() { while (wires.length) removeWire(wires[0]); sel = -1; posts.forEach((p) => (p.userData.ring.visible = false)); }

  /* ---- solver: nodal analysis, G·V = I ---- */
  function solve(swClosed) {
    const N = 8, A = Array.from({ length: N }, () => new Float64Array(N + 1));
    const R = (i, j, r) => { const g = 1 / r; A[i][i] += g; A[j][j] += g; A[i][j] -= g; A[j][i] -= g; };
    for (let i = 0; i < N; i++) A[i][i] += 1e-6;
    A[1][1] += 1e4; R(0, 1, RI); A[0][N] += E / RI; A[1][N] -= E / RI;
    R(2, 3, RB); R(4, 5, RB); if (swClosed) R(6, 7, RW);
    wires.forEach((w) => R(w.a, w.b, RW));
    for (let c = 0; c < N; c++) {
      let p = c; for (let r = c + 1; r < N; r++) if (Math.abs(A[r][c]) > Math.abs(A[p][c])) p = r;
      [A[c], A[p]] = [A[p], A[c]];
      for (let r = 0; r < N; r++) if (r !== c) { const f = A[r][c] / A[c][c]; if (f) for (let k = c; k <= N; k++) A[r][k] -= f * A[c][k]; }
    }
    const V = A.map((row, i) => row[N] / row[i]), P0 = Math.pow(E / (RB + RI + 2 * RW), 2) * RB;
    const P = (i, j) => Math.pow(V[i] - V[j], 2) / RB / P0;
    return { V, bright: [P(2, 3), P(4, 5)], Ib: (E - (V[0] - V[1])) / RI };
  }
  let st = { bright: [0, 0], Ib: 0 }, wasShort = false, live = false, hold = 0, told = false;
  function refresh() {
    st = solve(closed);
    wires.forEach((w) => (w.I = (st.V[w.a] - st.V[w.b]) / RW));
    const isShort = st.Ib > 4;
    short.visible = isShort; batBody.material.emissive.set(isShort ? 0xff2200 : 0); batBody.material.emissiveIntensity = isShort ? 0.9 : 0;
    if (isShort && !wasShort) { ui.sfx.buzz(); ui.say("Short circuit! The electricity found an easy path that skips the bulbs, so the battery gets hot and nothing lights. Remove the wire that joins + straight to −."); }
    wasShort = isShort;
    ui.hud(`Battery current <b>${st.Ib.toFixed(2)} A</b> · Bulb A <b>${Math.round(Math.min(st.bright[0], 1.2) * 100)}%</b> · Bulb B <b>${Math.round(Math.min(st.bright[1], 1.2) * 100)}%</b>`);
    hold = 0;
  }
  stage.onTick((dt, t) => {
    bulbs.forEach((b, i) => { b.lvl += (Math.min(1.2, st.bright[i]) - b.lvl) * Math.min(1, dt * 9); b.glass.material.emissiveIntensity = b.lvl * 2.6; b.light.intensity = b.lvl * 14; });
    for (const w of wires) {
      const on = Math.abs(w.I) > 0.02; w.ph = (w.ph + dt * Math.sign(w.I) * Math.min(1.6, 0.35 + Math.abs(w.I) * 0.9) / Math.max(1, w.dots.length * 0.5) + 1) % 1;
      w.dots.forEach((d, k) => { d.visible = on; if (on) d.position.copy(w.curve.getPoint((w.ph + k / w.dots.length) % 1)); });
    }
    short.material.opacity = 0.6 + 0.4 * Math.sin(t * 14);
    if (!live) return;
    const m = ui.mission, [a, b] = st.bright; let ok = false;
    if (m === 0) ok = Math.max(a, b) >= 0.75;
    else if (m === 1) { const on = solve(true).bright, off = solve(false).bright; const valid = Math.max(...on) >= 0.75 && Math.max(...off) < 0.05; if (!valid) toggles = 0; ok = valid && closed && toggles >= 2; if (valid && !told) { told = true; ui.say("The switch is in the loop. Now flick it off and on to prove it controls the bulb."); } }
    else { ok = a >= 0.75 && b >= 0.75; if (!ok && a > 0.1 && b > 0.1 && !told) { told = true; ui.say("Both bulbs glow, but dimly. They are sharing one path, one after the other. Can you give each bulb its own path back to the battery?"); } }
    if (ok) { hold += dt; if (hold > 0.7) { live = false; ui.sfx.ding(); ui.win(); } } else hold = 0;
  });

  ui.panel.innerHTML = `
    <p class="lab-tip"><b>How to wire:</b> tap one metal post, then another, to join them. Tap a wire to remove it. Tap the switch to flick it.</p>
    <button type="button" class="lab-btn" id="cb-clear">Remove all wires</button>`;
  ui.panel.querySelector("#cb-clear").onclick = () => { clear(); ui.sfx.pop(); refresh(); };
  function begin() { clear(); told = false; toggles = 0; closed = false; lever.rotation.x = 0.62; tagOn.visible = false; tagOff.visible = true; refresh(); live = true; }
  refresh();
  /* test hook */
  stage.dbg = { wire: (a, b) => addWire(Math.min(a, b), Math.max(a, b)), flick: () => setSwitch(!closed), state: () => st };

  return {
    missions: [
      { title: "Light it up", par: 50, goal: "Use wires to make one bulb glow. Electricity needs a complete loop: out of the battery, through the bulb, and back.", hint: "Join battery + to one post of Bulb A. Then join Bulb A's other post back to battery −.", start: begin,
        fact: "A circuit only works when it is a complete loop. Break the loop anywhere and the current stops everywhere." },
      { title: "Add a switch", par: 70, goal: "Rebuild the loop with the switch inside it, then flick the switch off and on to control the bulb.", hint: "Battery + → bulb → switch → battery −. The current must pass through the switch on its way round.", start: begin,
        fact: "A switch is just a gap you can open and close. Open gap, no loop, no light." },
      { title: "Two bright bulbs", par: 110, goal: "Light both bulbs at full brightness at the same time.", hint: "Wire each bulb straight to the battery with its own two wires. That is called a parallel circuit.", start: begin,
        fact: "In series, bulbs share the battery's push and glow dimly. In parallel, each bulb gets the full push. Your home is wired in parallel." },
    ],
    dispose() {},
  };
}
