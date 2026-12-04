<?php
echo "Checking PHPMailer files...<br>";

$files = [
    'includes/PHPMailer/src/Exception.php',
    'includes/PHPMailer/src/PHPMailer.php',
    'includes/PHPMailer/src/SMTP.php'
];

foreach ($files as $file) {
    if (file_exists($file)) {
        echo "✅ FOUND: $file <br>";
    } else {
        echo "❌ MISSING: $file <br>";
    }
}
?>