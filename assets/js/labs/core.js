/* Leap 3D Labs - shared engine.
   A small layer over three.js: stage (renderer, lights, orbit camera, picking, tweens),
   a studio room builder, text labels and sound effects. Every lab imports from here. */
import * as THREE from "../../vendor/three/three.min.js";
export { THREE };

export const REDUCE = matchMedia("(prefers-reduced-motion: reduce)").matches;
export const C = {
  night: 0x0f2440, night2: 0x183559, line: 0x2c4c78, coral: 0xff5a36, yellow: 0xffc53d, teal: 0x0e9f7e,
  blue: 0x2f6fe0, violet: 0x6a52d9, cloud: 0xf6f9ff, wood: 0xe6c08a, woodDark: 0xb98a52, steel: 0x9fb0c8,
  white: 0xffffff, ink: 0x14233d, red: 0xe5484d, green: 0x2fb344,
};
export const V3 = THREE.Vector3;
export const clamp = (v, a, b) => Math.min(b, Math.max(a, v));
export const lerp = (a, b, k) => a + (b - a) * k;
export const ease = (k) => (k < 0.5 ? 4 * k * k * k : 1 - Math.pow(-2 * k + 2, 3) / 2);
/* small seeded random so every child gets the same fair test set */
export function rng(seed) { let s = seed >>> 0; return () => ((s = (s * 1664525 + 1013904223) >>> 0) / 4294967296); }

export function mat(color, o = {}) {
  return new THREE.MeshStandardMaterial({
    color, roughness: o.rough ?? 0.62, metalness: o.metal ?? 0, emissive: o.emissive ?? 0x000000, emissiveIntensity: o.ei ?? 1,
    transparent: o.opacity !== undefined, opacity: o.opacity ?? 1, side: o.side ?? THREE.FrontSide, map: o.map ?? null,
  });
}
export const G = {
  box: (w, h, d) => new THREE.BoxGeometry(w, h, d),
  cyl: (rt, rb, h, s = 28) => new THREE.CylinderGeometry(rt, rb, h, s),
  sph: (r, s = 28) => new THREE.SphereGeometry(r, s, Math.max(10, (s * 0.7) | 0)),
  plane: (w, h) => new THREE.PlaneGeometry(w, h),
  torus: (r, t, s = 40) => new THREE.TorusGeometry(r, t, 12, s),
  cone: (r, h, s = 24) => new THREE.ConeGeometry(r, h, s),
  cap: (r, l) => new THREE.CapsuleGeometry(r, l, 6, 16),
};
/* add a mesh in one line: add(parent, geometry, colour-or-material, [x,y,z], {rot, cast, receive}) */
export function add(parent, geo, material, pos = [0, 0, 0], o = {}) {
  const m = new THREE.Mesh(geo, typeof material === "number" ? mat(material) : material);
  m.position.set(pos[0], pos[1], pos[2]);
  if (o.rot) m.rotation.set(o.rot[0], o.rot[1], o.rot[2]);
  m.castShadow = o.cast !== false; m.receiveShadow = o.receive !== false;
  parent.add(m); return m;
}
export function group(parent, pos = [0, 0, 0]) { const g = new THREE.Group(); g.position.set(pos[0], pos[1], pos[2]); parent.add(g); return g; }

