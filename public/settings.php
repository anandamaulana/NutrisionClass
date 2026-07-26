<?php

require_once __DIR__ . '/../src/includes/auth.php';
require_once __DIR__ . '/../src/includes/layout.php';
require_once __DIR__ . '/../src/config/database.php';

require_admin();

$db = get_db_connection();
$settings = $db->query('SELECT * FROM settings ORDER BY id DESC LIMIT 1')->fetch();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kValue = (int) ($_POST['k_value'] ?? 0);

    if ($kValue < 1 || $kValue > 50) {
        $errors[] = 'K value must be between 1 and 50.';
    }

    if (!$errors) {
        $db->prepare('UPDATE settings SET k_value = ? WHERE id = ?')->execute([$kValue, $settings['id']]);
        set_flash('success', 'Settings updated.');
        header('Location: settings.php');
        exit;
    }
}

render_header('Settings');
render_flash();
foreach ($errors as $error) {
    flash_message('error', $error);
}
?>

<form method="post">
    <div class="field">
        <label for="k_value">K Value (number of nearest neighbors)</label>
        <input type="number" id="k_value" name="k_value" min="1" max="50" value="<?= (int) $settings['k_value'] ?>" required>
        <p class="k-compare-hint" style="margin-top:0.5rem;">
            K menentukan berapa tetangga terdekat yang dimintai suara. <strong>K kecil</strong> (mis. 1&ndash;3) lebih
            sensitif terhadap noise/outlier &mdash; satu data pencilan bisa mengubah hasil. <strong>K besar</strong> lebih
            stabil/halus, tapi berisiko memasukkan tetangga yang sebenarnya kurang relevan (underfitting). Nilai
            <strong>ganjil</strong> dipilih agar voting tiga kategori tidak mudah seri. Tidak ada rumus pasti untuk
            memilih K &mdash; bisa dibandingkan langsung di halaman Classify (&ldquo;Perbandingan Nilai K&rdquo;) sebelum
            menetapkannya di sini.
        </p>
    </div>
    <div class="field">
        <label>Normalization</label>
        <input type="text" value="Min-Max (fixed)" disabled>
    </div>
    <button type="submit" class="btn">Save</button>
</form>

<p style="margin-top:1.5rem;"><a class="btn btn-secondary" href="users.php">Manage Users</a></p>

<?php render_footer(); ?>
