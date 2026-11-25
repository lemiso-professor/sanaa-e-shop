<?php
require_once __DIR__ . '/includes/bootstrap.php';
// Logout is POST-only (with CSRF token) so other sites cannot log users out.
if (is_post()) {
    logout_user();
    session_start();
    flash('success', 'You have been logged out.');
}
redirect('index.php');
