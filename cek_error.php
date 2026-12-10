
<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('log_errors', '1');

echo "<h2>Pemeriksaan Website Posyandu</h2>";
echo "PHP berjalan dengan baik.<br>";

echo "Versi PHP: " . PHP_VERSION . "<br>";

echo "Memeriksa index.php...<br><hr>";

register_shutdown_function(function () {
    $error = error_get_last();

    if ($error !== null) {
        echo "<h3>ERROR DITEMUKAN:</h3>";
        echo "<pre>";
        print_r($error);
        echo "</pre>";
    } else {
        echo "<h3>Tidak ditemukan fatal error.</h3>";
    }
});

require __DIR__ . '/index.php';
