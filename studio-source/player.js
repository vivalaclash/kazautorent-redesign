import * as THREE from 'three';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';
import { MeshoptDecoder } from 'three/addons/libs/meshopt_decoder.module.js';
import { Reflector } from 'three/addons/objects/Reflector.js';

const limits = {
  high: { dpr: 1.65, fps: 48, probes: 256, reflect: true },
  medium: { dpr: 1.15, fps: 32, probes: 128, reflect: false },
  low: { dpr: 1, fps: 24, probes: 96, reflect: false },
};
const cameraViews = {
  studio: { a: 0.79, d: 7.7, h: 2.45, focus: 0.87 },
  front:  { a: 0, d: 7.3, h: 2.15, focus: 0.85 },
  side:   { a: Math.PI / 2, d: 7.9, h: 2.20, focus: 0.86 },
  rear:   { a: Math.PI, d: 7.5, h: 2.24, focus: 0.86 },
  detail: { a: 0.66, d: 5.2, h: 1.78, focus: 0.83, x: 0.15, z: 0.95 },
  glass:  { a: 1.19, d: 6.05, h: 3.08, focus: 1.06, x: 0.23 },
};
const scriptPoses = ['studio','side','detail','glass','studio'].map(key => cameraViews[key]);
const poseKeys = ['a','d','h','focus','x','z'];

function getCloseAngle(newAngle, oldAngle) {
  return oldAngle + Math.atan2(Math.sin(newAngle-oldAngle),Math.cos(newAngle-oldAngle));
}

function tunedPose(name, mode) {
  const view = cameraViews[name] || cameraViews.studio;
  return { ...view, a: mode === 'hero' && name === 'studio' ? -0.83 : view.a };
}

function makeProbe(renderer, options) {
  const pmrem = new THREE.PMREMGenerator(renderer);
  const scene = new THREE.Scene();
  scene.background = new THREE.Color(0x28272b);
  const fixtures = [
    {size:[7.0,2.50],pos:[-1,4.6,3],color:0xffe6c6,power:4},
    {size:[8.4,1.05],pos:[0.8,4.0,-3.3],color:0xd9eaff,power:3.4},
    {size:[1.1,4.25],pos:[-4.9,2.0,0.3],color:0xe9f3ff,power:2.6},
    {size:[1.4,4.4],pos:[4.8,2.5,-0.5],color:0xffdda9,power:3.3},
    {size:[0.43,7.5],pos:[0,2.0,6],color:0xffe2b9,power:2.9},
    {size:[9.0,3.8],pos:[0,-2.5,0],color:0x7f6d61,power:1.55},
  ];
  for (const f of fixtures) {
    const material = new THREE.MeshBasicMaterial({ color: new THREE.Color(f.color).multiplyScalar(f.power), side: THREE.DoubleSide });
    const panel = new THREE.Mesh(new THREE.PlaneGeometry(...f.size), material);
    panel.position.set(...f.pos);
    panel.lookAt(0,0.85,0);
    scene.add(panel);
  }
  const probe = pmrem.fromScene(scene, 0.04, 0.1, 25, { size: options.probes });
  scene.traverse(node => {
    node.geometry?.dispose();
    if (node.material) node.material.dispose();
  });
  pmrem.dispose();
  return probe;
}

function makeShadow() {
  const surface = document.createElement('canvas');
  surface.width = surface.height = 128;
  const context = surface.getContext('2d');
  const gradient = context.createRadialGradient(64,64,8,64,64,62);
  gradient.addColorStop(0,'rgba(0,0,0,.98)');
  gradient.addColorStop(.52,'rgba(0,0,0,.79)');
  gradient.addColorStop(1,'rgba(0,0,0,0)');
  context.fillStyle = gradient;
  context.fillRect(0,0,128,128);
  const tex = new THREE.CanvasTexture(surface);
  const plane = new THREE.Mesh(new THREE.PlaneGeometry(3.35,6.35), new THREE.MeshBasicMaterial({ map:tex, depthWrite:false, transparent:true, opacity:.9, polygonOffset:true, polygonOffsetFactor:-1 }));
  plane.position.y = .016;
  plane.rotation.x = -Math.PI/2;
  return plane;
}

