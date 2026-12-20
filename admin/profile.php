<?php
/* admin/profile.php — clinic admin profile (PC-05). The page itself is in includes/profile-page.php */
require_once __DIR__ . '/../includes/init.php';
$user = require_role('clinic_admin');
require __DIR__ . '/../includes/profile-page.php';
