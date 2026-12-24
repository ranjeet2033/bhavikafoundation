<?php
// Global Configuration File for Bhavika Welfare Foundation
require_once __DIR__ . '/app/bootstrap.php';

// Razorpay API Credentials (loaded from .env)
define('RAZORPAY_KEY_ID', $_ENV['RAZORPAY_KEY_ID'] ?? 'rzp_test_BhavikaWelfareKey');
define('RAZORPAY_KEY_SECRET', $_ENV['RAZORPAY_KEY_SECRET'] ?? 'YourRazorpaySecretKeyHere');
define('RAZORPAY_WEBHOOK_SECRET', $_ENV['RAZORPAY_WEBHOOK_SECRET'] ?? 'YourRazorpayWebhookSecretHere');
define('IS_80G_REGISTERED', filter_var($_ENV['IS_80G_REGISTERED'] ?? 'false', FILTER_VALIDATE_BOOLEAN));
define('REG_80G_NUMBER', (string)($_ENV['REG_80G_NUMBER'] ?? ''));
define('REG_12AB_NUMBER', (string)($_ENV['REG_12AB_NUMBER'] ?? ''));

// Verified Organization Information
define('ORG_NAME', 'Bhavika Welfare Foundation');
define('ORG_LEGAL_STRUCTURE', 'Section 8 Company');
define('ORG_INCORPORATION_DATE', '30 July 2026');
define('ORG_TAGLINE', 'HEALING LIVES, BUILDING HOPE');
define('ORG_EMAIL', 'bhavikawelfarefoundation@gmail.com');
define('ORG_PHONE', '+91 8865944833');
define('ORG_ALT_PHONE', '+91 8057750966');
define('ORG_ADDRESS', 'Near Kali Chour Temple, Kathgodam Road, Haldwani, Uttarakhand, India');
define('CURRENCY', 'INR');
