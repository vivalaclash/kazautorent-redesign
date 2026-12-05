const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
const surfaceModules = new URL('./showroom-player.js', import.meta.url);
const defaultConfig = new URL('./showroom-models.json', import.meta.url);
const configurations = new Map();
let engine;
let coordinator = null;

function loadConfig(url) {
  if (!configurations.has(url)) {
    configurations.set(url, fetch(url).then(response => {
      if (!response.ok) throw new Error('Автосалон временно недоступен');
      return response.json();
    }));
  }
  return configurations.get(url);
}

function autoQuality() {
  const connection = navigator.connection;
  if (connection?.saveData) return 'photo';
  if (navigator.deviceMemory && navigator.deviceMemory <= 2 || navigator.hardwareConcurrency && navigator.hardwareConcurrency <= 2) return 'low';
  if (matchMedia('(pointer:coarse)').matches || navigator.deviceMemory && navigator.deviceMemory < 6) return 'medium';
  return 'high';
}
const formatMoney = new Intl.NumberFormat('ru-KZ', { maximumFractionDigits: 2 });
const readQuality = () => {
  try {
    const value = localStorage.getItem('kar-showroom-quality');
    return ['auto','low','medium','high','photo'].includes(value) ? value : 'auto';
  } catch {
    return 'auto';
  }
};

