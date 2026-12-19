# Mise & Match

**Mise & Match** is a dining concierge and restaurant discovery web application built with **PHP (PDO + SQLite)** and **vanilla JavaScript**. It matches diners with restaurants by occasion, cuisine, budget, atmosphere, location (defaulting to **Kenya**), dietary preferences, and table features, while supporting table reservations and adding new restaurants.

---

## Features

* **Guided 5-Step Concierge Quiz & Mood Presets:** Step through dining preferences or trigger quick presets (`Cozy Date Night`, `Fast & Vegan`, `Group Celebration`, `Surprise Me`).
* **Weighted Matching (`Recommender.php`):** Ranks curated and user-added kitchens based on preferences and highlights why each spot fits.
* **Kenya-First Location Defaults:** Defaults location selectors to **Kenya** (with Nairobi neighborhood options such as Westlands, Kilimani, Karen, Lavington, and CBD) while allowing country and neighborhood filtering across the directory.
* **Directory, Favorites & Reservations (`index.php` & `api.php`):** Browse and search restaurants, add custom places via modal, save favorites, and book tables with guest count, date, time, and notes.

---

## Project Structure

```text
Mise_and_Match/
├── index.php               # Main UI shell, views (Concierge, Explore All, Saved & Bookings), and modals
├── api.php                 # JSON API endpoint for metadata, recommendations, favorites, bookings, and places
├── ReadMe.md               # Project documentation
├── src/
│   ├── Database.php        # SQLite/PDO connection bootstrap and schema initialization
│   ├── SeedData.php        # Initial restaurant seed data
│   ├── Recommender.php     # Recommendation scoring engine and label constants
│   └── ApiHandler.php      # API request routing and database operations
├── static/
│   ├── css/
│   │   └── styles.css      # Layout, typography, cards, modals, and responsive styles
│   └── js/
│       └── app.js          # Client state, quiz flow, location sync, filters, and API integration
└── data/                   # SQLite database directory initialized by Database.php
```

---

## Running Locally with XAMPP on Windows

1. **Place the files in `htdocs`:**
   Keep the project at `C:\xampp\htdocs\Mise_and_Match` with backend files in `src\`, styles at `static\css\styles.css`, and scripts at `static\js\app.js`.

2. **Start Apache:**
   Open the **XAMPP Control Panel** and start **Apache**.

3. **Check PHP syntax (optional):**
   ```powershell
   C:\xampp\php\php.exe -l "C:\xampp\htdocs\Mise_and_Match\index.php"
   C:\xampp\php\php.exe -l "C:\xampp\htdocs\Mise_and_Match\api.php"
   C:\xampp\php\php.exe -l "C:\xampp\htdocs\Mise_and_Match\src\Database.php"
   C:\xampp\php\php.exe -l "C:\xampp\htdocs\Mise_and_Match\src\SeedData.php"
   C:\xampp\php\php.exe -l "C:\xampp\htdocs\Mise_and_Match\src\Recommender.php"
   C:\xampp\php\php.exe -l "C:\xampp\htdocs\Mise_and_Match\src\ApiHandler.php"
   ```

4. **Open in your browser:**
   Navigate to `http://localhost/Mise_and_Match/` and press **Ctrl + F5** to reload fresh assets.

---

## Troubleshooting

* **Missing files (`Test-Path` returns `False`):** Confirm `Database.php`, `SeedData.php`, `Recommender.php`, and `ApiHandler.php` are inside `C:\xampp\htdocs\Mise_and_Match\src\`, and `styles.css` / `app.js` are in their respective `static\css` and `static\js` folders.
* **Styles or scripts look outdated:** Do a hard refresh (`Ctrl + F5`) and inspect **DevTools (`F12`) → Network / Console** for `404` or `500` responses.
