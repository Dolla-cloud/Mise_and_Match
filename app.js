(() => {
  const STEPS = [
    {
      key: "occasion",
      hint: "Setting the scene",
      title: "What kind of dining moment is this?",
      subtitle: "We’ll prioritize pacing, seating, and service style to match.",
      type: "single",
      options: [
        { value: "date_night", emoji: "🕯️", label: "Date Night", desc: "Intimate lighting, great drinks & conversation" },
        { value: "casual", emoji: "🍻", label: "Casual Hangout", desc: "Relaxed, flavorful & easygoing" },
        { value: "business", emoji: "💼", label: "Business Meal", desc: "Polished service & comfortable acoustics" },
        { value: "celebration", emoji: "🥂", label: "Celebration / Group", desc: "Shareable plates & festive energy" },
        { value: "solo", emoji: "📖", label: "Solo Comfort", desc: "Welcoming counter seats & zero awkwardness" },
        { value: "quick_bite", emoji: "⚡", label: "Quick Bite", desc: "Fast turnaround without sacrificing quality" },
      ],
    },
    {
      key: "cuisine",
      hint: "Flavor profile",
      title: "What are you craving right now?",
      subtitle: "Pick a cuisine direction, or stay open and let vibe lead.",
      type: "single",
      options: [
        { value: "any", emoji: "✨", label: "Open to Anything", desc: "Surprise me with the best overall fit" },
        { value: "african", emoji: "🔥", label: "Kenyan & East African", desc: "Nyama choma, tilapia, Swahili & grill" },
        { value: "italian", emoji: "🍝", label: "Italian & Pasta", desc: "Handmade pasta, wood-fired pies & vino" },
        { value: "japanese", emoji: "🍣", label: "Japanese & Sushi", desc: "Nigiri, robata skewers & rich ramen" },
        { value: "mexican", emoji: "🌮", label: "Mexican & Latin", desc: "Heirloom masa, moles & bright citrus" },
        { value: "american", emoji: "🥩", label: "Modern American", desc: "Steaks, seafood raw bar & craft burgers" },
        { value: "southeast_asian", emoji: "🍜", label: "Thai & SE Asian", desc: "Wok noodles, aromatic curries & herbs" },
        { value: "french", emoji: "🥐", label: "French Bistro", desc: "Classic sauces, steak frites & pastries" },
        { value: "indian", emoji: "🍛", label: "Indian & Levantine", desc: "Tandoor breads, spice & mezze" },
        { value: "plant_forward", emoji: "🥗", label: "Plant-Forward", desc: "Vibrant harvest bowls & botanical plates" },
      ],
    },
    {
      key: "budget",
      hint: "Comfort zone",
      title: "What’s your ideal budget per person?",
      subtitle: "Estimated food & one drink (automatically shown in local currency).",
      type: "single",
      options: [
        { value: "any", emoji: "💳", label: "Flexible Budget", desc: "Show the best match at any price" },
        { value: "1", emoji: "💵", label: "$ • Budget Friendly", desc: "Local favorites, ramen & casual plates" },
        { value: "2", emoji: "💵💵", label: "$$ • Mid-Range", desc: "Neighborhood bistros & lively dining" },
        { value: "3", emoji: "💵💵💵", label: "$$$ • Upscale", desc: "Elevated kitchens, gardens & cocktail bars" },
        { value: "4", emoji: "💵💵💵💵", label: "$$$$ • Fine Dining", desc: "Tasting menus, skyline sushi & steakhouses" },
      ],
    },
    {
      key: "atmosphere",
      hint: "Room & energy",
      title: "What atmosphere feels right?",
      subtitle: "Choose the room energy and optionally filter by neighborhood.",
      type: "single",
      hasNeighborhood: true,
      options: [
        { value: "any", emoji: "🌿", label: "Any Atmosphere", desc: "Let cuisine and occasion decide" },
        { value: "cozy", emoji: "🛋️", label: "Cozy & Intimate", desc: "Warm lighting & softer conversation" },
        { value: "lively", emoji: "🎶", label: "Lively & Buzzing", desc: "Energetic room with upbeat hum" },
        { value: "outdoor", emoji: "☀️", label: "Patio / Rooftop", desc: "Open-air garden, terrace or waterfront" },
        { value: "sleek", emoji: "🖤", label: "Sleek & Modern", desc: "Design-forward & architectural" },
        { value: "classic", emoji: "🏛️", label: "Classic & Warm", desc: "Timeless booths & white-tablecloth comfort" },
      ],
    },
    {
      key: "needs",
      hint: "Final check",
      title: "Any dietary needs or practical must-haves?",
      subtitle: "Select all that apply — or skip straight to your match!",
      type: "multi",
      dietaryOptions: [
        { value: "vegetarian", label: "🥬 Vegetarian-Friendly" },
        { value: "vegan", label: "🌱 Vegan Options" },
        { value: "gluten_free", label: "🌾 Gluten-Free" },
        { value: "halal", label: "🥙 Halal-Friendly" },
      ],
      featureOptions: [
        { value: "reservations", label: "📅 Takes Reservations" },
        { value: "walk_in", label: "🚶 Walk-In Friendly" },
        { value: "kid_friendly", label: "🧸 Kid-Friendly" },
        { value: "late_night", label: "🌙 Late-Night Kitchen" },
      ],
    },
  ];

  const PRESETS = {
    romantic: {
      occasion: "date_night",
      cuisine: "italian",
      budget: "3",
      atmosphere: "cozy",
      neighborhood: "any",
      dietary: [],
      features: ["reservations"],
    },
    quick_vegan: {
      occasion: "quick_bite",
      cuisine: "any",
      budget: "1",
      atmosphere: "any",
      neighborhood: "any",
      dietary: ["vegan"],
      features: ["walk_in"],
    },
    group_feast: {
      occasion: "celebration",
      cuisine: "mexican",
      budget: "2",
      atmosphere: "outdoor",
      neighborhood: "any",
      dietary: ["vegetarian"],
      features: ["reservations"],
    },
  };

  const state = {
    stepIndex: 0,
    answers: {
      country: "any",
      occasion: "date_night",
      cuisine: "any",
      budget: "2",
      atmosphere: "any",
      neighborhood: "any",
      dietary: [],
      features: [],
    },
    neighborhoods: [],
    countries: [],
    neighborhoodsByCountry: {},
    meta: {},
    allRestaurants: [],
    favorites: [],
    reservations: [],
  };

  // Elements
  const navTabs = document.querySelectorAll(".nav-tab");
  const views = {
    concierge: document.getElementById("view-concierge"),
    browse: document.getElementById("view-browse"),
    saved: document.getElementById("view-saved"),
  };

  const quizIntroBanner = document.getElementById("quizIntroBanner");
  const quizCard = document.getElementById("quizCard");
  const questionStage = document.getElementById("questionStage");
  const stepCounter = document.getElementById("stepCounter");
  const stepTitleHint = document.getElementById("stepTitleHint");
  const progressFill = document.getElementById("progressFill");
  const prevBtn = document.getElementById("prevBtn");
  const nextBtn = document.getElementById("nextBtn");
  const resetQuizBtn = document.getElementById("resetQuizBtn");

  const resultsSection = document.getElementById("resultsSection");
  const topMatchContainer = document.getElementById("topMatchContainer");
  const alternativesGrid = document.getElementById("alternativesGrid");
  const activeSummaryChips = document.getElementById("activeSummaryChips");
  const editAnswersBtn = document.getElementById("editAnswersBtn");
  const startOverBtn = document.getElementById("startOverBtn");

  const browseCount = document.getElementById("browseCount");
  const savedCount = document.getElementById("savedCount");
  const browseGrid = document.getElementById("browseGrid");
  const globalCountrySelect = document.getElementById("globalCountrySelect");
  const quizCountrySelect = document.getElementById("quizCountrySelect");
  const searchInput = document.getElementById("searchInput");
  const filterCountry = document.getElementById("filterCountry");
  const filterCuisine = document.getElementById("filterCuisine");
  const filterNeighborhood = document.getElementById("filterNeighborhood");
  const filterPrice = document.getElementById("filterPrice");

  const reservationsList = document.getElementById("reservationsList");
  const favoritesGrid = document.getElementById("favoritesGrid");

  const bookingModal = document.getElementById("bookingModal");
  const bookingForm = document.getElementById("bookingForm");
  const addPlaceModal = document.getElementById("addPlaceModal");
  const addPlaceForm = document.getElementById("addPlaceForm");
  const toastEl = document.getElementById("toast");

  function showToast(message) {
    if (!toastEl) return;
    toastEl.textContent = message;
    toastEl.classList.remove("hidden");
    clearTimeout(showToast._timer);
    showToast._timer = setTimeout(() => toastEl.classList.add("hidden"), 3000);
  }

  function escapeHtml(str) {
    return String(str ?? "")
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  async function fetchJson(url, options) {
    const res = await fetch(url, options);
    if (!res.ok) {
      throw new Error(`HTTP ${res.status}`);
    }
    return res.json();
  }

  function switchView(viewName) {
    navTabs.forEach((tab) => {
      tab.classList.toggle("active", tab.dataset.view === viewName);
    });

    Object.entries(views).forEach(([name, el]) => {
      if (el) el.classList.toggle("active", name === viewName);
    });

    if (viewName === "browse") {
      loadRestaurants();
    } else if (viewName === "saved") {
      loadSavedAndReservations();
    }
  }

  function renderQuizStep() {
    const step = STEPS[state.stepIndex];
    const total = STEPS.length;
    stepCounter.textContent = `Question ${state.stepIndex + 1} of ${total}`;
    stepTitleHint.textContent = step.hint;
    progressFill.style.width = `${((state.stepIndex + 1) / total) * 100}%`;
    prevBtn.disabled = state.stepIndex === 0;
    nextBtn.textContent =
      state.stepIndex === total - 1 ? "Find My Perfect Table ✨" : "Continue →";

    if (step.type === "single") {
      const currentVal = state.answers[step.key];
      const cardsHtml = step.options
        .map((opt) => {
          const isSelected = currentVal === opt.value;
          return `
            <button type="button" class="option-card ${isSelected ? "selected" : ""}" data-value="${escapeHtml(opt.value)}">
              <div class="option-top">
                <span class="option-emoji">${escapeHtml(opt.emoji)}</span>
                <span class="option-check">✓</span>
              </div>
              <span class="option-label">${escapeHtml(opt.label)}</span>
              <span class="option-desc">${escapeHtml(opt.desc)}</span>
            </button>
          `;
        })
        .join("");

      const availableNeighborhoods =
        state.answers.country !== "any" && state.neighborhoodsByCountry[state.answers.country]
          ? state.neighborhoodsByCountry[state.answers.country]
          : state.neighborhoods;

      const neighborhoodHtml = step.hasNeighborhood
        ? `
          <div class="neighborhood-row">
            <label for="quizNeighborhood">Prefer a specific neighborhood? (optional)</label>
            <select id="quizNeighborhood">
              <option value="any">Anywhere${state.answers.country !== "any" ? ` in ${escapeHtml(state.answers.country)}` : " in the city"}</option>
              ${availableNeighborhoods
                .map(
                  (n) =>
                    `<option value="${escapeHtml(n)}" ${
                      state.answers.neighborhood === n ? "selected" : ""
                    }>${escapeHtml(n)}</option>`
                )
                .join("")}
            </select>
          </div>
        `
        : "";

      questionStage.innerHTML = `
        <h2 class="question-title">${escapeHtml(step.title)}</h2>
        <p class="question-subtitle">${escapeHtml(step.subtitle)}</p>
        <div class="option-grid">${cardsHtml}</div>
        ${neighborhoodHtml}
      `;

      questionStage.querySelectorAll(".option-card").forEach((btn) => {
        btn.addEventListener("click", () => {
          state.answers[step.key] = btn.dataset.value;
          renderQuizStep();
        });
      });

      const nbSelect = document.getElementById("quizNeighborhood");
      if (nbSelect) {
        nbSelect.addEventListener("change", (e) => {
          state.answers.neighborhood = e.target.value;
        });
      }
    } else {
      const dietaryHtml = step.dietaryOptions
        .map((opt) => {
          const active = state.answers.dietary.includes(opt.value);
          return `<button type="button" class="toggle-pill ${active ? "selected" : ""}" data-group="dietary" data-value="${escapeHtml(opt.value)}">${escapeHtml(opt.label)}</button>`;
        })
        .join("");

      const featureHtml = step.featureOptions
        .map((opt) => {
          const active = state.answers.features.includes(opt.value);
          return `<button type="button" class="toggle-pill ${active ? "selected" : ""}" data-group="features" data-value="${escapeHtml(opt.value)}">${escapeHtml(opt.label)}</button>`;
        })
        .join("");

      questionStage.innerHTML = `
        <h2 class="question-title">${escapeHtml(step.title)}</h2>
        <p class="question-subtitle">${escapeHtml(step.subtitle)}</p>
        <div class="multi-group">
          <h4>Dietary Requirements</h4>
          <div class="pill-grid">${dietaryHtml}</div>
        </div>
        <div class="multi-group">
          <h4>Practical Preferences</h4>
          <div class="pill-grid">${featureHtml}</div>
        </div>
      `;

      questionStage.querySelectorAll(".toggle-pill").forEach((pill) => {
        pill.addEventListener("click", () => {
          const group = pill.dataset.group;
          const val = pill.dataset.value;
          const list = state.answers[group];
          const idx = list.indexOf(val);
          if (idx >= 0) {
            list.splice(idx, 1);
          } else {
            list.push(val);
          }
          renderQuizStep();
        });
      });
    }
  }

  function buildAnswerSummary() {
    const countryLabel =
      state.answers.country && state.answers.country !== "any"
        ? state.answers.country
        : "Worldwide";
    const occLabel = state.meta.occasions?.[state.answers.occasion] || state.answers.occasion;
    const cuiLabel = state.meta.cuisines?.[state.answers.cuisine] || state.answers.cuisine;
    const budLabel =
      state.answers.budget === "any" ? "Flexible budget" : "$".repeat(Number(state.answers.budget));
    const atmLabel = state.meta.atmospheres?.[state.answers.atmosphere] || "Any vibe";
    const parts = [countryLabel, occLabel, cuiLabel, budLabel, atmLabel];
    if (state.answers.neighborhood && state.answers.neighborhood !== "any") {
      parts.push(state.answers.neighborhood);
    }
    if (state.answers.dietary.length) {
      parts.push(
        state.answers.dietary.map((d) => state.meta.dietary?.[d] || d).join(", ")
      );
    }
    return parts.join(" • ");
  }

  async function runRecommendation() {
    nextBtn.disabled = true;
    nextBtn.textContent = "Matching...";
    try {
      const data = await fetchJson("api.php?endpoint=recommend", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ ...state.answers, limit: 4 }),
      });
      renderResults(data);
    } catch (err) {
      showToast("Could not load recommendations. Please try again.");
    } finally {
      nextBtn.disabled = false;
      nextBtn.textContent =
        state.stepIndex === STEPS.length - 1 ? "Find My Perfect Table ✨" : "Continue →";
    }
  }

  function renderResults(data) {
    quizCard.classList.add("hidden");
    quizIntroBanner.classList.add("hidden");
    resultsSection.classList.remove("hidden");
    activeSummaryChips.textContent = buildAnswerSummary();

    const top = data.top_match;
    if (!top) {
      topMatchContainer.innerHTML = `<div class="empty-state">No restaurants found. Try adding one in Explore All!</div>`;
      alternativesGrid.innerHTML = "";
      return;
    }

    const reasonsHtml = (top.match_reasons || [])
      .map((r) => `<span class="reason-chip">✓ ${escapeHtml(r)}</span>`)
      .join("");
    const warningsHtml = (top.warnings || [])
      .map((w) => `<span class="warning-chip">! ${escapeHtml(w)}</span>`)
      .join("");
    const dishesHtml = (top.signature_dishes || [])
      .map((d) => `<span class="dish-pill">★ ${escapeHtml(d)}</span>`)
      .join("");

    const bd = top.breakdown || {};
    const breakdownHtml = [
      ["Occasion", bd.occasion ?? 0],
      ["Craving", bd.cuisine ?? 0],
      ["Budget", bd.budget ?? 0],
      ["Vibe", bd.atmosphere ?? 0],
      ["Needs", bd.needs ?? 0],
    ]
      .map(
        ([label, val]) => `
        <div class="breakdown-item">
          <div class="breakdown-label"><span>${escapeHtml(label)}</span><span>${escapeHtml(val)}%</span></div>
          <div class="mini-bar"><span style="width:${Number(val) || 0}%"></span></div>
        </div>
      `
      )
      .join("");

    topMatchContainer.innerHTML = `
      <article class="hero-match-card">
        <div class="hero-visual" style="background: linear-gradient(155deg, ${escapeHtml(top.accent_color)}, #1f1b18);">
          <span class="match-ribbon">🏆 #1 Top Recommendation</span>
          <div class="visual-emblem">${escapeHtml(top.hero_emoji)}</div>
          <div class="visual-score-box">
            <div class="visual-score-num">${escapeHtml(top.match_score)}%</div>
            <div class="visual-score-label">Overall Mise &amp; Match Score</div>
          </div>
        </div>
        <div class="hero-body">
          <div class="card-title-row">
            <div>
              <h3>${escapeHtml(top.name)}</h3>
              <p class="tagline-text">${escapeHtml(top.tagline)}</p>
            </div>
            <button class="fav-btn ${top.is_favorite ? "active" : ""}" data-fav-id="${Number(top.id)}">
              ${top.is_favorite ? "♥ Saved" : "♡ Save"}
            </button>
          </div>

          <div class="meta-strip">
            <span>🍴 ${escapeHtml(top.cuisine_label)}</span>
            <span>📍 ${escapeHtml(top.neighborhood)}, ${escapeHtml(top.city)} • ${escapeHtml(top.country)}</span>
            <span>💵 ${escapeHtml(top.price_symbol)} (~${escapeHtml(top.formatted_cost || ("$" + top.avg_cost))}/person)</span>
            <span>⭐ ${escapeHtml(top.rating)} (${escapeHtml(top.review_count)} reviews)</span>
            <span>🕒 ${escapeHtml(top.hours)}</span>
          </div>

          <p class="place-desc">${escapeHtml(top.description)}</p>
          <div class="reason-list">${reasonsHtml}${warningsHtml}</div>
          <div>
            <strong style="font-size:0.82rem; color: var(--ink-muted); display:block; margin-bottom:6px;">MUST-ORDER SIGNATURES</strong>
            <div class="dish-pills">${dishesHtml}</div>
          </div>
          <div class="breakdown-grid">${breakdownHtml}</div>
          <div class="card-actions">
            <button class="btn btn-primary" data-book-id="${Number(top.id)}">Reserve a Table</button>
            <button class="btn btn-secondary" id="rerollMatchBtn">↻ Tweak Answers</button>
          </div>
        </div>
      </article>
    `;

    alternativesGrid.innerHTML = (data.alternatives || [])
      .map((item, idx) => renderCompactPlaceCard(item, `#${idx + 2} • ${item.match_score}% Match`, item.match_reasons))
      .join("");

    bindDynamicCardActions(resultsSection);

    const rerollBtn = document.getElementById("rerollMatchBtn");
    if (rerollBtn) {
      rerollBtn.addEventListener("click", () => {
        resultsSection.classList.add("hidden");
        quizCard.classList.remove("hidden");
        quizIntroBanner.classList.remove("hidden");
      });
    }
  }

  function renderCompactPlaceCard(item, badgeText, reasons = []) {
    const reasonsLine = reasons.length
      ? `<div class="reason-list">${reasons
          .slice(0, 2)
          .map((r) => `<span class="reason-chip">✓ ${escapeHtml(r)}</span>`)
          .join("")}</div>`
      : "";

    return `
      <article class="place-card">
        <div>
          <div class="place-card-top">
            <div>
              <span class="place-badge">${escapeHtml(badgeText)}</span>
              <h3 style="margin-top:8px;">${escapeHtml(item.name)}</h3>
              <p class="tagline-text" style="font-size:0.85rem;">${escapeHtml(item.tagline)}</p>
            </div>
            <div class="place-emoji" style="background:${escapeHtml(item.accent_color)};">${escapeHtml(item.hero_emoji)}</div>
          </div>

          <div class="meta-strip" style="margin: 12px 0 8px; font-size:0.82rem;">
            <span>${escapeHtml(item.cuisine_label)}</span>
            <span>📍 ${escapeHtml(item.neighborhood)}, ${escapeHtml(item.city)} (${escapeHtml(item.country)})</span>
            <span>${escapeHtml(item.price_symbol)} (~${escapeHtml(item.formatted_cost || ("$" + item.avg_cost))})</span>
            <span>⭐ ${escapeHtml(item.rating)}</span>
          </div>
          <p class="place-desc">${escapeHtml(item.description)}</p>
          <div style="margin-top:10px;">${reasonsLine}</div>
        </div>

        <div class="card-actions">
          <button class="btn btn-primary" style="padding:8px 15px; font-size:0.84rem;" data-book-id="${Number(item.id)}">Reserve</button>
          <button class="fav-btn ${item.is_favorite ? "active" : ""}" style="padding:7px 13px; font-size:0.84rem;" data-fav-id="${Number(item.id)}">
            ${item.is_favorite ? "♥ Saved" : "♡ Save"}
          </button>
        </div>
      </article>
    `;
  }

  function bindDynamicCardActions(container) {
    container.querySelectorAll("[data-fav-id]").forEach((btn) => {
      btn.addEventListener("click", async () => {
        const id = Number(btn.dataset.favId);
        try {
          const data = await fetchJson(`api.php?endpoint=favorites&id=${id}`, { method: "POST" });
          btn.classList.toggle("active", Boolean(data.is_favorite));
          btn.textContent = data.is_favorite ? "♥ Saved" : "♡ Save";
          showToast(data.is_favorite ? "Saved to your shortlist!" : "Removed from saved");
          refreshCounts();
        } catch (err) {
          showToast("Could not update favorite.");
        }
      });
    });

    container.querySelectorAll("[data-book-id]").forEach((btn) => {
      btn.addEventListener("click", () => {
        const id = Number(btn.dataset.bookId);
        openBookingModal(id);
      });
    });
  }

  async function loadRestaurants() {
    const params = new URLSearchParams();
    if (searchInput.value.trim()) params.set("search", searchInput.value.trim());
    if (filterCountry.value !== "any") params.set("country", filterCountry.value);
    if (filterCuisine.value !== "any") params.set("cuisine", filterCuisine.value);
    if (filterNeighborhood.value !== "any") params.set("neighborhood", filterNeighborhood.value);
    if (filterPrice.value !== "any") params.set("price_tier", filterPrice.value);

    const hasFilters = Array.from(params.keys()).length > 0;
    params.set("endpoint", "restaurants");

    try {
      const data = await fetchJson(`api.php?${params.toString()}`);
      const list = data.restaurants || [];
      if (!hasFilters) {
        state.allRestaurants = list;
        browseCount.textContent = list.length;
      }
      if (!list.length) {
        browseGrid.innerHTML = `<div class="empty-state">No kitchens match those filters. Try clearing one!</div>`;
        return;
      }

      browseGrid.innerHTML = list
        .map((item) => renderCompactPlaceCard(item, `${item.cuisine_label} • ${item.price_symbol}`))
        .join("");
      bindDynamicCardActions(browseGrid);
    } catch (err) {
      browseGrid.innerHTML = `<div class="empty-state">Unable to load restaurants right now.</div>`;
    }
  }

  async function loadSavedAndReservations() {
    try {
      const [favData, resData] = await Promise.all([
        fetchJson("api.php?endpoint=favorites"),
        fetchJson("api.php?endpoint=reservations"),
      ]);

      state.favorites = favData.favorites || [];
      state.reservations = resData.reservations || [];
      savedCount.textContent = state.favorites.length + state.reservations.length;

      if (!state.reservations.length) {
        reservationsList.innerHTML = `<div class="empty-state">No upcoming table bookings yet. Find your match and click <strong>Reserve a Table</strong>!</div>`;
      } else {
        reservationsList.innerHTML = state.reservations
          .map(
            (r) => `
          <article class="reservation-card">
            <div>
              <span class="conf-code">${escapeHtml(r.confirmation_code)}</span>
              <h3 style="font-size:1.15rem;">${escapeHtml(r.hero_emoji)} ${escapeHtml(r.restaurant_name)}</h3>
              <p class="place-desc" style="margin-top:4px;">
                <strong>${escapeHtml(r.visit_date)}</strong> at <strong>${escapeHtml(r.visit_time)}</strong> • ${Number(r.party_size)} guest${Number(r.party_size) > 1 ? "s" : ""}
              </p>
              <p class="place-desc">Guest: ${escapeHtml(r.guest_name)} • ${escapeHtml(r.neighborhood)}</p>
              ${r.notes ? `<p class="place-desc" style="font-style:italic;">Note: ${escapeHtml(r.notes)}</p>` : ""}
            </div>
            <button class="btn btn-text" data-cancel-res="${Number(r.id)}">Cancel</button>
          </article>
        `
          )
          .join("");

        reservationsList.querySelectorAll("[data-cancel-res]").forEach((btn) => {
          btn.addEventListener("click", async () => {
            const id = Number(btn.dataset.cancelRes);
            try {
              await fetchJson(`api.php?endpoint=reservations&id=${id}`, { method: "DELETE" });
              showToast("Reservation cancelled.");
              loadSavedAndReservations();
            } catch (err) {
              showToast("Could not cancel reservation.");
            }
          });
        });
      }

      if (!state.favorites.length) {
        favoritesGrid.innerHTML = `<div class="empty-state">Tap <strong>♡ Save</strong> on any restaurant to build your shortlist.</div>`;
      } else {
        favoritesGrid.innerHTML = state.favorites
          .map((item) => renderCompactPlaceCard(item, `${item.cuisine_label} • ${item.price_symbol}`))
          .join("");
        bindDynamicCardActions(favoritesGrid);
      }
    } catch (err) {
      showToast("Could not load saved items.");
    }
  }

  async function refreshCounts() {
    try {
      const [favData, resData] = await Promise.all([
        fetchJson("api.php?endpoint=favorites"),
        fetchJson("api.php?endpoint=reservations"),
      ]);
      savedCount.textContent =
        (favData.favorites?.length || 0) + (resData.reservations?.length || 0);
    } catch (err) {
      // Ignore transient badge refresh errors
    }
  }

  async function openBookingModal(restaurantId) {
    if (!state.allRestaurants.length) {
      try {
        const d = await fetchJson("api.php?endpoint=restaurants");
        state.allRestaurants = d.restaurants || [];
      } catch (err) {
        state.allRestaurants = [];
      }
    }
    const rest = state.allRestaurants.find((x) => Number(x.id) === Number(restaurantId));
    document.getElementById("bookingRestaurantId").value = restaurantId;
    document.getElementById("bookingModalTitle").textContent = rest
      ? `Book at ${rest.name}`
      : "Reserve a Table";

    document.getElementById("bookingModalSubtitle").textContent = rest
      ? `${rest.neighborhood}, ${rest.city} (${rest.country}) • ${rest.address} • ${rest.hours}`
      : "";

    const tomorrow = new Date(Date.now() + 86400000).toISOString().split("T")[0];
    const dateInput = document.getElementById("visitDate");
    if (!dateInput.value) dateInput.value = tomorrow;

    bookingModal.classList.remove("hidden");
  }

  function closeBookingModal() {
    bookingModal.classList.add("hidden");
  }

  function openAddPlaceModal() {
    if (addPlaceModal) addPlaceModal.classList.remove("hidden");
  }

  function closeAddPlaceModal() {
    if (addPlaceModal) addPlaceModal.classList.add("hidden");
  }

  // Event wiring
  navTabs.forEach((tab) => {
    tab.addEventListener("click", () => switchView(tab.dataset.view));
  });

  document.getElementById("brandHome")?.addEventListener("click", () => {
    switchView("concierge");
  });

  prevBtn.addEventListener("click", () => {
    if (state.stepIndex > 0) {
      state.stepIndex -= 1;
      renderQuizStep();
    }
  });

  nextBtn.addEventListener("click", () => {
    if (state.stepIndex < STEPS.length - 1) {
      state.stepIndex += 1;
      renderQuizStep();
    } else {
      runRecommendation();
    }
  });

  function resetQuiz() {
    state.stepIndex = 0;
    const currentCountry = state.answers.country || "any";
    state.answers = {
      country: currentCountry,
      occasion: "date_night",
      cuisine: "any",
      budget: "2",
      atmosphere: "any",
      neighborhood: "any",
      dietary: [],
      features: [],
    };
    resultsSection.classList.add("hidden");
    quizCard.classList.remove("hidden");
    quizIntroBanner.classList.remove("hidden");
    renderQuizStep();
  }

  resetQuizBtn.addEventListener("click", resetQuiz);
  startOverBtn.addEventListener("click", resetQuiz);
  editAnswersBtn.addEventListener("click", () => {
    resultsSection.classList.add("hidden");
    quizCard.classList.remove("hidden");
    quizIntroBanner.classList.remove("hidden");
  });

  document.querySelectorAll(".preset-chip").forEach((chip) => {
    chip.addEventListener("click", () => {
      const key = chip.dataset.preset;
      const selectedCountry = state.answers.country || "any";
      if (key === "surprise") {
        const pick = (arr) => arr[Math.floor(Math.random() * arr.length)];
        state.answers = {
          country: selectedCountry,
          occasion: pick(["date_night", "casual", "celebration", "solo", "quick_bite"]),
          cuisine: pick(["african", "italian", "japanese", "mexican", "southeast_asian", "indian", "american", "french", "plant_forward"]),
          budget: pick(["1", "2", "3", "4"]),
          atmosphere: pick(["cozy", "lively", "outdoor", "sleek", "classic"]),
          neighborhood: "any",
          dietary: [],
          features: [],
        };
      } else if (PRESETS[key]) {
        state.answers = { ...JSON.parse(JSON.stringify(PRESETS[key])), country: selectedCountry };
      }
      runRecommendation();
    });
  });

  function syncCountrySelection(newCountry, source) {
    state.answers.country = newCountry;
    state.answers.neighborhood = "any";
    if (globalCountrySelect.value !== newCountry) globalCountrySelect.value = newCountry;
    if (quizCountrySelect.value !== newCountry) quizCountrySelect.value = newCountry;
    if (filterCountry.value !== newCountry) filterCountry.value = newCountry;
    populateNeighborhoodFilter(newCountry);
    renderQuizStep();
    if (source === "header" && !resultsSection.classList.contains("hidden")) {
      runRecommendation();
    }
    if (views.browse.classList.contains("active")) {
      loadRestaurants();
    }
  }

  function populateNeighborhoodFilter(country) {
    const list =
      country && country !== "any" && state.neighborhoodsByCountry[country]
        ? state.neighborhoodsByCountry[country]
        : state.neighborhoods;
    const prev = filterNeighborhood.value;
    filterNeighborhood.innerHTML = `<option value="any">All Neighborhoods</option>`;
    list.forEach((n) => {
      const opt = document.createElement("option");
      opt.value = n;
      opt.textContent = n;
      filterNeighborhood.appendChild(opt);
    });
    if (list.includes(prev)) {
      filterNeighborhood.value = prev;
    }
  }

  globalCountrySelect.addEventListener("change", (e) => syncCountrySelection(e.target.value, "header"));
  quizCountrySelect.addEventListener("change", (e) => syncCountrySelection(e.target.value, "quiz"));
  filterCountry.addEventListener("change", (e) => {
    populateNeighborhoodFilter(e.target.value);
    loadRestaurants();
  });

  [searchInput, filterCuisine, filterNeighborhood, filterPrice].forEach((el) => {
    el.addEventListener("input", loadRestaurants);
    el.addEventListener("change", loadRestaurants);
  });

  document.getElementById("closeBookingModal")?.addEventListener("click", closeBookingModal);
  document.getElementById("cancelBookingBtn")?.addEventListener("click", closeBookingModal);

  bookingForm?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const payload = {
      restaurant_id: Number(document.getElementById("bookingRestaurantId").value),
      guest_name: document.getElementById("guestName").value.trim(),
      party_size: Number(document.getElementById("partySize").value),
      visit_date: document.getElementById("visitDate").value,
      visit_time: document.getElementById("visitTime").value,
      notes: document.getElementById("bookingNotes").value.trim(),
    };

    try {
      const data = await fetchJson("api.php?endpoint=reservations", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload),
      });
      closeBookingModal();
      bookingForm.reset();
      showToast(`Table reserved! Code: ${data.confirmation_code || "CONFIRMED"}`);
      refreshCounts();
      if (views.saved.classList.contains("active")) {
        loadSavedAndReservations();
      }
    } catch (err) {
      showToast("Could not complete reservation. Please try again.");
    }
  });

  document.getElementById("openAddPlaceBtn")?.addEventListener("click", openAddPlaceModal);
  document.getElementById("closeAddPlaceModal")?.addEventListener("click", closeAddPlaceModal);
  document.getElementById("cancelAddPlaceBtn")?.addEventListener("click", closeAddPlaceModal);

  addPlaceForm?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const payload = {
      name: document.getElementById("newRestName").value.trim(),
      cuisine: document.getElementById("newRestCuisine").value,
      tagline: document.getElementById("newRestTagline").value.trim(),
      country: document.getElementById("newRestCountry").value.trim(),
      city: document.getElementById("newRestCity").value.trim(),
      neighborhood: document.getElementById("newRestNeighborhood").value.trim(),
      currency_symbol: document.getElementById("newRestCurrency").value.trim() || "$",
      price_tier: Number(document.getElementById("newRestPrice").value),
      occasion: document.getElementById("newRestOccasion").value,
      atmosphere: document.getElementById("newRestAtmosphere").value,
    };

    try {
      await fetchJson("api.php?endpoint=restaurants", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload),
      });
      closeAddPlaceModal();
      addPlaceForm.reset();
      showToast("Restaurant added to directory!");
      await loadMeta();
      await loadRestaurants();
    } catch (err) {
      showToast("Could not add restaurant. Check all fields.");
    }
  });

  async function loadMeta() {
    try {
      const meta = await fetchJson("api.php?endpoint=meta");
      state.meta = meta;
      state.countries = meta.countries || [];
      state.neighborhoods = meta.neighborhoods || [];
      state.neighborhoodsByCountry = meta.neighborhoods_by_country || {};

      const countryOptionsHtml =
        `<option value="any">All Countries</option>` +
        state.countries
          .map((c) => `<option value="${escapeHtml(c)}">${escapeHtml(c)}</option>`)
          .join("");

      const quizCountryHtml =
        `<option value="any">Anywhere Worldwide</option>` +
        state.countries
          .map((c) => `<option value="${escapeHtml(c)}">${escapeHtml(c)}</option>`)
          .join("");

      const prevGlobal = globalCountrySelect.value || "any";
      const prevQuiz = quizCountrySelect.value || "any";
      const prevFilter = filterCountry.value || "any";

      globalCountrySelect.innerHTML = countryOptionsHtml;
      quizCountrySelect.innerHTML = quizCountryHtml;
      filterCountry.innerHTML = countryOptionsHtml;

      if (state.countries.includes(prevGlobal)) globalCountrySelect.value = prevGlobal;
      if (state.countries.includes(prevQuiz)) quizCountrySelect.value = prevQuiz;
      if (state.countries.includes(prevFilter)) filterCountry.value = prevFilter;

      const cuisines = meta.cuisines || {};
      const prevCuisine = filterCuisine.value || "any";
      filterCuisine.innerHTML =
        `<option value="any">All Cuisines</option>` +
        Object.entries(cuisines)
          .filter(([k]) => k !== "any")
          .map(([k, v]) => `<option value="${escapeHtml(k)}">${escapeHtml(v)}</option>`)
          .join("");
      if (cuisines[prevCuisine]) filterCuisine.value = prevCuisine;

      populateNeighborhoodFilter(filterCountry.value);
    } catch (err) {
      // Allow quiz to render even if meta endpoint isn't wired yet
    }
  }

  // Initial boot
  renderQuizStep();
  loadMeta();
  refreshCounts();
})();