/* text that always faces the camera */
export function label(text, o = {}) {
  const pad = 26, fs = 56, cv = document.createElement("canvas"), cx = cv.getContext("2d");
  const font = `800 ${fs}px "Bricolage Grotesque","Avenir Next","Segoe UI",system-ui,sans-serif`;
  cx.font = font; const w = Math.ceil(cx.measureText(text).width) + pad * 2, h = fs + pad * 1.4;
  cv.width = w; cv.height = h; cx.font = font;
  cx.fillStyle = o.bg ?? "#0f2440"; cx.beginPath(); cx.roundRect(0, 0, w, h, h / 2); cx.fill();
  cx.fillStyle = o.color ?? "#ffffff"; cx.textBaseline = "middle"; cx.textAlign = "center"; cx.fillText(text, w / 2, h / 2 + 3);
  const tex = new THREE.CanvasTexture(cv); tex.colorSpace = THREE.SRGBColorSpace;
  const sp = new THREE.Sprite(new THREE.SpriteMaterial({ map: tex, depthTest: o.depthTest ?? false, transparent: true }));
  const s = o.size ?? 0.5; sp.scale.set((w / h) * s, s, 1); sp.renderOrder = 10;
  return sp;
}
/* a canvas you can draw on and show inside the 3D scene (screens, mats, charts) */
export function canvasTex(w, h) {
  const cv = document.createElement("canvas"); cv.width = w; cv.height = h;
  const tex = new THREE.CanvasTexture(cv); tex.colorSpace = THREE.SRGBColorSpace; tex.anisotropy = 4;
  return { cv, cx: cv.getContext("2d"), tex };
}

/* ---------------------------------------------------------------- sound */
export const sfx = (() => {
  let ac = null, muted = false;
  try { muted = localStorage.getItem("leap_labs_mute") === "1"; } catch (_) {}
  const ctx = () => { if (!ac) { const A = window.AudioContext || window.webkitAudioContext; if (A) ac = new A(); } if (ac && ac.state === "suspended") ac.resume(); return ac; };
  function tone(f, d = 0.12, type = "sine", vol = 0.12, when = 0, slide = 0) {
    if (muted) return; const a = ctx(); if (!a) return;
    const o = a.createOscillator(), g = a.createGain(), t = a.currentTime + when;
    o.type = type; o.frequency.setValueAtTime(f, t); if (slide) o.frequency.exponentialRampToValueAtTime(Math.max(30, f + slide), t + d);
    g.gain.setValueAtTime(0.0001, t); g.gain.exponentialRampToValueAtTime(vol, t + 0.012); g.gain.exponentialRampToValueAtTime(0.0001, t + d);
    o.connect(g).connect(a.destination); o.start(t); o.stop(t + d + 0.02);
  }
  return {
    tone,
    click: () => tone(520, 0.05, "triangle", 0.08),
    pop: () => tone(340, 0.09, "sine", 0.14, 0, 260),
    snap: () => { tone(880, 0.05, "square", 0.05); tone(1320, 0.07, "square", 0.04, 0.04); },
    ding: () => { tone(1175, 0.5, "sine", 0.14); tone(1760, 0.6, "sine", 0.07, 0.02); },
    buzz: () => tone(130, 0.28, "sawtooth", 0.09, 0, -40),
    whoosh: () => tone(240, 0.3, "sine", 0.07, 0, 500),
    win: () => [523, 659, 784, 1047].forEach((f, i) => tone(f, 0.22, "triangle", 0.13, i * 0.11)),
    star: (i) => tone(784 + i * 196, 0.2, "triangle", 0.12),
    get muted() { return muted; },
    toggle() { muted = !muted; try { localStorage.setItem("leap_labs_mute", muted ? "1" : "0"); } catch (_) {} return muted; },
  };
})();

