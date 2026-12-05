/* =========================================================================
   StyleHub storefront JS — server-backed cart + Ecommerce6-StyleHub theme UI behaviours.
   ========================================================================= */
(function () {
  "use strict";
  const $  = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));
  const csrf = () => (document.querySelector('meta[name="csrf-token"]') || {}).content || "";
  const money = (n) => "৳" + Number(n).toLocaleString("en-US", { maximumFractionDigits: 0 });

  async function api(url, body) {
    const res = await fetch(url, {
      method: "POST",
      headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": csrf(), "X-Requested-With": "XMLHttpRequest", Accept: "application/json" },
      body: JSON.stringify(body || {}),
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
      const err = new Error(data.message || "Request failed");
      err.data = data;
      throw err;
    }
    return data;
  }

  /* ---------------- Header scroll ---------------- */
  const header = $(".site-header");
  if (header) {
    const onScroll = () => header.classList.toggle("scrolled", window.scrollY > 16);
    onScroll();
    window.addEventListener("scroll", onScroll, { passive: true });
  }

  /* ---------------- Overlay / panels ---------------- */
  const overlay = $("#overlay"), cartDrawer = $("#cartDrawer"), mobileMenu = $("#mobileMenu"), filterPanel = $("#filterPanel");
  const mobileCats = $("[data-mobile-menu]");
  const openOverlay = () => { overlay && overlay.classList.remove("opacity-0", "pointer-events-none", "hidden"); document.body.classList.add("no-scroll"); };
  const anyOpen = () =>
    (cartDrawer && !cartDrawer.classList.contains("translate-x-full")) ||
    (mobileMenu && !mobileMenu.classList.contains("-translate-x-full")) ||
    (filterPanel && !filterPanel.classList.contains("-translate-x-full"));
  const maybeClose = () => { if (!anyOpen()) { overlay && overlay.classList.add("opacity-0", "pointer-events-none"); document.body.classList.remove("no-scroll"); } };
  const closeAll = () => {
    if (window.closeLiveChatPanel) window.closeLiveChatPanel();
    const chatRoot = document.getElementById("liveChatRoot");
    if (chatRoot) chatRoot.style.visibility = "";
    const sideCartBtn = document.querySelector("[data-quick-cart]");
    if (sideCartBtn) sideCartBtn.style.visibility = "";
    cartDrawer && cartDrawer.classList.add("translate-x-full");
    mobileMenu && mobileMenu.classList.add("-translate-x-full");
    filterPanel && filterPanel.classList.add("-translate-x-full");
    closeMobileSearch();
    closeAccountMenus();
    maybeClose();
  };

  function openCart() { 
    if (window.closeLiveChatPanel) window.closeLiveChatPanel();
    const chatRoot = document.getElementById("liveChatRoot");
    if (chatRoot) chatRoot.style.visibility = "hidden";
    const sideCartBtn = document.querySelector("[data-quick-cart]");
    if (sideCartBtn) sideCartBtn.style.visibility = "hidden";
    cartDrawer && cartDrawer.classList.remove("translate-x-full"); 
    openOverlay(); 
    loadCartRecs();
  }
  function closeCart() { 
    const chatRoot = document.getElementById("liveChatRoot");
    if (chatRoot) chatRoot.style.visibility = "";
    const sideCartBtn = document.querySelector("[data-quick-cart]");
    if (sideCartBtn) sideCartBtn.style.visibility = "";
    cartDrawer && cartDrawer.classList.add("translate-x-full"); 
    maybeClose(); 
  }

  // Phone taskbar: hamburger opens slide-out drawer (Sites 1–3 pattern)
  function openMobileMenu() {
    closeMobileSearch();
    closeAccountMenus();
    if (mobileMenu) {
      mobileMenu.classList.remove("-translate-x-full");
      openOverlay();
      return;
    }
    if (mobileCats) mobileCats.classList.toggle("hidden");
  }
  $$("[data-menu-btn], [data-open-menu]").forEach((b) => b.addEventListener("click", (e) => {
    e.preventDefault();
    openMobileMenu();
  }));
  $$("[data-close-menu]").forEach((b) => b.addEventListener("click", () => { mobileMenu && mobileMenu.classList.add("-translate-x-full"); maybeClose(); }));
  $$("[data-open-filter]").forEach((b) => b.addEventListener("click", () => { filterPanel && filterPanel.classList.remove("-translate-x-full"); openOverlay(); }));
  $$("[data-close-filter]").forEach((b) => b.addEventListener("click", () => { filterPanel && filterPanel.classList.add("-translate-x-full"); maybeClose(); }));
  $$("[data-open-cart]").forEach((b) => b.addEventListener("click", (e) => { e.preventDefault(); closeMobileSearch(); closeAccountMenus(); openCart(); }));
  $$("[data-close-cart]").forEach((b) => b.addEventListener("click", closeCart));
  if (overlay) overlay.addEventListener("click", closeAll);
  document.addEventListener("keydown", (e) => { if (e.key === "Escape") closeAll(); });

  /* ---------------- Mobile search ---------------- */
  function closeMobileSearch() {
    $$("#mobileSearchPanel").forEach((panel) => panel.classList.add("hidden"));
    $$("[data-toggle-search]").forEach((b) => b.setAttribute("aria-expanded", "false"));
  }
  function openMobileSearch(btn) {
    closeAccountMenus();
    const panel = (btn && btn.closest("header")?.querySelector("#mobileSearchPanel")) || $("#mobileSearchPanel");
    if (!panel) return;
    panel.classList.remove("hidden");
    $$("[data-toggle-search]").forEach((b) => b.setAttribute("aria-expanded", "true"));
    const input = panel.querySelector("[data-mobile-search-input]");
    if (input) setTimeout(() => input.focus(), 30);
  }
  $$("[data-toggle-search]").forEach((btn) => {
    btn.addEventListener("click", (e) => {
      e.preventDefault();
      e.stopPropagation();
      const panel = btn.closest("header")?.querySelector("#mobileSearchPanel") || $("#mobileSearchPanel");
      if (!panel) return;
      const open = !panel.classList.contains("hidden");
      if (open) closeMobileSearch();
      else openMobileSearch(btn);
    });
  });

  /* ---------------- Account dropdown ---------------- */
  function closeAccountMenus() {
    $$("[data-account-dropdown]").forEach((d) => d.classList.add("hidden"));
    $$("[data-account-toggle]").forEach((b) => b.setAttribute("aria-expanded", "false"));
  }
  $$("[data-account-menu]").forEach((menu) => {
    const toggle = $("[data-account-toggle]", menu);
    const dropdown = $("[data-account-dropdown]", menu);
    if (!toggle || !dropdown) return;
    toggle.addEventListener("click", (e) => {
      e.preventDefault();
      e.stopPropagation();
      const willOpen = dropdown.classList.contains("hidden");
      closeAccountMenus();
      closeMobileSearch();
      if (willOpen) {
        dropdown.classList.remove("hidden");
        toggle.setAttribute("aria-expanded", "true");
      }
    });
  });
  document.addEventListener("click", (e) => {
    if (!e.target.closest("[data-account-menu]")) closeAccountMenus();
  });

  /* ---------------- Header "More" / "Brands" dropdowns ---------------- */
  function closeNavDropdowns(except) {
    $$("[data-nav-dropdown]").forEach((d) => { if (d !== except) d.classList.add("hidden"); });
    $$("[data-nav-dropdown-toggle]").forEach((b) => {
      if (!except || b.dataset.navDropdownToggle !== except.id) b.setAttribute("aria-expanded", "false");
    });
  }
  $$("[data-nav-dropdown-toggle]").forEach((btn) => {
    btn.addEventListener("click", (e) => {
      e.stopPropagation();
      const menu = document.getElementById(btn.dataset.navDropdownToggle);
      if (!menu) return;
      const willOpen = menu.classList.contains("hidden");
      closeAccountMenus();
      closeNavDropdowns(menu);
      menu.classList.toggle("hidden", !willOpen);
      btn.setAttribute("aria-expanded", willOpen ? "true" : "false");
    });
  });
  // The account toggle stops propagation, so close the nav menus from its own click too
  $$("[data-account-toggle]").forEach((b) => b.addEventListener("click", () => closeNavDropdowns()));
  document.addEventListener("click", (e) => {
    if (!e.target.closest("[data-nav-dropdown]")) closeNavDropdowns();
  });
  // Any open header menu closes as soon as the page scrolls, or on Escape
  window.addEventListener("scroll", () => { closeNavDropdowns(); closeAccountMenus(); }, { passive: true });
  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") { closeNavDropdowns(); closeAccountMenus(); }
  });

  /* ---------------- Mega menu ---------------- */
  const megaBtn = $("#megaBtn"), megaMenu = $("#megaMenu");
  if (megaBtn && megaMenu) {
    megaBtn.addEventListener("click", (e) => { e.stopPropagation(); megaMenu.classList.toggle("hidden"); });
    document.addEventListener("click", (e) => { if (!megaMenu.contains(e.target) && e.target !== megaBtn) megaMenu.classList.add("hidden"); });
  }

  /* ---------------- "You May Also Like" in the cart drawer (#cartRecs) ---------------- */
  function setCartRecs(html) {
    const box = $("#cartRecs");
    if (!box) return;
    box.innerHTML = String(html || "").trim();
    box.dataset.loaded = "1";
    updateRecArrows();
  }
  function loadCartRecs() {
    const box = $("#cartRecs");
    if (!box || box.dataset.loaded === "1" || box.dataset.loading === "1" || !box.dataset.src) return;
    box.dataset.loading = "1";
    fetch(box.dataset.src, { headers: { "X-Requested-With": "XMLHttpRequest" }, credentials: "same-origin" })
      .then((r) => (r.ok ? r.text() : ""))
      .then(setCartRecs)
      .catch(() => {})
      .finally(() => { delete box.dataset.loading; });
  }
  function updateRecArrows() {
    const track = $("#cartRecs [data-recs-track]");
    if (!track) return;
    const prev = $("#cartRecs [data-recs-prev]"), next = $("#cartRecs [data-recs-next]");
    if (prev) prev.disabled = track.scrollLeft <= 4;
    if (next) next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
  }
  document.addEventListener("click", (e) => {
    const arrow = e.target.closest("#cartRecs [data-recs-prev], #cartRecs [data-recs-next]");
    if (!arrow) return;
    const track = $("#cartRecs [data-recs-track]");
    const card = track && track.querySelector("article");
    if (!card) return;
    const step = card.offsetWidth + 12;
    track.scrollBy({ left: arrow.hasAttribute("data-recs-prev") ? -step : step, behavior: "smooth" });
  });
  document.addEventListener("scroll", (e) => {
    if (e.target && e.target.matches && e.target.matches("#cartRecs [data-recs-track]")) updateRecArrows();
  }, true);

  // Auto-slide: one card every few seconds while the drawer is open. Pauses for a while after the
  // shopper touches, clicks, swipes or uses the arrows; loops back to the first card after the last.
  // With "reduce motion" on, it still advances but jumps instead of sliding.
  const RECS_AUTO_MS = 3500;
  const reduceMotion = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  let recsLastMove = Date.now(), recsPausedUntil = 0, recsWasOpen = false;
  const recsBox = $("#cartRecs");
  if (recsBox) {
    ["pointerdown", "touchstart", "wheel", "keydown"].forEach((t) =>
      recsBox.addEventListener(t, () => { recsPausedUntil = Date.now() + 8000; }, { passive: true }));
    setInterval(() => {
      const drawerOpen = cartDrawer && !cartDrawer.classList.contains("translate-x-full");
      if (drawerOpen && !recsWasOpen) recsLastMove = Date.now(); // first move comes RECS_AUTO_MS after opening
      recsWasOpen = drawerOpen;
      if (!drawerOpen || document.hidden) return;
      const now = Date.now();
      if (now < recsPausedUntil || now - recsLastMove < RECS_AUTO_MS) return;
      const track = $("#cartRecs [data-recs-track]");
      const card = track && track.querySelector("article");
      if (!card || track.scrollWidth <= track.clientWidth + 4) return;
      recsLastMove = now;
      const behavior = reduceMotion ? "instant" : "smooth";
      const atEnd = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
      if (atEnd) track.scrollTo({ left: 0, behavior });
      else track.scrollBy({ left: card.offsetWidth + 12, behavior });
    }, 250);
  }

  /* ---------------- Cart badge + drawer sync (#cartItems / #cartEmpty) ---------------- */
  function applyCart(data) {
    if (!data) return;
    const count = data.cart ? data.cart.count : 0;
    const subtotal = data.cart ? data.cart.subtotal : 0;

    $$(".cart-count").forEach((el) => {
      el.textContent = count;
      el.classList.toggle("hidden", count === 0);
      el.classList.remove("bump");
      void el.offsetWidth;
      el.classList.add("bump");
    });
    $$(".cart-count-text").forEach((el) => {
      el.textContent = count + (count === 1 ? " Item" : " Items");
    });
    // Side quick cart only shows (tablet and up) once the bag has items
    $$("[data-quick-cart]").forEach((el) => el.classList.toggle("qc-empty", count === 0));
    $$(".cart-total").forEach((el) => (el.textContent = money(subtotal)));
    if (data.cart && data.cart.inCart) syncCardCartToggles(data.cart.inCart);
    if (data.cart && data.cart.inCartQty) syncCardSteppers(data.cart.inCartQty);

    const list = $("#cartItems");
    const empty = $("#cartEmpty");
    const sub = $("#cartSubtotal");

    if (typeof data.drawer === "string" && list) {
      list.innerHTML = data.drawer.trim();
      bindDrawer();
    }
    if (typeof data.recs === "string") setCartRecs(data.recs);

    const hasItems = count > 0;
    if (list) list.classList.toggle("hidden", !hasItems);
    if (empty) empty.classList.toggle("hidden", hasItems);
    if (sub) sub.textContent = money(subtotal);
    const footer = $("#cartDrawerFooter");
    if (footer) footer.classList.toggle("hidden", !hasItems);
  }

  // Card bag buttons (products without variations): tick + solid when in the cart, bag otherwise
  function syncCardCartToggles(inCart) {
    $$("[data-cart-toggle]").forEach((b) => {
      const key = inCart[b.dataset.productId] || "";
      b.dataset.cartKey = key;
      b.classList.toggle("is-in-cart", !!key);
      b.setAttribute("aria-pressed", key ? "true" : "false");
      const label = key ? "In your cart, tap to remove" : "Add to cart";
      b.setAttribute("aria-label", label);
      b.title = label;
    });
  }

  // Just For You "Load more": next products under the grid, without leaving the page
  document.addEventListener("click", async (e) => {
    const more = e.target.closest("[data-jfy-more]");
    if (!more) return;
    const grid = document.querySelector("[data-jfy-grid]");
    if (!grid || !more.dataset.url) return;
    e.preventDefault();
    if (more.dataset.busy) return;
    more.dataset.busy = "1";
    const label = more.textContent;
    more.textContent = "Loading…";
    try {
      const url = more.dataset.url + "&limit=10&exclude=" + encodeURIComponent(grid.dataset.ids || "");
      const res = await fetch(url, { headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" } });
      if (!res.ok) throw new Error();
      const data = await res.json();
      grid.insertAdjacentHTML("beforeend", data.html || "");
      grid.dataset.ids = [grid.dataset.ids, ...(data.ids || [])].filter(Boolean).join(",");
      if (!data.has_more) more.parentElement.remove();
    } catch (err) {
      toast("Could not load more products. Please try again.");
    } finally {
      delete more.dataset.busy;
      if (more.isConnected) more.textContent = label;
    }
  });
  // Card − 1 + stepper: shown in place of Add To Cart once that product is in the cart, back to Add To Cart at 0
  function syncCardSteppers(lines) {
    $$("[data-card-stepper]").forEach((st) => {
      const line = lines[st.dataset.productId];
      const add = st.parentElement && st.parentElement.querySelector("[data-add-cart]");
      st.dataset.key = line ? line.key : "";
      st.dataset.qty = line ? line.qty : 0;
      const q = st.querySelector("[data-step-qty]");
      if (q && line) q.textContent = line.qty;
      st.hidden = !line;
      if (add) add.hidden = !!line;
    });
  }

  document.addEventListener("click", async (e) => {
    const step = e.target.closest("[data-card-stepper] [data-step]");
    if (!step) return;
    e.preventDefault();
    const st = step.closest("[data-card-stepper]");
    if (!st.dataset.key || st.dataset.busy) return;
    st.dataset.busy = "1";
    try {
      const qty = Math.max(0, (+st.dataset.qty || 0) + (+step.dataset.step || 0));
      applyCart(await api("/cart/update", { key: st.dataset.key, qty }));
      if (qty === 0) toast("Removed from cart");
    } catch (err) {
      toast(err.message || "Could not update your cart. Please try again.");
    } finally {
      delete st.dataset.busy;
    }
  });

  document.addEventListener("click", async (e) => {
    const b = e.target.closest("[data-cart-toggle]");
    if (!b || b.dataset.busy) return;
    e.preventDefault();
    b.dataset.busy = "1";
    try {
      if (b.dataset.cartKey) {
        applyCart(await api("/cart/remove", { key: b.dataset.cartKey }));
        toast("Removed from cart");
      } else {
        await addToCart(b.dataset.productId, 1, null, b.dataset.title, false, null, null, b);
      }
    } catch (err) {
      toast(err.message || "Could not update your cart. Please try again.");
    } finally {
      delete b.dataset.busy;
    }
  });

  function bindDrawer() {
    $$("[data-cart-inc]").forEach((b) => b.addEventListener("click", () => changeQty(b.dataset.key, (+b.dataset.qty || 1) + 1)));
    $$("[data-cart-dec]").forEach((b) => b.addEventListener("click", () => changeQty(b.dataset.key, (+b.dataset.qty || 1) - 1)));
    $$("[data-cart-remove]").forEach((b) => b.addEventListener("click", async () => {
      try { applyCart(await api("/cart/remove", { key: b.dataset.key })); } catch (err) { toast(err.message || "Could not update your cart. Please try again."); }
    }));
  }
  // Stock and the 3-per-item limit come back as a message (422): show it instead of failing silently.
  async function changeQty(key, qty) {
    try { applyCart(await api("/cart/update", { key, qty: Math.max(0, qty) })); }
    catch (err) { toast(err.message || "Could not update your cart. Please try again."); }
  }
  bindDrawer();

  // Instant, fail-safe navigation for Cart Drawer Checkout button
  document.addEventListener("click", function (e) {
    const btn = e.target.closest("#cartDrawerCheckoutBtn");
    if (btn) {
      const href = btn.getAttribute("href");
      if (href) {
        window.location.href = href;
      }
    }
  });

  /* ---------------- Audio Chime for Add To Cart ---------------- */
  let audioCtx = null;
  function playAddToCartSound() {
    try {
      const AudioCtxClass = window.AudioContext || window.webkitAudioContext;
      if (!AudioCtxClass) return;
      if (!audioCtx) {
        audioCtx = new AudioCtxClass();
      }
      if (audioCtx.state === "suspended") {
        audioCtx.resume();
      }
      const now = audioCtx.currentTime;

      // Tone 1: Warm ascending bell
      const osc1 = audioCtx.createOscillator();
      const gain1 = audioCtx.createGain();
      osc1.type = "sine";
      osc1.frequency.setValueAtTime(523.25, now); // C5
      osc1.frequency.exponentialRampToValueAtTime(783.99, now + 0.08); // G5
      gain1.gain.setValueAtTime(0.2, now);
      gain1.gain.exponentialRampToValueAtTime(0.001, now + 0.28);
      osc1.connect(gain1);
      gain1.connect(audioCtx.destination);
      osc1.start(now);
      osc1.stop(now + 0.28);

      // Tone 2: Sweet crystal sparkle ping
      const osc2 = audioCtx.createOscillator();
      const gain2 = audioCtx.createGain();
      osc2.type = "triangle";
      osc2.frequency.setValueAtTime(1046.5, now + 0.07); // C6
      osc2.frequency.exponentialRampToValueAtTime(1318.51, now + 0.15); // E6
      gain2.gain.setValueAtTime(0.001, now);
      gain2.gain.setValueAtTime(0.25, now + 0.07);
      gain2.gain.exponentialRampToValueAtTime(0.001, now + 0.42);
      osc2.connect(gain2);
      gain2.connect(audioCtx.destination);
      osc2.start(now + 0.07);
      osc2.stop(now + 0.42);
    } catch (e) {
      // Audio autoplay policy or device mute gracefully handled
    }
  }

  /* ---------------- Fly-to-Cart Animation ---------------- */
  function getCartTarget() {
    // 1. Floating side cart (visible in viewport)
    const floating = document.querySelector('button[data-open-cart].fixed, [data-open-cart].fixed');
    if (floating) {
      const r = floating.getBoundingClientRect();
      if (r.width > 0 && r.height > 0 && r.top < window.innerHeight && r.bottom > 0) {
        return floating;
      }
    }
    // 2. Header cart button
    const headerCart = document.querySelector('.site-header [data-open-cart]') || document.querySelector('[data-open-cart]');
    if (headerCart) {
      const r = headerCart.getBoundingClientRect();
      if (r.width > 0 && r.height > 0) {
        return headerCart;
      }
    }
    return document.querySelector('.cart-count') || floating || headerCart;
  }

  function triggerFlyToCart(source) {
    const target = getCartTarget();
    if (!target) {
      playAddToCartSound();
      return;
    }

    let sourceEl = null;
    let imgSrc = "";

    if (source instanceof HTMLElement) {
      if (source.tagName === "IMG") {
        sourceEl = source;
        imgSrc = source.currentSrc || source.src;
      } else {
        const cardImg = source.closest(".product-card, [data-product-card], article, #quickSelectModal, #pdpContainer, main")?.querySelector("img") ||
                        source.querySelector("img");
        if (cardImg) {
          sourceEl = cardImg;
          imgSrc = cardImg.currentSrc || cardImg.src;
        } else {
          sourceEl = source;
          imgSrc = source.dataset.image || "";
        }
      }
    } else if (typeof source === "string" && source.startsWith("http")) {
      imgSrc = source;
      sourceEl = document.activeElement || document.body;
    }

    if (!sourceEl) {
      sourceEl = $("#pdMainImage") || $(".pdp-main-swiper .swiper-slide-active img") || document.activeElement || document.body;
    }

    const startRect = sourceEl ? sourceEl.getBoundingClientRect() : { left: window.innerWidth / 2, top: window.innerHeight / 2, width: 80, height: 80 };
    const targetRect = target.getBoundingClientRect();

    const isMobile = window.innerWidth < 640;
    // Prominent, clearly visible image size
    const size = isMobile ? 120 : 155;

    const startX = (startRect.left || (window.innerWidth / 2 - size / 2)) + ((startRect.width || size) / 2) - (size / 2);
    const startY = (startRect.top || (window.innerHeight / 2 - size / 2)) + ((startRect.height || size) / 2) - (size / 2);

    const destX = targetRect.left + (targetRect.width / 2) - 18;
    const destY = targetRect.top + (targetRect.height / 2) - 18;

    // Peak arc height for natural curve
    const arcPeakY = Math.min(startY, destY) - (isMobile ? 60 : 95);
    const midX = startX * 0.45 + destX * 0.55;

    const fly = document.createElement("div");
    fly.className = "fly-cart-item";

    fly.style.cssText = `
      position: fixed;
      z-index: 999999;
      left: ${startX}px;
      top: ${startY}px;
      width: ${size}px;
      height: ${size}px;
      border-radius: 24px;
      background-color: #ffffff;
      background-image: ${imgSrc ? `url("${imgSrc}")` : "none"};
      background-size: cover;
      background-position: center;
      background-repeat: no-repeat;
      box-shadow: 0 20px 45px -8px rgba(0, 0, 0, 0.45), 0 0 0 3.5px #ffffff, 0 10px 25px rgba(37, 99, 235, 0.3);
      pointer-events: none;
      will-change: transform, left, top, opacity, width, height;
    `;

    // Add a checkmark badge on the top right
    fly.innerHTML = `
      <div style="position: absolute; top: -8px; right: -8px; background: #10b981; color: white; border-radius: 9999px; width: 28px; height: 28px; display: flex; align-items: center; justify-content: center; font-size: 14px; font-weight: 900; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.5); border: 2.5px solid #ffffff;">✓</div>
      ${!imgSrc ? '<div style="display:flex;align-items:center;justify-content:center;width:100%;height:100%;font-size:40px;">🛍️</div>' : ''}
    `;

    document.body.appendChild(fly);

    // Modern Web Animations API for smooth 800ms arched trajectory
    if (typeof fly.animate === "function") {
      const anim = fly.animate([
        {
          left: startX + "px",
          top: startY + "px",
          width: size + "px",
          height: size + "px",
          transform: "scale(0.85) rotate(0deg)",
          opacity: 0.95,
          offset: 0
        },
        {
          left: (startX * 0.75 + midX * 0.25) + "px",
          top: (startY * 0.6 + arcPeakY * 0.4) + "px",
          width: (size * 1.08) + "px",
          height: (size * 1.08) + "px",
          transform: "scale(1.1) rotate(-4deg)",
          opacity: 1,
          offset: 0.25
        },
        {
          left: midX + "px",
          top: arcPeakY + "px",
          width: size + "px",
          height: size + "px",
          transform: "scale(1.02) rotate(3deg)",
          opacity: 1,
          offset: 0.55
        },
        {
          left: (midX * 0.4 + destX * 0.6) + "px",
          top: (arcPeakY * 0.3 + destY * 0.7) + "px",
          width: (size * 0.8) + "px",
          height: (size * 0.8) + "px",
          transform: "scale(0.85) rotate(-2deg)",
          opacity: 0.95,
          offset: 0.75
        },
        {
          left: destX + "px",
          top: destY + "px",
          width: "36px",
          height: "36px",
          transform: "scale(0.3) rotate(15deg)",
          opacity: 0.2,
          offset: 1
        }
      ], {
        duration: 820,
        easing: "cubic-bezier(0.25, 1, 0.5, 1)",
        fill: "forwards"
      });

      anim.onfinish = onLanding;
    } else {
      // Graceful fallback for older browsers
      setTimeout(onLanding, 700);
    }

    function onLanding() {
      if (fly && fly.parentNode) {
        fly.parentNode.removeChild(fly);
      }

      // Play audio chime
      playAddToCartSound();

      // Pop & bounce target cart button
      target.classList.remove("cart-pop-bounce");
      void target.offsetWidth;
      target.classList.add("cart-pop-bounce");

      // Bump count badge
      $$(".cart-count").forEach((el) => {
        el.classList.remove("bump");
        void el.offsetWidth;
        el.classList.add("bump");
      });

      setTimeout(() => {
        target.classList.remove("cart-pop-bounce");
      }, 700);
    }
  }

  /* ---------------- Add to cart ---------------- */
  async function addToCart(productId, qty, variant, title, openAfter, redirectUrl, skuId, sourceElOrImg) {
    try {
      const payload = { product_id: productId, qty: qty || 1, variant: variant || null };
      if (skuId) payload.sku_id = skuId;
      // Going straight to checkout: don't add a second one if it's already in the cart
      if (redirectUrl && /\/checkout/.test(redirectUrl)) payload.order_now = true;
      const data = await api("/cart/add", payload);
      applyCart(data);
      if (data.tracked && window.vtTrack) window.vtTrack("add_to_cart", { items: [data.tracked] });
      if (redirectUrl) {
        window.location.href = redirectUrl;
        return true;
      }
      // Trigger smooth fly-to-cart animation, cart badge bounce and chime sound
      triggerFlyToCart(sourceElOrImg);
      if (openAfter === true) openCart();
      return true;
    } catch (err) {
      const errorMsg = err.message || "Could not add to cart. Please try again.";
      const pdpAlert = $("#pdpErrorAlert");
      const pdpMsg = $("#pdpErrorMessage");
      const qmAlert = $("#qmErrorAlert");
      const qmMsg = $("#qmErrorMessage");
      const isQmOpen = $("#quickSelectModal") && !$("#quickSelectModal").classList.contains("hidden") && !$("#quickSelectModal").classList.contains("opacity-0");

      if (isQmOpen && qmAlert && qmMsg) {
        qmMsg.textContent = errorMsg;
        qmAlert.classList.remove("hidden");
        return false;
      }

      if (pdpAlert && pdpMsg) {
        pdpMsg.textContent = errorMsg;
        pdpAlert.classList.remove("hidden");
        try {
          pdpAlert.scrollIntoView({ behavior: "smooth", block: "center" });
        } catch (e) {}
        return false;
      }

      toast(errorMsg);
      return false;
    }
  }

  function getPdpSelectedVariant() {
    const missing = [];
    const parts = [];
    $$("[data-variant-group]").forEach((group) => {
      const name = group.dataset.variantGroup;
      const sel = group.querySelector(".variant-btn.is-selected");
      if (sel) {
        parts.push(name + ": " + sel.dataset.value);
      } else {
        missing.push(name);
      }
    });
    return { variant: parts.join(", ") || null, missing };
  }

  /* ---------------- Single Product Detail Page (PDP) Price & Variant Sync ---------------- */
  function initPdpVariants() {
    const pdpContainer = $("#pdpPriceContainer");
    const pdPrice = $("#pdPrice");
    const pdRegPrice = $("#pdRegularPrice");
    const pdDiscount = $("#pdDiscountBadge");
    const pdAddToCartBtn = $("#pdAddToCart");
    const pdAddToCartText = $("#pdAddToCartText");
    const pdBuyNowBtn = $("#pdBuyNow");

    const variantGroups = $$("[data-variant-group]");
    if (!variantGroups.length) return;

    let skus = [];
    if (pdpContainer && pdpContainer.dataset.skus) {
      try {
        skus = JSON.parse(pdpContainer.dataset.skus);
      } catch (e) {
        console.warn("PDP skus parse error", e);
      }
    }

    const basePriceStr = pdPrice ? (pdPrice.dataset.basePrice || pdPrice.textContent) : "0";
    const basePrice = parseFloat(String(basePriceStr).replace(/[^0-9.]/g, "")) || 0;

    const baseRegStr = pdRegPrice ? (pdRegPrice.dataset.baseRegular || pdRegPrice.textContent) : "0";
    const baseRegPrice = parseFloat(String(baseRegStr).replace(/[^0-9.]/g, "")) || 0;

    function formatMoney(amount) {
      const isWhole = Math.round(amount) === amount;
      return "৳" + Math.max(0, amount).toLocaleString("en-US", { minimumFractionDigits: isWhole ? 0 : 2, maximumFractionDigits: 2 });
    }

    function syncPdpPrice() {
      const selectedValues = [];
      variantGroups.forEach((group) => {
        const sel = group.querySelector(".variant-btn.is-selected");
        if (sel && sel.dataset.value) {
          selectedValues.push(String(sel.dataset.value).trim().toLowerCase());
        }
      });

      let matchedSku = null;
      if (skus.length > 0 && selectedValues.length > 0) {
        matchedSku = skus.find((sku) => {
          let attrs = sku.attributes || {};
          if (typeof attrs === "string") {
            try { attrs = JSON.parse(attrs); } catch (e) { attrs = {}; }
          }
          const skuVals = Object.values(attrs).map((v) => String(v).trim().toLowerCase());
          if (skuVals.length === 0) return false;
          return selectedValues.every((v) => skuVals.includes(v));
        });

        if (!matchedSku) {
          matchedSku = skus.find((sku) => {
            let attrs = sku.attributes || {};
            if (typeof attrs === "string") {
              try { attrs = JSON.parse(attrs); } catch (e) { attrs = {}; }
            }
            const skuVals = Object.values(attrs).map((v) => String(v).trim().toLowerCase());
            return selectedValues.some((v) => skuVals.includes(v));
          });
        }
      }

      let priceAdj = 0;
      if (matchedSku && typeof matchedSku.price_adjustment !== "undefined") {
        priceAdj = parseFloat(matchedSku.price_adjustment) || 0;
      }

      let finalPrice = basePrice;
      let finalRegPrice = baseRegPrice;

      if (matchedSku) {
        if (matchedSku.sale_price !== null && typeof matchedSku.sale_price !== "undefined" && parseFloat(matchedSku.sale_price) > 0) {
          finalPrice = parseFloat(matchedSku.sale_price);
        } else {
          finalPrice = Math.max(0, basePrice + priceAdj);
        }

        if (matchedSku.regular_price !== null && typeof matchedSku.regular_price !== "undefined" && parseFloat(matchedSku.regular_price) > 0) {
          finalRegPrice = parseFloat(matchedSku.regular_price);
        } else if (baseRegPrice > 0) {
          finalRegPrice = Math.max(0, baseRegPrice + priceAdj);
        } else {
          finalRegPrice = finalPrice;
        }
      } else {
        finalPrice = Math.max(0, basePrice + priceAdj);
        finalRegPrice = baseRegPrice > 0 ? Math.max(0, baseRegPrice + priceAdj) : finalPrice;
      }

      if (pdPrice) pdPrice.textContent = formatMoney(finalPrice);

      if (pdRegPrice) {
        if (finalRegPrice > finalPrice) {
          pdRegPrice.textContent = formatMoney(finalRegPrice);
          pdRegPrice.classList.remove("hidden");
        } else {
          pdRegPrice.classList.add("hidden");
        }
      }

      if (pdDiscount) {
        if (finalRegPrice > finalPrice) {
          const pct = Math.round(((finalRegPrice - finalPrice) / finalRegPrice) * 100);
          const savedCash = finalRegPrice - finalPrice;
          pdDiscount.textContent = `Save ${formatMoney(savedCash)} (${pct}% OFF)`;
          pdDiscount.classList.remove("hidden");
        } else {
          pdDiscount.classList.add("hidden");
        }
      }

      const totalSkuStock = skus.length > 0 ? skus.reduce((sum, s) => sum + (parseInt(s.stock, 10) || 0), 0) : 0;
      let isSkuInStock = true;

      if (skus.length > 0) {
        if (totalSkuStock <= 0) {
          isSkuInStock = false;
        } else if (matchedSku) {
          isSkuInStock = (parseInt(matchedSku.stock, 10) || 0) > 0;
        } else {
          isSkuInStock = totalSkuStock > 0;
        }
      } else {
        isSkuInStock = pdAddToCartBtn ? !pdAddToCartBtn.hasAttribute("disabled") : true;
      }

      if (matchedSku) {
        if (pdAddToCartBtn) pdAddToCartBtn.dataset.skuId = matchedSku.id;
        if (pdBuyNowBtn) pdBuyNowBtn.dataset.skuId = matchedSku.id;
      }

      if (!isSkuInStock) {
        if (pdAddToCartBtn) {
          pdAddToCartBtn.disabled = true;
          if (pdAddToCartText) pdAddToCartText.textContent = "OUT OF STOCK";
        }
        if (pdBuyNowBtn) {
          pdBuyNowBtn.disabled = true;
          const buyNowSpan = pdBuyNowBtn.querySelector("#pdBuyNowText") || pdBuyNowBtn.querySelector("span");
          if (buyNowSpan) buyNowSpan.textContent = "OUT OF STOCK";
        }
        const sAdd = $("#stickyBarAddToCart");
        const sBuy = $("#stickyBarBuyNow");
        if (sAdd) {
          sAdd.disabled = true;
          const sAddText = document.getElementById('stickyBarAddToCartText') || sAdd.querySelector('span');
          if (sAddText) sAddText.textContent = "Out of Stock";
        }
        if (sBuy) {
          sBuy.disabled = true;
          const sBuyText = document.getElementById('stickyBarBuyNowText') || sBuy.querySelector('span');
          if (sBuyText) sBuyText.textContent = "Out of Stock";
        }
        const mobStock = document.querySelector('[data-mobile-stock]');
        if (mobStock) {
          mobStock.innerHTML = '<span class="inline-block w-1.5 h-1.5 rounded-full bg-rose-500"></span><span class="text-[11px] font-semibold text-rose-600 truncate">Out of Stock</span>';
        }
      } else if (matchedSku) {
        if (pdAddToCartBtn) pdAddToCartBtn.disabled = false;
        if (pdBuyNowBtn) pdBuyNowBtn.disabled = false;
        if (pdAddToCartText) pdAddToCartText.textContent = window.pdpDefaultCta || "ADD TO CART";
        const buyNowSpan = pdBuyNowBtn ? (pdBuyNowBtn.querySelector("#pdBuyNowText") || pdBuyNowBtn.querySelector("span")) : null;
        if (buyNowSpan) buyNowSpan.textContent = "ORDER NOW";
        const sAdd = $("#stickyBarAddToCart");
        const sBuy = $("#stickyBarBuyNow");
        if (sAdd) {
          sAdd.disabled = false;
          const sAddText = document.getElementById('stickyBarAddToCartText') || sAdd.querySelector('span');
          if (sAddText) sAddText.textContent = "+ Cart";
        }
        if (sBuy) {
          sBuy.disabled = false;
          const sBuyText = document.getElementById('stickyBarBuyNowText') || sBuy.querySelector('span');
          if (sBuyText) sBuyText.textContent = "ORDER NOW";
        }
        const mobStock = document.querySelector('[data-mobile-stock]');
        if (mobStock) {
          mobStock.innerHTML = '<span class="inline-block w-1.5 h-1.5 rounded-full bg-emerald-500"></span><span class="text-[11px] font-semibold text-emerald-700 truncate">In Stock · Ready to Ship</span>';
        }
      }

      // Switch gallery image if an uploaded photo is tagged with any selected variation (e.g. 1kg, 2kg, Red, Glass Jar)
      if (selectedValues.length > 0) {
        const thumbBtns = document.querySelectorAll(".gallery-thumb-btn, [data-thumb]");
        let matchedThumb = null;

        thumbBtns.forEach((thumbBtn) => {
          const imgColor = (thumbBtn.dataset.color || "").trim().toLowerCase();
          const imgAlt = (thumbBtn.dataset.alt || "").trim().toLowerCase();

          if (imgColor && selectedValues.includes(imgColor)) {
            matchedThumb = thumbBtn;
          } else if (!matchedThumb && imgAlt && selectedValues.some((v) => imgAlt.includes(v))) {
            matchedThumb = thumbBtn;
          }
        });

        if (matchedThumb) {
          const mainImg = document.querySelector("#galleryMain, [data-gallery-main]");
          if (mainImg && matchedThumb.dataset.thumb) {
            mainImg.src = matchedThumb.dataset.thumb;
          }
          thumbBtns.forEach((b) => {
            b.classList.remove("border-brand-500", "ring-2", "ring-brand-500", "border-stone-200");
            const check = b.querySelector("[data-active-check]");
            if (check) check.remove();
          });
          matchedThumb.click();
        }
      }
    }

    // PDP variant button clicks are handled directly by product.blade.php inline script
    // to update stock, SKU ID, gallery images and pricing synchronously.

    syncPdpPrice();
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initPdpVariants);
  } else {
    initPdpVariants();
  }

  /* ---------------- Quick Select Variation Modal Logic ---------------- */
  const qm = $("#quickSelectModal");
  const qmContainer = qm ? $("[data-modal-container]", qm) : null;
  const qmCloseBtn = $("#closeQuickModal");
  const qmImg = $("#qmProductImg");
  const qmTitle = $("#qmProductTitle");
  const qmPrice = $("#qmPrice");
  const qmRegPrice = $("#qmRegularPrice");
  const qmDiscount = $("#qmDiscountBadge");
  const qmVariantsBox = $("#qmVariantsContainer");
  const qmErrorAlert = $("#qmErrorAlert");
  const qmErrorMessage = $("#qmErrorMessage");
  const qmQtyInput = $("#qmQty");
  const qmQtyInc = $("#qmQtyInc");
  const qmQtyDec = $("#qmQtyDec");

  let currentQmProduct = null;

  // Colour options show a small swatch before the name; anything else is plain text
  const QM_SWATCHES = {
    black: "#1c1917", brown: "#7b4a2a", "dark brown": "#4a2c1a", coffee: "#4a2c1a", chocolate: "#4a2c1a",
    tan: "#c48a55", camel: "#c19a6b", beige: "#e3d3b8", cream: "#f3ead8", white: "#ffffff",
    silver: "#c4c7cb", grey: "#8a8d91", gray: "#8a8d91", gold: "#c9a54a", "rose gold": "#d4a08a",
    navy: "#1f2f57", blue: "#2f5fb3", red: "#b3282d", maroon: "#6b1d24", burgundy: "#6b1d24",
    green: "#2f6b3f", olive: "#6b6b2f", pink: "#e59bb0", orange: "#e07a2c", yellow: "#e8c547", purple: "#6a3f8f",
  };
  function qmOptionLabel(btn, type, val) {
    btn.textContent = "";
    if (/colou?r/i.test(type)) {
      const dot = document.createElement("span");
      const hex = QM_SWATCHES[String(val).trim().toLowerCase()];
      dot.className = "inline-block h-3.5 w-3.5 rounded-full border border-stone-300 mr-1.5 align-[-2px]";
      dot.style.backgroundColor = hex || "#e7e5e4";
      btn.appendChild(dot);
    }
    btn.appendChild(document.createTextNode(val));
  }

  function updateQuickModalVariantAvailability() {
    if (!currentQmProduct || !currentQmProduct.skus) return;

    const selectedAttrs = {};
    $$("[data-qm-variant-group]").forEach((group) => {
      const type = group.dataset.qmVariantGroup;
      const sel = group.querySelector(".qm-variant-btn.is-selected");
      if (sel) {
        selectedAttrs[type] = sel.dataset.value;
      }
    });

    $$("[data-qm-variant-group]").forEach((group) => {
      const groupType = group.dataset.qmVariantGroup;
      const buttons = group.querySelectorAll(".qm-variant-btn");

      buttons.forEach((btn) => {
        const val = btn.dataset.value;
        const testAttrs = Object.assign({}, selectedAttrs, { [groupType]: val });

        const matchingSkus = currentQmProduct.skus.filter((s) => {
          let attrs = s.attributes;
          if (typeof attrs === "string") {
            try { attrs = JSON.parse(attrs); } catch (e) { attrs = {}; }
          }
          if (!attrs || typeof attrs !== "object") return false;

          const attrMap = {};
          Object.keys(attrs).forEach((k) => {
            attrMap[String(k).trim().toLowerCase()] = String(attrs[k]).trim().toLowerCase();
          });

          return Object.keys(testAttrs).every((k) => {
            const kLower = String(k).trim().toLowerCase();
            const expectedVal = String(testAttrs[k]).trim().toLowerCase();
            if (attrMap[kLower] === undefined) return true;
            return attrMap[kLower] === expectedVal;
          });
        });

        let totalStock = 0;
        if (matchingSkus.length > 0) {
          totalStock = matchingSkus.reduce((sum, s) => sum + (parseInt(s.stock, 10) || 0), 0);
        } else if (currentQmProduct.skus.length > 0) {
          totalStock = 0;
        } else {
          totalStock = parseInt(currentQmProduct.stock, 10) || 0;
        }

        if (totalStock <= 0) {
          btn.disabled = true;
          btn.className = "qm-variant-btn relative min-w-[44px] h-10 px-3.5 rounded-xl text-sm font-semibold border border-stone-200 text-stone-400 bg-stone-100 line-through opacity-40 cursor-not-allowed pointer-events-none";
          btn.title = val + " is out of stock";
          qmOptionLabel(btn, groupType, val);

          if (btn.classList.contains("is-selected")) {
            btn.classList.remove("is-selected", "border-2", "border-brand-500", "text-brand-600", "bg-brand-50/40");
          }
        } else {
          btn.disabled = false;
          if (btn.classList.contains("is-selected")) {
            btn.className = "qm-variant-btn is-selected min-w-[44px] h-10 px-3.5 rounded-xl text-sm font-semibold border-2 border-brand-500 text-brand-600 bg-brand-50/40 transition-all cursor-pointer";
          } else {
            btn.className = "qm-variant-btn min-w-[44px] h-10 px-3.5 rounded-xl text-sm font-semibold border border-stone-200 text-stone-700 hover:border-stone-400 transition-all cursor-pointer";
          }
          btn.title = "";
          qmOptionLabel(btn, groupType, val);
        }
      });
    });
  }

  function syncQuickModalPrice() {
    if (!currentQmProduct) return;

    const basePrice = parseFloat(currentQmProduct.rawPrice || 0) || (currentQmProduct.price ? parseFloat(String(currentQmProduct.price).replace(/[^0-9.]/g, "")) : 0);
    const baseRegPrice = parseFloat(currentQmProduct.rawRegularPrice || 0) || (currentQmProduct.regularPrice ? parseFloat(String(currentQmProduct.regularPrice).replace(/[^0-9.]/g, "")) : 0);

    let priceAdj = 0;
    let matchedSku = null;

    if (currentQmProduct.skus && currentQmProduct.skus.length) {
      const selectedAttrs = {};
      $$("[data-qm-variant-group]").forEach((group) => {
        const type = group.dataset.qmVariantGroup;
        const sel = group.querySelector(".qm-variant-btn.is-selected");
        if (sel) {
          selectedAttrs[type] = sel.dataset.value;
        }
      });

      const selectedKeys = Object.keys(selectedAttrs);
      if (selectedKeys.length) {
        matchedSku = currentQmProduct.skus.find((s) => {
          let attrs = s.attributes;
          if (typeof attrs === "string") {
            try { attrs = JSON.parse(attrs); } catch (e) { attrs = {}; }
          }
          if (!attrs || typeof attrs !== "object") return false;

          const attrMap = {};
          Object.keys(attrs).forEach((k) => {
            attrMap[String(k).trim().toLowerCase()] = String(attrs[k]).trim().toLowerCase();
          });
          return selectedKeys.every((k) => {
            const kLower = String(k).trim().toLowerCase();
            const expectedVal = String(selectedAttrs[k]).trim().toLowerCase();
            return attrMap[kLower] === expectedVal;
          });
        });

        if (matchedSku) {
          currentQmProduct.selectedSkuId = matchedSku.id;
          priceAdj = parseFloat(matchedSku.price_adjustment) || 0;
        } else {
          currentQmProduct.selectedSkuId = null;
        }
      }
    }

    let finalPrice = basePrice;
    if (basePrice <= 0) {
      finalPrice = Math.max(0, priceAdj);
    } else {
      finalPrice = Math.max(0, basePrice + priceAdj);
    }

    let finalRegPrice = 0;
    if (baseRegPrice > 0) {
      finalRegPrice = Math.max(0, baseRegPrice + priceAdj);
    }

    if (matchedSku) {
      if (matchedSku.sale_price !== null && typeof matchedSku.sale_price !== "undefined" && parseFloat(matchedSku.sale_price) > 0) {
        finalPrice = parseFloat(matchedSku.sale_price);
      }
      if (matchedSku.regular_price !== null && typeof matchedSku.regular_price !== "undefined" && parseFloat(matchedSku.regular_price) > 0) {
        finalRegPrice = parseFloat(matchedSku.regular_price);
      }
    }

    if (qmPrice && finalPrice > 0) {
      qmPrice.textContent = "৳" + finalPrice.toLocaleString("en-US", { maximumFractionDigits: 0 });
    }

    if (qmRegPrice) {
      if (finalRegPrice > 0 && finalRegPrice > finalPrice) {
        qmRegPrice.textContent = "৳" + finalRegPrice.toLocaleString("en-US", { maximumFractionDigits: 0 });
        qmRegPrice.classList.remove("hidden");
      } else {
        qmRegPrice.classList.add("hidden");
      }
    }

    if (qmDiscount) {
      if (finalRegPrice > 0 && finalRegPrice > finalPrice) {
        const discountPercent = Math.round(100 - (finalPrice / finalRegPrice * 100));
        if (discountPercent > 0) {
          qmDiscount.textContent = discountPercent + "% OFF";
          qmDiscount.classList.remove("hidden");
        } else {
          qmDiscount.classList.add("hidden");
        }
      } else {
        qmDiscount.classList.add("hidden");
      }
    }

    const qmAddBtn = $("#qmAddToCartBtn");
    const qmBuyBtn = $("#qmBuyNowBtn");
    const qmAddSpan = qmAddBtn ? qmAddBtn.querySelector("span") : null;
    const qmBuySpan = qmBuyBtn ? qmBuyBtn.querySelector("span") : null;

    let isAvailable = true;
    if (matchedSku) {
      isAvailable = (parseInt(matchedSku.stock, 10) || 0) > 0;
    } else if (currentQmProduct.skus && currentQmProduct.skus.length > 0) {
      const totalSkusStock = currentQmProduct.skus.reduce((sum, s) => sum + (parseInt(s.stock, 10) || 0), 0);
      isAvailable = totalSkusStock > 0;
    } else {
      isAvailable = (parseInt(currentQmProduct.stock, 10) || 0) > 0;
    }

    if (!isAvailable) {
      if (qmAddBtn) {
        qmAddBtn.disabled = true;
        qmAddBtn.classList.add("opacity-40", "cursor-not-allowed", "pointer-events-none", "bg-stone-100", "text-stone-400", "border-stone-200");
        qmAddBtn.classList.remove("hover:bg-brand-500", "hover:text-white");
        if (qmAddSpan) qmAddSpan.textContent = "Sold out";
      }
      if (qmBuyBtn) {
        qmBuyBtn.disabled = true;
        qmBuyBtn.classList.add("opacity-40", "cursor-not-allowed", "pointer-events-none", "bg-stone-200", "text-stone-400");
        qmBuyBtn.classList.remove("hover:bg-black");
        if (qmBuySpan) qmBuySpan.textContent = "Sold out";
      }
    } else {
      if (qmAddBtn) {
        qmAddBtn.disabled = false;
        qmAddBtn.classList.remove("opacity-40", "cursor-not-allowed", "pointer-events-none", "bg-stone-100", "text-stone-400", "border-stone-200");
        qmAddBtn.classList.add("hover:bg-brand-500", "hover:text-white");
        if (qmAddSpan) qmAddSpan.textContent = "Add to cart";
      }
      if (qmBuyBtn) {
        qmBuyBtn.disabled = false;
        qmBuyBtn.classList.remove("opacity-40", "cursor-not-allowed", "pointer-events-none", "bg-stone-200", "text-stone-400");
        qmBuyBtn.classList.add("hover:bg-black");
        if (qmBuySpan) qmBuySpan.textContent = "Order now";
      }
    }

    // Order now shows the total; the line under the price says what is picked and whether it is in stock
    const qty = Math.min(3, Math.max(1, +(qmQtyInput ? qmQtyInput.value : 1) || 1));
    const qmTotal = $("#qmBuyTotal");
    if (qmTotal) qmTotal.textContent = isAvailable && finalPrice > 0 ? "· ৳" + (finalPrice * qty).toLocaleString("en-US", { maximumFractionDigits: 0 }) : "";
    const notice = $("#qmSelectedNotice");
    if (notice) {
      const picked = [], missing = [];
      $$("[data-qm-variant-group]").forEach((group) => {
        const sel = group.querySelector(".qm-variant-btn.is-selected");
        if (sel) picked.push(/size/i.test(group.dataset.qmVariantGroup) ? "Size " + sel.dataset.value : sel.dataset.value);
        else missing.push((group.dataset.qmLabel || group.dataset.qmVariantGroup).toLowerCase());
      });
      let text, tone = "text-stone-500";
      if (missing.length) {
        text = "Choose " + missing.join(" and ");
      } else {
        const left = matchedSku ? (parseInt(matchedSku.stock, 10) || 0) : (parseInt(currentQmProduct.stock, 10) || 0);
        const stockText = !isAvailable ? "Sold out" : (left > 0 && left <= 3 ? "Only " + left + " left" : "In stock");
        tone = !isAvailable ? "text-stone-400" : (left > 0 && left <= 3 ? "text-amber-700" : "text-emerald-700");
        text = picked.concat(stockText).join(" · ");
      }
      notice.textContent = text;
      notice.className = "text-xs font-semibold mt-1.5 truncate " + tone;
    }
  }

  function openQuickModal(data) {
    if (!qm) return;
    currentQmProduct = data;

    if (qmImg) qmImg.src = data.image || "";
    if (qmTitle) qmTitle.textContent = data.title || "";
    if (qmPrice) qmPrice.textContent = data.price || "";

    if (qmRegPrice) {
      if (data.regularPrice) {
        qmRegPrice.textContent = data.regularPrice;
        qmRegPrice.classList.remove("hidden");
      } else {
        qmRegPrice.classList.add("hidden");
      }
    }

    if (qmDiscount) {
      if (+data.discount > 0) {
        qmDiscount.textContent = data.discount + "% OFF";
        qmDiscount.classList.remove("hidden");
      } else {
        qmDiscount.classList.add("hidden");
      }
    }

    if (qmQtyInput) qmQtyInput.value = "1";
    if (qmErrorAlert) qmErrorAlert.classList.add("hidden");

    // Render variation groups
    if (qmVariantsBox) {
      qmVariantsBox.innerHTML = "";
      const variants = data.variants || {};
      Object.keys(variants).forEach((type) => {
        const options = variants[type] || [];
        if (!options.length) return;

        const groupDiv = document.createElement("div");
        groupDiv.setAttribute("data-qm-variant-group", type);

        let displayType = type;
        if (/color/i.test(type) && options.some((opt) => /glass|plastic|plastick|bottle|jar|can|pack|bag|box|container/i.test(opt))) {
          displayType = "Packaging";
        } else if (/size/i.test(type) && options.some((opt) => /\d+\s*(g|kg|l|ml|oz|lb|liter|litre|gm|gram)/i.test(opt))) {
          displayType = "Weight";
        }

        const label = document.createElement("p");
        label.className = "text-xs font-bold uppercase tracking-wider text-stone-600 mb-1.5";
        label.textContent = displayType;
        groupDiv.dataset.qmLabel = displayType;

        const flex = document.createElement("div");
        flex.className = "flex flex-wrap gap-2";

        options.forEach((optVal) => {
          const btn = document.createElement("button");
          btn.type = "button";
          btn.className = "qm-variant-btn min-w-[44px] h-10 px-3.5 rounded-xl text-sm font-semibold border border-stone-200 text-stone-700 hover:border-stone-400 transition-all cursor-pointer";
          btn.setAttribute("data-value", optVal);
          qmOptionLabel(btn, type, optVal);

          btn.addEventListener("click", () => {
            if (btn.disabled) return;
            const wasSelected = btn.classList.contains("is-selected");
            flex.querySelectorAll(".qm-variant-btn").forEach((b) => {
              b.classList.remove("is-selected", "border-2", "border-brand-500", "text-brand-600", "bg-brand-50/40");
              if (!b.disabled) b.classList.add("border", "border-stone-200", "text-stone-700");
            });
            if (!wasSelected) {
              btn.classList.add("is-selected", "border-2", "border-brand-500", "text-brand-600", "bg-brand-50/40");
              btn.classList.remove("border-stone-200", "text-stone-700");
            }
            if (qmErrorAlert) qmErrorAlert.classList.add("hidden");

            updateQuickModalVariantAvailability();
            syncQuickModalPrice();
          });

          flex.appendChild(btn);
        });

        // Size groups get the size guide link when the shop has one switched on
        if (/size/i.test(type) && document.getElementById("sizeGuideModal")) {
          const head = document.createElement("div");
          head.className = "flex items-center justify-between mb-1.5";
          label.classList.remove("mb-1.5");
          const guide = document.createElement("button");
          guide.type = "button";
          guide.setAttribute("data-open-size-guide", "");
          guide.dataset.categoryHint = data.category || type;
          guide.className = "text-[11px] font-semibold text-stone-500 hover:text-stone-900 underline underline-offset-2";
          guide.textContent = "Size guide";
          head.appendChild(label);
          head.appendChild(guide);
          groupDiv.appendChild(head);
        } else {
          groupDiv.appendChild(label);
        }
        groupDiv.appendChild(flex);
        qmVariantsBox.appendChild(groupDiv);
      });

      updateQuickModalVariantAvailability();
      // Nothing is pre-selected: the shopper picks every option themselves
      syncQuickModalPrice();
    }

    // Show modal
    qm.classList.remove("hidden", "pointer-events-none");
    setTimeout(() => {
      qm.classList.remove("opacity-0");
      if (qmContainer) {
        qmContainer.classList.remove("scale-95");
        qmContainer.classList.add("scale-100");
      }
    }, 10);
  }

  function closeQuickModal() {
    if (!qm) return;
    qm.classList.add("opacity-0");
    if (qmContainer) {
      qmContainer.classList.remove("scale-100");
      qmContainer.classList.add("scale-95");
    }
    setTimeout(() => {
      qm.classList.add("hidden", "pointer-events-none");
      currentQmProduct = null;
    }, 300);
  }

  if (qmCloseBtn) qmCloseBtn.addEventListener("click", closeQuickModal);
  if (qm) {
    qm.addEventListener("click", (e) => {
      if (e.target === qm) closeQuickModal();
    });
  }

  let lastQmActionTime = 0;
  async function executeQmAddToCart() {
    const now = Date.now();
    if (now - lastQmActionTime < 350) return;
    lastQmActionTime = now;

    const qmAddBtn = $("#qmAddToCartBtn");
    if (!qmAddBtn || qmAddBtn.disabled) return;
    if (!currentQmProduct) return;

    const missing = [];
    const parts = [];
    $$("[data-qm-variant-group]").forEach((group) => {
      const type = group.dataset.qmVariantGroup;
      const sel = group.querySelector(".qm-variant-btn.is-selected");
      if (sel) parts.push(type + ": " + sel.dataset.value);
      else missing.push(type);
    });

    if (missing.length > 0) {
      if (qmErrorAlert && qmErrorMessage) {
        qmErrorMessage.textContent = "Please select a " + missing.join(" and ") + ".";
        qmErrorAlert.classList.remove("hidden");
      }
      return;
    }

    const qty = Math.min(3, Math.max(1, +(qmQtyInput ? qmQtyInput.value : 1) || 1));
    const variantStr = parts.join(", ") || null;
    const skuId = currentQmProduct.selectedSkuId || null;

    const qmImg = $("#qmImage") || (currentQmProduct ? currentQmProduct.image : null);
    const ok = await addToCart(currentQmProduct.productId, qty, variantStr, currentQmProduct.title, false, null, skuId, qmImg);
    if (ok) {
      closeQuickModal();
    }
  }

  async function executeQmBuyNow() {
    const now = Date.now();
    if (now - lastQmActionTime < 350) return;
    lastQmActionTime = now;

    const qmBuyBtn = $("#qmBuyNowBtn");
    if (!qmBuyBtn || qmBuyBtn.disabled) return;
    if (!currentQmProduct) return;

    const missing = [];
    const parts = [];
    $$("[data-qm-variant-group]").forEach((group) => {
      const type = group.dataset.qmVariantGroup;
      const sel = group.querySelector(".qm-variant-btn.is-selected");
      if (sel) parts.push(type + ": " + sel.dataset.value);
      else missing.push(type);
    });

    if (missing.length > 0) {
      if (qmErrorAlert && qmErrorMessage) {
        qmErrorMessage.textContent = "Please select a " + missing.join(" and ") + ".";
        qmErrorAlert.classList.remove("hidden");
      }
      return;
    }

    const qty = Math.min(3, Math.max(1, +(qmQtyInput ? qmQtyInput.value : 1) || 1));
    const variantStr = parts.join(", ") || null;

    const ok = await addToCart(currentQmProduct.productId, qty, variantStr, currentQmProduct.title, false, "/checkout");
    if (ok) closeQuickModal();
  }

  document.addEventListener("click", (e) => {
    const qmAdd = e.target.closest("#qmAddToCartBtn");
    if (qmAdd) {
      e.preventDefault();
      executeQmAddToCart();
      return;
    }
    const qmBuy = e.target.closest("#qmBuyNowBtn");
    if (qmBuy) {
      e.preventDefault();
      executeQmBuyNow();
      return;
    }
  });

  if (qmQtyInc && qmQtyInput) {
    qmQtyInc.addEventListener("click", () => {
      const cur = (+qmQtyInput.value || 1);
      if (cur >= 3) {
        if (qmErrorAlert && qmErrorMessage) {
          qmErrorMessage.textContent = "Maximum 3 items allowed per product variant.";
          qmErrorAlert.classList.remove("hidden");
        }
        return;
      }
      qmQtyInput.value = Math.min(3, cur + 1);
      syncQuickModalPrice();
    });
  }
  if (qmQtyDec && qmQtyInput) {
    qmQtyDec.addEventListener("click", () => {
      qmQtyInput.value = Math.min(3, Math.max(1, (+qmQtyInput.value || 1) - 1));
      syncQuickModalPrice();
      if (qmErrorAlert && qmErrorMessage && qmErrorMessage.textContent.includes("Maximum 3")) {
        qmErrorAlert.classList.add("hidden");
      }
    });
  }

  /* ---------------- Card Add To Cart Click & Touch Listener ---------------- */
  let lastCardActionTime = 0;
  function handleCardAddToCart(btn) {
    const now = Date.now();
    if (now - lastCardActionTime < 350) return;
    lastCardActionTime = now;

    if (!btn || btn.disabled || btn.getAttribute("disabled") !== null || btn.classList.contains("disabled")) {
      return;
    }
    const productId = btn.dataset.productId || btn.dataset.id;
    const hasVariants = btn.dataset.hasVariants === "true";
    let variantsData = null;
    let skusData = null;
    try {
      if (btn.dataset.variants) {
        variantsData = typeof btn.dataset.variants === "string" ? JSON.parse(btn.dataset.variants) : btn.dataset.variants;
      }
    } catch (err) {
      console.warn("Variants parse error:", err);
    }
    try {
      if (btn.dataset.skus) {
        skusData = typeof btn.dataset.skus === "string" ? JSON.parse(btn.dataset.skus) : btn.dataset.skus;
      }
    } catch (err) {
      console.warn("SKUs parse error:", err);
    }

    if (hasVariants && variantsData && Object.keys(variantsData).length > 0) {
      openQuickModal({
        productId: productId,
        title: btn.dataset.title,
        stock: btn.dataset.stock !== undefined ? parseInt(btn.dataset.stock, 10) : 99,
        price: btn.dataset.price,
        rawPrice: btn.dataset.rawPrice,
        regularPrice: btn.dataset.regularPrice,
        rawRegularPrice: btn.dataset.rawRegularPrice,
        discount: btn.dataset.discount,
        image: btn.dataset.image,
        variants: variantsData,
        skus: skusData,
      });
      return;
    }

    // "Order now" on a card skips the cart drawer and goes straight to checkout
    const orderNow = btn.dataset.orderNow === "true";
    addToCart(productId, 1, null, btn.dataset.title, false, orderNow ? "/checkout" : null, null, btn);
  }

  document.addEventListener("click", (e) => {
    const btn = e.target.closest(".add-to-cart, [data-add-cart]");
    if (btn && !btn.closest("#quickSelectModal")) {
      e.preventDefault();
      handleCardAddToCart(btn);
    }
  });

  function scrollToMissingVariant(missing) {
    if (!missing || !missing.length) return false;
    let targetGroup = null;
    for (const m of missing) {
      const clean = String(m).trim();
      targetGroup = document.querySelector(`[data-variant-group="${clean}"]`) ||
                    document.querySelector(`[data-variant-group="${clean.toLowerCase()}"]`);
      if (targetGroup) break;
    }
    if (!targetGroup) {
      targetGroup = document.querySelector("[data-variant-group]");
    }
    if (targetGroup) {
      // Smoothly center the target option group in the middle of the viewport
      // so the visitor can easily see the product name, price, and images above it
      try {
        targetGroup.scrollIntoView({
          behavior: "smooth",
          block: "center",
          inline: "nearest"
        });
      } catch (e) {
        const targetRect = targetGroup.getBoundingClientRect();
        const scrollY = window.pageYOffset || document.documentElement.scrollTop;
        const middlePosition = scrollY + targetRect.top - (window.innerHeight / 2) + (targetRect.height / 2);
        window.scrollTo({
          top: Math.max(0, middlePosition),
          behavior: "smooth"
        });
      }

      // Ring + shake that draws the eye without changing the layout (no padding change, so nothing jumps)
      targetGroup.classList.remove("pdp-attn");
      void targetGroup.offsetWidth; // restart the shake if tapped again
      targetGroup.classList.add("pdp-attn", "ring-2", "ring-rose-500", "ring-offset-4", "bg-rose-50/60", "rounded-xl", "transition-all", "duration-300");
      const firstBtn = targetGroup.querySelector(".variant-btn:not([disabled])");
      if (firstBtn) {
        setTimeout(() => {
          try {
            firstBtn.focus({ preventScroll: true });
          } catch (e) {}
        }, 350);
      }
      setTimeout(() => {
        targetGroup.classList.remove("pdp-attn", "ring-2", "ring-rose-500", "ring-offset-4", "bg-rose-50/60", "rounded-xl");
      }, 2500);
      return true;
    }
    return false;
  }

  /* ---------------- PDP Add To Cart & Buy Now Action Handlers ---------------- */
  let lastPdpActionTime = 0;

  function executePdpAddToCart(targetBtn) {
    const now = Date.now();
    if (now - lastPdpActionTime < 350) return;
    lastPdpActionTime = now;

    const pdBtn = $("#pdAddToCart") || targetBtn;
    if (!pdBtn || pdBtn.disabled || pdBtn.getAttribute("disabled") !== null) return;

    const { variant, missing } = getPdpSelectedVariant();
    const pdpAlert = $("#pdpErrorAlert");
    const pdpMsg = $("#pdpErrorMessage");
    if (missing.length > 0) {
      const msgText = "Please select a " + missing.join(" and ") + " first.";
      if (pdpAlert && pdpMsg) {
        pdpMsg.textContent = msgText;
        pdpAlert.classList.remove("hidden");
      }
      scrollToMissingVariant(missing);
      return;
    }
    if (pdpAlert) pdpAlert.classList.add("hidden");
    const qty = Math.max(1, +($("#pdQty") ? $("#pdQty").value : 1) || 1);
    const skuId = pdBtn.dataset.skuId || null;
    const pdImg = $("#pdMainImage") || $(".pdp-main-swiper .swiper-slide-active img") || $("#pdpMainSwiper img") || (pdBtn ? pdBtn.dataset.image : null);
    addToCart(pdBtn.dataset.productId, qty, variant, pdBtn.dataset.title, false, null, skuId, pdImg || pdBtn);
  }
  window.executePdpAddToCart = executePdpAddToCart;

  function executePdpBuyNow(targetBtn) {
    const now = Date.now();
    if (now - lastPdpActionTime < 350) return;
    lastPdpActionTime = now;

    const pdBuyNow = $("#pdBuyNow") || targetBtn || $("[data-buy-now]");
    const pdBtn = $("#pdAddToCart");
    if (!pdBuyNow || pdBuyNow.disabled || pdBuyNow.getAttribute("disabled") !== null) return;

    const source = pdBtn || pdBuyNow;
    const { variant, missing } = getPdpSelectedVariant();
    const pdpAlert = $("#pdpErrorAlert");
    const pdpMsg = $("#pdpErrorMessage");
    if (missing.length > 0) {
      const msgText = "Please select a " + missing.join(" and ") + " first.";
      if (pdpAlert && pdpMsg) {
        pdpMsg.textContent = msgText;
        pdpAlert.classList.remove("hidden");
      }
      scrollToMissingVariant(missing);
      return;
    }
    if (pdpAlert) pdpAlert.classList.add("hidden");
    const qty = Math.max(1, +($("#pdQty") ? $("#pdQty").value : 1) || 1);
    const checkoutUrl = pdBuyNow.dataset.checkoutUrl || "/checkout";
    const skuId = source.dataset.skuId || null;
    addToCart(source.dataset.productId || pdBuyNow.dataset.productId, qty, variant, source.dataset.title || pdBuyNow.dataset.title, false, checkoutUrl, skuId);
  }
  window.executePdpBuyNow = executePdpBuyNow;

  // Delegated click listener for PDP buttons (#pdAddToCart, #pdBuyNow, #stickyBarAddToCart, #stickyBarBuyNow)
  document.addEventListener("click", (e) => {
    const addBtn = e.target.closest("#pdAddToCart, #stickyBarAddToCart");
    if (addBtn) {
      e.preventDefault();
      executePdpAddToCart(addBtn);
      return;
    }
    const buyBtn = e.target.closest("#pdBuyNow, #stickyBarBuyNow");
    if (buyBtn) {
      e.preventDefault();
      executePdpBuyNow(buyBtn);
      return;
    }
  });

  $$("[data-stepper]").forEach((wrap) => {
    const input = $("input", wrap);
    if (!input) return;

    $("[data-inc]", wrap)?.addEventListener("click", (e) => {
      e.preventDefault();
      const rawMax = parseInt(input.getAttribute("max") || "3", 10) || 3;
      const maxVal = Math.min(3, rawMax);
      const curVal = parseInt(input.value, 10) || 1;
      if (curVal >= maxVal) {
        const pdpAlert = $("#pdpErrorAlert");
        const pdpMsg = $("#pdpErrorMessage");
        if (pdpAlert && pdpMsg) {
          pdpMsg.textContent = "Maximum 3 items allowed per product variant.";
          pdpAlert.classList.remove("hidden");
          try {
            pdpAlert.scrollIntoView({ behavior: "smooth", block: "center" });
          } catch (err) {}
        }
        return;
      }
      input.value = Math.min(maxVal, curVal + 1);
    });

    $("[data-dec]", wrap)?.addEventListener("click", (e) => {
      e.preventDefault();
      const minVal = parseInt(input.getAttribute("min") || "1", 10) || 1;
      const curVal = parseInt(input.value, 10) || 1;
      input.value = Math.max(minVal, curVal - 1);
      const pdpAlert = $("#pdpErrorAlert");
      if (pdpAlert && pdpAlert.textContent.includes("Maximum 3")) {
        pdpAlert.classList.add("hidden");
      }
    });
  });

  let toastTimer;
  function toast(msg) {
    let t = $("#toast") || $("#StyleHub-toast");
    if (!t) { t = document.createElement("div"); t.id = "StyleHub-toast"; t.setAttribute("role", "status");
      // Inline styles: the toast is created after load, so it can't rely on Tailwind classes being generated for it.
      t.style.cssText = "position:fixed;left:50%;bottom:96px;transform:translateX(-50%);z-index:9999;max-width:calc(100vw - 32px);width:max-content;background:var(--brand-dark,#2B1D14);color:#fff;font-size:14px;font-weight:500;line-height:1.4;text-align:center;padding:12px 18px;border-radius:14px;box-shadow:0 12px 30px -10px rgba(0,0,0,.45);opacity:0;pointer-events:none;transition:opacity .25s ease";
      document.body.appendChild(t); }
    t.textContent = msg;
    t.style.opacity = "1";
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { t.style.opacity = "0"; }, 2200);
  }

  const revealEls = $$(".reveal, [data-reveal]");
  if ("IntersectionObserver" in window && revealEls.length) {
    const io = new IntersectionObserver((ents) => ents.forEach((en) => { if (en.isIntersecting) { en.target.classList.add("in-view", "revealed", "is-in"); io.unobserve(en.target); } }), { threshold: 0.08, rootMargin: "0px 0px -5% 0px" });
    revealEls.forEach((el) => io.observe(el));
  } else revealEls.forEach((el) => el.classList.add("in-view", "revealed", "is-in"));

  const toTop = $("#backToTop") || $("[data-back-top]");
  if (toTop) {
    const tog = () => { const hide = window.scrollY < 400; toTop.classList.toggle("opacity-0", hide); toTop.classList.toggle("pointer-events-none", hide); };
    window.addEventListener("scroll", tog, { passive: true }); tog();
    toTop.addEventListener("click", () => window.scrollTo({ top: 0, behavior: "smooth" }));
  }

  const mainImg = $("#galleryMain") || $("[data-gallery-main]");
  if (mainImg) $$("[data-thumb]").forEach((t) => t.addEventListener("click", () => {
    mainImg.src = t.dataset.thumb;
    $$("[data-thumb]").forEach((x) => {
      x.classList.remove("ring-2", "ring-brand-500", "border-brand-600", "border-2");
      x.classList.add("border", "border-gray-200");
    });
    t.classList.add("border-2", "border-brand-600");
    t.classList.remove("border-gray-200");
  }));

  $$("[data-tabs]").forEach((group) => {
    $$("[data-tab]", group).forEach((tab) => tab.addEventListener("click", () => {
      const name = tab.dataset.tab;
      $$("[data-tab]", group).forEach((t) => {
        t.classList.remove("tab-active", "bg-brand-600", "text-white", "border-brand-600");
        t.classList.add("text-gray-500", "border-transparent");
      });
      tab.classList.add("tab-active");
      tab.classList.remove("text-gray-500", "border-transparent");
      const root = group;
      $$("[data-pane], [data-panel]", root).forEach((p) => {
        const key = p.dataset.pane || p.dataset.panel;
        p.classList.toggle("hidden", key !== name);
      });
    }));
  });

  $$("[data-acc-toggle]").forEach((btn) => btn.addEventListener("click", () => {
    const body = btn.nextElementSibling, icon = $("[data-acc-icon]", btn);
    const open = body.style.maxHeight && body.style.maxHeight !== "0px";
    if (open) { body.style.maxHeight = "0px"; icon && (icon.style.transform = "rotate(0deg)"); }
    else { body.style.maxHeight = body.scrollHeight + "px"; icon && (icon.style.transform = "rotate(180deg)"); }
  }));

  const range = $("#priceRange");
  if (range) {
    const label = $("#priceRangeLabel");
    const form = range.closest("form");
    const applyBtn = $("#priceApplyBtn");
    const upd = () => {
      if (label) label.textContent = "৳0 — ৳" + Number(range.value).toLocaleString("en-US");
    };
    range.addEventListener("input", upd);
    upd();

    if (applyBtn && form) {
      applyBtn.addEventListener("click", () => {
        let maxInput = form.querySelector("#priceMax");
        let minInput = form.querySelector("#priceMin");
        if (!maxInput) {
          maxInput = document.createElement("input");
          maxInput.type = "hidden";
          maxInput.name = "max";
          maxInput.id = "priceMax";
          form.appendChild(maxInput);
        }
        if (!minInput) {
          minInput = document.createElement("input");
          minInput.type = "hidden";
          minInput.name = "min";
          minInput.id = "priceMin";
          form.appendChild(minInput);
        }
        maxInput.value = range.value;
        minInput.value = "0";
        form.submit();
      });
    }
  }

  /* ---------------- Countdowns (data-countdown-end ISO datetime) ---------------- */
  $$("[data-countdown-end]").forEach((cd) => {
    const endAttr = cd.getAttribute("data-countdown-end");
    const end = endAttr ? Date.parse(endAttr) : NaN;
    if (!end || Number.isNaN(end)) return;
    const pad = (n) => String(n).padStart(2, "0");
    const tick = () => {
      let diff = Math.max(0, end - Date.now());
      const d = Math.floor(diff / 8.64e7); diff -= d * 8.64e7;
      const h = Math.floor(diff / 3.6e6); diff -= h * 3.6e6;
      const m = Math.floor(diff / 6e4); diff -= m * 6e4;
      const s = Math.floor(diff / 1e3);
      if ($("[data-d]", cd)) $("[data-d]", cd).textContent = pad(d);
      if ($("[data-h]", cd)) $("[data-h]", cd).textContent = pad(h);
      if ($("[data-m]", cd)) $("[data-m]", cd).textContent = pad(m);
      if ($("[data-s]", cd)) $("[data-s]", cd).textContent = pad(s);
      const dWrap = $("[data-d-wrap]", cd);
      if (dWrap) { dWrap.hidden = d === 0; $("[data-d]", cd).textContent = d; } // "2d 05:10:09", then "05:10:09"
      if (end <= Date.now() && cd.hasAttribute("data-countdown-hide")) {
        const item = cd.parentElement;         // ticker headline + its ◆ separator
        if (item && item.nextElementSibling && item.nextElementSibling.matches("[aria-hidden]")) item.nextElementSibling.remove();
        if (item) item.remove();
        clearInterval(timer);
      }
    };
    const timer = setInterval(tick, 1000);
    tick();
  });

  /* ---------------- Tap-to-copy coupon codes (promo bar) ---------------- */
  const copyText = (text) => {
    if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(text);
    return new Promise((resolve, reject) => {
      const ta = document.createElement("textarea");
      ta.value = text; ta.setAttribute("readonly", ""); ta.style.cssText = "position:fixed;top:0;left:0;opacity:0";
      document.body.appendChild(ta); ta.select();
      try { document.execCommand("copy") ? resolve() : reject(); } catch (e) { reject(e); } finally { ta.remove(); }
    });
  };
  const copyCode = (el, e) => {
    e.preventDefault(); e.stopPropagation();   // the headline may be a link
    const code = el.getAttribute("data-copy-code");
    copyText(code).then(() => {
      $$(`[data-copy-code="${code}"]`).forEach((c) => c.classList.add("is-copied"));
      setTimeout(() => $$(`[data-copy-code="${code}"]`).forEach((c) => c.classList.remove("is-copied")), 1600);
      toast(`Code ${code} copied — paste it at checkout`);
    }).catch(() => toast(`Use code ${code} at checkout`));
  };
  document.addEventListener("click", (e) => { const el = e.target.closest("[data-copy-code]"); if (el) copyCode(el, e); });
  document.addEventListener("keydown", (e) => {
    const el = (e.key === "Enter" || e.key === " ") && e.target.closest && e.target.closest("[data-copy-code]");
    if (el) copyCode(el, e);
  });
  /* ---------------- Hero slider ---------------- */
  const slider = $("#heroSlider");
  if (slider) {
    const slides = $$("[data-slide]", slider);
    const dots = $$("[data-dot]", slider).length ? $$("[data-dot]", slider) : $$("[data-dot]");
    if (slides.length) {
      let idx = 0, timer;
      const go = (n) => {
        idx = (n + slides.length) % slides.length;
        slides.forEach((s, i) => s.classList.toggle("is-hidden", i !== idx));
        dots.forEach((d, i) => {
          d.classList.toggle("is-on", i === idx);
          d.classList.toggle("bg-white", i === idx);
          d.classList.toggle("w-6", i === idx);
          d.classList.toggle("bg-white/50", i !== idx);
          d.classList.toggle("w-2", i !== idx);
        });
      };
      const next = () => go(idx + 1);
      const start = () => { timer = setInterval(next, 5000); };
      const stop = () => clearInterval(timer);
      dots.forEach((d, i) => d.addEventListener("click", () => { go(i); stop(); start(); }));
      ($("[data-hero-next]", slider) || $("[data-hero-next]"))?.addEventListener("click", () => { next(); stop(); start(); });
      ($("[data-hero-prev]", slider) || $("[data-hero-prev]"))?.addEventListener("click", () => { go(idx - 1); stop(); start(); });
      slider.addEventListener("mouseenter", stop);
      slider.addEventListener("mouseleave", start);
      go(0);
      if (slides.length > 1) start();
    }
  }

  (function imageFallback() {
    const hueFrom = (s) => { let h = 0; for (let i = 0; i < s.length; i++) h = (h * 31 + s.charCodeAt(i)) % 360; return h; };
    const ph = (src) => {
      const hue = hueFrom(src || "x");
      const c1 = `hsl(${hue},64%,62%)`, c2 = `hsl(${(hue + 38) % 360},66%,42%)`;
      const svg = `<svg xmlns='http://www.w3.org/2000/svg' width='600' height='600'><defs><linearGradient id='g' x1='0' y1='0' x2='1' y2='1'><stop offset='0' stop-color='${c1}'/><stop offset='1' stop-color='${c2}'/></linearGradient></defs><rect width='600' height='600' fill='url(#g)'/><g fill='none' stroke='white' stroke-opacity='.55' stroke-width='14' stroke-linecap='round' stroke-linejoin='round'><rect x='170' y='185' width='260' height='230' rx='26'/><circle cx='250' cy='258' r='30'/><path d='M180 360l92-86 70 64 46-44 32 30'/></g></svg>`;
      return "data:image/svg+xml;charset=utf-8," + encodeURIComponent(svg);
    };
    const fix = (img) => { if (img.dataset.ph) return; img.dataset.ph = "1"; img.src = ph(img.getAttribute("src") || img.alt || ""); };
    $$("img").forEach((img) => { if (img.complete && img.naturalWidth === 0 && img.getAttribute("src")) fix(img); else img.addEventListener("error", () => fix(img)); });
  })();

  // Phone tab bar: mark the tapped tab straight away and bump the cart icon. The bar always stays on screen.
  (function () {
    const bar = $("[data-tabbar]");
    if (!bar) return;
    const tabs = $$("[data-tab-index]", bar);
    const bump = (el) => { if (!el) return; el.classList.remove("tabbar-bump"); void el.offsetWidth; el.classList.add("tabbar-bump"); };
    tabs.forEach((tab) => tab.addEventListener("click", () => {
      if (tab.hasAttribute("data-open-cart")) { bump(tab.querySelector("svg")); return; }
      if (tab.hasAttribute("data-open-menu") || tab.hasAttribute("data-toggle-search")) return; // opens a panel, not a page
      tabs.forEach((t) => { const on = t === tab; t.classList.toggle("is-on", on); on ? t.setAttribute("aria-current", "page") : t.removeAttribute("aria-current"); });
    }));
  })();

  $("#year") && ($("#year").textContent = new Date().getFullYear());

  window.Storefront = { openCart, closeCart, addToCart, applyCart };
})();
