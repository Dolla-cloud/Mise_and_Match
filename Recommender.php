<?php
declare(strict_types=1);
namespace MiseAndMatch;
final class Recommender
{
    public const CUISINE_LABELS = [
        'any' => 'Open to Anything',
        'african' => 'Kenyan & East African',
        'italian' => 'Italian & Pasta',
        'japanese' => 'Japanese & Sushi',
        'mexican' => 'Mexican & Latin',
        'american' => 'Modern American & Grill',
        'southeast_asian' => 'Thai & Southeast Asian',
        'french' => 'French & European Bistro',
        'indian' => 'Indian & Mediterranean',
        'plant_forward' => 'Plant-Forward & Fresh',
    ];

     public const OCCASION_LABELS = [
        'date_night' => 'Date Night',
        'casual' => 'Casual Hangout',
        'business' => 'Business Meal',
        'celebration' => 'Celebration & Group',
        'solo' => 'Solo Comfort',
        'quick_bite' => 'Quick Bite',
    ];

     public const ATMOSPHERE_LABELS = [
        'any' => 'Any Vibe',
        'cozy' => 'Cozy & Intimate',
        'lively' => 'Lively & Buzzing',
        'outdoor' => 'Patio / Rooftop',
        'sleek' => 'Sleek & Modern',
        'classic' => 'Classic & Warm',
    ];

       public const DIETARY_LABELS = [
        'vegetarian' => 'Vegetarian-Friendly',
        'vegan' => 'Vegan Options',
        'gluten_free' => 'Gluten-Free',
        'halal' => 'Halal-Friendly',
    ];

     public const FEATURE_LABELS = [
        'reservations' => 'Takes Reservations',
        'walk_in' => 'Walk-In Friendly',
        'kid_friendly' => 'Kid-Friendly',
        'late_night' => 'Late-Night Kitchen',
    ];

      private const ADJACENT_CUISINES = [
        'african' => ['american', 'indian'],
        'italian' => ['french', 'american'],
        'french' => ['italian', 'american'],
        'japanese' => ['southeast_asian'],
        'southeast_asian' => ['japanese', 'indian', 'plant_forward'],
        'indian' => ['southeast_asian', 'plant_forward', 'african'],
        'mexican' => ['american', 'southeast_asian'],
        'american' => ['french', 'italian', 'mexican', 'african'],
        'plant_forward' => ['indian', 'southeast_asian'],
    ];

