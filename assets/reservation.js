(() => {
  "use strict";

  const money = new Intl.NumberFormat("ru-KZ", { maximumFractionDigits: 2 });
  const price = (amount) => amount === null ? "По запросу" : money.format(amount) + " ₸";
  const formValue = (form, key) => form.elements.namedItem(key).value;
  const displayDate = (date) => date.split("-").reverse().join(".");

  function status(element, message) {
    element.textContent = message;
    element.hidden = !message;
  }

  async function getQuote({ car, start, end, pickup }, signal) {
    const url = new URL(karReservation.endpoint);
    for (const [key, value] of Object.entries({ car, start, end, pickup })) url.searchParams.set(key, value);
    const response = await fetch(url.href, { signal, headers: { Accept: "application/json" } });
    const data = await response.json();
    if (!response.ok) throw new Error(data.message || "Не удалось рассчитать стоимость.");
    return data;
  }

  function paintQuote(root, data) {
    root.querySelector("[data-q-days]").textContent = data.days;
    root.querySelector("[data-q-rental]").textContent = price(data.rental);
    root.querySelector("[data-q-extras]").textContent = data.extras === 0 ? "Самовывоз" : "Уточнит менеджер";
    root.querySelector("[data-q-total]").textContent = price(data.total);
    root.querySelector("[data-q-deposit]").textContent = price(data.deposit);
    root.querySelector("[data-q-note]").hidden = data.total !== null;
    root.hidden = false;
  }

  function quoteInputs(form) {
    return Object.fromEntries(["car", "start", "end", "pickup"].map((key) => [key, formValue(form, key)]));
  }

  const calculator = document.querySelector("[data-calculator]");
  if (calculator) {
    const result = calculator.querySelector("[data-quote]");
    const notice = calculator.querySelector(".kar-form-status");
    const triggers = document.querySelectorAll("[data-start-booking]");
    const button = calculator.querySelector("button");
    let request;

    const refresh = () => {
      const { start, end, pickup } = quoteInputs(calculator);
      for (const link of triggers) {
        const url = new URL(link.href);
        for (const [key, value] of Object.entries({ start, end, pickup })) {
          if (value) url.searchParams.set(key, value);
          else url.searchParams.delete(key);
        }
        link.href = url.href;
      }
    };
    refresh();
    calculator.addEventListener("input", () => {
      request?.abort();
      result.hidden = true;
      status(notice, "");
      refresh();
    });
    calculator.addEventListener("submit", async (event) => {
      event.preventDefault();
      request?.abort();
      const controller = new AbortController();
      request = controller;
      button.disabled = true;
      status(notice, "Рассчитываем стоимость…");
      try {
        const data = await getQuote(quoteInputs(calculator), controller.signal);
        paintQuote(result, data);
        status(notice, "Расчёт обновлён.");
      } catch (error) {
        if (error.name !== "AbortError") status(notice, error.message || "Попробуйте рассчитать ещё раз.");
      } finally {
        if (request === controller) button.disabled = false;
      }
    });
  }

  const form = document.querySelector("[data-wizard]");
  if (!form) return;
  const steps = [...form.querySelectorAll("[data-step]")];
  const markers = [...document.querySelectorAll("[data-step-marker]")];
  const next = form.querySelector("[data-step-next]");
  const back = form.querySelector("[data-step-back]");
  const city = form.elements.namedItem("city");
  const car = form.elements.namedItem("car");
  const cars = [...car.options].slice(1);
  const address = form.elements.namedItem("address");
  const name = form.elements.namedItem("name");
  const phone = form.elements.namedItem("phone");
  const pickup = form.elements.namedItem("pickup");
  const notice = form.querySelector("[data-wizard-status]");
  const quote = form.querySelector("[data-quote]");
  const summary = form.querySelector("[data-wizard-summary]");
  const whatsapp = form.querySelector("[data-send-whatsapp]");
  let step = 0;
  let quoteRequest;
  let sendLocked = false;

  function updateCars() {
    const previous = car.value;
    const matching = cars.filter((option) => option.dataset.city === city.value);
    car.replaceChildren(new Option("Выберите автомобиль", ""), ...matching);
    car.value = matching.some((option) => option.value === previous) ? previous : "";
    car.disabled = !city.value;
    updatePickup();
  }

  function updatePickup() {
    const deliver = pickup.value === "delivery";
    address.required = deliver;
    address.disabled = !deliver;
    for (const element of form.querySelectorAll("[data-delivery-address]")) element.hidden = !deliver;
    const office = form.querySelector("[data-office-address]");
    const officeAddress = city.selectedOptions[0]?.dataset.address;
    office.hidden = deliver || !officeAddress;
    office.textContent = officeAddress || "";
  }

  function phoneDigits(raw) {
    let digits = raw.replace(/\D/g, "");
    if (digits.length === 11 && (digits.startsWith("7") || digits.startsWith("8"))) digits = digits.slice(1);
    else if (raw.startsWith("+7")) digits = digits.slice(1);
    return digits.slice(0, 10);
  }

  function formatPhone(raw) {
    const digits = phoneDigits(raw);
    if (!digits) return raw.startsWith("+") || /^(7|8)$/.test(raw) ? "+7" : "";
    let formatted = "+7 (" + digits.slice(0, 3);
    if (digits.length > 3) formatted += ") " + digits.slice(3, 6);
    if (digits.length > 6) formatted += "-" + digits.slice(6, 8);
    if (digits.length > 8) formatted += "-" + digits.slice(8);
    return formatted;
  }

  city.addEventListener("change", updateCars);
  pickup.addEventListener("change", updatePickup);
  phone.addEventListener("input", () => { phone.value = formatPhone(phone.value); });
  form.addEventListener("input", (event) => {
    if ([name, phone, address].includes(event.target)) event.target.setCustomValidity("");
  });

  function setStep(position, focus = true) {
    status(notice, "");
    step = position;
    steps.forEach((element, index) => { element.hidden = index !== step; });
    markers.forEach((element, index) => {
      element.classList.toggle("is-done", index < step);
      if (step === index) element.setAttribute("aria-current", "step");
      else element.removeAttribute("aria-current");
    });
    back.hidden = step === 0;
    next.hidden = step === steps.length - 1;
    if (focus) {
      const heading = steps[step].querySelector("legend");
      heading.tabIndex = -1;
      heading.focus();
    }
  }

  function validStep() {
    if (step === 1 && pickup.value === "delivery") {
      address.setCustomValidity(address.value.trim() ? "" : "Введите адрес доставки.");
    }
    if (step === 2) {
      name.setCustomValidity(name.value.trim().length >= 2 ? "" : "Введите имя.");
      phone.setCustomValidity(phoneDigits(phone.value).length === 10 ? "" : "Введите телефон в формате +7 (___) ___-__-__.");
    }
    for (const input of steps[step].querySelectorAll("input, select")) {
      if (!input.reportValidity()) return false;
    }
    return true;
  }

  function appendSummary(label, value) {
    const row = document.createElement("div");
    const key = document.createElement("dt");
    const description = document.createElement("dd");
    key.textContent = label;
    description.textContent = value;
    row.append(key, description);
    summary.append(row);
  }

  async function review() {
    const inputs = quoteInputs(form);
    const cityOption = city.selectedOptions[0];
    const carName = car.selectedOptions[0].textContent;
    const rentalDates = displayDate(inputs.start) + " — " + displayDate(inputs.end);
    const destination = inputs.pickup === "office" ? "Самовывоз — " + cityOption.dataset.address : "Доставка — " + address.value.trim();
    const lines = [
      ["Город", cityOption.textContent],
      ["Автомобиль", carName],
      ["Даты", rentalDates],
      ["Получение", destination],
      ["Имя", name.value.trim()],
      ["Телефон", phone.value],
    ];
    summary.replaceChildren();
    lines.forEach(([label, value]) => appendSummary(label, value));
    quote.hidden = whatsapp.hidden = true;
    quoteRequest?.abort();
    const controller = new AbortController();
    quoteRequest = controller;
    status(notice, "Проверяем тариф…");
    let estimate = null;
    try {
      const data = await getQuote(inputs, controller.signal);
      if (controller.signal.aborted) return;
      estimate = data;
      paintQuote(quote, data);
      status(notice, "");
    } catch {
      if (controller.signal.aborted) return;
      status(notice, "Не удалось проверить тариф. Менеджер уточнит стоимость по вашей заявке.");
    }
    const message = ["Здравствуйте! Хочу оставить заявку на аренду автомобиля."]
      .concat(lines.map(([label, value]) => label + ": " + value));
    if (estimate?.rental !== undefined && estimate.rental !== null) message.push("Расчёт аренды: " + price(estimate.rental));
    if (estimate?.deposit !== undefined && estimate.deposit !== null) message.push("Залог отдельно: " + price(estimate.deposit));
    const url = new URL("https://wa.me/" + cityOption.dataset.whatsapp);
    url.searchParams.set("text", message.join("\n"));
    whatsapp.href = url.href;
    whatsapp.target = "_blank";
    whatsapp.rel = "noopener noreferrer";
    whatsapp.hidden = false;
  }

  function advance() {
    if (step >= steps.length - 1 || !validStep()) return;
    setStep(step + 1);
    if (step === steps.length - 1) review();
  }

  next.addEventListener("click", advance);
  back.addEventListener("click", () => {
    quoteRequest?.abort();
    setStep(Math.max(0, step - 1));
  });
  form.addEventListener("submit", (event) => {
    event.preventDefault();
    advance();
  });
  whatsapp.addEventListener("click", (event) => {
    if (sendLocked) {
      event.preventDefault();
      return;
    }
    sendLocked = true;
    window.setTimeout(() => {
      whatsapp.setAttribute("aria-disabled", "true");
      status(notice, "Чтобы передать заявку, нажмите «Отправить» в чате WhatsApp.");
    }, 0);
    window.setTimeout(() => {
      sendLocked = false;
      whatsapp.removeAttribute("aria-disabled");
    }, 4000);
  });

  updateCars();
  setStep(0, false);
  form.querySelector(".kar-wizard-actions").hidden = false;
})();