/* ---------------------------------------------------------------- stage */
export function makeStage(canvas, o = {}) {
  const renderer = new THREE.WebGLRenderer({ canvas, antialias: true, powerPreference: "high-performance" });
  renderer.setPixelRatio(Math.min(devicePixelRatio || 1, 2));
  renderer.shadowMap.enabled = true; renderer.shadowMap.type = THREE.PCFShadowMap;
  const scene = new THREE.Scene();
  const bg = new THREE.Color(o.bg ?? C.night);
  scene.background = bg; scene.fog = new THREE.Fog(bg, o.fogNear ?? 22, o.fogFar ?? 60);
  const camera = new THREE.PerspectiveCamera(o.fov ?? 42, 1, 0.1, 120);

  const hemi = new THREE.HemisphereLight(0xffffff, 0x6f7fa8, o.ambient ?? 1.5); scene.add(hemi);
  const sun = new THREE.DirectionalLight(0xfff1dc, o.sun ?? 2.4);
  sun.position.set(5, 11, 7); sun.castShadow = true; sun.shadow.mapSize.set(2048, 2048);
  const sc = sun.shadow.camera, sb = o.shadowBox ?? 9; sc.left = -sb; sc.right = sb; sc.top = sb; sc.bottom = -sb; sc.near = 1; sc.far = 40;
  sun.shadow.bias = -0.0004; sun.shadow.normalBias = 0.03; scene.add(sun);

  /* orbit camera: goal values that the real camera eases towards */
  const orb = {
    target: new V3(...(o.target ?? [0, 0.6, 0])), r: o.r ?? 12, th: o.th ?? 0.55, ph: o.ph ?? 1.05,
    minR: o.minR ?? 6, maxR: o.maxR ?? 28, minPh: o.minPh ?? 0.2, maxPh: o.maxPh ?? 1.5, minTh: o.minTh ?? -Infinity, maxTh: o.maxTh ?? Infinity,
    zoom: o.zoom !== false, auto: o.auto ?? 0, override: null,
  };
  const cur = { target: orb.target.clone(), r: orb.r, th: orb.th, ph: orb.ph };
  const gy = { on: false, b0: null, g0: null, dth: 0, dph: 0 }, par = { x: 0, y: 0 };
  let lastTouch = 0;
  function placeCamera(dt) {
    if (orb.override) { orb.override(camera, dt); return; }
    if (orb.auto && performance.now() - lastTouch > 2500 && !REDUCE) orb.th += orb.auto * dt;
    const k = REDUCE ? 1 : 1 - Math.pow(0.0015, dt);
    cur.target.lerp(orb.target, k); cur.r = lerp(cur.r, orb.r, k); cur.th = lerp(cur.th, orb.th, k); cur.ph = lerp(cur.ph, orb.ph, k);
    const th = cur.th + gy.dth + par.x * 0.05, ph = clamp(cur.ph + gy.dph + par.y * 0.03, 0.08, 1.54);
    camera.position.set(cur.target.x + cur.r * Math.sin(ph) * Math.sin(th), cur.target.y + cur.r * Math.cos(ph), cur.target.z + cur.r * Math.sin(ph) * Math.cos(th));
    camera.lookAt(cur.target);
  }

  /* picking */
  const picks = [], ray = new THREE.Raycaster(), ndc = new THREE.Vector2(), pts = new Map();
  let active = null, orbiting = false, moved = false, sx = 0, sy = 0, lx = 0, ly = 0, pinch = 0, hover = null;
  function setRay(e) { const r = canvas.getBoundingClientRect(); ndc.set(((e.clientX - r.left) / r.width) * 2 - 1, -((e.clientY - r.top) / r.height) * 2 + 1); ray.setFromCamera(ndc, camera); }
  function hit(e) {
    setRay(e);
    const live = picks.filter((p) => p.on && p.obj.visible);
    const hs = ray.intersectObjects(live.map((p) => p.obj), true);
    for (const h of hs) { let n = h.object; while (n) { const p = live.find((q) => q.obj === n); if (p) return { p, point: h.point }; n = n.parent; } }
    return null;
  }
  const tmpP = new THREE.Plane(), tmpV = new V3();
  const api = {
    /* where the pointer ray meets a plane (normal [x,y,z], passing through point) */
    onPlane(normal, through) { tmpP.setFromNormalAndCoplanarPoint(tmpV.set(...normal), through instanceof V3 ? through : new V3(...through)); const out = new V3(); return ray.ray.intersectPlane(tmpP, out) ? out : null; },
  };
  const down = (e) => {
    lastTouch = performance.now(); sfx.tone(1, 0.01, "sine", 0.0001);
    try { canvas.setPointerCapture(e.pointerId); } catch (_) {}
    pts.set(e.pointerId, { x: e.clientX, y: e.clientY });
    if (pts.size === 2) { const [a, b] = [...pts.values()]; pinch = Math.hypot(a.x - b.x, a.y - b.y); if (active && active.h.up) active.h.up(api); active = null; orbiting = false; return; }
    sx = lx = e.clientX; sy = ly = e.clientY; moved = false;
    const h = hit(e);
    if (h) { active = h.p; active.point = h.point; if (active.h.down) active.h.down(api, h.point); } else orbiting = true;
  };
  const move = (e) => {
    if (pts.has(e.pointerId)) pts.set(e.pointerId, { x: e.clientX, y: e.clientY });
    if (pts.size === 2 && pinch) { const [a, b] = [...pts.values()], d = Math.hypot(a.x - b.x, a.y - b.y); if (orb.zoom) orb.r = clamp(orb.r * (pinch / d), orb.minR, orb.maxR); pinch = d; return; }
    if (Math.hypot(e.clientX - sx, e.clientY - sy) > 5) moved = true;
    if (active) { setRay(e); if (active.h.drag && moved) active.h.drag(api); }
    else if (orbiting) {
      lastTouch = performance.now();
      orb.th = clamp(orb.th - (e.clientX - lx) * 0.007, orb.minTh, orb.maxTh);
      if (o.lockPh !== true) orb.ph = clamp(orb.ph - (e.clientY - ly) * 0.006, orb.minPh, orb.maxPh);
    } else if (e.pointerType === "mouse") {
      const h = hit(e), p = h ? h.p : null;
      if (p !== hover) { if (hover && hover.h.out) hover.h.out(); hover = p; if (p && p.h.over) p.h.over(); canvas.style.cursor = p ? (p.h.drag ? "grab" : "pointer") : "grab"; }
      const r = canvas.getBoundingClientRect(); par.x = ((e.clientX - r.left) / r.width - 0.5) * -1; par.y = (e.clientY - r.top) / r.height - 0.5;
    }
    lx = e.clientX; ly = e.clientY;
  };
  const up = (e) => {
    pts.delete(e.pointerId); if (pts.size < 2) pinch = 0;
    if (active) { const a = active; active = null; if (!moved && a.h.click) a.h.click(api, a.point); if (a.h.up) a.h.up(api); }
    orbiting = false;
  };
  const wheel = (e) => { if (!orb.zoom) return; e.preventDefault(); orb.r = clamp(orb.r * (1 + Math.sign(e.deltaY) * 0.09), orb.minR, orb.maxR); };
  canvas.addEventListener("pointerdown", down); canvas.addEventListener("pointermove", move);
  canvas.addEventListener("pointerup", up); canvas.addEventListener("pointercancel", up);
  canvas.addEventListener("wheel", wheel, { passive: false });
  canvas.style.cursor = "grab";

  /* tilt-to-look on phones and tablets */
  const onTilt = (e) => {
    if (!gy.on || e.beta == null) return;
    if (gy.b0 == null) { gy.b0 = e.beta; gy.g0 = e.gamma; }
    gy.dth = clamp(-(e.gamma - gy.g0) * 0.012, -0.5, 0.5); gy.dph = clamp(-(e.beta - gy.b0) * 0.01, -0.35, 0.35);
  };
  async function tilt(on) {
    gy.on = on; gy.b0 = gy.g0 = null; gy.dth = gy.dph = 0;
    if (!on) { removeEventListener("deviceorientation", onTilt); return false; }
    try { if (typeof DeviceOrientationEvent !== "undefined" && DeviceOrientationEvent.requestPermission) { if ((await DeviceOrientationEvent.requestPermission()) !== "granted") { gy.on = false; return false; } } } catch (_) { gy.on = false; return false; }
    addEventListener("deviceorientation", onTilt); return true;
  }

  /* loop */
  const ticks = [], tweens = [];
  let raf = 0, last = 0, running = false, dead = false, time = 0;
  function size() {
    const p = canvas.parentElement; if (!p) return; const w = Math.max(2, p.clientWidth), h = Math.max(2, p.clientHeight);
    renderer.setSize(w, h, false); camera.aspect = w / h;
    camera.fov = (o.fov ?? 42) * (w < h ? 1.32 : 1); camera.updateProjectionMatrix();
  }
  const ro = new ResizeObserver(size); ro.observe(canvas.parentElement); size();
  function frame(now) {
    if (!running) return; raf = requestAnimationFrame(frame);
    const dt = Math.min(0.05, (now - last) / 1000 || 0.016); last = now; time += dt;
    for (let i = tweens.length - 1; i >= 0; i--) { const t = tweens[i]; t.t += dt * 1000; const k = Math.min(1, t.t / t.dur); t.fn(t.linear ? k : ease(k)); if (k >= 1) { tweens.splice(i, 1); t.res(); } }
    for (const f of ticks) f(dt, time);
    placeCamera(dt); renderer.render(scene, camera);
  }
  const stage = {
    THREE, renderer, scene, camera, orb, sun, hemi, canvas, api,
    onTick(fn) { ticks.push(fn); return fn; },
    tween(dur, fn, linear = false) { if (REDUCE && !linear) { fn(1); return Promise.resolve(); } return new Promise((res) => tweens.push({ t: 0, dur, fn, res, linear })); },
    wait(ms) { return new Promise((res) => tweens.push({ t: 0, dur: ms, fn() {}, res, linear: true })); },
    pick(obj, h) { const p = { obj, h, on: true }; picks.push(p); return p; },
    view(v, snap = false) { if (v.target) orb.target.set(...v.target); for (const k of ["r", "th", "ph"]) if (v[k] !== undefined) orb[k] = v[k]; if (snap) { cur.target.copy(orb.target); cur.r = orb.r; cur.th = orb.th; cur.ph = orb.ph; } },
    tilt, size,
    start() { if (running || dead) return; running = true; last = performance.now(); raf = requestAnimationFrame(frame); },
    stop() { running = false; cancelAnimationFrame(raf); },
    renderOnce() { placeCamera(0.016); renderer.render(scene, camera); },
    dispose() {
      dead = true; this.stop(); ro.disconnect(); tilt(false);
      canvas.removeEventListener("pointerdown", down); canvas.removeEventListener("pointermove", move);
      canvas.removeEventListener("pointerup", up); canvas.removeEventListener("pointercancel", up); canvas.removeEventListener("wheel", wheel);
      scene.traverse((n) => { if (n.geometry) n.geometry.dispose(); const ms = n.material ? (Array.isArray(n.material) ? n.material : [n.material]) : []; ms.forEach((m) => { if (m.map) m.map.dispose(); m.dispose(); }); });
      renderer.dispose(); try { renderer.forceContextLoss(); } catch (_) {}
    },
  };
  return stage;
}

