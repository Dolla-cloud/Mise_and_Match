<?php
declare(strict_types=1);

require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/SeedData.php';
require_once __DIR__ . '/src/Recommender.php';

use MiseAndMatch\Database;
use MiseAndMatch\Recommender;

try {
    $pdo = Database::bootstrap();
    $totalRestaurants = (int) $pdo->query('SELECT COUNT(*) FROM restaurants')->fetchColumn();
} catch (Throwable $e) {
    http_response_code(500);
    echo '<h1>Mise &amp; Match — Startup Error</h1>';
    echo '<pre>' . htmlspecialchars($e->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</pre>';
    exit;
}

$cuisineOptions = defined(Recommender::class . '::CUISINE_LABELS') ? Recommender::CUISINE_LABELS : [];
$occasionOptions = defined(Recommender::class . '::OCCASION_LABELS') ? Recommender::OCCASION_LABELS : [];
$atmosphereOptions = defined(Recommender::class . '::ATMOSPHERE_LABELS') ? Recommender::ATMOSPHERE_LABELS : [];

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Mise &amp; Match — Thoughtfully Paired Dining Concierge</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="static/css/styles.css" />
</head>
<body>
  <div class="page-shell">
    <header class="topbar">
      <div class="brand" id="brandHome" role="button" tabindex="0">
        <span class="brand-mark">🍽️</span>
        <div>
          <span class="brand-name">Mise &amp; Match</span>
          <span class="brand-tag">Thoughtfully Paired to Your Palate</span>
        </div>
      </div>

      <div class="header-controls">
        <label class="country-pill" for="globalCountrySelect" title="Choose your dining country">
          <span>🌍</span>
          <select id="globalCountrySelect" aria-label="Choose country">
            <option value="any">All Countries</option>
          </select>
        </label>

        <nav class="nav-tabs" aria-label="Primary navigation">
          <button class="nav-tab active" data-view="concierge" type="button">Find a Table</button>
          <button class="nav-tab" data-view="browse" type="button">Explore All <span class="badge-pill" id="browseCount"><?= $totalRestaurants ?></span></button>
          <button class="nav-tab" data-view="saved" type="button">Saved &amp; Bookings <span class="badge-pill" id="savedCount">0</span></button>
        </nav>
      </div>
    </header>

    <main class="main-container">
      <!-- VIEW 1: INTERACTIVE CONCIERGE QUIZ + RESULTS -->
      <section id="view-concierge" class="view-section active">
        <div id="quizIntroBanner" class="hero-intro">
          <div class="hero-copy">
            <span class="eyebrow">5 Quick Questions • Personalized Ranking</span>
            <h1>Answer a few quick questions, and we’ll find your <em>ideal</em> table tonight.</h1>
            <p>Tell us the occasion, what you're craving, your budget, and any dietary needs. Our weighted matching engine ranks <?= $totalRestaurants ?> curated kitchens and explains exactly why each fits.</p>
          </div>
          <div class="quick-presets">
            <span class="preset-label">Or try a one-click mood:</span>
            <div class="preset-chips">
              <button class="preset-chip" data-preset="romantic" type="button">🕯️ Cozy Date Night</button>
              <button class="preset-chip" data-preset="quick_vegan" type="button">🥗 Fast &amp; Vegan</button>
              <button class="preset-chip" data-preset="group_feast" type="button">🎉 Group Celebration</button>
              <button class="preset-chip" data-preset="surprise" type="button">🎲 Surprise Me</button>
            </div>
          </div>
        </div>

        <!-- QUIZ CARD -->
        <div id="quizCard" class="quiz-card">
          <div class="quiz-country-bar">
            <label for="quizCountrySelect">📍 Where are you dining?</label>
            <select id="quizCountrySelect" aria-label="Select dining country">
              <option value="any">Anywhere Worldwide</option>
            </select>
          </div>
          <div class="quiz-header">
            <div class="step-meta">
              <span id="stepCounter">Question 1 of 5</span>
              <span id="stepTitleHint" class="step-hint">Setting the scene</span>
            </div>
            <div class="progress-track" aria-hidden="true">
              <div id="progressFill" class="progress-fill" style="width: 20%;"></div>
            </div>
          </div>

          <div id="questionStage" class="question-stage">
            <!-- Dynamically rendered step content -->
          </div>

          <div class="quiz-footer">
            <button id="prevBtn" class="btn btn-ghost" type="button" disabled>← Back</button>
            <div class="quiz-footer-right">
              <button id="resetQuizBtn" class="btn btn-text" type="button">Reset</button>
              <button id="nextBtn" class="btn btn-primary" type="button">Continue →</button>
            </div>
          </div>
        </div>

        <!-- RESULTS AREA -->
        <div id="resultsSection" class="results-section hidden">
          <div class="results-toolbar">
            <div>
              <span class="eyebrow">Your Concierge Shortlist</span>
              <h2 id="resultsHeading">We found your perfect match</h2>
              <p id="activeSummaryChips" class="summary-line"></p>
            </div>
            <div class="results-actions">
              <button id="editAnswersBtn" class="btn btn-secondary" type="button">✎ Adjust Answers</button>
              <button id="startOverBtn" class="btn btn-ghost" type="button">↺ Start Over</button>
            </div>
          </div>

          <div id="topMatchContainer"></div>
          <div id="alternativesSection" class="alternatives-block">
            <div class="section-subhead">
              <h3>Strong Contenders</h3>
              <span>Ranked just behind your #1 pick</span>
            </div>
            <div id="alternativesGrid" class="alternatives-grid"></div>
          </div>
        </div>
      </section>

      <!-- VIEW 2: EXPLORE ALL RESTAURANTS -->
      <section id="view-browse" class="view-section">
        <div class="browse-header">
          <div>
            <span class="eyebrow">Full Directory</span>
            <h2>Explore All Kitchens</h2>
          </div>
          <button id="openAddPlaceBtn" class="btn btn-primary" type="button">+ Add Restaurant</button>
        </div>

        <div class="filter-bar">
          <input id="searchInput" type="search" placeholder="Search by dish, name, city, or neighborhood..." aria-label="Search restaurants" />
          <select id="filterCountry" aria-label="Filter by country">
            <option value="any">All Countries</option>
          </select>
          <select id="filterCuisine" aria-label="Filter by cuisine">
            <option value="any">All Cuisines</option>
          </select>
          <select id="filterNeighborhood" aria-label="Filter by neighborhood">
            <option value="any">All Neighborhoods</option>
          </select>
          <select id="filterPrice" aria-label="Filter by price">
            <option value="any">Any Price</option>
            <option value="1">$ • Budget Friendly</option>
            <option value="2">$$ • Mid-Range</option>
            <option value="3">$$$ • Upscale</option>
            <option value="4">$$$$ • Fine Dining</option>
          </select>
        </div>

        <div id="browseGrid" class="browse-grid"></div>
      </section>

      <!-- VIEW 3: SAVED FAVORITES & BOOKINGS -->
      <section id="view-saved" class="view-section">
        <div class="saved-layout">
          <div class="saved-column">
            <div class="section-subhead">
              <div>
                <span class="eyebrow">Your Bookings</span>
                <h2>Upcoming Table Plans</h2>
              </div>
            </div>
            <div id="reservationsList" class="reservations-list"></div>
          </div>

          <div class="saved-column">
            <div class="section-subhead">
              <div>
                <span class="eyebrow">Shortlist</span>
                <h2>Saved Favorites</h2>
              </div>
            </div>
            <div id="favoritesGrid" class="favorites-grid"></div>
          </div>
        </div>
      </section>
    </main>
  </div>

  <!-- RESERVATION MODAL -->
  <div id="bookingModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="bookingModalTitle">
    <div class="modal-card">
      <button class="modal-close" id="closeBookingModal" type="button" aria-label="Close modal">✕</button>
      <span class="eyebrow">Reserve a Table</span>
      <h3 id="bookingModalTitle">Book at Restaurant</h3>
      <p id="bookingModalSubtitle" class="modal-sub"></p>

      <form id="bookingForm" class="modal-form">
        <input type="hidden" id="bookingRestaurantId" />
        <div class="form-row">
          <label>
            Your Name
            <input type="text" id="guestName" placeholder="e.g. Maya Lin" required />
          </label>
          <label>
            Party Size
            <select id="partySize">
              <option value="1">1 guest</option>
              <option value="2" selected>2 guests</option>
              <option value="3">3 guests</option>
              <option value="4">4 guests</option>
              <option value="6">6 guests</option>
              <option value="8">8 guests</option>
            </select>
          </label>
        </div>
        <div class="form-row">
          <label>
            Date
            <input type="date" id="visitDate" required />
          </label>
          <label>
            Time
            <select id="visitTime">
              <option value="12:30 PM">12:30 PM</option>
              <option value="1:15 PM">1:15 PM</option>
              <option value="6:00 PM">6:00 PM</option>
              <option value="7:00 PM" selected>7:00 PM</option>
              <option value="7:45 PM">7:45 PM</option>
              <option value="8:30 PM">8:30 PM</option>
              <option value="9:15 PM">9:15 PM</option>
            </select>
          </label>
        </div>
        <label>
          Special Notes (optional)
          <input type="text" id="bookingNotes" placeholder="Patio seat, anniversary dessert, allergy note..." />
        </label>
        <div class="modal-actions">
          <button type="button" class="btn btn-ghost" id="cancelBookingBtn">Cancel</button>
          <button type="submit" class="btn btn-primary">Confirm Table</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ADD RESTAURANT MODAL -->
  <div id="addPlaceModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="addPlaceModalTitle">
    <div class="modal-card">
      <button class="modal-close" id="closeAddPlaceModal" type="button" aria-label="Close modal">✕</button>
      <span class="eyebrow">Expand Directory</span>
      <h3 id="addPlaceModalTitle">Add a Restaurant</h3>
      <p class="modal-sub">Add a spot to your local Mise &amp; Match directory.</p>

      <form id="addPlaceForm" class="modal-form">
        <div class="form-row">
          <label>
            Restaurant Name
            <input type="text" id="newRestName" placeholder="e.g. Harvest &amp; Hearth" required />
          </label>
          <label>
            Cuisine
            <select id="newRestCuisine">
              <?php foreach ($cuisineOptions as $val => $label): ?>
                <?php if ((string) $val === 'any') continue; ?>
                <option value="<?= h((string) $val) ?>">
                  <?= h((string) $label) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
        </div>
        <label>
          Short Tagline
          <input type="text" id="newRestTagline" placeholder="Wood-fired sourdough & natural wines" required />
        </label>
        <div class="form-row">
          <label>
            Country (pick or type your own)
            <input type="text" id="newRestCountry" list="countrySuggestions" placeholder="e.g. Kenya" value="Kenya" required />
            <datalist id="countrySuggestions">
              <option value="Kenya"></option>
              <option value="Uganda"></option>
              <option value="Tanzania"></option>
              <option value="Rwanda"></option>
              <option value="South Africa"></option>
              <option value="Nigeria"></option>
              <option value="United Kingdom"></option>
              <option value="United States"></option>
              <option value="France"></option>
              <option value="Italy"></option>
              <option value="Japan"></option>
              <option value="India"></option>
              <option value="Mexico"></option>
              <option value="United Arab Emirates"></option>
            </datalist>
          </label>
          <label>
            City
            <input type="text" id="newRestCity" placeholder="e.g. Nairobi" value="Nairobi" required />
          </label>
        </div>
        <div class="form-row">
          <label>
            Neighborhood
            <input type="text" id="newRestNeighborhood" placeholder="Westlands, Karen, Kilimani..." value="Westlands" required />
          </label>
          <label>
            Currency &amp; Price Tier
            <div style="display:flex; gap:8px;">
              <input type="text" id="newRestCurrency" value="KSh " placeholder="KSh / $ / £" style="width:86px;" />
              <select id="newRestPrice" style="flex:1;">
                <option value="1">$ • Budget</option>
                <option value="2" selected>$$ • Mid-Range</option>
                <option value="3">$$$ • Upscale</option>
                <option value="4">$$$$ • Fine Dining</option>
              </select>
            </div>
          </label>
        </div>
        <div class="form-row">
          <label>
            Best Occasion
            <select id="newRestOccasion">
              <?php foreach ($occasionOptions as $val => $label): ?>
                <option value="<?= h((string) $val) ?>" <?= (string) $val === 'casual' ? 'selected' : '' ?>>
                  <?= h((string) $label) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>
            Atmosphere
            <select id="newRestAtmosphere">
              <?php foreach ($atmosphereOptions as $val => $label): ?>
                <?php if ((string) $val === 'any') continue; ?>
                <option value="<?= h((string) $val) ?>" <?= (string) $val === 'cozy' ? 'selected' : '' ?>>
                  <?= h((string) $label) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
        </div>
        <div class="modal-actions">
          <button type="button" class="btn btn-ghost" id="cancelAddPlaceBtn">Cancel</button>
          <button type="submit" class="btn btn-primary">Add to Mise &amp; Match</button>
        </div>
      </form>
    </div>
  </div>

  <!-- TOAST NOTIFICATION -->
  <div id="toast" class="toast hidden" role="status" aria-live="polite"></div>
  <script src="static/js/app.js"></script>
</body>
</html>