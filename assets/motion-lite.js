const reduced = matchMedia('(prefers-reduced-motion: reduce)');
let cardObserver;
try {
  cardObserver = new IntersectionObserver(entries => {
    for (const entry of entries) {
      if (!entry.isIntersecting) continue;
      entry.target.classList.add('kar-card-enter');
      cardObserver.unobserve(entry.target);
    }
  },{ threshold:.2 });
} catch {}
function prepareCatalogue() {
  if (!cardObserver || reduced.matches) return;
  for (const grid of document.querySelectorAll('.kar-grid-cars,.kar-grid-catalog,.kar-compare')) {
    [...grid.querySelectorAll('.kar-card')].forEach((card,index) => {
      if (card.classList.contains('kar-card-enter')) return;
      card.style.setProperty('--kar-card-order',String(index%4));
      cardObserver.observe(card);
    });
  }
}
prepareCatalogue();
document.addEventListener('kar:cards',prepareCatalogue);
if (matchMedia('(hover:hover) and (pointer:fine)').matches) {
  document.addEventListener('pointermove',event => {
    if(reduced.matches) return;
    const card=event.target.closest('.kar-card');
    if(!card)return;
    const {left,top,width,height}=card.getBoundingClientRect();
    card.style.setProperty('--motion-ry',((event.clientX-left)/width-.5)*3+'deg');
    card.style.setProperty('--motion-rx',((event.clientY-top)/height-.5)*-3+'deg');
  },{passive:true});
}
document.addEventListener('click',event=>{
  if(reduced.matches)return;
  const button=event.target.closest('.kar-card-actions [data-pick]');
  if(!button)return;
  button.classList.remove('kar-picked-motion');
  requestAnimationFrame(()=>button.classList.add('kar-picked-motion'));
});
document.addEventListener('animationend',event=>{
  if(event.animationName==='kar-pick-pop') event.target.classList.remove('kar-picked-motion');
});
const navigation = document.querySelector('.kar-nav');
const catalogLink = navigation?.querySelector('a');
if (catalogLink && !navigation.querySelector('a[href$="/showroom/"],a[href*="kar_view=showroom"]')) {
  const showroom = document.createElement('a');
  showroom.textContent = '3D-автосалон';
  showroom.href = new URL('../showroom/',catalogLink.href).href;
  catalogLink.after(showroom);
}

const cleanRoute = value => new URL(value,location.href).pathname.replace(/\/$/,'');
const cardMedia = route => {
  for (const link of document.querySelectorAll('.kar-card a[href]')) {
    if (cleanRoute(link.href)!==route) continue;
    const frame=link.closest('.kar-card')?.querySelector('.kar-card-photo');
    if (frame) return frame;
  }
  return null;
};
function sharedPhoto(transition, counterpart) {
  if (!transition || !counterpart || reduced.matches) return;
  const route=cleanRoute(counterpart.url);
  const target=document.querySelector('.kar-product .kar-gallery-main')||cardMedia(route);
  if (!target) return;
  target.style.viewTransitionName='kar-stock-photo';
  const restore=()=>{target.style.viewTransitionName='';};
  transition.finished.then(restore,restore);
}
addEventListener('pageswap',event=>sharedPhoto(event.viewTransition,event.activation?.entry));
addEventListener('pagereveal',event=>sharedPhoto(event.viewTransition,navigationActivation()));
function navigationActivation() { return window.navigation?.activation?.from; }

async function attachConfiguredProduct() {
  const product=document.querySelector('.kar-product');
  if(!product || navigation?.querySelector('a[href*="kar_view=showroom"]')) return;
  const id=product.querySelector('.kar-product-pick [data-car]')?.dataset.car;
  if(!id) return;
  const configUrl=new URL('./showroom-models.json',import.meta.url);
  const response=await fetch(configUrl);
  if(!response.ok)return;
  const config=await response.json();
  const key=config.vehicles?.[id];
  const model=config.models?.[key];
  if(!model)return;
  const layout=product.querySelector('.kar-product-layout');
  if(!layout)return;
  const block=document.createElement('details');
  block.className='kar-product-3d';
  block.innerHTML='<summary>3D-обзор</summary><div class="kar-showroom-body"><div class="kar-view-shell" data-kar-3d data-mode="product"><div class="kar-view-stage"><img class="kar-poster" data-poster alt="" loading="lazy"><div class="kar-webgl" data-webgl role="region" aria-label="Интерактивная модель"></div><button class="kar-point" data-hotspot="optics" type="button" aria-label="Оптика" hidden>+</button><button class="kar-point" data-hotspot="wheel" type="button" aria-label="Колёса" hidden>+</button><button class="kar-point" data-hotspot="cabin" type="button" aria-label="Салон" hidden>+</button><div class="kar-point-panel" data-point-panel hidden aria-live="polite"><strong></strong><p></p><button type="button" aria-label="Закрыть" data-close-point>×</button></div><div class="kar-view-dock"><button class="kar-view-chip" data-load-3d type="button">Включить 3D</button><p data-view-status role="status" hidden></p></div></div><aside class="kar-view-panel"><h2 data-model-title>3D-обзор</h2><p data-model-description>Включите вращение, чтобы рассмотреть автомобиль.</p><div class="kar-view-buttons"></div><a class="kar-view-credit" data-attribution hidden></a></aside></div></div>';
  const shell=block.querySelector('[data-kar-3d]');
  shell.dataset.model=key;
  shell.dataset.config=configUrl.href;
  const cover=product.querySelector('.kar-gallery-main img');
  if(cover)block.querySelector('[data-poster]').src=cover.src;
  const controls=block.querySelector('.kar-view-buttons');
  for(const [attribute,value,label] of [
    ['camera','studio','¾'],['camera','front','Спереди'],['camera','side','Сбоку'],['camera','rear','Сзади'],
    ['zoom','0.88','Приблизить'],['zoom','1.13','Отдалить'],['reset','','Сброс'],['auto','','Автовращение'],['fullscreen','','На весь экран'],
    ['action','lights','Фары'],['action','doors','Двери'],['action','hood','Капот'],['action','trunk','Багажник'],['action','steering','Колёса'],['action','interior','Салон'],
  ]) {
    const button=document.createElement('button');
    button.className='kar-view-control';
    button.type='button';
    button.textContent=label;
    button.setAttribute('data-'+attribute,value);
    if(attribute==='action')button.hidden=true;
    else if(attribute!=='fullscreen'){button.setAttribute('data-needs-view','');button.disabled=true;}
    controls.append(button);
  }
  layout.before(block);
  await import(new URL('./showroom.js',import.meta.url).href);
}
attachConfiguredProduct().catch(()=>{});
