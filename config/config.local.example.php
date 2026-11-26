<?php
// Copy this file to config/config.local.php on the LIVE server (upload by FTP once).
// It is git-ignored and excluded from automatic deployment, so your passwords never reach GitHub.
define('DB_HOST', 'sqlXXX.infinityfree.com');
define('DB_NAME', 'if0_XXXXXXXX_sana');
define('DB_USER', 'if0_XXXXXXXX');
define('DB_PASS', 'your-database-password');
define('APP_DEBUG', false);
// define('APP_URL', 'https://yourname.infinityfreeapp.com');

// Cloudinary (free image hosting). Cloud name + UNSIGNED upload preset only; no API secret needed.
// define('CLOUDINARY_CLOUD_NAME', 'your-cloud-name');
// define('CLOUDINARY_UPLOAD_PRESET', 'sana_unsigned');
