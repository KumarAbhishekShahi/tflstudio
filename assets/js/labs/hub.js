/* The virtual studio: a 3D model of the five zones from the floor plan, with a station for every lab.
   Drag to look around, tap a glowing station to step up to its bench. */
import { THREE, C, G, add, group, mat, label, bolt, makeStage, REDUCE } from "./core.js";

const ZONES = {
  all: { view: { target: [0, 0.8, 0], r: 31, th: 0.42, ph: 0.92 } },
  discover: { name: "DISCOVER", col: C.teal, box: [-13, -9, 12, 9], view: { target: [-7, 1, -4.5], r: 15, th: 0.25, ph: 0.95 } },
  build: { name: "BUILD", col: C.coral, box: [-1, -9, 14, 9], view: { target: [6, 1, -4.5], r: 16, th: 0.1, ph: 0.95 } },
  think: { name: "THINK", col: C.blue, box: [3, 0, 10, 9], view: { target: [8, 1, 4.5], r: 14, th: 0.5, ph: 0.9 } },
  launch: { name: "LAUNCH", col: C.violet, box: [-13, 0, 8, 9], view: { target: [-9, 1, 4.5], r: 14, th: -0.3, ph: 0.9 } },
  lounge: { name: "PARENT LOUNGE", col: 0xc98a00, box: [-5, 0, 8, 9], view: { target: [-1, 1, 4.5], r: 14, th: 0.1, ph: 0.9 } },
};
const SPOTS = { "shadow-theatre": [-9.6, -5], "marble-run": [-4.4, -5], "circuit-bench": [2.4, -5], "line-robot": [6.7, -5], "robot-arm": [11, -5], "ai-sorter": [8, 4.4] };

/* tiny models that sit on each station bench */
const PROPS = {
  "shadow-theatre"(g) { add(g, G.box(0.1, 1.5, 1.8), 0xfffdf5, [1.1, 0.75, 0]); add(g, G.cyl(0.32, 0.32, 0.05), 0x26324a, [0.2, 0.75, 0], { rot: [0, 0, Math.PI / 2] }); add(g, G.cyl(0.03, 0.03, 0.5), C.woodDark, [0.2, 0.25, 0]); add(g, G.cyl(0.13, 0.2, 0.55), C.coral, [-0.9, 0.7, 0], { rot: [0, 0, -Math.PI / 2] }); add(g, G.cone(0.5, 1.0, 20), new THREE.MeshBasicMaterial({ color: 0xfff0b0, transparent: true, opacity: 0.25, depthWrite: false }), [-0.1, 0.7, 0], { rot: [0, 0, Math.PI / 2], cast: false }); },
  "marble-run"(g) { const r = add(g, G.box(2.0, 0.07, 0.5), 0xf3d9a8, [-0.2, 0.7, 0]); r.rotation.z = -0.5; [C.coral, C.yellow, C.blue].forEach((c, i) => add(g, G.box(0.4, 0.34, 0.5), c, [-1.05, 0.17 + i * 0.34, 0])); add(g, G.box(1.1, 0.07, 0.5), 0x2f9e6b, [1.1, 0.22, 0]); g.userData.ball = add(g, G.sph(0.16), mat(C.violet, { rough: 0.2 }), [-0.9, 1.3, 0]); },
  "circuit-bench"(g) { add(g, G.box(2.2, 0.08, 1.3), 0x1f7a5c, [0, 0.04, 0]); add(g, G.cyl(0.2, 0.2, 0.8), C.coral, [-0.6, 0.3, 0], { rot: [Math.PI / 2, 0, 0] }); g.userData.glow = add(g, G.sph(0.3), mat(0xfff3b0, { emissive: 0xffc53d, ei: 2 }), [0.55, 0.55, 0], { cast: false }); add(g, G.cyl(0.15, 0.18, 0.3), C.steel, [0.55, 0.2, 0]); const l = new THREE.PointLight(0xffd76a, 6, 5); l.position.set(0.55, 0.7, 0); g.add(l); },
  "line-robot"(g) { add(g, G.box(2.4, 0.04, 1.5), C.white, [0, 0.02, 0]); add(g, G.torus(0.55, 0.05), 0x111111, [0, 0.05, 0], { rot: [Math.PI / 2, 0, 0], cast: false }); const b = bolt(g, 0.42); b.position.set(0.55, 0.04, 0); g.userData.orbit = b; },
  "robot-arm"(g) { add(g, G.cyl(0.36, 0.42, 0.26), C.night, [0, 0.13, 0]); const a = group(g, [0, 0.26, 0]); const u = add(a, G.box(0.2, 1.0, 0.2), C.coral, [0, 0.5, 0]); a.rotation.z = -0.5; const f = group(a, [0, 1.0, 0]); add(f, G.box(0.16, 0.8, 0.16), C.violet, [0, 0.4, 0]); f.rotation.z = -1.2; add(g, G.box(0.3, 0.3, 0.3), C.yellow, [0.95, 0.15, 0.2]); g.userData.arm = a; u.castShadow = true; },
  "ai-sorter"(g) { add(g, G.box(2.4, 0.16, 0.6), 0x25324b, [0, 0.2, 0]); for (const z of [-0.38, 0.38]) add(g, G.box(0.08, 0.9, 0.08), C.night, [0, 0.65, z]); add(g, G.box(0.3, 0.2, 0.9), C.night, [0, 1.1, 0]); [[-0.8, 0x4c9a2a], [-0.2, 0xffb11b], [0.6, 0xd6a51f]].forEach(([x, c]) => add(g, G.sph(0.15), c, [x, 0.42, 0])); g.userData.belt = g.children.slice(-3); },
};

