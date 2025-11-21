<?php
echo "<h2>Composer Setup Check</h2>";

// Check if composer.json exists
if (file_exists('composer.json')) {
    echo "✅ composer.json found<br>";
    $composer = json_decode(file_get_contents('composer.json'), true);
    echo "Dependencies: " . json_encode($composer['require'], JSON_PRETTY_PRINT) . "<br><br>";
} else {
    echo "❌ composer.json not found<br>";
}

// Check if vendor directory exists
if (is_dir('vendor')) {
    echo "✅ vendor directory exists<br>";
} else {
    echo "❌ vendor directory not found. Run 'composer install'<br>";
}

// Check if autoloader exists
if (file_exists('vendor/autoload.php')) {
    echo "✅ Composer autoloader exists<br>";
} else {
    echo "❌ Composer autoloader not found<br>";
}

// Check PHPMailer installation
if (file_exists('vendor/phpmailer/phpmailer')) {
    echo "✅ PHPMailer package installed<br>";
} else {
    echo "❌ PHPMailer package not found<br>";
}

echo "<br><h3>To fix issues, run these commands in your terminal:</h3>";
echo "<code>composer install</code><br>";
echo "<code>composer update</code><br>";

echo "<br><h3>Or run this PHP command:</h3>";
echo "<code>exec('composer install');</code><br>";

// Try to run composer install if possible
if (function_exists('exec')) {
    echo "<br><h3>Attempting to run composer install:</h3>";
    $output = [];
    $return_var = 0;
    exec('composer install 2>&1', $output, $return_var);
    
    if ($return_var === 0) {
        echo "✅ Composer install completed successfully<br>";
    } else {
        echo "❌ Composer install failed. Output:<br>";
        echo "<pre>" . implode("\n", $output) . "</pre>";
    }
} else {
    echo "<br>❌ exec() function not available. Please run 'composer install' manually.<br>";
}
?>
