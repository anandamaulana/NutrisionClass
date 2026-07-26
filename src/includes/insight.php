<?php

require_once __DIR__ . '/../services/Knn.php';

const K_COMPARISON_VALUES = [3, 5, 7, 9, 11];

function category_css_slug(string $category): string
{
    return match ($category) {
        'Healthy' => 'healthy',
        'Fairly Healthy' => 'fairly',
        'Unhealthy' => 'unhealthy',
        default => '',
    };
}

/**
 * @param array{calories: float, protein: float, fat: float, carbohydrate: float} $totals
 */
function render_classification_insight(array $totals, string $prediction): void
{
    $calories = (float) $totals['calories'];
    $fat = (float) $totals['fat'];
    $protein = (float) $totals['protein'];
    $fatRatio = $calories > 0 ? ($fat * 9) / $calories : 0.0;
    ?>
    <div class="insight-box">
        <p>
            Total <strong><?= number_format($calories, 0) ?> kkal</strong>,
            protein <strong><?= number_format($protein, 1) ?> g</strong>,
            lemak <strong><?= number_format($fat, 1) ?> g</strong>
            &rarr; rasio lemak
            <span class="formula">(lemak&times;9)&divide;kalori = <?= number_format($fatRatio, 3) ?></span>
        </p>
        <p>
            Pedoman pelabelan dataset: kalori &gt;400 atau rasio lemak &gt;0.45 &rarr; cenderung <strong>Tidak Sehat</strong>;
            kalori &le;150 &amp; lemak &le;3g, atau protein &ge;15g &amp; rasio lemak &le;0.30 &rarr; cenderung <strong>Sehat</strong>;
            selain itu &rarr; cenderung <strong>Cukup Sehat</strong>.
            Menu ini: <?= number_format($calories, 0) ?> kkal, rasio <?= number_format($fatRatio, 3) ?>.
        </p>
        <p class="note">
            Catatan: hasil prediksi (&ldquo;<?= htmlspecialchars($prediction) ?>&rdquo;) di atas ditentukan lewat voting K tetangga
            terdekat berdasarkan kemiripan nilai gizi, bukan dengan menjalankan ulang pedoman ini secara langsung &mdash;
            di dekat batas ambang, keduanya bisa saja berbeda.
        </p>
    </div>
    <?php
}

/**
 * @param array{calories: float, protein: float, fat: float, carbohydrate: float} $totals
 */
function render_k_comparison(PDO $db, array $totals, int $currentK): void
{
    $kValues = K_COMPARISON_VALUES;
    if (!in_array($currentK, $kValues, true)) {
        $kValues[] = $currentK;
        sort($kValues);
    }

    try {
        $results = Knn::classifyMultiple($db, $totals, $kValues);
    } catch (RuntimeException $e) {
        return;
    }
    ?>
    <h2 style="margin-top:2rem;">Perbandingan Nilai K</h2>
    <p class="k-compare-hint">
        K menentukan berapa banyak tetangga terdekat yang &ldquo;dimintai suara&rdquo;. K kecil (1&ndash;3) lebih sensitif
        terhadap noise/outlier; K besar lebih halus tapi berisiko memasukkan tetangga yang kurang relevan. K ganjil dipilih
        di sini supaya voting mayoritas tidak mudah seri. Baris <strong>K=<?= $currentK ?></strong> (disorot) adalah nilai
        yang benar-benar dipakai &amp; disimpan &mdash; sisanya murni perbandingan.
    </p>
    <div class="k-compare">
        <?php foreach ($kValues as $k): ?>
            <?php $r = $results[$k]; $slug = category_css_slug($r['prediction']); ?>
            <div class="k-compare-row<?= $k === $currentK ? ' is-current' : '' ?>">
                <span class="k-label">K=<?= $k ?></span>
                <span><?= category_badge($r['prediction']) ?></span>
                <span class="k-bar-track">
                    <span class="k-bar-fill <?= $slug ?>" style="width:<?= $r['confidence'] ?>%"></span>
                </span>
                <span><?= $r['confidence'] ?>%</span>
            </div>
        <?php endforeach; ?>
    </div>
    <?php
}
