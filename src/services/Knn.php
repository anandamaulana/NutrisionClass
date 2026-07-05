<?php

class Knn
{
    private const FEATURES = ['calories', 'protein', 'fat', 'carbohydrate'];

    /**
     * @param array{calories: float, protein: float, fat: float, carbohydrate: float} $input
     * @return array{prediction: string, confidence: float, neighbors: array}
     */
    public static function classify(PDO $db, array $input, int $k): array
    {
        $foods = $db->query('SELECT id, food_name, calories, protein, fat, carbohydrate, category FROM foods')->fetchAll();

        if (!$foods) {
            throw new RuntimeException('No food dataset available to classify against.');
        }

        $k = max(1, min($k, count($foods)));

        $bounds = [];
        foreach (self::FEATURES as $feature) {
            $values = array_map(static fn ($f) => (float) $f[$feature], $foods);
            $values[] = $input[$feature];
            $bounds[$feature] = ['min' => min($values), 'max' => max($values)];
        }

        $normalizedInput = self::normalize($input, $bounds);

        $distances = [];
        foreach ($foods as $food) {
            $normalizedFood = self::normalize($food, $bounds);

            $sumSquares = 0.0;
            foreach (self::FEATURES as $feature) {
                $sumSquares += ($normalizedFood[$feature] - $normalizedInput[$feature]) ** 2;
            }

            $distances[] = [
                'food_name' => $food['food_name'],
                'category' => $food['category'],
                'distance' => sqrt($sumSquares),
            ];
        }

        usort($distances, static fn ($a, $b) => $a['distance'] <=> $b['distance']);

        $neighbors = array_slice($distances, 0, $k);

        $votes = [];
        foreach ($neighbors as $neighbor) {
            $votes[$neighbor['category']] = ($votes[$neighbor['category']] ?? 0) + 1;
        }
        arsort($votes);
        $prediction = array_key_first($votes);
        $confidence = round(($votes[$prediction] / $k) * 100, 1);

        return [
            'prediction' => $prediction,
            'confidence' => $confidence,
            'neighbors' => $neighbors,
        ];
    }

    private static function normalize(array $row, array $bounds): array
    {
        $normalized = [];
        foreach (self::FEATURES as $feature) {
            $min = $bounds[$feature]['min'];
            $max = $bounds[$feature]['max'];
            $range = $max - $min;
            $normalized[$feature] = $range > 0 ? ((float) $row[$feature] - $min) / $range : 0.0;
        }

        return $normalized;
    }
}
