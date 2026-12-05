(() => {
  "use strict";

  document.body.classList.add("kar-enhanced");
  const menu = document.querySelector(".kar-menu");
  const nav = document.getElementById("kar-nav");
  const setMenu = (open) => {
    nav.classList.toggle("is-open", open);
    menu.setAttribute("aria-expanded", String(open));
    menu.setAttribute("aria-label", open ? "Закрыть меню" : "Меню");
  };
  menu.addEventListener("click", () => setMenu(menu.getAttribute("aria-expanded") !== "true"));
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && menu.getAttribute("aria-expanded") === "true") {
      setMenu(false);
      menu.focus();
    }
  });

  if (window.matchMedia("(max-width: 710px)").matches) {
    document.querySelector(".kar-filter-drawer")?.removeAttribute("open");
  }
  document.querySelectorAll("[data-auto-sort]").forEach((select) => {
    select.addEventListener("change", () => select.form.requestSubmit());
  });

  function bindDates(form) {
    const start = form.elements.namedItem("start");
    const end = form.elements.namedItem("end");
    if (!start || !end) return;
    const min = start.min;
    const optional = !start.required && !end.required;
    const sync = () => {
      if (optional) start.required = end.required = Boolean(start.value || end.value);
      if (start.value) {
        const followingDay = new Date(start.value + "T00:00:00Z");
        followingDay.setUTCDate(followingDay.getUTCDate() + 1);
        end.min = followingDay.toISOString().slice(0, 10);
      } else {
        end.min = min;
      }
      end.setCustomValidity(start.value && end.value && end.value <= start.value
        ? "Дата возврата должна быть позже даты получения."
        : "");
    };
    form.addEventListener("input", sync);
    sync();
  }
  document.querySelectorAll("[data-date-range]").forEach(bindDates);

  if ("IntersectionObserver" in window && window.matchMedia("(prefers-reduced-motion: no-preference)").matches) {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add("kar-in-view");
        observer.unobserve(entry.target);
      });
    }, { threshold: 0.18 });
    document.querySelectorAll(".kar-cities-section, .kar-process, .kar-contact-strip").forEach((section) => observer.observe(section));
  }

  const toast = document.querySelector(".kar-toast");
  let toastTimer;
  function announce(message) {
    clearTimeout(toastTimer);
    toast.textContent = message;
    toast.hidden = false;
    toastTimer = setTimeout(() => { toast.hidden = true; }, 2500);
  }

  const keys = ["saved", "compare"];
  const max = { saved: 200, compare: 3 };
  const clean = (values) => [...new Set(values.map(String).filter((value) => /^\d{1,10}$/.test(value)))];
  function read(type) {
    try {
      const values = JSON.parse(localStorage.getItem("kazautorent-" + type) || "[]");
      return Array.isArray(values) ? clean(values).slice(0, max[type]) : [];
    } catch {
      return [];
    }
  }
  function write(type, values) {
    state[type] = values;
    try {
      localStorage.setItem("kazautorent-" + type, JSON.stringify(values));
    } catch {
      announce("Браузер ограничил сохранение выбора.");
    }
  }
  function selectionUrl(raw, ids) {
    const result = new URL(raw, location.origin);
    if (ids.length) result.searchParams.set("ids", ids.join(","));
    else result.searchParams.delete("ids");
    return result.href;
  }
  const state = Object.fromEntries(keys.map((type) => [type, read(type)]));
  const selectionType = document.querySelector("[data-selection-page]")?.dataset.selectionPage;
  const query = new URLSearchParams(location.search);
  const viewIds = clean((query.get("ids") || "").split(","));
  if (selectionType && !query.has("ids") && state[selectionType].length) {
    location.replace(selectionUrl(location.href, state[selectionType]));
  }

  const pickerLabels = {
    saved: ["Добавить в избранное", "Убрать из избранного"],
    compare: ["Добавить к сравнению", "Убрать из сравнения"],
  };
  function renderSelection() {
    document.querySelectorAll("[data-selection-link]").forEach((link) => {
      const ids = state[link.dataset.selectionLink];
      link.href = selectionUrl(link.href, ids);
      const counter = link.querySelector("[data-selection-count]");
      counter.hidden = !ids.length;
      counter.textContent = ids.length > 99 ? "99+" : String(ids.length);
    });
    document.querySelectorAll("[data-pick]").forEach((button) => {
      const type = button.dataset.pick;
      const selected = type === selectionType ? viewIds : state[type];
      const active = selected.includes(button.dataset.car);
      button.setAttribute("aria-pressed", String(active));
      button.setAttribute("aria-label", pickerLabels[type][Number(active)]);
      button.title = pickerLabels[type][Number(active)];
      if (type === "saved") button.firstElementChild.textContent = active ? "♥" : "♡";
    });
  }
  renderSelection();
  document.addEventListener("kar:cards", renderSelection);

  document.addEventListener("click", (event) => {
    const button = event.target.closest("[data-pick]");
    if (!button) return;
    const { car, pick: type } = button.dataset;
    const ids = state[type];
    const active = button.getAttribute("aria-pressed") === "true";
    if (active) {
      write(type, ids.filter((id) => id !== car));
      if (type === selectionType) location.replace(selectionUrl(location.href, viewIds.filter((id) => id !== car)));
      else announce(type === "saved" ? "Автомобиль удалён из избранного" : "Автомобиль удалён из сравнения");
    } else {
      if (ids.length >= max[type]) {
        announce(type === "compare" ? "Можно сравнить до трёх автомобилей." : "В избранном можно сохранить до 200 автомобилей.");
        return;
      }
      write(type, [...ids, car]);
      announce(type === "saved" ? "Автомобиль добавлен в избранное" : "Автомобиль добавлен к сравнению");
    }
    renderSelection();
  });
  window.addEventListener("storage", (event) => {
    keys.filter((type) => !event.key || event.key === "kazautorent-" + type).forEach((type) => { state[type] = read(type); });
    renderSelection();
  });

  document.querySelectorAll("[data-gallery]").forEach((gallery) => {
    const dialog = gallery.querySelector("dialog");
    if (!dialog?.showModal) return;
    const main = gallery.querySelector("[data-gallery-open]");
    const photo = gallery.querySelector("[data-gallery-photo]");
    const full = gallery.querySelector("[data-gallery-full]");
    const thumbs = [...gallery.querySelectorAll("[data-thumb]")];
    const label = gallery.querySelector(".kar-gallery-index");
    let index = 0;
    function render(indexToShow) {
      index = (indexToShow + thumbs.length) % thumbs.length;
      thumbs.forEach((thumb, position) => {
        if (index === position) thumb.setAttribute("aria-current", "true");
        else thumb.removeAttribute("aria-current");
      });
      const thumb = thumbs[index];
      main.href = thumb.href;
      if (photo.src !== thumb.dataset.large) {
        photo.removeAttribute("srcset");
        photo.src = thumb.dataset.large;
      }
      if (dialog.open) full.src = thumb.href;
      label.textContent = index + 1 + " / " + thumbs.length;
    }
    main.addEventListener("click", (event) => {
      event.preventDefault();
      dialog.showModal();
      render(index);
      dialog.querySelector("[data-gallery-close]").focus();
    });
    dialog.addEventListener("close", () => main.focus());
    thumbs.forEach((thumb, position) => thumb.addEventListener("click", (event) => {
      event.preventDefault();
      render(position);
    }));
    dialog.querySelector("[data-gallery-close]").addEventListener("click", () => dialog.close());
    dialog.querySelectorAll("[data-gallery-delta]").forEach((button) => {
      button.addEventListener("click", () => render(index + Number(button.dataset.galleryDelta)));
    });
    dialog.addEventListener("keydown", (event) => {
      if (event.key === "ArrowRight" || event.key === "ArrowLeft") {
        event.preventDefault();
        render(index + (event.key === "ArrowRight" ? 1 : -1));
      }
    });
    for (const surface of [main, full]) {
      let touch;
      let swipedUntil = 0;
      surface.addEventListener("touchstart", (event) => {
        touch = { x: event.changedTouches[0].clientX, y: event.changedTouches[0].clientY };
      }, { passive: true });
      surface.addEventListener("touchend", (event) => {
        if (!touch || thumbs.length < 2) return;
        const horizontal = event.changedTouches[0].clientX - touch.x;
        const vertical = event.changedTouches[0].clientY - touch.y;
        if (Math.abs(horizontal) > 48 && Math.abs(horizontal) > Math.abs(vertical) * 1.4) {
          render(index + (horizontal < 0 ? 1 : -1));
          swipedUntil = Date.now() + 300;
        }
        touch = null;
      }, { passive: true });
      surface.addEventListener("click", (event) => {
        if (Date.now() < swipedUntil) {
          event.preventDefault();
          event.stopImmediatePropagation();
        }
      }, true);
    }
  });
})();


if (document.currentScript?.src) import(new URL("./motion-lite.js", document.currentScript.src).href).catch(() => {});
