<?php
// ===== NorthlineX config — edit these before going live =====
const SITE      = 'NorthlineX';
const DB_FILE   = __DIR__ . '/data/app.sqlite';
const ADMIN_EMAIL = 'admin@northlinex.com';
const ADMIN_PASS  = 'ChangeMe@123';        // first-run password; change it after login (Profile)
const UPI_ID    = 'northlinex@upi';        // your UPI ID for INR payments
const UPI_NAME  = 'NorthlineX';
const INTL_PAY  = 'Pay via Wise / PayPal: pay@northlinex.com';  // shown to USA customers
const BOOK_FEE  = ['in' => 99, 'us' => 2]; // strategy-call fee: ₹99 India, $2 USA
const WHATSAPP  = '917500754429';          // country code + number, no "+"
