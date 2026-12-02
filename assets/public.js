(() => {
  "use strict";

  const params = new URLSearchParams(location.search);
  const projectPath = "/kazautorent-redesign";
  const localRoute = (path) => path.startsWith(projectPath + "/") ? path.slice(projectPath.length) : path;
  const cityPath = localRoute(location.pathname).split("/")[1];
  const formatter = new Intl.DateTimeFormat("sv-SE", { timeZone: "Asia/Almaty", year: "numeric", month: "2-digit", day: "2-digit" });
  const today = formatter.format(new Date());
  const money = new Intl.NumberFormat("ru-KZ", { maximumFractionDigits: 2 });
  const datePattern = /^\d{4}-\d{2}-\d{2}$/;
  let fleetPromise;
  const fleet = () => {
    fleetPromise ??= fetch("/kazautorent-redesign/assets/fleet.json").then(response => {
      if (!response.ok) throw new Error("Не удалось загрузить каталог.");
      return response.json();
    });
    return fleetPromise;
  };

  function dateNumber(input) {
    if (!datePattern.test(input)) return NaN;
    const value = Date.parse(input + "T00:00:00Z");
    return Number.isFinite(value) && new Date(value).toISOString().slice(0, 10) === input ? value : NaN;
  }

  for (const field of document.querySelectorAll('input[type="date"]')) {
    field.min = today;
    const incoming = params.get(field.name);
    if (Number.isFinite(dateNumber(incoming))) field.value = incoming;
  }
  const wizard = document.querySelector("[data-wizard]");
  if (wizard) {
    const city = wizard.elements.namedItem("city");
    const car = wizard.elements.namedItem("car");
    const matching = [...car.options].find(option => option.value === params.get("car"));
    if (matching) car.value = matching.value;
    const place = matching?.dataset.city ?? params.get("city");
    if ([...city.options].some(option => option.value === place)) city.value = place;
    if (params.get("pickup") === "delivery") wizard.elements.namedItem("pickup").value = "delivery";
  }

  window.karPublicQuote = async ({car, start, end, pickup}, signal) => {
    const dateStart = dateNumber(start);
    const dateEnd = dateNumber(end);
    if (!(dateStart >= dateNumber(today) && dateEnd > dateStart)) {
      throw new Error("Проверьте даты. Возврат должен быть позже получения.");
    }
    const { cars } = await fleet();
    if (signal?.aborted) throw signal.reason || new DOMException("Aborted", "AbortError");
    const row = cars.find(item => String(item.id) === String(car));
    if (!row) throw new Error("Машина не найдена в каталоге.");
    const days = (dateEnd - dateStart) / 86400000;
    const rate = (duration) => {
      const matches = [...new Set(row.tariffs.filter(t => t.min <= duration && duration <= t.max).map(t => t.price))];
      return matches.length === 1 ? matches[0] : null;
    };
    const tariff = rate(days);
    const rental = tariff === null ? null : days * tariff;
    const extras = pickup === "delivery" ? null : 0;
    return {days, rate: tariff, rental, extras, total: extras === null ? null : rental, deposit: rate(1), currency: "KZT"};
  };

  function hidden(form, name, value) {
    const field = document.createElement("input");
    field.type = "hidden";
    field.name = name;
    field.value = value;
    form.append(field);
  }

  function datedLinks(root) {
    const values = ["start", "end"].filter(key => Number.isFinite(dateNumber(params.get(key))));
    if (!values.length) return;
    for (const link of root.querySelectorAll(".kar-card a,.kar-city-tabs a")) {
      const target = new URL(link.href);
      if (target.origin !== location.origin) continue;
      values.forEach(key => target.searchParams.set(key, params.get(key)));
      link.href = target.href;
    }
  }

  function renderCatalog(section, {cars, cities}) {
    const city = Object.prototype.hasOwnProperty.call(cities, cityPath) ? cityPath : params.get("kar_city");
    const keys = ["brand","class","body","gear","seats","engine"];
    const query = (params.get("kar_q") || "").trim().toLocaleLowerCase("ru");
    const max = /^\d{1,9}$/.test(params.get("kar_max")) ? Number(params.get("kar_max")) : Infinity;
    const sort = params.get("kar_sort") || "popular";
    const filter = section.querySelector(".kar-filter-form");
    for (const element of filter.querySelectorAll("input,select")) {
      if (!params.has(element.name)) continue;
      const value = params.get(element.name);
      if (element.tagName === "SELECT" && ![...element.options].some(option => option.value === value)) continue;
      element.value = value;
    }
    const dateKeys = ["start","end"].filter(key => Number.isFinite(dateNumber(params.get(key))));
    for (const key of dateKeys) hidden(filter,key,params.get(key));
    if (sort !== "popular") hidden(filter,"kar_sort",sort);
    const sorting = section.querySelector(".kar-sort");
    sorting.querySelector("select").value = sort;
    for (const [key,value] of params) {
      if (key !== "kar_sort" && key !== "kar_page" && value) hidden(sorting,key,value);
    }
    if (cities[city] && cityPath === "auto") {
      const heading = document.querySelector(".kar-page-head h1");
      heading.textContent = "Аренда авто в " + cities[city].where;
    }
    for (const link of section.querySelectorAll(".kar-city-tabs a")) {
      const destination = localRoute(new URL(link.href).pathname).split("/")[1];
      if ((city || "auto") === destination) link.setAttribute("aria-current","true");
      else link.removeAttribute("aria-current");
    }

    const selected = cars.filter(row => {
      if (cities[city] && row.city !== city) return false;
      if (query && !(row.title + " " + row.brand).toLocaleLowerCase("ru").includes(query)) return false;
      if (max !== Infinity && (row.price === null || row.price > max)) return false;
      return keys.every(key => {
        const value = params.get("kar_" + key);
        return !value || (value === "unknown" ? !row[key] : String(row[key]) === value);
      });
    });
    selected.sort((a,b) => {
      if (sort === "low") return (a.price ?? Infinity) - (b.price ?? Infinity) || a.id-b.id;
      if (sort === "high") return (b.price ?? -Infinity) - (a.price ?? -Infinity) || a.id-b.id;
      if (sort === "new") return Number(b.year)-Number(a.year) || b.id-a.id;
      return b.featured-a.featured || b.sales-a.sales || b.id-a.id;
    });
    const pages = Math.max(1,Math.ceil(selected.length/18));
    const legacy = localRoute(location.pathname) === "/auto/page/2/" ? 2 : 1;
    const index = Math.max(1,Math.min(pages,Math.trunc(Number(params.get("kar_page"))) || legacy));
    section.querySelector(".kar-results-bar strong").textContent = "Найдено: " + selected.length;
    const grid = section.querySelector(".kar-grid-catalog");
    grid.innerHTML = selected.slice((index-1)*18,index*18).map(row=>row.card).join("");
    if (!selected.length) grid.innerHTML='<div class="kar-empty"><h2>Нет машин по этим параметрам</h2><p>Попробуйте изменить город или фильтры.</p></div>';
    let navigation = section.querySelector(".kar-pages");
    if (!navigation) {
      navigation = document.createElement("nav");
      navigation.className = "kar-pages";
      navigation.setAttribute("aria-label", "Страницы каталога");
      grid.after(navigation);
    }
    navigation.replaceChildren();
    for(let page=1; page<=pages && pages>1; page++) {
      const link = document.createElement("a");
      const address = new URL(filter.action);
      address.search = params;
      if (page>1) address.searchParams.set("kar_page",String(page));
      else address.searchParams.delete("kar_page");
      link.href = address.href;
      link.textContent = String(page);
      link.setAttribute("aria-label","Страница " + page);
      if (page===index) link.setAttribute("aria-current","page");
      navigation.append(link);
    }
    if (dateKeys.length===2) {
      const banner=document.createElement("p");
      banner.className="kar-date-banner";
      banner.textContent=dateKeys.map(key=>params.get(key).split("-").reverse().join(".")).join(" — ")+". Даты подставятся в калькулятор. Наличие подтвердит менеджер.";
      grid.before(banner);
    }
    datedLinks(section);
  }

  function renderSelection(section, {cars,cities}) {
    const type = section.dataset.selectionPage;
    const ids = [...new Set((params.get("ids") || "").split(","))].slice(0,type==="compare"?3:200);
    const selected = ids.map(id=>cars.find(row=>String(row.id)===id)).filter(Boolean);
    if (!selected.length) return;
    const grid = document.createElement("div");
    grid.className = type==="compare" ? "kar-grid kar-compare" : "kar-grid kar-grid-cars";
    if (type==="saved") grid.innerHTML=selected.map(row=>row.card).join("");
    else {
      grid.style.setProperty("--cars",String(selected.length));
      for (const row of selected) {
        const container=document.createElement("section");
        container.innerHTML=row.card;
        const dl=document.createElement("dl");
        const values={"Город":cities[row.city].name,"Цена от, за сутки":row.price===null?null:money.format(row.price)+" ₸","Год выпуска":row.year,"Класс":row.class,"Кузов":row.body,"Коробка передач":row.gear,"Двигатель":row.engine,"Места":row.seats};
        for(const [label,value] of Object.entries(values)) {
          const pair=document.createElement("div");
          const dt=document.createElement("dt");
          const dd=document.createElement("dd");
          dt.textContent=label;
          dd.textContent=value||"Не указано";
          pair.append(dt,dd);
          dl.append(pair);
        }
        container.append(dl);
        grid.append(container);
      }
    }
    section.replaceChildren(grid);
  }

  const catalog=document.querySelector(".kar-catalog");
  const selection=document.querySelector("[data-selection-page]");
  if(catalog || selection) fleet().then(data=>{
    if(catalog) renderCatalog(catalog,data);
    if(selection) renderSelection(selection,data);
    document.dispatchEvent(new Event("kar:cards"));
  }).catch(error=>{
    const region=(catalog||selection);
    const notice=document.createElement("p");
    notice.setAttribute("role","status");
    notice.textContent=error.message;
    region.prepend(notice);
  });
})();