/* ---------------------------------------------------------------- studio room
   Every lab happens at a bench in the same studio, so it feels like one real place.
   Bench top is y = 0. Floor is y = -2.6. */
export function room(scene, o = {}) {
  const g = group(scene), zone = o.zone ?? C.teal, [bw, bd] = o.bench ?? [11, 6.4];
  const FY = -2.6, WZ = -8, WX = -11;
  add(g, G.plane(44, 44), mat(o.floor ?? 0xdfe8f5, { rough: 0.9 }), [0, FY, 0], { rot: [-Math.PI / 2, 0, 0], cast: false });
  // coloured zone rug under the bench
  add(g, G.cyl(bw * 0.78, bw * 0.78, 0.04, 56), mat(zone, { rough: 0.95, opacity: 0.9 }), [0, FY + 0.03, 0.4], { cast: false });
  // back and side walls (one-sided, so they vanish when the camera swings behind them)
  add(g, G.plane(44, 13), mat(0xf3f7ff, { rough: 0.95 }), [0, FY + 6.5, WZ], { cast: false });
  add(g, G.plane(44, 1.1), mat(zone), [0, FY + 3.3, WZ + 0.02], { cast: false });
  add(g, G.plane(44, 13), mat(0xe9f0fb, { rough: 0.95 }), [WX, FY + 6.5, 0], { rot: [0, Math.PI / 2, 0], cast: false });
  add(g, G.plane(44, 1.1), mat(zone), [WX + 0.02, FY + 3.3, 0], { rot: [0, Math.PI / 2, 0], cast: false });
  // window
  const win = group(g, [5.5, FY + 7.2, WZ + 0.05]);
  add(win, G.plane(6, 3.6), new THREE.MeshBasicMaterial({ color: 0xbfe3ff }), [0, 0, 0], { cast: false, receive: false });
  add(win, G.box(6.3, 0.16, 0.12), C.white, [0, 1.8, 0.03]); add(win, G.box(6.3, 0.16, 0.12), C.white, [0, -1.8, 0.03]);
  add(win, G.box(0.16, 3.7, 0.12), C.white, [-3.1, 0, 0.03]); add(win, G.box(0.16, 3.7, 0.12), C.white, [3.1, 0, 0.03]); add(win, G.box(0.12, 3.7, 0.1), C.white, [0, 0, 0.03]);
  // shelf with kit boxes
  const sh = group(g, [-5.2, FY + 6.6, WZ + 0.45]);
  add(sh, G.box(7, 0.16, 0.9), C.woodDark, [0, 0, 0]);
  [C.coral, C.yellow, C.blue, C.violet, C.teal, C.yellow].forEach((c, i) => add(sh, G.box(0.85, 0.6 + (i % 3) * 0.22, 0.6), c, [-2.8 + i * 1.1, 0.4 + (i % 3) * 0.11, 0]));
  if (o.sign) { const s = label(o.sign, { bg: "#" + new THREE.Color(zone).getHexString(), size: 0.85, depthTest: true }); s.position.set(-5.2, FY + 8.6, WZ + 0.3); g.add(s); }
  // workbench
  if (o.bench !== false) {
    add(g, G.box(bw, 0.36, bd), mat(o.top ?? C.wood, { rough: 0.7 }), [0, -0.18, 0]);
    add(g, G.box(bw + 0.1, 0.12, bd + 0.1), C.woodDark, [0, -0.42, 0]);
    for (const [x, z] of [[-1, -1], [1, -1], [-1, 1], [1, 1]]) add(g, G.box(0.34, 2.2, 0.34), 0x5b6f8f, [x * (bw / 2 - 0.4), -1.5, z * (bd / 2 - 0.4)]);
    // stools
    for (const x of [-2.2, 2.2]) { add(g, G.cyl(0.62, 0.62, 0.16), zone, [x, -1.0, bd / 2 + 1.5]); add(g, G.cyl(0.09, 0.09, 1.6), 0x5b6f8f, [x, -1.8, bd / 2 + 1.5]); }
  }
  return g;
}

