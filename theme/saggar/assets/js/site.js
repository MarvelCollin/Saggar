(() => {
  const data = window.SAGGAR || null;
  const reduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  const stage = document.querySelector("[data-stage]");
  const money = (n) => "£" + (Number.isInteger(n) ? n : n.toFixed(2));
  const lower = (s) => s.toLowerCase();

  const state = {
    glaze: stage ? stage.dataset.glaze || "celadon" : "celadon",
    shape: null,
  };

  const stagePot = stage ? stage.querySelector(".pot--stage") : null;
  const caption = stage ? stage.querySelector('[data-live="caption"]') : null;

  function swapImage(img) {
    if (!data) return;
    const product = data.products[img.dataset.slug];
    const source = product && product.images && product.images[state.glaze];
    const src = source && source[img.dataset.liveImg];
    if (!src || img.getAttribute("src") === src) return;
    const name = product.name.toLowerCase();
    if (reduced) {
      img.src = src;
    } else {
      img.classList.add("is-swapping");
      window.setTimeout(() => {
        img.src = src;
        img.addEventListener("load", () => img.classList.remove("is-swapping"), { once: true });
      }, 180);
    }
    img.alt = img.alt === "" ? "" : `Drawing of the ${name} in ${lower(data.glazes[state.glaze].name)}`;
  }

  function paint(glaze) {
    if (!data || !data.glazes[glaze]) return;
    document.querySelectorAll("img[data-live-img]").forEach(swapImage);
    const style = data.glazes[glaze].style;
    document.querySelectorAll(".pot--live").forEach((svg) => svg.setAttribute("style", style));
    if (stage) stage.dataset.glaze = glaze;
    if (stagePot && !reduced) {
      stagePot.classList.remove("is-turning");
      void stagePot.getBoundingClientRect();
      stagePot.classList.add("is-turning");
    }
  }

  function productName(slug) {
    return data && data.products[slug] ? data.products[slug].name : "";
  }

  function writeCaption() {
    if (!caption || !data) return;
    const slug = state.shape || "dinner-plate";
    caption.textContent = `${productName(slug)}, ${lower(data.glazes[state.glaze].name)}, Firing 31`;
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

  function writePick() {
    const pick = document.querySelector(".pick");
    if (!pick || !data) return;
    const plate = data.products["dinner-plate"];
    const glaze = data.glazes[state.glaze];
    if (!plate) return;
    const title = pick.querySelector('[data-live="title"]');
    const about = pick.querySelector('[data-live="about"]');
    const cells = pick.querySelector('[data-live="cells"]');
    if (title) title.textContent = `Dinner plate in ${glaze.name}`;
    if (about) about.textContent = `${glaze.about} ${plate.short}`;
    if (cells) {
      cells.querySelectorAll(".cell").forEach((cell) => {
        const row = (plate.glazes[state.glaze] || {})[cell.dataset.size];
        if (!row) return;
        cell.href = row.add;
        cell.querySelector(".cell__main").textContent = `${plate.sizes[cell.dataset.size]}, ${money(row.price)}`;
        cell.querySelector(".cell__note").textContent = row.stock > 0 ? `${row.stock} left · add to basket` : "sold out in this firing";
      });
    }
  }

  function chooseGlaze(glaze) {
    state.glaze = glaze;
    paint(glaze);
    writePick();
    writeCaption();
  }

  document.querySelectorAll("[data-tiles]").forEach((group) => {
    const form = group.closest(".variations_form");
    const live = group.closest(".pick") || form;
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

  const menuLinks = document.querySelectorAll(".menu__link[data-shape]");
  menuLinks.forEach((link) => {
    const show = () => {
      const stageImg = stage ? stage.querySelector("img[data-live-img]") : null;
      if (stageImg) {
        if (stageImg.dataset.slug === link.dataset.shape) return;
        state.shape = link.dataset.shape;
        stageImg.dataset.slug = state.shape;
        swapImage(stageImg);
        writeCaption();
        return;
      }
      if (!stagePot) return;
      const source = link.querySelector(".pot__body");
      const target = stagePot.querySelector(".pot__body");
      if (!source || !target || state.shape === link.dataset.shape) return;
      state.shape = link.dataset.shape;
      target.innerHTML = source.innerHTML;
      stagePot.setAttribute("aria-label", `Drawing of the ${lower(productName(state.shape))} in ${lower(data ? data.glazes[state.glaze].name : state.glaze)}`);
      showLayer("pot");
      writeCaption();
      if (!reduced) {
        stagePot.classList.remove("is-turning");
        void stagePot.getBoundingClientRect();
        stagePot.classList.add("is-turning");
      }
    };
    link.addEventListener("mouseenter", show);
    link.addEventListener("focus", show);
  });

  function showLayer(name) {
    if (!stage) return;
    stage.querySelectorAll("[data-layer]").forEach((layer) => layer.classList.toggle("is-on", layer.dataset.layer === name));
    current = name;
  }

  let current = "kiln";
  const scenes = document.querySelectorAll("[data-scene]");
  if (stage && scenes.length && "IntersectionObserver" in window) {
    const watch = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) showLayer(entry.target.dataset.scene);
        });
      },
      { rootMargin: "-45% 0px -45% 0px" }
    );
    scenes.forEach((scene) => watch.observe(scene));
  }

  const photos = stage ? Array.from(stage.querySelectorAll(".stage__layer--photo .stage__img")) : [];
  if (photos.length > 1 && !reduced) {
    let index = 0;
    let timer = null;
    const step = () => {
      if (current !== "kiln") return;
      photos[index].classList.remove("is-on");
      index = (index + 1) % photos.length;
      photos[index].classList.add("is-on");
    };
    const start = () => {
      if (!timer) timer = window.setInterval(step, 6000);
    };
    const stop = () => {
      window.clearInterval(timer);
      timer = null;
    };
    document.addEventListener("visibilitychange", () => (document.hidden ? stop() : start()));
    start();
  }

  if (!reduced && "IntersectionObserver" in window) {
    document.documentElement.classList.add("rise-ready");
    const risers = document.querySelectorAll("[data-rise], .menu__row");
    risers.forEach((el) => {
      if (el.matches("[data-rise]")) {
        Array.from(el.children).forEach((child, i) => child.style.setProperty("--d", `${i * 80}ms`));
      } else {
        const index = Array.from(el.parentElement.children).indexOf(el);
        el.style.setProperty("--d", `${Math.min(index, 8) * 70}ms`);
      }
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

  if (window.jQuery) {
    window.jQuery(".variations_form").on("found_variation", (event, variation) => {
      const glaze = variation.attributes && variation.attributes.attribute_pa_glaze;
      if (glaze && glaze !== state.glaze) {
        const group = event.target.querySelector("[data-tiles]");
        if (group) setTiles(group, glaze);
        chooseGlaze(glaze);
      }
    });
  }
})();