function setupViewer(root, manager) {
  const mode = root.dataset.mode || 'showroom';
  const base = new URL(root.dataset.config || defaultConfig, location.href);
  const surface = root.querySelector('[data-webgl]');
  const fallback = root.querySelector('[data-poster]');
  const status = root.querySelector('[data-view-status]');
  const start = root.querySelector('[data-load-3d]');
  const select = root.querySelector('[data-select-model]');
  const quality = root.querySelector('[data-quality]');
  const title = root.querySelector('[data-model-title]');
  const info = root.querySelector('[data-model-description]');
  const attribution = root.querySelector('[data-attribution]');
  const product = root.querySelector('[data-product-link]');
  const booking = root.querySelector('[data-model-booking]');
  const initialProductUrl = product?.href;
  const autoButton = root.querySelector('[data-auto]');
  const flight = root.querySelector('[data-point-panel]');
  const actions = [...root.querySelectorAll('[data-action]')];
  let config, player, loading, active = false, auto = false, releaseTimer = 0, storyProgress = 0;
  let modeQuality = readQuality();
  let selected = root.dataset.model || null;
  let failed = false;
  let activated = mode !== 'product';
  let actualQuality = '';

  function announce(text) {
    if (status) { status.textContent = text; status.hidden = !text; }
  }
  function applyControlState(ready, caps = {}) {
    for (const control of root.querySelectorAll('[data-needs-view]')) control.disabled = !ready;
    for (const button of actions) {
      button.hidden = button.dataset.action === 'lights' ? !caps.lights : !(caps.actions || []).includes(button.dataset.action);
    }
    if (autoButton) {
      autoButton.setAttribute('aria-pressed',String(auto && ready));
      autoButton.textContent = auto && ready ? 'Пауза' : 'Автовращение';
      autoButton.disabled = !ready || reducedMotion.matches;
    }
  }
  function posterFor(model) {
    if (model.poster && fallback && mode !== 'hero') fallback.src = new URL(model.poster,base).href;
    if (title) title.textContent = model.name;
    if (info) info.textContent = model.description || '';
    if (attribution) {
      attribution.textContent = [model.author,model.license].filter(Boolean).join(' · ') || 'Источник модели';
      attribution.hidden = !model.source;
      if (model.source) attribution.href = model.source;
    }
    if (product) {
      product.href = model.details || initialProductUrl;
      product.textContent = model.details ? 'Карточка автомобиля' : 'Автомобили в аренду';
    }
    if (booking) {
      booking.hidden = !model.booking;
      if (model.booking) booking.href = model.booking;
    }
  }
  function destroy() {
    loading?.abort();
    loading = null;
    player?.destroy();
    player = null;
    root.removeAttribute('data-live');
    applyControlState(false);
    if (flight) flight.hidden = true;
  }
  async function synchronizeModel() {
    config ||= await loadConfig(base.href);
    const requested = config.models[selected];
    const model = requested || config.models[config.hero];
    if (!model || (mode === 'product' && !requested)) throw new Error('Для этой карточки доступна фотогалерея.');
    if (select && !select.options.length) {
      for (const key of config.order || Object.keys(config.models)) {
        const listed = config.models[key];
        if (listed) select.add(new Option(listed.name,key));
      }
    }
    if (select) select.value = requested ? selected : config.hero;
    posterFor(model);
    return model;
  }
  async function mount(force = false) {
    if (!active && !force || !activated || loading || player || failed && !force) return;
    if (force) failed = false;
    actualQuality = modeQuality === 'auto' ? autoQuality() : modeQuality;
    if (actualQuality === 'photo') {
      announce('Фото · 3D можно включить вручную');
      if (start) {start.hidden=false;start.textContent='Включить 3D';}
      if (select) synchronizeModel().catch(() => {});
      return;
    }
    const token = new AbortController();
    loading = token;
    root.dataset.qualityActive = actualQuality;
    announce('Загружаем 3D');
    if (start) start.hidden = true;
    try {
      const model = await synchronizeModel();
      if (token.signal.aborted) return;
      engine ||= import(surfaceModules.href);
      const { makeView } = await engine;
      if (token.signal.aborted) return;
      player = await makeView(root,{...model,file:new URL(model.file,base).href},{
        quality:actualQuality,
        reduced:reducedMotion.matches,
        signal:token.signal,
        onReady(caps) {
          if (start) start.hidden = true;
          announce('');
          applyControlState(true,caps);
          root.dataset.ready = 'true';
        },
        onInteract() {
          auto = false;
          player?.setAuto(false);
          if (autoButton) {autoButton.setAttribute('aria-pressed','false');autoButton.textContent='Автовращение';}
        },
        onPoint(point) {
          if (!flight) return;
          flight.querySelector('strong').textContent=point.label;
          flight.querySelector('p').textContent=point.description;
          flight.hidden=false;
        },
        onLoss() {
          failed=true;
          player=null;
          announce('Доступен просмотр фото');
          if (start) {start.hidden=false;start.textContent='Попробовать 3D снова';}
          applyControlState(false);
        },
      });
      if (token.signal.aborted) { player.destroy();player=null;return; }
      player.setVisible(active);
      player.setAuto(auto);
      if (mode === 'story') player.setStory(storyProgress);
    } catch (error) {
      if (token.signal.aborted) return;
      failed=true;
      root.dataset.fallback='true';
      announce('3D недоступно · показано фото');
      if (start) {start.hidden=false;start.textContent='Попробовать 3D снова';}
      applyControlState(false);
    } finally {
      if (loading===token) loading=null;
    }
  }

  if (quality) quality.value=modeQuality;
  start?.addEventListener('click',() => {
    activated=true;
    if ((modeQuality === 'auto' && autoQuality() === 'photo') || modeQuality === 'photo') {
      modeQuality='low';
      if (quality) quality.value='low';
    }
    manager.activate(root);
    mount(true);
  });
  select?.addEventListener('change',() => {
    destroy();
    selected=select.value;
    delete root.dataset.ready;
    delete root.dataset.fallback;
    failed=false;
    synchronizeModel().then(() => mount(true)).catch(() => announce('Модель временно недоступна'));
  });
  quality?.addEventListener('change',() => {
    modeQuality=quality.value;
    try { localStorage.setItem('kar-showroom-quality',modeQuality); } catch {}
    destroy();
    delete root.dataset.ready;
    delete root.dataset.fallback;
    failed=false;
    mount(true);
  });
  root.querySelectorAll('[data-camera]').forEach(button => button.addEventListener('click',() => {
    auto=false;
    player?.setAuto(false);
    root.querySelectorAll('[data-camera]').forEach(item=>item.setAttribute('aria-pressed',String(item===button)));
    if (autoButton) {autoButton.setAttribute('aria-pressed','false');autoButton.textContent='Автовращение';}
    player?.setView(button.dataset.camera);
    if (flight) flight.hidden=true;
  }));
  root.querySelectorAll('[data-zoom]').forEach(button => button.addEventListener('click',() => player?.zoom(Number(button.dataset.zoom))));
  root.querySelector('[data-reset]')?.addEventListener('click', () => {
    player?.setView('studio');
    root.querySelectorAll('[data-camera]').forEach(item => item.setAttribute('aria-pressed',String(item.dataset.camera==='studio')));
    if (flight) flight.hidden=true;
  });
  autoButton?.addEventListener('click',() => {
    auto=!auto;player?.setAuto(auto);autoButton.setAttribute('aria-pressed',String(auto));autoButton.textContent=auto?'Пауза':'Автовращение';
  });
  root.querySelector('[data-close-point]')?.addEventListener('click', () => { if(flight)flight.hidden=true; });
  root.querySelector('[data-fullscreen]')?.addEventListener('click',async() => {
    if(document.fullscreenElement){await document.exitFullscreen();return;}
    if(root.requestFullscreen) {
      try { await root.requestFullscreen(); return; } catch {}
    }
    const focus=root.querySelector('[data-fullscreen]');
    const open=root.classList.toggle('kar-view-expanded');
    document.documentElement.classList.toggle('kar-viewer-lock',open);
    focus?.setAttribute('aria-pressed',String(open));
  });
  document.addEventListener('keydown',event => {
    if(event.key==='Escape' && root.classList.contains('kar-view-expanded')){
      root.classList.remove('kar-view-expanded');
      document.documentElement.classList.remove('kar-viewer-lock');
      root.querySelector('[data-fullscreen]')?.setAttribute('aria-pressed','false');
    }
  });
  for (const button of actions) {
    button.addEventListener('click',() => {
      const key=button.dataset.action;
      if(key==='lights') {
        const next=button.getAttribute('aria-pressed')!=='true';
        button.setAttribute('aria-pressed',String(next));player?.toggleLight(next);
      } else player?.play(key);
    });
  }
  reducedMotion.addEventListener?.('change',event=>{
    player?.setReduced(event.matches);
    if(autoButton) autoButton.disabled=event.matches || !player;
  });
  if (surface && mode !== 'story') surface.tabIndex=0;
  applyControlState(false);
  return {
    active(value) {
      if (active===value) return;
      active=value;
      if (active) {
        clearTimeout(releaseTimer);
        if (player) player.setVisible(true);
        else if (activated) {
          const begin=()=>{if(active)mount();};
          if(mode==='hero' && 'requestIdleCallback' in window) requestIdleCallback(begin,{timeout:850});
          else begin();
        }
      } else {
        player?.setVisible(false);
        releaseTimer=window.setTimeout(()=>{if(!active)destroy();},4200);
      }
    },
    setStory(progress) {
      storyProgress=progress;
      player?.setStory(progress);
    },
  };
}

