<?php
/* =====================================================================
   api/slots.php — returns the time slots of a vet on a date as JSON
   Used by the booking page with JavaScript fetch() (SRS 7.2, PC-18).
   Example: api/slots.php?clinic_id=1&vet_id=8&date=2026-12-22
   Reply:   {"message":"","slots":[{"time":"09:00","label":"9:00 AM","status":"free"}, ...]}
   ===================================================================== */
require_once __DIR__ . '/../includes/init.php';
header('Content-Type: application/json; charset=utf-8');

/** Sends a JSON reply and stops. */
function reply(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

if (!is_logged_in() || current_role() !== 'owner') {
    reply(['error' => 'Please log in as a pet owner to see free slots.'], 401);
}

$clinic = get_clinic((int) get_param('clinic_id'));
$vet    = get_user((int) get_param('vet_id'));
$date   = get_param('date');
$ignore = (int) get_param('ignore');

if (!$clinic || $clinic['status'] !== 'Active') {
    reply(['error' => 'Please choose a valid clinic.']);
}
if (!$vet || $vet['role'] !== 'vet' || (int) $vet['clinic_id'] !== (int) $clinic['clinic_id'] || $vet['status'] !== 'active') {
    reply(['error' => 'Please choose a veterinarian of this clinic.']);
}

// When rescheduling, the appointment's own slot counts as free — but only for its owner
if ($ignore) {
    $appt = get_appointment($ignore);
    if (!$appt || (int) $appt['owner_id'] !== current_user_id()) {
        $ignore = 0;
    }
}

reply(get_day_slots($clinic, $vet, $date, db_all('appointments'), $ignore));