/* little helper character "Bolt" used in several scenes */
export function bolt(parent, s = 1) {
  const b = group(parent); b.scale.setScalar(s);
  add(b, G.box(0.9, 0.8, 0.7), C.white, [0, 0.55, 0]);
  add(b, G.box(0.76, 0.58, 0.62), C.white, [0, 1.3, 0]);
  const eye = new THREE.MeshBasicMaterial({ color: C.night });
  add(b, G.sph(0.09), eye, [-0.17, 1.34, 0.32], { cast: false }); add(b, G.sph(0.09), eye, [0.17, 1.34, 0.32], { cast: false });
  add(b, G.cyl(0.03, 0.03, 0.3), C.violet, [0, 1.74, 0]);
  b.userData.bulb = add(b, G.sph(0.09), mat(C.coral, { emissive: C.coral, ei: 0.8 }), [0, 1.92, 0]);
  add(b, G.box(0.36, 0.14, 0.05), C.yellow, [0, 0.62, 0.36]);
  add(b, G.cyl(0.16, 0.16, 0.14), C.night, [-0.3, 0.12, 0], { rot: [0, 0, Math.PI / 2] }); add(b, G.cyl(0.16, 0.16, 0.14), C.night, [0.3, 0.12, 0], { rot: [0, 0, Math.PI / 2] });
  return b;
}