function boot() {
  const elements=[...document.querySelectorAll('[data-kar-3d]')];
  if(!elements.length)return;
  const ratios=new Map();
  const viewers=new Map();
  let active;
  coordinator={
    activate(element) {
      if (active===element) return;
      if (active) viewers.get(active)?.active(false);
      active=element;
      if (active) viewers.get(active)?.active(true);
    },
  };
  elements.forEach(root=>viewers.set(root,setupViewer(root,coordinator)));
  if(!('IntersectionObserver' in window))coordinator.activate(elements[0]);
  else {
    const observer=new IntersectionObserver(entries=>{
      entries.forEach(entry=>ratios.set(entry.target,entry.isIntersecting?entry.intersectionRatio:0));
      if(document.fullscreenElement || document.querySelector('.kar-view-expanded')) return;
      const best=elements.filter(element=>(ratios.get(element)||0)>.19).sort((a,b)=>ratios.get(b)-ratios.get(a))[0];
      if(active && best && (ratios.get(active)||0)>.26 && ratios.get(best)-ratios.get(active)<.13) return;
      coordinator.activate(best);
    },{threshold:[0,.12,.19,.26,.4,.55,.72,1]});
    elements.forEach(element=>observer.observe(element));
  }
  const story=document.querySelector('[data-scroll-story]');
  if(story){
    const viewport=story.querySelector('[data-kar-3d]');
    const sections=[...story.querySelectorAll('[data-story-chapter]')];
    let requested=false;
    const update=()=>{
      requested=false;
      const focus=innerHeight*.57;
      const centers=sections.map(chapter=>{const box=chapter.getBoundingClientRect();return box.top+box.height*.52;});
      let progress=0;
      for(let i=0;i<centers.length-1;i++){
        if(focus>=centers[i+1])progress=i+1;
        else if(focus>=centers[i]) {progress=i+(focus-centers[i])/(centers[i+1]-centers[i]);break;}
      }
      const activeChapter=Math.round(progress);
      sections.forEach((element,index)=>element.classList.toggle('is-current',index===activeChapter));
      story.style.setProperty('--kar-story-fill',String(progress/Math.max(1,sections.length-1)));
      if(!reducedMotion.matches)viewers.get(viewport)?.setStory(progress);
    };
    addEventListener('scroll',()=>{if(!requested){requested=true;requestAnimationFrame(update);}},{passive:true});
    addEventListener('resize',update,{passive:true});
    update();
  }
}
boot();
