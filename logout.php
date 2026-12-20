<?php
/* =====================================================================
   logout.php — ends the session and returns to the login page (PC-05)
   ===================================================================== */
require_once __DIR__ . '/includes/init.php';

logout_user();
flash('success', 'You have been logged out. See you soon!');
redirect('login.php');
