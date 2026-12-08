(() => {
  const data = window.SAGGAR || null;
  const reduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  const stage = document.querySelector("[data-stage]");
  const money = (n) => "£" + (Number.isInteger(n) ? n : n.toFixed(2));
  const lower = (s) => s.toLowerCase();
  const say = (key, values) => ((data && data.text && data.text[key]) || key).replace(/\{(\w+)\}/g, (_, k) => (k in values ? values[k] : ""));

  let lastScroll = 0;
  window.addEventListener("scroll", () => (lastScroll = performance.now()), { passive: true });
  const idleThen = (fn) => (window.requestIdleCallback || ((cb) => window.setTimeout(cb, 50)))(fn, { timeout: 1000 });
  const whenStill = (fn, quiet = 300) => {
    const check = () => {
      const wait = quiet - (performance.now() - lastScroll);
      if (wait > 0) window.setTimeout(check, wait + 20);
      else idleThen(() => (performance.now() - lastScroll < quiet ? check() : fn()));
    };
    check();
  };
  const afterLoad = (fn) => {
    if (document.readyState === "complete") fn();
    else window.addEventListener("load", fn, { once: true });
  };

  const state = {
    glaze: stage ? stage.dataset.glaze || "celadon" : "celadon",
    shape: null,
  };

  const caption = stage ? stage.querySelector('[data-live="caption"]') : null;

  const fetched = new Map();

  function imageSource(img, glaze) {
    const product = data && data.products[img.dataset.slug];
    const set = product && product.images && product.images[glaze];
    const key = img.dataset.liveImg;
    if (!set || !set[key]) return null;
    return { product, src: set[key], srcset: set[key + "_srcset"] || "" };
  }

  function fetchImage(source, sizes) {
    const id = source.srcset || source.src;
    if (!fetched.has(id)) {
      const probe = new Image();
      if (source.srcset) {
        probe.sizes = sizes || "100vw";
        probe.srcset = source.srcset;
      }
      probe.src = source.src;
      fetched.set(id, probe.decode().catch(() => {}));
    }
    return fetched.get(id);
  }

  function swapImage(img) {
    const source = imageSource(img, state.glaze);
    if (!source || img.getAttribute("src") === source.src) return;
    const glaze = state.glaze;
    img.dataset.want = source.src;
    const ready = nearScreen(img) ? fetchImage(source, img.getAttribute("sizes")) : Promise.resolve();
    ready.then(() => {
      if (img.dataset.want !== source.src) return;
      if (source.srcset) img.srcset = source.srcset;
      else img.removeAttribute("srcset");
      img.src = source.src;
      if (img.alt === "") return;
      const view = img.dataset.liveImg;
      img.alt = say(view === "top" ? "altTop" : view === "detail" ? "altDetail" : "alt", { name: lower(source.product.name), glaze: lower(data.glazes[glaze].name) });
    });
  }

  function nearScreen(img) {
    const box = img.getBoundingClientRect();
    return box.bottom > -200 && box.top < window.innerHeight + 200 && box.right > -200 && box.left < window.innerWidth + 200;
  }

  function warmGlaze(glaze) {
    if (!data || !data.glazes[glaze]) return;
    document.querySelectorAll("img[data-live-img]").forEach((img) => {
      if (!nearScreen(img)) return;
      const source = imageSource(img, glaze);
      if (source) fetchImage(source, img.getAttribute("sizes"));
    });
  }

  function warmNext() {
    const order = data ? Object.keys(data.glazes) : [];
    const next = order[(order.indexOf(state.glaze) + 1) % order.length];
    whenStill(() => warmGlaze(next));
  }

  afterLoad(warmNext);

  const later = Array.from(document.querySelectorAll("script[data-idle-src]"));
  const runLater = () =>
    later.reduce(
      (chain, held) =>
        chain.then(
          () =>
            new Promise((resolve) => {
              const script = document.createElement("script");
              script.src = held.dataset.idleSrc;
              script.onload = script.onerror = resolve;
              held.replaceWith(script);
            })
        ),
      Promise.resolve()
    );
  if (later.length) {
    afterLoad(() => {
      lastScroll = Math.max(lastScroll, performance.now());
      whenStill(runLater, 1500);
    });
  }

  const nav = document.querySelector(".nav");
  const toggle = nav ? nav.querySelector(".nav__toggle") : null;
  if (toggle) {
    const setOpen = (open) => {
      nav.classList.toggle("is-open", open);
      toggle.setAttribute("aria-expanded", String(open));
    };
    toggle.addEventListener("click", () => setOpen(!nav.classList.contains("is-open")));
    nav.querySelectorAll(".nav__main a").forEach((link) => link.addEventListener("click", () => setOpen(false)));
    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape" && nav.classList.contains("is-open")) {
        setOpen(false);
        toggle.focus();
      }
    });
  }

  document.querySelectorAll("[data-gallery]").forEach((gallery) => {
    const main = gallery.querySelector("img.stage__photo");
    const picks = gallery.querySelectorAll(".views__pick");
    picks.forEach((pick) => {
      pick.addEventListener("click", () => {
        picks.forEach((other) => other.setAttribute("aria-pressed", String(other === pick)));
        if (!main || main.dataset.liveImg === pick.dataset.view) return;
        main.dataset.liveImg = pick.dataset.view;
        swapImage(main);
      });
    });
  });

  function paint(glaze) {
    if (!data || !data.glazes[glaze]) return;
    document.querySelectorAll("img[data-live-img]").forEach(swapImage);
    const style = data.glazes[glaze].style;
    document.querySelectorAll(".pot--live").forEach((svg) => svg.setAttribute("style", style));
    if (stage) stage.dataset.glaze = glaze;
    if (!reduced) {
      document.querySelectorAll(".card .pot--live").forEach((svg) => {
        svg.classList.remove("is-turning");
        void svg.getBoundingClientRect();
        svg.classList.add("is-turning");
      });
    }
  }

  function productName(slug) {
    return data && data.products[slug] ? data.products[slug].name : "";
  }

  function writeCaption() {
    if (!caption || !data) return;
    const slug = state.shape || "dinner-plate";
    caption.textContent = say("caption", { name: productName(slug), glaze: lower(data.glazes[state.glaze].name), number: data.firing });
  }

  function setTiles(group, glaze) {
    group.querySelectorAll(".tile").forEach((tile) => {
      const on = tile.dataset.glaze === glaze;
      tile.classList.toggle("is-active", on);
      tile.setAttribute("aria-pressed", on ? "true" : "false");
      if (on) tile.setAttribute("aria-current", "true");
      else tile.removeAttribute("aria-current");
    });
  }

  function writeCards() {
    const rail = document.querySelector("[data-rail]");
    if (!rail || !data) return;
    const glaze = data.glazes[state.glaze];
    rail.querySelectorAll("[data-product]").forEach((card) => {
      const product = data.products[card.dataset.product];
      if (!product) return;
      const rows = Object.values(product.glazes[state.glaze] || {});
      const left = rows.reduce((sum, row) => sum + row.stock, 0);
      const link = card.querySelector(".card__link");
      const note = card.querySelector('[data-live="note"]');
      const svg = card.querySelector(".pot--live");
      const url = new URL(product.url, location.href);
      url.searchParams.set("attribute_pa_glaze", state.glaze);
      if (link) link.href = url.toString();
      if (note) note.textContent = `${Object.values(product.sizes).join(say("or", {}))} · ${say(left > 0 ? "left" : "soldOut", { count: left, glaze: lower(glaze.name) })}`;
      if (svg) svg.setAttribute("aria-label", say("drawing", { name: lower(product.name), glaze: lower(glaze.name) }));
    });
  }

  function chooseGlaze(glaze) {
    state.glaze = glaze;
    paint(glaze);
    writeCards();
    writeCaption();
    document.dispatchEvent(new CustomEvent("saggar:glaze", { detail: { glaze } }));
    warmNext();
  }

  document.querySelectorAll("[data-tiles]").forEach((group) => {
    const form = group.closest(".variations_form");
    const live = group.closest(".collection") || form;
    if (!live) return;
    group.setAttribute("role", "group");
    group.querySelectorAll(".tile").forEach((tile) => {
      tile.setAttribute("role", "button");
      tile.setAttribute("aria-pressed", tile.classList.contains("is-active") ? "true" : "false");
      tile.addEventListener("click", (event) => {
        event.preventDefault();
        const glaze = tile.dataset.glaze;
        setTiles(group, glaze);
        chooseGlaze(glaze);
        if (form) {
          const select = form.querySelector('select[name="attribute_pa_glaze"]');
          if (select) {
            select.value = glaze;
            if (window.jQuery) window.jQuery(select).trigger("change");
            else select.dispatchEvent(new Event("change", { bubbles: true }));
          }
        }
      });
      tile.addEventListener("pointerenter", () => warmGlaze(tile.dataset.glaze));
      tile.addEventListener("focus", () => warmGlaze(tile.dataset.glaze));
      tile.addEventListener("keydown", (event) => {
        if (event.key === " ") {
          event.preventDefault();
          tile.click();
        }
      });
    });
    if (form) {
      const select = form.querySelector('select[name="attribute_pa_glaze"]');
      if (select && !select.value) {
        const active = group.querySelector(".tile.is-active");
        if (active) {
          select.value = active.dataset.glaze;
          if (window.jQuery) window.jQuery(select).trigger("change");
        }
      }
    }
  });

  const productEl = document.querySelector(".product");
  if (productEl && data) {
    const match = Object.values(data.products).find((p) => location.pathname.includes(`/product/${p.slug}/`));
    if (match) state.shape = match.slug;
  }

  window.SAGGAR_READY = true;
  if (!reduced && "IntersectionObserver" in window) {
    const risers = document.querySelectorAll("[data-rise]");
    risers.forEach((el) => {
      const siblings = Array.from(el.parentElement.children).filter((child) => child.matches("[data-rise]"));
      el.style.setProperty("--d", `${Math.min(siblings.indexOf(el), 6) * 90}ms`);
    });
    const rise = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting) return;
          entry.target.classList.add("is-in");
          rise.unobserve(entry.target);
        });
      },
      { rootMargin: "0px 0px -8% 0px" }
    );
    risers.forEach((el) => rise.observe(el));
  }

  document.querySelectorAll("video[data-autoplay]").forEach((video) => {
    if (reduced) {
      video.controls = true;
      return;
    }
    if (!("IntersectionObserver" in window)) return;
    const play = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          video.preload = "auto";
          video.play().catch(() => {});
        } else {
          video.pause();
        }
      });
    });
    play.observe(video);
  });

  const rail = document.querySelector("[data-rail]");
  document.querySelectorAll("[data-scroll]").forEach((button) => {
    if (!rail) return;
    button.addEventListener("click", () => {
      const card = rail.querySelector(".card");
      const step = card ? card.getBoundingClientRect().width + 24 : rail.clientWidth * 0.8;
      rail.scrollBy({ left: Number(button.dataset.scroll) * step, behavior: reduced ? "auto" : "smooth" });
    });
  });

  document.querySelectorAll("[data-clock]").forEach((clock) => {
    const offset = Number(clock.dataset.clock) * 1000;
    const two = (n) => String(n).padStart(2, "0");
    const tick = () => {
      const local = new Date(Date.now() + offset);
      const hours = local.getUTCHours();
      clock.textContent = `${two(hours % 12 || 12)}:${two(local.getUTCMinutes())}:${two(local.getUTCSeconds())} ${hours < 12 ? "AM" : "PM"}`;
    };
    tick();
    window.setInterval(tick, 1000);
  });

  const parallax = Array.from(document.querySelectorAll("[data-parallax] img"));
  const floaters = Array.from(document.querySelectorAll("[data-float]"));
  const scrollTimelines = window.CSS && CSS.supports("animation-timeline: view()");
  if (!reduced && !scrollTimelines && (parallax.length || floaters.length)) {
    let queued = false;
    let view = window.innerHeight;
    let frames = [];
    const measure = () => {
      view = window.innerHeight;
      const scroll = window.scrollY;
      frames = parallax.map((img) => {
        const box = img.parentElement.getBoundingClientRect();
        return { top: box.top + scroll, height: box.height };
      });
    };
    const move = () => {
      queued = false;
      const scroll = window.scrollY;
      parallax.forEach((img, i) => {
        const frame = frames[i];
        if (!frame) return;
        const top = frame.top - scroll;
        if (top + frame.height < 0 || top > view) return;
        const progress = (top + frame.height / 2 - view / 2) / (view + frame.height);
        img.style.setProperty("--shift", `${(-8 + progress * 16).toFixed(2)}%`);
      });
      floaters.forEach((el) => el.style.setProperty("--float", `${(Math.min(scroll, view) * 0.18).toFixed(1)}px`));
    };
    const queue = () => {
      if (!queued) {
        queued = true;
        window.requestAnimationFrame(move);
      }
    };
    const remeasure = () => {
      measure();
      queue();
    };
    window.addEventListener("scroll", queue, { passive: true });
    if ("ResizeObserver" in window) new ResizeObserver(remeasure).observe(document.body);
    else window.addEventListener("resize", remeasure, { passive: true });
    window.requestAnimationFrame(remeasure);
  }

  const kilnFigure = document.querySelector("[data-kiln]");
  const saveData = navigator.connection && navigator.connection.saveData;
  if (kilnFigure && !reduced && !saveData && "IntersectionObserver" in window && "WebGLRenderingContext" in window) {
    const lite =
      window.matchMedia("(max-width: 899px)").matches ||
      (navigator.hardwareConcurrency || 8) <= 4 ||
      (navigator.deviceMemory || 8) <= 4;
    const model = lite ? kilnFigure.dataset.kilnModelLite : kilnFigure.dataset.kilnModel;
    const offThread = "transferControlToOffscreen" in HTMLCanvasElement.prototype && "Worker" in window;
    const idle = window.requestIdleCallback || ((fn) => window.setTimeout(fn, 200));
    let mounted = false;
    const mount = () => {
      if (mounted) return;
      mounted = true;
      import(kilnFigure.dataset.kilnModule)
        .then(({ mountKiln }) => mountKiln(kilnFigure, { model, glazes: data ? data.glazes : null, glaze: state.glaze, lite }))
        .then((kiln) => {
          kilnFigure.querySelector(".kiln3d__poster img").setAttribute("aria-hidden", "true");
          kiln.setGlaze(state.glaze);
          document.addEventListener("saggar:glaze", (event) => kiln.setGlaze(event.detail.glaze));
        })
        .catch(() => kilnFigure.classList.add("is-static"));
    };
    const watch = () => {
      if (offThread) {
        idleThen(mount);
        return;
      }
      const near = new IntersectionObserver(
        (entries) => {
          if (!entries.some((entry) => entry.isIntersecting)) return;
          near.disconnect();
          mount();
        },
        { rootMargin: "150% 0px" }
      );
      near.observe(kilnFigure);
      window.setTimeout(() => idle(mount, { timeout: 4000 }), 2500);
    };
    if (document.readyState === "complete") watch();
    else window.addEventListener("load", watch, { once: true });
  }

  const count = document.querySelector(".bar__count");
  if (count) {
    const show = (n) => {
      count.textContent = `(${n})`;
    };
    const refresh = () => {
      if (!count.dataset.countUrl) return;
      fetch(count.dataset.countUrl, { credentials: "same-origin", headers: { Accept: "application/json" } })
        .then((response) => (response.ok ? response.json() : null))
        .then((cart) => cart && show(cart.items_count))
        .catch(() => {});
    };
    ["wc-blocks_added_to_cart", "wc-blocks_removed_from_cart"].forEach((name) => document.body.addEventListener(name, refresh));
    const watchStore = () => {
      const key = window.wc && window.wc.wcBlocksData && window.wc.wcBlocksData.CART_STORE_KEY;
      if (!key || !window.wp || !window.wp.data) return;
      let last = null;
      window.wp.data.subscribe(() => {
        const cart = window.wp.data.select(key).getCartData();
        if (!cart || cart.itemsCount === last || window.wp.data.select(key).hasFinishedResolution("getCartData") === false) return;
        last = cart.itemsCount;
        show(last);
      });
    };
    if (document.readyState === "complete") watchStore();
    else window.addEventListener("load", watchStore, { once: true });
  }

  const buybar = document.querySelector("[data-buybar]");
  const buyForm = document.querySelector("form.cart");
  const realButton = buyForm ? buyForm.querySelector(".single_add_to_cart_button") : null;
  if (buybar && realButton && "IntersectionObserver" in window) {
    const watcher = new IntersectionObserver(
      (entries) => {
        const show = !entries.some((entry) => entry.isIntersecting);
        buybar.hidden = !show;
        document.body.classList.toggle("has-buybar", show);
      },
      { threshold: 0 }
    );
    watcher.observe(realButton);
    buybar.querySelector("[data-buybar-button]").addEventListener("click", () => {
      const ready = !realButton.classList.contains("disabled") && !realButton.disabled;
      if (ready) {
        realButton.click();
        return;
      }
      buyForm.scrollIntoView({ behavior: reduced ? "auto" : "smooth", block: "center" });
      const missing = Array.from(buyForm.querySelectorAll("select")).find((select) => !select.value && !select.classList.contains("is-tiled"));
      const tile = buyForm.querySelector(".tile");
      const target = missing && missing.classList.contains("is-pilled") ? missing.nextElementSibling.querySelector(".size") : missing;
      window.setTimeout(() => (target || tile || realButton).focus({ preventScroll: true }), reduced ? 0 : 450);
    });
  }

  document.querySelectorAll("select.is-tiled").forEach((select) => (select.tabIndex = -1));

  if (buyForm && realButton) {
    buyForm.addEventListener("submit", (event) => {
      if (realButton.classList.contains("is-adding")) {
        event.preventDefault();
        return;
      }
      if (event.defaultPrevented || realButton.classList.contains("disabled")) return;
      const label = realButton.textContent;
      realButton.classList.add("is-adding");
      realButton.setAttribute("aria-disabled", "true");
      realButton.textContent = say("adding", {});
      window.addEventListener("pageshow", (shown) => {
        if (!shown.persisted) return;
        realButton.textContent = label;
        realButton.classList.remove("is-adding");
        realButton.removeAttribute("aria-disabled");
      });
    });
  }

  function markSold(form) {
    const product = data && state.shape ? data.products[state.shape] : null;
    const group = form.querySelector("[data-tiles]");
    if (!product || !group) return;
    const sizeSelect = form.querySelector('select[name="attribute_pa_size"]');
    const size = sizeSelect ? sizeSelect.value : "";
    group.querySelectorAll(".tile").forEach((tile) => {
      const rows = product.glazes[tile.dataset.glaze] || {};
      const left = size ? (rows[size] ? rows[size].stock : 0) : Object.values(rows).reduce((sum, row) => sum + row.stock, 0);
      const sold = left < 1;
      tile.classList.toggle("is-sold", sold);
      const note = tile.querySelector(".tile__sold");
      if (note) note.textContent = sold ? say("tileSold", {}) : "";
    });
  }

  document.querySelectorAll(".variations_form").forEach(markSold);

  function sizePills(form) {
    const select = form.querySelector('select[name="attribute_pa_size"]');
    if (!select || select.dataset.pills) return;
    select.dataset.pills = "1";
    const group = document.createElement("div");
    group.className = "sizes";
    group.setAttribute("role", "radiogroup");
    const label = select.id ? form.querySelector(`label[for="${select.id}"]`) : null;
    if (label) {
      label.id = label.id || `${select.id}-label`;
      group.setAttribute("aria-labelledby", label.id);
    }
    const choose = (value) => {
      select.value = value;
      if (window.jQuery) window.jQuery(select).trigger("change");
      else select.dispatchEvent(new Event("change", { bubbles: true }));
      sync();
    };
    Array.from(select.options)
      .filter((option) => option.value)
      .forEach((option) => {
        const button = document.createElement("button");
        button.type = "button";
        button.className = "size";
        button.dataset.value = option.value;
        button.setAttribute("role", "radio");
        button.innerHTML = '<span class="size__name"></span><span class="size__sold"></span>';
        button.querySelector(".size__name").textContent = option.textContent.trim();
        button.addEventListener("click", () => choose(option.value));
        group.appendChild(button);
      });
    group.addEventListener("keydown", (event) => {
      const keys = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 };
      if (!(event.key in keys)) return;
      event.preventDefault();
      const buttons = Array.from(group.querySelectorAll(".size"));
      const at = Math.max(0, buttons.indexOf(document.activeElement));
      const next = buttons[(at + keys[event.key] + buttons.length) % buttons.length];
      next.focus();
      choose(next.dataset.value);
    });
    function sync() {
      const product = data && state.shape ? data.products[state.shape] : null;
      const glazeSelect = form.querySelector('select[name="attribute_pa_glaze"]');
      const glaze = (glazeSelect && glazeSelect.value) || state.glaze;
      const buttons = Array.from(group.querySelectorAll(".size"));
      buttons.forEach((button, index) => {
        const on = button.dataset.value === select.value;
        button.setAttribute("aria-checked", on ? "true" : "false");
        button.tabIndex = on || (!select.value && index === 0) ? 0 : -1;
        const row = product && product.glazes[glaze] ? product.glazes[glaze][button.dataset.value] : null;
        const sold = !!product && (!row || row.stock < 1);
        button.classList.toggle("is-sold", sold);
        button.querySelector(".size__sold").textContent = sold ? ` ${say("tileSold", {})}` : "";
      });
    }
    select.classList.add("is-pilled");
    select.tabIndex = -1;
    select.setAttribute("aria-hidden", "true");
    select.after(group);
    if (window.jQuery) window.jQuery(form).on("change woocommerce_variation_has_changed", sync);
    else form.addEventListener("change", sync);
    sync();
  }

  document.querySelectorAll(".variations_form").forEach(sizePills);

  document.addEventListener(
    "input",
    (event) => {
      const input = event.target;
      if (!window.SAGGAR_CLAMP || !input.matches || !input.matches(".wc-block-components-quantity-selector__input")) return;
      const max = Number(input.max);
      if (!max || Number(input.value) <= max) return;
      const row = input.closest(".wc-block-cart-items__row");
      const label = row ? row.querySelector(".wc-block-components-product-name") : null;
      const values = { count: max, name: label ? lower(label.textContent.trim()) : "" };
      const text = window.SAGGAR_CLAMP.replace(/\{(\w+)\}/g, (_, k) => (k in values ? values[k] : ""));
      if (window.wp && window.wp.data) window.wp.data.dispatch("core/notices").createInfoNotice(text, { context: "wc/cart", id: "saggar-clamp" });
    },
    true
  );

  if (window.SAGGAR_VAT && window.wp && window.wp.data) {
    const contexts = document.querySelector(".wp-block-woocommerce-checkout") ? ["wc/checkout"] : ["wc/cart"];
    let abroad = null;
    const checkCountry = () => {
      const store = window.wp.data.select("wc/store/cart");
      if (!store || !store.hasFinishedResolution("getCartData")) return;
      const customer = store.getCustomerData();
      const country = (customer.shippingAddress && customer.shippingAddress.country) || (customer.billingAddress && customer.billingAddress.country) || "";
      const next = country !== "" && country !== "GB";
      if (next === abroad) return;
      abroad = next;
      const notices = window.wp.data.dispatch("core/notices");
      contexts.forEach((context) => {
        if (abroad) notices.createInfoNotice(window.SAGGAR_VAT, { context, id: "saggar-vat", isDismissible: false });
        else notices.removeNotice("saggar-vat", context);
      });
    };
    window.wp.data.subscribe(checkCountry);
    checkCountry();
  }

  document.querySelectorAll(".wp-block-woocommerce-cart, .wp-block-woocommerce-checkout").forEach((block) => {
    block.classList.add("is-settling");
    if (window.SAGGAR_LOADING) block.dataset.loading = window.SAGGAR_LOADING;
    let done = false;
    const watcher = new MutationObserver(() => check());
    let quiet = 0;
    const settle = () => {
      if (done) return;
      done = true;
      watcher.disconnect();
      if (sizes) sizes.disconnect();
      window.clearTimeout(quiet);
      requestAnimationFrame(() => requestAnimationFrame(() => block.classList.remove("is-settling")));
    };
    const sizes = "ResizeObserver" in window ? new ResizeObserver(() => check()) : null;
    let sized = null;
    function check() {
      window.clearTimeout(quiet);
      if (done || block.querySelector('[class*="wc-block-components-skeleton"]')) return;
      const side = block.querySelector(".wc-block-cart__sidebar, .wc-block-checkout__sidebar");
      if (!side && !block.querySelector(".wp-block-woocommerce-empty-cart-block")) return;
      if (side && sizes && sized !== side) {
        sized = side;
        sizes.observe(side);
      }
      quiet = window.setTimeout(settle, 300);
    }
    watcher.observe(block, { childList: true, subtree: true });
    check();
    window.setTimeout(settle, 5000);
  });

  const checkoutBlock = document.querySelector(".wp-block-woocommerce-checkout");
  if (checkoutBlock && window.wp && window.wp.data) {
    const validation = () => window.wp.data.select("wc/store/validation");
    const clearOptionalState = () => {
      const store = validation();
      if (!store) return;
      ["shipping-state", "billing-state", "shipping_state", "billing_state"].forEach((key) => {
        if (!store.getValidationError(key)) return;
        const input = checkoutBlock.querySelector(`#${key.replace("_", "-")}`);
        if (input && !input.required && input.value.trim() === "") window.wp.data.dispatch("wc/store/validation").clearValidationError(key);
      });
    };
    window.wp.data.subscribe(clearOptionalState);
    checkoutBlock.addEventListener(
      "click",
      (event) => {
        if (!event.target.closest(".wc-block-components-checkout-place-order-button")) return;
        clearOptionalState();
        const store = validation();
        if (!store || !store.hasValidationErrors()) return;
        checkoutBlock.querySelectorAll(".wc-block-components-address-card__edit[aria-expanded=\"false\"]").forEach((edit) => edit.click());
      },
      true
    );
  }

  if (window.jQuery) {
    window.jQuery(".variations_form").on("change", 'select[name="attribute_pa_size"]', (event) => markSold(event.delegateTarget));
    window.jQuery(".variations_form").on("found_variation", (event, variation) => {
      const quantity = event.target.querySelector(".quantity");
      if (quantity) quantity.hidden = !variation.is_in_stock;
      const eta = document.querySelector(".product__eta");
      if (eta) eta.hidden = !variation.is_in_stock;
      const price = document.querySelector("[data-buybar-price]");
      if (price && variation.price_html) price.innerHTML = variation.price_html;
      const glaze = variation.attributes && variation.attributes.attribute_pa_glaze;
      if (glaze && glaze !== state.glaze) {
        const group = event.target.querySelector("[data-tiles]");
        if (group) setTiles(group, glaze);
        chooseGlaze(glaze);
      }
    });
    window.jQuery(".variations_form").on("reset_data", (event) => {
      const quantity = event.target.querySelector(".quantity");
      if (quantity) quantity.hidden = false;
      const eta = document.querySelector(".product__eta");
      if (eta) eta.hidden = false;
    });
  }
})();