function disposeTree(node) {
  const geometry = new Set(), materials = new Set(), textures = new Set();
  node.traverse(child => {
    if (child.geometry) geometry.add(child.geometry);
    if (child.skeleton) child.skeleton.dispose();
    for (const material of Array.isArray(child.material) ? child.material : [child.material]) {
      if (!material) continue;
      materials.add(material);
      for (const value of Object.values(material)) if (value?.isTexture) textures.add(value);
    }
  });
  const imageBitmap = new Set();
  for (const texture of textures) {
    const image = texture.source?.data;
    if (typeof ImageBitmap !== 'undefined' && image instanceof ImageBitmap) imageBitmap.add(image);
    texture.dispose();
  }
  for (const image of imageBitmap) image.close();
  for (const item of materials) item.dispose();
  for (const item of geometry) item.dispose();
}

export async function makeView(viewport, model, options) {
  const mode = viewport.dataset.mode || 'showroom';
  const surface = viewport.querySelector('[data-webgl]');
  if (!surface) throw new Error('Площадка 3D недоступна');
  const quality = limits[options.quality] || limits.medium;
  const controller = new AbortController();
  const externalAbort = () => controller.abort();
  options.signal?.addEventListener('abort', externalAbort, { once:true });
  let renderer, scene, probe, mirror, group, mixer, frame = 0, resize, stopped = false, windowVisible = !document.hidden;
  let auto = false, visible = true, last = 0, warmupStarted = 0;
  let slowFrames = 0, resolutionScale = 1, cockpit = false;
  let runningAnimation = null;
  let hasAnimation = false;
  const configuredPose = (name) => {
    const view = tunedPose(name,mode);
    if (name==='studio' && Number.isFinite(model.camera?.yaw)) {
      view.a = THREE.MathUtils.degToRad(model.camera.yaw);
    }
    return view;
  };
  let aim = configuredPose('studio');
  const pose = { ...aim };
  let pointerYaw = 0, pointerLift = 0, zoomFactor = 1;
  let reduced = options.reduced;
  let selectedSpot = null;
  const points = [];
  const listeners = [];
  const clips = new Map();
  const lamps = new Map();
  const on = (target,event,handler,settings) => {
    target.addEventListener(event,handler,settings);
    listeners.push(() => target.removeEventListener(event,handler,settings));
  };
  function destroy() {
    if (stopped) return;
    stopped = true;
    controller.abort();
    options.signal?.removeEventListener('abort',externalAbort);
    cancelAnimationFrame(frame);
    resize?.disconnect();
    listeners.forEach(remove => remove());
    if (group && mixer) { mixer.stopAllAction(); mixer.uncacheRoot(group); }
    if (scene) disposeTree(scene);
    mirror?.dispose();
    probe?.dispose();
    if (renderer) {
      renderer.renderLists.dispose();
      renderer.dispose();
      renderer.forceContextLoss();
      renderer.domElement.remove();
    }
    viewport.removeAttribute('data-live');
    viewport.querySelectorAll('[data-hotspot]').forEach(button => { button.hidden = true; });
  }
  try {
    controller.signal.throwIfAborted?.();
    renderer = new THREE.WebGLRenderer({ alpha:true, antialias:options.quality === 'high', powerPreference:options.quality === 'high' ? 'high-performance':'default' });
    renderer.setClearColor(0,0);
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.13;
    renderer.transmissionResolutionScale = options.quality === 'high' ? .52 : .33;
    renderer.domElement.setAttribute('aria-hidden','true');
    surface.append(renderer.domElement);
    on(renderer.domElement,'webglcontextlost',event => {
      event.preventDefault();
      destroy();
      options.onLoss?.();
    });
    scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(36,1,.1,80);
    probe = makeProbe(renderer,quality);
    scene.environment = probe.texture;
    scene.environmentIntensity = 0.98;
    const sun = new THREE.DirectionalLight(0xffe2bc,2.75);
    sun.position.set(-4.5,7.8,5.1);
    const rim = new THREE.DirectionalLight(0xc5d5ff,2.3);
    rim.position.set(3.5,4.2,-4.25);
    const side = new THREE.DirectionalLight(0xffffff,.82);
    side.position.set(6,1.5,5);
    scene.add(sun,rim,side,new THREE.HemisphereLight(0xf0f2ff,0x645346,1.25));
    if (quality.reflect) {
      mirror = new Reflector(new THREE.PlaneGeometry(17,17), {color:0x363840,textureWidth:512,textureHeight:512});
      mirror.rotation.x = -Math.PI/2;
      mirror.material.transparent = true;
      mirror.material.depthWrite = false;
      mirror.material.fragmentShader = mirror.material.fragmentShader.replace('#include <tonemapping_fragment>', 'gl_FragColor.a = 0.22;\n#include <tonemapping_fragment>');
      mirror.renderOrder = -2;
      scene.add(mirror);
    }
    scene.add(makeShadow());
    const response = await fetch(model.file, { signal:controller.signal, cache:'force-cache' });
    if (!response.ok) throw new Error('Модель временно недоступна');
    const bytes = await response.arrayBuffer();
    if (model.maxBytes && bytes.byteLength > model.maxBytes) throw new Error('Модель превышает допустимый размер');
    const loader = new GLTFLoader().setMeshoptDecoder(MeshoptDecoder);
    const path = new URL('.',new URL(model.file,location.href)).href;
    const gltf = await loader.parseAsync(bytes,path);
    if (controller.signal.aborted) {
      disposeTree(gltf.scene);
      throw new DOMException('Aborted','AbortError');
    }
    group = gltf.scene;
    const stage = new THREE.Group();
    stage.add(group);
    group.rotation.y += THREE.MathUtils.degToRad(model.rotation || 0);
    group.updateMatrixWorld(true);
    const box = new THREE.Box3().setFromObject(group);
    if (box.isEmpty()) throw new Error('3D-модель пуста');
    const extent = box.getSize(new THREE.Vector3());
    const center = box.getCenter(new THREE.Vector3());
    const scale = 4.7 / Math.max(extent.x,extent.z) * (model.scale || 1);
    stage.scale.setScalar(scale);
    stage.position.set(-center.x*scale,-box.min.y*scale + .012,-center.z*scale);
    scene.add(stage);
    group.traverse(mesh => {
      if (!mesh.isMesh) return;
      for (const material of Array.isArray(mesh.material) ? mesh.material : [mesh.material]) {
        if (!material) continue;
        if (material.isMeshStandardMaterial) material.envMapIntensity = model.envMapIntensity || 1.12;
        if (model.lampMaterials?.includes(material.name) && material.emissive && !lamps.has(material)) {
          lamps.set(material,{ original:material.emissiveIntensity, color:material.emissive.clone() });
        }
      }
    });
    if (gltf.animations.length) mixer = new THREE.AnimationMixer(group);
    for (const [key,label] of Object.entries(model.clips || {})) {
      const match = gltf.animations.find(item => item.name === label);
      if (match) clips.set(key,match);
    }

    const projected = new THREE.Vector3();
    const viewDir = new THREE.Vector3();
    const target = new THREE.Vector3();
    function attachPoints() {
      if (mode === 'hero') return;
      for (const data of model.hotspots || []) {
        const button = viewport.querySelector('[data-hotspot="'+data.id+'"]');
        if (!button) continue;
        const pos = new THREE.Vector3(...data.position);
        const normal = new THREE.Vector3(...data.normal).normalize();
        points.push({button,pos,normal,id:data.id});
        on(button,'click',() => {
          selectedSpot = data.id;
          options.onPoint?.(data);
          schedule();
        });
      }
    }
    attachPoints();

    function drawPoints() {
      for (const {button,pos,normal,id} of points) {
        const seen = viewDir.subVectors(camera.position,pos).normalize().dot(normal) > .12;
        projected.copy(pos).project(camera);
        const inside = Math.abs(projected.x)<.96 && Math.abs(projected.y)<.96 && Math.abs(projected.z)<1;
        button.hidden = !(seen && inside);
        button.style.left = (projected.x*.5+.5)*100 + '%';
        button.style.top = (-projected.y*.5+.5)*100 + '%';
        button.setAttribute('aria-pressed',String(selectedSpot === id));
      }
    }
    function updateSize() {
      const rect = surface.getBoundingClientRect();
      if (!rect.width || !rect.height) return;
      camera.aspect = rect.width / rect.height;
      camera.fov = mode === 'hero' && camera.aspect > 1.3 ? 31 : (camera.aspect < .95 ? 49 : 36);
      camera.updateProjectionMatrix();
      const hardware = Math.min(window.devicePixelRatio || 1, quality.dpr, Math.sqrt(1400000/(rect.width*rect.height)));
      renderer.setPixelRatio(Math.max(.7,hardware*resolutionScale));
      renderer.setSize(rect.width,rect.height,false);
      schedule();
    }

    function schedule() {
      if (!stopped && visible && windowVisible && !frame) frame = requestAnimationFrame(render);
    }
    function render(time) {
      frame = 0;
      if (!visible || !windowVisible || stopped) return;
      if (last && time-last < (1000/quality.fps)-2) { frame = requestAnimationFrame(render); return; }
      const elapsed = last ? time-last : 0;
      const dt = elapsed ? Math.min(elapsed/1000,.065) : .016;
      last = time;
      if (!warmupStarted) warmupStarted = time;
      if (auto && !reduced) aim.a += dt*.36;
      const t = 1-Math.exp(-dt*12.5);
      let moving = false;
      for (const field of poseKeys) {
        const delta = (aim[field]||0) - (pose[field]||0);
        if (Math.abs(delta) > .003) moving = true;
        pose[field] = (pose[field]||0) + delta*(reduced ? 1:t);
      }
      const reveal = reduced ? 1 : Math.min(1,(time-warmupStarted)/680);
      renderer.toneMappingExposure = 0.63 + reveal*.50;
      side.intensity = .82 + pointerYaw*1.1;
      const mobile = camera.aspect < 0.98 ? 1.08 : 1;
      const distance = pose.d * mobile * zoomFactor;
      if (cockpit && model.cockpit) {
        camera.fov = 63;
        camera.near = .025;
        camera.position.set(...model.cockpit.position);
        target.set(...model.cockpit.target);
      } else {
        camera.fov = mode === 'hero' && camera.aspect > 1.3 ? 31 : (camera.aspect < .95 ? 49 : 36);
        camera.near = .1;
        camera.position.set(Math.sin(pose.a+pointerYaw)*distance + (pose.x||0), (pose.h+pointerLift)*zoomFactor, Math.cos(pose.a+pointerYaw)*distance + (pose.z||0));
        target.set(pose.x||0,pose.focus,pose.z||0);
      }
      camera.updateProjectionMatrix();
      camera.lookAt(target);
      if (mixer && hasAnimation) mixer.update(dt);
      renderer.render(scene,camera);
      drawPoints();
      document.documentElement.dataset.karWebglDraws = String(renderer.info.render.calls);
      document.documentElement.dataset.karWebglTriangles = String(renderer.info.render.triangles);
      document.documentElement.dataset.karGpuGeometries = String(renderer.info.memory.geometries);
      document.documentElement.dataset.karGpuTextures = String(renderer.info.memory.textures);
      const animated = moving || auto && !reduced || hasAnimation || reveal < 1;
      if (animated && elapsed > 2000/quality.fps && elapsed < 400) {
        slowFrames += 1;
        if (slowFrames >= 16 && resolutionScale > .71) {
          slowFrames = 0;
          resolutionScale *= .87;
          updateSize();
        }
      } else slowFrames = Math.max(0,slowFrames-1);
      if (animated && !frame) frame = requestAnimationFrame(render);
      if (!viewport.hasAttribute('data-live')) {
        viewport.setAttribute('data-live','');
        options.onReady?.({ actions:[...clips.keys(),...(model.cockpit ? ['interior'] : [])], lights:lamps.size > 0 });
      }
    }
    if (mixer) on(mixer,'finished',() => { hasAnimation = false; schedule(); });
    function setView(name) {
      cockpit = false;
      const next = configuredPose(name);
      aim = {...next,a:getCloseAngle(next.a,aim.a)};
      pointerYaw = pointerLift = 0;
      zoomFactor = 1;
      schedule();
    }
    function orbit(dx,dy) {
      cockpit = false;
      auto = false;
      aim.a -= dx * .008;
      aim.h = THREE.MathUtils.clamp(aim.h + dy*.014,1.2,4.7);
      schedule();
    }
    function zoom(delta) { zoomFactor = THREE.MathUtils.clamp(zoomFactor*delta,.63,1.40); schedule(); }
    function toggleLight(on) {
      for (const [material, source] of lamps) {
        material.emissive.copy(source.color);
        if (on && material.emissive.getHex() === 0) material.emissive.set(0xffe9cf);
        material.emissiveIntensity = on ? Math.max(2.5,source.original) : 0;
      }
      schedule();
    }
    function play(key) {
      if (key==='interior' && model.cockpit) {
        cockpit=!cockpit;
        auto=false;
        schedule();
        return;
      }
      const clip = clips.get(key);
      if (!clip || !mixer) return;
      runningAnimation?.stop();
      runningAnimation = mixer.clipAction(clip).reset().setLoop(THREE.LoopOnce,1);
      runningAnimation.clampWhenFinished = false;
      runningAnimation.play();
      hasAnimation = true;
      schedule();
    }
    const pointers = new Map();
    const distanceBetween = () => {
      if (pointers.size !== 2) return 0;
      const [a,b] = pointers.values();
      return Math.hypot(a.x-b.x,a.y-b.y);
    };
    on(surface,'pointerdown',event => {
      if (event.button !== 0 || !event.isPrimary && event.pointerType !== 'touch') return;
      pointers.set(event.pointerId,{x:event.clientX,y:event.clientY});
      surface.setPointerCapture?.(event.pointerId);
      surface.classList.add('is-grabbing');
      options.onInteract?.();
    });
    on(surface,'pointermove',event => {
      const old = pointers.get(event.pointerId);
      if (!old) return;
      const prev = distanceBetween();
      pointers.set(event.pointerId,{x:event.clientX,y:event.clientY});
      if (prev) { const next = distanceBetween(); if (next>3) zoom(prev/next); return; }
      const dx = event.clientX-old.x, dy=event.clientY-old.y;
      if (event.pointerType === 'touch' && Math.abs(dy) > Math.abs(dx)*1.25) return;
      orbit(dx,event.pointerType === 'touch' ? 0 : dy);
    });
    const release = event => {
      pointers.delete(event.pointerId);
      if (!pointers.size) surface.classList.remove('is-grabbing');
    };
    for (const event of ['pointerup','pointercancel','lostpointercapture']) on(surface,event,release);
    on(surface,'keydown',event => {
      const keys = { ArrowLeft:()=>orbit(-33,0),ArrowRight:()=>orbit(33,0),ArrowUp:()=>orbit(0,-12),ArrowDown:()=>orbit(0,12), '+':()=>zoom(.88), '-':()=>zoom(1.13), Home:()=>setView('studio') };
      if (!keys[event.key]) return;
      event.preventDefault();
      options.onInteract?.();
      keys[event.key]();
    });
    if (mode === 'hero') on(viewport,'pointermove',event => {
      if (reduced || event.pointerType !== 'mouse') return;
      const rect = viewport.getBoundingClientRect();
      pointerYaw = THREE.MathUtils.clamp((event.clientX - rect.x)/rect.width-.5,-.5,.5)*.24;
      pointerLift = THREE.MathUtils.clamp((event.clientY - rect.y)/rect.height-.5,-.5,.5)*.45;
      schedule();
    });
    on(document,'visibilitychange',() => {
      windowVisible = !document.hidden;
      if (!windowVisible) {cancelAnimationFrame(frame);frame=0;}
      else {last=0;schedule();}
    });
    const observer = new ResizeObserver(updateSize);
    resize = observer;
    observer.observe(surface);
    if (!reduced && mode === 'hero') pose.a-=.16;
    updateSize();
    return {
      destroy,setView,zoom,toggleLight,play,
      setVisible(value) {
        visible=value;
        if (!visible) {cancelAnimationFrame(frame);frame=0;}
        else {last=0;schedule();}
      },
      setReduced(value) { reduced=value; if(reduced)auto=false; schedule(); },
      setAuto(value) { auto=value && !reduced; schedule(); },
      setStory(progress) {
        const clamped=THREE.MathUtils.clamp(progress,0,scriptPoses.length-1);
        const step=Math.min(Math.floor(clamped),scriptPoses.length-2);
        const amount=clamped-step;
        const from=scriptPoses[step], to=scriptPoses[step+1];
        aim=Object.fromEntries(poseKeys.map(key=>[key,THREE.MathUtils.lerp(from[key]||0,to[key]||0,amount)]));
        aim.a=getCloseAngle(aim.a,pose.a);
        schedule();
      },
    };
  } catch(error) {
    destroy();
    throw error;
  }
}
