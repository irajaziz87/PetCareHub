<?php
/* owner/profile.php — pet owner profile (PC-05). The page itself is in includes/profile-page.php */
require_once __DIR__ . '/../includes/init.php';
$user = require_role('owner');
require __DIR__ . '/../includes/profile-page.php';
