<?php
// ─── Nutrition & Recipe API Configuration ─────────────────────────────────────
// ⚠️  IMPORTANT: Never commit actual API keys to version control!
// =============================================

// USDA FoodData Central — read from environment variables
// Free key: https://fdc.nal.usda.gov/api-guide.html
define('USDA_API_KEY',  getenv('USDA_API_KEY')  ?: 'DEMO_KEY');
define('USDA_BASE_URL', 'https://api.nal.usda.gov/fdc/v1');

// Open Food Facts — public API, no key needed
define('OFF_BASE_URL', 'https://world.openfoodfacts.org');

// Spoonacular — Nutrition estimation
// Free key: https://spoonacular.com/food-api
define('SPOONACULAR_API_KEY',  getenv('SPOONACULAR_API_KEY')  ?: '');
define('SPOONACULAR_BASE_URL', 'https://api.spoonacular.com');

// TheMealDB — Recipe inspiration
// Public key "1" for free tier: https://www.themealdb.com/api.php
define('THEMEALDB_BASE_URL', 'https://www.themealdb.com/api/json/v1/1');