     /**
     * @param array<string, mixed> $restaurant
     * @param array<string, mixed> $preferences
     * @return array<string, mixed>
     */
    public static function scoreRestaurant(array $restaurant, array $preferences): array
    {
        $occasion = (string) ($preferences['occasion'] ?? 'casual');
        $cuisine = (string) ($preferences['cuisine'] ?? 'any');
        $budget = $preferences['budget'] ?? null;
        $atmosphere = (string) ($preferences['atmosphere'] ?? 'any');
        $dietaryNeeds = is_array($preferences['dietary'] ?? null) ? $preferences['dietary'] : [];
        $featureNeeds = is_array($preferences['features'] ?? null) ? $preferences['features'] : [];
        $neighborhood = (string) ($preferences['neighborhood'] ?? 'any');

            $reasons = [];
        $warnings = [];
        // 1. Occasion fit (28 pts max)
        $occasions = $restaurant['occasions'] ?? [];
        if (in_array($occasion, $occasions, true)) {
            $occasionPts = ($occasions[0] ?? null) === $occasion ? 28.0 : 26.0;
            $occLabel = self::OCCASION_LABELS[$occasion] ?? $occasion;
            $reasons[] = 'Built for ' . strtolower($occLabel);
        } else {
            $occasionPts = 8.0;
        }

          // 2. Cuisine fit (26 pts max)
        $rCuisine = (string) ($restaurant['cuisine'] ?? '');
        $adjacent = self::ADJACENT_CUISINES[$cuisine] ?? [];
        if ($cuisine === 'any') {
            $cuisinePts = 22.0;
        } elseif ($rCuisine === $cuisine) {
            $cuisinePts = 26.0;
            $reasons[] = 'Hits your ' . (self::CUISINE_LABELS[$cuisine] ?? $cuisine) . ' craving';
        } elseif (in_array($rCuisine, $adjacent, true)) {
            $cuisinePts = 13.0;
        } else {
            $cuisinePts = 3.0;
        }

         // 3. Budget fit (20 pts max)
        $rTier = (int) ($restaurant['price_tier'] ?? 2);
        $formattedCost = (string) ($restaurant['formatted_cost'] ?? ('$' . ($restaurant['avg_cost'] ?? 35)));
        if (!$budget || $budget === 'any') {
            $budgetPts = 18.0;
        } else {
            $targetTier = (int) $budget;
            $diff = abs($rTier - $targetTier);
            if ($diff === 0) {
                $budgetPts = 20.0;
                $reasons[] = sprintf('Right in your %s budget (~%s/person)', str_repeat('$', $targetTier), $formattedCost);
            } elseif ($diff === 1) {
                $budgetPts = $rTier < $targetTier ? 12.0 : 10.0;
            } else {
                $budgetPts = 2.0;
                if ($rTier > $targetTier) {
                    $warnings[] = sprintf('Above target budget (%s)', $restaurant['price_symbol']);
                }
            }
        }

         // 4. Atmosphere fit (16 pts max)
        $atmospheres = $restaurant['atmospheres'] ?? [];
        if ($atmosphere === 'any') {
            $atmospherePts = 14.0;
        } elseif (in_array($atmosphere, $atmospheres, true)) {
            $atmospherePts = 16.0;
            $reasons[] = (self::ATMOSPHERE_LABELS[$atmosphere] ?? $atmosphere) . ' setting';
        } else {
            $atmospherePts = 4.0;
        }

          // 5. Dietary & Practical Needs (14 pts + strict penalty for unmet dietary needs)
        $rDietary = $restaurant['dietary'] ?? [];
        $rFeatures = $restaurant['features'] ?? [];

           $metDietary = array_values(array_filter($dietaryNeeds, static fn ($d) => in_array($d, $rDietary, true)));
        $unmetDietary = array_values(array_filter($dietaryNeeds, static fn ($d) => !in_array($d, $rDietary, true)));
        $metFeatures = array_values(array_filter($featureNeeds, static fn ($f) => in_array($f, $rFeatures, true)));
        $unmetFeatures = array_values(array_filter($featureNeeds, static fn ($f) => !in_array($f, $rFeatures, true)));

         $needsTotal = count($dietaryNeeds) + count($featureNeeds);
        if ($needsTotal === 0) {
            $needsPts = 12.0;
        } else {
            $metCount = count($metDietary) + count($metFeatures);
            $needsPts = 14.0 * ($metCount / $needsTotal);
            if ($metDietary) {
                $labels = array_map(static fn ($d) => self::DIETARY_LABELS[$d] ?? $d, $metDietary);
                $reasons[] = 'Covers ' . strtolower(implode(', ', $labels));
            }
            if ($metFeatures) {
                $labels = array_map(static fn ($f) => self::FEATURE_LABELS[$f] ?? $f, $metFeatures);
                $reasons[] = implode(', ', $labels);
            }
        }

          $penalty = 0.0;
        if ($unmetDietary) {
            $penalty += 32.0 * count($unmetDietary);
            $missingLabels = array_map(static fn ($d) => self::DIETARY_LABELS[$d] ?? $d, $unmetDietary);
            $warnings[] = 'Limited ' . strtolower(implode(', ', $missingLabels)) . ' options';
        }
        if ($unmetFeatures) {
            $penalty += 8.0 * count($unmetFeatures);
        }

          // 6. Neighborhood preference
        $neighborhoodBonus = 0.0;
        if ($neighborhood !== '' && $neighborhood !== 'any') {
            if (strcasecmp((string) ($restaurant['neighborhood'] ?? ''), $neighborhood) === 0) {
                $neighborhoodBonus = 6.0;
                $reasons[] = 'Located right in ' . $restaurant['neighborhood'];
            } else {
                $penalty += 5.0;
            }
        }

          // 7. Quality tie-breaker (up to 6 pts)
        $rating = (float) ($restaurant['rating'] ?? 4.5);
        $qualityPts = max(0.0, min(6.0, ($rating - 4.3) * 10.0));
        $rawScore = $occasionPts + $cuisinePts + $budgetPts + $atmospherePts + $needsPts + $qualityPts + $neighborhoodBonus - $penalty;
        $maxPossible = 28.0 + 26.0 + 20.0 + 16.0 + 14.0 + 6.0 + ($neighborhood !== '' && $neighborhood !== 'any' ? 6.0 : 0.0);
        $matchPercent = (int) round(max(12.0, min(99.0, ($rawScore / $maxPossible) * 100.0)));

                $cuisineLabel = self::CUISINE_LABELS[$rCuisine] ?? ucfirst($rCuisine);
        if (!$reasons) {
            $reasons[] = sprintf('Top-rated %s spot (%.1f★)', strtolower($cuisineLabel), $rating);
        }

          $breakdown = [
            'occasion' => (int) round(($occasionPts / 28.0) * 100),
            'cuisine' => (int) round(($cuisinePts / 26.0) * 100),
            'budget' => (int) round(($budgetPts / 20.0) * 100),
            'atmosphere' => (int) round(($atmospherePts / 16.0) * 100),
            'needs' => (int) round(max(0.0, ($needsPts - $penalty * 0.25) / 14.0) * 100),
        ];

            return array_merge($restaurant, [
            'match_score' => $matchPercent,
            'raw_score' => round($rawScore, 2),
            'match_reasons' => array_slice($reasons, 0, 4),
            'warnings' => $warnings,
            'breakdown' => $breakdown,
            'cuisine_label' => $cuisineLabel,
        ]);
    }
 /**
     * @param array<int, array<string, mixed>> $restaurants
     * @param array<string, mixed> $preferences
     * @return array<int, array<string, mixed>>
     */
    public static function recommend(array $restaurants, array $preferences, int $limit = 5): array
    {
        $scored = array_map(
            static fn (array $r) => self::scoreRestaurant($r, $preferences),
            $restaurants
        );

            usort($scored, static function (array $a, array $b): int {
            if ($b['raw_score'] !== $a['raw_score']) {
                return $b['raw_score'] <=> $a['raw_score'];
            }
            if ($b['rating'] !== $a['rating']) {
                return $b['rating'] <=> $a['rating'];
            }
            return $b['review_count'] <=> $a['review_count'];
        });

           return array_slice($scored, 0, $limit);
    }
}