export function makeHub(canvas, labs, onOpen, onHover) {
  const stage = makeStage(canvas, { ...ZONES.all.view, zoom: false, auto: 0.035, minPh: 0.5, maxPh: 1.25, fogNear: 40, fogFar: 90, shadowBox: 19, fov: 40, bg: 0x0f2440 });
  const { scene } = stage; stage.sun.position.set(8, 18, 10); stage.sun.shadow.camera.far = 60;
  // shell: floor, two walls with windows
  add(scene, G.box(27, 0.3, 19), mat(0xdfe8f5, { rough: 0.9 }), [0, -0.15, 0]);
  add(scene, G.box(27, 6.5, 0.3), mat(0xf3f7ff, { rough: 0.95 }), [0, 3.1, -9.65]);
  add(scene, G.box(0.3, 6.5, 19.3), mat(0xe9f0fb, { rough: 0.95 }), [-13.65, 3.1, 0]);
  for (const x of [-9, -3, 3, 9]) add(scene, G.plane(3.6, 2.2), new THREE.MeshBasicMaterial({ color: 0xbfe3ff }), [x, 4.3, -9.48], { cast: false, receive: false });
  for (const z of [-5, 1, 6]) add(scene, G.plane(3.2, 2.2), new THREE.MeshBasicMaterial({ color: 0xbfe3ff }), [-13.48, 4.3, z], { rot: [0, Math.PI / 2, 0], cast: false, receive: false });
  // zones
  for (const k of Object.keys(ZONES)) {
    const z = ZONES[k]; if (!z.box) continue; const [x, y, w, d] = z.box;
    add(scene, G.box(w - 0.3, 0.06, d - 0.3), mat(z.col, { rough: 0.95 }), [x + w / 2, 0.03, y + d / 2], { cast: false });
    const s = label(z.name, { bg: "#" + new THREE.Color(z.col).getHexString(), size: 0.95 }); s.position.set(x + w / 2, y < 0 ? 5.6 : 0.9, y < 0 ? y + d / 2 - 2.6 : y + d - 1.0); scene.add(s);
  }
  // launch stage, lounge
  add(scene, G.cyl(2.4, 2.6, 0.4, 40), C.night2, [-9.4, 0.26, 5.2]); add(scene, G.box(0.9, 1.1, 0.5), C.yellow, [-9.4, 1.0, 5.6]);
  add(scene, G.box(3.2, 1.9, 0.12), C.night, [-9.4, 2.6, 3.2]); add(scene, G.plane(2.9, 1.6), new THREE.MeshBasicMaterial({ color: 0x8f7bff }), [-9.4, 2.6, 3.27], { cast: false, receive: false });
  add(scene, G.box(3.4, 0.5, 1.2), 0xf3d9a8, [-1, 0.31, 6.4]); add(scene, G.box(3.4, 0.9, 0.3), 0xe2b877, [-1, 0.75, 7.0]); add(scene, G.cyl(0.7, 0.7, 0.08), C.white, [-1, 0.6, 4.2]); add(scene, G.cyl(0.07, 0.07, 0.56), C.steel, [-1, 0.3, 4.2]);
  add(scene, G.box(7.6, 2.6, 0.08), mat(0xbfe3ff, { opacity: 0.28 }), [-1, 1.36, 0.2], { cast: false });

  // children and facilitators (simple friendly figures)
  const people = [];
  const person = (x, z, col, s = 1, ry = 0) => { const p = group(scene, [x, 0.06, z]); p.scale.setScalar(s); p.rotation.y = ry; add(p, G.cap(0.26, 0.55), col, [0, 0.6, 0]); add(p, G.sph(0.24), [0xb9805a, 0x8a5a3c, 0xd9a47c][people.length % 3], [0, 1.35, 0]); add(p, G.sph(0.25, 16), 0x2a1d14, [0, 1.42, -0.05], { cast: false }).scale.set(1, 0.8, 1); people.push(p); return p; };

  // lab stations
  const stations = {}, anim = [];
  labs.forEach((lab) => {
    const pos = SPOTS[lab.id]; if (!pos) return; const zc = ZONES[lab.zone] ? ZONES[lab.zone].col : C.violet;
    const st = group(scene, [pos[0], 0.06, pos[1]]);
    add(st, G.box(3.2, 0.16, 2.0), C.wood, [0, 1.0, 0]); for (const [x, z] of [[-1, -1], [1, -1], [-1, 1], [1, 1]]) add(st, G.box(0.14, 0.94, 0.14), 0x5b6f8f, [x * 1.4, 0.47, z * 0.8]);
    const prop = group(st, [0, 1.08, 0]); PROPS[lab.id](prop);
    const ring = add(st, G.torus(2.25, 0.07, 64), mat(C.yellow, { emissive: C.yellow, ei: 1.2 }), [0, 0.04, 0], { rot: [Math.PI / 2, 0, 0], cast: false });
    const tag = label(lab.title, { bg: "#0f2440", size: 0.62 }); tag.position.set(0, 3.5, 0); st.add(tag);
    const go = label("▶ tap to enter", { bg: "#ff5a36", size: 0.42 }); go.position.set(0, 2.85, 0); go.visible = false; st.add(go);
    const hitbox = add(st, G.box(3.6, 3.4, 2.6), new THREE.MeshBasicMaterial({ transparent: true, opacity: 0, depthWrite: false }), [0, 1.7, 0], { cast: false, receive: false });
    stage.pick(hitbox, {
      click: () => enter(lab.id),
      over: () => { go.visible = true; tag.scale.multiplyScalar(1.12); if (onHover) onHover(lab); },
      out: () => { go.visible = false; tag.scale.multiplyScalar(1 / 1.12); if (onHover) onHover(null); },
    });
    person(pos[0] - 1.0, pos[1] + 1.7, [C.yellow, C.coral, C.violet, C.teal, C.blue, C.coral][Object.keys(stations).length], lab.band === "sparks" ? 0.78 : lab.band === "builders" ? 0.92 : 1.05, Math.PI);
    stations[lab.id] = { st, ring, prop, pos, zc };
    anim.push({ ring, prop });
  });
  person(-9.4, 5.0, C.violet, 1.0, 0); person(0.2, 5.6, C.teal, 1.2, Math.PI); person(-2.2, 5.6, C.coral, 1.2, Math.PI); person(4, -2.2, C.night2, 1.25, 0.6);
  const guide = bolt(scene, 0.9); guide.position.set(0, 0.06, -1.6);

  stage.onTick((dt, t) => {
    anim.forEach(({ ring, prop }, i) => {
      const k = 1 + 0.06 * Math.sin(t * 2.4 + i); ring.scale.set(k, k, 1); ring.material.emissiveIntensity = 0.9 + 0.6 * Math.sin(t * 2.4 + i);
      const u = prop.userData;
      if (u.ball) { const p = (t * 0.6 + i) % 1; u.ball.position.set(-0.9 + p * 2.3, p < 0.55 ? 1.3 - p * 1.75 : 0.42, 0); }
      if (u.glow) u.glow.material.emissiveIntensity = 1.6 + Math.sin(t * 3) * 0.8;
      if (u.orbit) { u.orbit.position.set(Math.cos(t) * 0.55, 0.04, Math.sin(t) * 0.55); u.orbit.rotation.y = -t; }
      if (u.arm) u.arm.rotation.z = -0.5 + Math.sin(t * 1.2) * 0.35;
      if (u.belt) u.belt.forEach((m, j) => (m.position.x = ((t * 0.5 + j * 0.8) % 2.4) - 1.2));
    });
    people.forEach((p, i) => (p.position.y = 0.06 + Math.abs(Math.sin(t * 2 + i * 1.3)) * 0.05));
    guide.position.set(Math.cos(t * 0.25) * 2.2, 0.06, -1.6 + Math.sin(t * 0.25) * 1.1); guide.rotation.y = -t * 0.25;
    guide.userData.bulb.material.emissiveIntensity = 0.6 + Math.sin(t * 5) * 0.6;
  });

  /* pull the camera back on tall, narrow screens so the whole studio fits */
  const wide = () => { const a = canvas.clientWidth / Math.max(1, canvas.clientHeight); return 31 * Math.max(1, Math.min(1.5, 1.12 / a)); };
  stage.view({ r: wide() }, true);
  let busy = false;
  async function enter(id) {
    if (busy) return; busy = true; const s = stations[id];
    stage.view({ target: [s.pos[0], 1.3, s.pos[1]], r: 7.5, ph: 1.05 });
    await stage.wait(REDUCE ? 0 : 650); busy = false; onOpen(id);
  }
  return { stage, enter, focus(k) { stage.view((ZONES[k] || ZONES.all).view); if (!ZONES[k] || k === "all") stage.view({ r: wide() }); }, zones: ZONES };
}
