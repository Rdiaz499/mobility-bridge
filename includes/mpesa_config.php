<?php
// M-Pesa API Credentials
define('CONSUMER_KEY', 'MXKFAqAemSt6wKONvjGmYqw79N5qtkKvRCuqVrrO9WGkR9in');
define('CONSUMER_SECRET', 'V06vqDEcYeKAstwlWT48AZuAqIR90ArrL8hqIDq4VYm49HSRLUWQKGYB1dti9XGR');
define('BUSINESS_SHORTCODE', '174379'); // Standard Sandbox Shortcode
define('PASSKEY', 'bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919');

// URLs
define('CALLBACK_URL', 'https://yourdomain.com/callback.php'); // Safaricom needs an HTTPS URL to talk back
define('STK_PUSH_URL', 'https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest');
define('TOKEN_URL', 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials');
?>