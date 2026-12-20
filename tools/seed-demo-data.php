<?php
/* =====================================================================
   tools/seed-demo-data.php — creates (or RESETS) the demo data
   ---------------------------------------------------------------------
   DEVELOPMENT ONLY. It overwrites every JSON file in /data.
   Appointment dates are calculated from TODAY, so the demo always shows
   "today's appointments", upcoming visits and past history.

   Run it in one of two ways:
     1. Browser (only from the same computer):
        http://localhost/PetCareHub/tools/seed-demo-data.php
     2. Command line:
        C:\xampp\php\php.exe tools\seed-demo-data.php
   ===================================================================== */
require_once __DIR__ . '/../includes/init.php';

// Safety: only allow this script from the command line or from localhost.
$isLocal = PHP_SAPI === 'cli' || in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
if (!$isLocal) {
    http_response_code(403);
    exit('The demo data script can only be run on the local computer.');
}

/* ---------- helpers ---------- */
$now = now_string();

/** A date $offset days from today, moved to the nearest working day of the clinic and vet. */
function demo_day(int $offset, array $clinic, array $vet): string
{
    $step = $offset < 0 ? -1 : 1;
    $time = strtotime("today $offset days");
    for ($i = 0; $i < 7; $i++) {
        $code = date('D', $time);
        if (in_array($code, $clinic['working_days'], true) && in_array($code, $vet['working_days'], true)) {
            break;
        }
        $time = strtotime(($step > 0 ? '+1' : '-1') . ' day', $time);
    }
    return date('Y-m-d', $time);
}

$all7  = DAY_CODES;
$monSat = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
$monFri = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'];

/* =========================== CLINICS ================================= */
$clinics = [
    [
        'clinic_id' => 1, 'name' => 'Green Valley Veterinary Hospital',
        'address' => 'Plot 21, D Ground, Peoples Colony No. 1', 'city' => 'Faisalabad',
        'contact_no' => '041-8723456', 'email' => 'info@greenvalley.test',
        'description' => 'A full-service animal hospital open seven days a week, with modern surgery, in-house laboratory and a caring team for dogs, cats and small pets.',
        'working_days' => $all7, 'open_time' => '09:00', 'close_time' => '21:00',
        'services' => ['General Check-ups', 'Vaccinations', 'Surgery', 'Dental Care', 'Emergency Care', 'Laboratory Tests'],
        'cover' => 'assets/images/clinic-reception.jpg',
    ],
    [
        'clinic_id' => 2, 'name' => 'Paws & Whiskers Pet Clinic',
        'address' => '45-B, Main Boulevard, Gulberg III', 'city' => 'Lahore',
        'contact_no' => '042-35761234', 'email' => 'hello@pawswhiskers.test',
        'description' => 'A friendly neighbourhood clinic known for gentle feline care, skin and allergy treatment, and practical nutrition advice for every life stage.',
        'working_days' => $monSat, 'open_time' => '10:00', 'close_time' => '19:00',
        'services' => ['Feline Care', 'Vaccinations', 'Skin & Allergy Treatment', 'Grooming', 'Nutrition Advice'],
        'cover' => 'assets/images/clinic-exam-room.jpg',
    ],
    [
        'clinic_id' => 3, 'name' => 'City Animal Care Centre',
        'address' => 'Shop 7, Jinnah Super Market, F-7 Markaz', 'city' => 'Islamabad',
        'contact_no' => '051-2654321', 'email' => 'care@cityanimal.test',
        'description' => 'Preventive care, dentistry and diagnostics in the heart of Islamabad. Our in-house lab gives same-day results for most blood tests.',
        'working_days' => $monSat, 'open_time' => '09:00', 'close_time' => '17:00',
        'services' => ['General Check-ups', 'Dental Care', 'Laboratory Tests', 'Vaccinations', 'Microchipping'],
        'cover' => 'assets/images/clinic-lab.jpg',
    ],
    [
        'clinic_id' => 4, 'name' => 'Happy Tails Veterinary Clinic',
        'address' => 'Block 5, Khayaban-e-Roomi, Clifton', 'city' => 'Karachi',
        'contact_no' => '021-35871122', 'email' => 'team@happytails.test',
        'description' => 'Surgery and emergency care with special experience in birds and exotic pets. Comfortable boarding is available for recovering patients.',
        'working_days' => $monFri, 'open_time' => '11:00', 'close_time' => '20:00',
        'services' => ['Surgery', 'Emergency Care', 'Exotic & Bird Care', 'X-Ray', 'Boarding'],
        'cover' => 'assets/images/clinic-surgery.jpg',
    ],
];
foreach ($clinics as &$c) {
    $c += ['logo' => '', 'status' => 'Active', 'blocked_slots' => [], 'created_at' => date('Y-m-d H:i:s', strtotime('-120 days'))];
    $c['opening_hours'] = clinic_hours_text($c);
}
unset($c);
// Example of a blocked slot: staff meeting at Green Valley in two days
$clinics[0]['blocked_slots'][] = ['block_id' => 1, 'vet_id' => 0, 'date' => date('Y-m-d', strtotime('+2 days')), 'time' => '13:00', 'reason' => 'Staff meeting'];

/* =========================== USERS =================================== */
$ownerHash = password_hash('Owner@123', PASSWORD_DEFAULT);
$vetHash   = password_hash('Vet@123', PASSWORD_DEFAULT);
$adminHash = password_hash('Admin@123', PASSWORD_DEFAULT);

function demo_user(array $u): array
{
    return $u + [
        'clinic_id' => null, 'phone' => '', 'specialization' => '', 'license_no' => '', 'photo' => '',
        'bio' => '', 'working_days' => [], 'address' => '', 'status' => 'active',
        'created_at' => date('Y-m-d H:i:s', strtotime('-100 days')), 'reset_token' => '', 'reset_expires' => '',
    ];
}

$users = [
    // ----- Pet owners -----
    demo_user(['user_id' => 1, 'name' => 'Ayesha Khan', 'email' => 'ayesha@petcarehub.test', 'phone' => '0300-1234567', 'password_hash' => $ownerHash, 'role' => 'owner', 'address' => 'Madina Town, Faisalabad']),
    demo_user(['user_id' => 2, 'name' => 'Bilal Ahmed', 'email' => 'bilal@petcarehub.test', 'phone' => '0321-7654321', 'password_hash' => $ownerHash, 'role' => 'owner', 'address' => 'Model Town, Lahore']),
    demo_user(['user_id' => 3, 'name' => 'Sara Malik', 'email' => 'sara@petcarehub.test', 'phone' => '0333-5558899', 'password_hash' => $ownerHash, 'role' => 'owner', 'address' => 'G-11, Islamabad']),

    // ----- Clinic admins (one per clinic) -----
    demo_user(['user_id' => 4, 'clinic_id' => 1, 'name' => 'Imran Qureshi', 'email' => 'admin.greenvalley@petcarehub.test', 'phone' => '0300-8881111', 'password_hash' => $adminHash, 'role' => 'clinic_admin']),
    demo_user(['user_id' => 5, 'clinic_id' => 2, 'name' => 'Nadia Hassan', 'email' => 'admin.paws@petcarehub.test', 'phone' => '0300-8882222', 'password_hash' => $adminHash, 'role' => 'clinic_admin']),
    demo_user(['user_id' => 6, 'clinic_id' => 3, 'name' => 'Faisal Mehmood', 'email' => 'admin.citycare@petcarehub.test', 'phone' => '0300-8883333', 'password_hash' => $adminHash, 'role' => 'clinic_admin']),
    demo_user(['user_id' => 7, 'clinic_id' => 4, 'name' => 'Zara Ali', 'email' => 'admin.happytails@petcarehub.test', 'phone' => '0300-8884444', 'password_hash' => $adminHash, 'role' => 'clinic_admin']),

    // ----- Veterinarians -----
    demo_user(['user_id' => 8,  'clinic_id' => 1, 'name' => 'Dr. Usman Tariq', 'email' => 'usman@petcarehub.test', 'phone' => '0301-1110001', 'password_hash' => $vetHash, 'role' => 'vet',
        'specialization' => 'Small Animal Medicine', 'license_no' => 'PVMC-10234', 'photo' => 'assets/images/vet-1.jpg', 'working_days' => $all7,
        'bio' => 'Ten years of experience in internal medicine for dogs and cats, with a special interest in preventive care.']),
    demo_user(['user_id' => 9,  'clinic_id' => 1, 'name' => 'Dr. Hina Shah', 'email' => 'hina@petcarehub.test', 'phone' => '0301-1110002', 'password_hash' => $vetHash, 'role' => 'vet',
        'specialization' => 'Surgery', 'license_no' => 'PVMC-11871', 'photo' => 'assets/images/vet-2.jpg', 'working_days' => $monFri,
        'bio' => 'Soft-tissue and orthopaedic surgeon who focuses on safe anaesthesia and quick recovery.']),
    demo_user(['user_id' => 10, 'clinic_id' => 2, 'name' => 'Dr. Fatima Noor', 'email' => 'fatima@petcarehub.test', 'phone' => '0301-1110003', 'password_hash' => $vetHash, 'role' => 'vet',
        'specialization' => 'Feline Medicine', 'license_no' => 'PVMC-12450', 'photo' => 'assets/images/vet-3.jpg', 'working_days' => $monSat,
        'bio' => 'Cat-friendly certified vet who makes clinic visits calm and stress-free for feline patients.']),
    demo_user(['user_id' => 11, 'clinic_id' => 2, 'name' => 'Dr. Ahmed Raza', 'email' => 'ahmed@petcarehub.test', 'phone' => '0301-1110004', 'password_hash' => $vetHash, 'role' => 'vet',
        'specialization' => 'Dermatology', 'license_no' => 'PVMC-13002', 'photo' => 'assets/images/vet-4.jpg', 'working_days' => ['Tue', 'Wed', 'Thu', 'Fri', 'Sat'],
        'bio' => 'Treats skin, ear and allergy problems and builds long-term itch management plans.']),
    demo_user(['user_id' => 12, 'clinic_id' => 3, 'name' => 'Dr. Kamran Javed', 'email' => 'kamran@petcarehub.test', 'phone' => '0301-1110005', 'password_hash' => $vetHash, 'role' => 'vet',
        'specialization' => 'Dentistry', 'license_no' => 'PVMC-09876', 'photo' => 'assets/images/vet-5.jpg', 'working_days' => $monSat,
        'bio' => 'Veterinary dentist experienced with dogs, cats and rabbits, from cleaning to extractions.']),
    demo_user(['user_id' => 13, 'clinic_id' => 4, 'name' => 'Dr. Daniyal Hussain', 'email' => 'daniyal@petcarehub.test', 'phone' => '0301-1110006', 'password_hash' => $vetHash, 'role' => 'vet',
        'specialization' => 'Exotic & Avian Medicine', 'license_no' => 'PVMC-14523', 'photo' => 'assets/images/vet-6.jpg', 'working_days' => $monFri,
        'bio' => 'Cares for parrots, rabbits, turtles and other exotic companions.']),
    demo_user(['user_id' => 14, 'clinic_id' => 4, 'name' => 'Dr. Omar Siddiqui', 'email' => 'omar@petcarehub.test', 'phone' => '0301-1110007', 'password_hash' => $vetHash, 'role' => 'vet',
        'specialization' => 'Emergency & Critical Care', 'license_no' => 'PVMC-15067', 'photo' => 'assets/images/vet-7.jpg', 'working_days' => $monFri,
        'bio' => 'Emergency vet trained in trauma, critical care and post-surgical monitoring.']),
    // A deactivated vet, to show that deactivation works (cannot log in, hidden from booking)
    demo_user(['user_id' => 15, 'clinic_id' => 1, 'name' => 'Dr. Sana Iqbal', 'email' => 'sana@petcarehub.test', 'phone' => '0301-1110008', 'password_hash' => $vetHash, 'role' => 'vet',
        'specialization' => 'General Practice', 'license_no' => 'PVMC-16110', 'working_days' => $monFri, 'status' => 'inactive',
        'bio' => 'Currently on leave.']),
];
$usersById = index_by($users, 'user_id');
$clinicsById = index_by($clinics, 'clinic_id');

/* =========================== PETS ==================================== */
// Copy demo pet photos into uploads/pets (where real uploads are stored)
$petPhotos = ['golden', 'persian', 'german-shepherd', 'parrot', 'beagle', 'kitten', 'orange-cat', 'rabbit', 'corgi', 'german-shepherd-2'];
foreach ($petPhotos as $p) {
    $from = ROOT_PATH . "assets/images/pet-$p.jpg";
    $to   = UPLOAD_PATH . "pets/demo-$p.jpg";
    if (is_file($from)) copy($from, $to);
}
function demo_pet(int $id, int $owner, string $name, string $species, string $breed, string $gender, $age, $weight, string $photo): array
{
    return ['pet_id' => $id, 'owner_id' => $owner, 'name' => $name, 'species' => $species, 'breed' => $breed,
            'age' => $age, 'weight' => $weight, 'gender' => $gender, 'photo' => "uploads/pets/demo-$photo.jpg",
            'status' => 'active', 'created_at' => date('Y-m-d H:i:s', strtotime('-90 days'))];
}
$pets = [
    demo_pet(1, 1, 'Bruno',  'Dog',    'Golden Retriever',        'Male',   3, 29.5, 'golden'),
    demo_pet(2, 1, 'Luna',   'Cat',    'Persian',                 'Female', 2, 4.2,  'persian'),
    demo_pet(3, 1, 'Max',    'Dog',    'German Shepherd',         'Male',   4, 34,   'german-shepherd'),
    demo_pet(4, 1, 'Coco',   'Bird',   'Green-cheeked Conure',    'Female', 1, 0.07, 'parrot'),
    demo_pet(5, 2, 'Rocky',  'Dog',    'Beagle',                  'Male',   5, 11.2, 'beagle'),
    demo_pet(6, 2, 'Mitti',  'Cat',    'Domestic Shorthair',      'Female', 1, 2.1,  'kitten'),
    demo_pet(7, 2, 'Simba',  'Cat',    'Orange Tabby',            'Male',   3, 5,    'orange-cat'),
    demo_pet(8, 3, 'Snowy',  'Rabbit', 'White Rex',               'Female', 2, 1.8,  'rabbit'),
    demo_pet(9, 3, 'Bella',  'Dog',    'Pembroke Welsh Corgi',    'Female', 1, 9.5,  'corgi'),
    demo_pet(10, 3, 'Shadow', 'Dog',   'German Shepherd',         'Male',   6, 36,   'german-shepherd-2'),
];
$petsById = index_by($pets, 'pet_id');

/* =========================== APPOINTMENTS ============================ */
// [clinic, vet, pet, day offset, time, status, reason]
$plan = [
    [1, 8,  1, -60, '10:00', 'Completed', 'Annual vaccination and general check-up'],
    [1, 9,  3, -40, '11:00', 'Completed', 'Limping on the right hind leg'],
    [2, 10, 2, -30, '12:00', 'Completed', 'Not eating well and occasional vomiting'],
    [2, 11, 5, -21, '15:00', 'Completed', 'Itchy skin and hair loss on the back'],
    [3, 12, 8, -14, '10:30', 'Completed', 'Overgrown front teeth, difficulty eating'],
    [4, 13, 4, -10, '12:30', 'Completed', 'Feather plucking'],
    [1, 8,  1, -7,  '17:00', 'Completed', 'Scratching ears and shaking head'],
    [2, 10, 6, -5,  '11:00', 'No-Show',   'First kitten vaccination'],
    [3, 12, 9, -3,  '14:00', 'Cancelled', 'Dental cleaning'],
    [1, 8,  3, -1,  '10:00', 'Completed', 'Follow-up for leg strain'],
    [1, 8,  2, 0,   '16:00', 'Booked',    'Annual vaccination booster'],
    [1, 8,  5, 0,   '18:30', 'Booked',    'General health check before travelling'],
    [1, 8,  1, 1,   '12:00', 'Booked',    'Ear infection re-check'],
    [1, 9,  1, 2,   '11:30', 'Booked',    'Neutering consultation'],
    [2, 10, 7, 3,   '13:00', 'Booked',    'Annual vaccination'],
    [4, 14, 10, 4,  '12:00', 'Booked',    'Post-surgery wound check'],
    [3, 12, 9, 5,   '10:00', 'Booked',    'Dental cleaning (new date)'],
    [1, 8,  3, 6,   '09:30', 'Booked',    'Follow-up X-ray of hind leg'],
    [2, 11, 5, 9,   '15:00', 'Booked',    'Skin follow-up visit'],
];
$appointments = [];
foreach ($plan as $i => [$clinicId, $vetId, $petId, $offset, $time, $status, $reason]) {
    $date = demo_day($offset, $clinicsById[$clinicId], $usersById[$vetId]);
    $created = date('Y-m-d H:i:s', strtotime("$date 10:15 -3 days"));
    $appointments[] = [
        'appointment_id' => $i + 1, 'clinic_id' => $clinicId, 'vet_id' => $vetId, 'pet_id' => $petId,
        'owner_id' => $petsById[$petId]['owner_id'], 'date' => $date, 'time_slot' => $time,
        'reason' => $reason, 'status' => $status, 'reminder_sent' => false,
        'created_at' => min($created, $now), 'updated_at' => min($created, $now),
    ];
}

/* =========================== MEDICAL RECORDS ========================= */
// [appointment id, diagnosis, treatment, prescription, next visit offset from visit (days) or null]
$recordPlan = [
    [1, 'Healthy – routine annual examination', 'DHPP and rabies booster vaccines given. Weight and heart rate normal.', 'No medication required.', 365],
    [2, 'Mild cruciate ligament strain (right hind leg)', 'Rest for 2 weeks, cold compress twice a day, short lead walks only.', 'Carprofen 75 mg – 1 tablet daily with food for 5 days.', 14],
    [3, 'Hairball-related gastritis', 'Hydration check, switched to hairball-control diet, daily brushing advised.', 'Laxatone gel – 1 inch daily for 5 days.', null],
    [4, 'Flea allergy dermatitis', 'Medicated bath given, home and bedding flea treatment explained.', 'Bravecto chewable 250 mg (single dose); Apoquel 5.4 mg once daily for 14 days.', 30],
    [5, 'Dental malocclusion (overgrown incisors)', 'Incisors trimmed under light sedation. Hay-based diet recommended.', 'Meloxicam oral suspension 0.2 ml once daily for 3 days.', 30],
    [6, 'Stress-related feather plucking', 'Cage moved to a calmer room, more foraging toys, 10–12 hours of sleep.', 'Avian multivitamin drops in water for 3 weeks.', 21],
    [7, 'Otitis externa (left ear)', 'Ear canal cleaned, cytology showed yeast overgrowth.', 'Otomax ear drops – 4 drops twice daily for 7 days.', 8],
    [10, 'Ligament strain healing well', 'Gait normal, mild stiffness after rest. Gradually increase exercise.', 'Joint supplement (glucosamine) once daily for 1 month.', 7],
];
$appointmentsById = index_by($appointments, 'appointment_id');
$records = [];
foreach ($recordPlan as $i => [$apptId, $diagnosis, $treatment, $prescription, $nextDays]) {
    $a = $appointmentsById[$apptId];
    $records[] = [
        'record_id' => $i + 1, 'pet_id' => $a['pet_id'], 'appointment_id' => $apptId,
        'clinic_id' => $a['clinic_id'], 'vet_id' => $a['vet_id'], 'visit_date' => $a['date'],
        'diagnosis' => $diagnosis, 'treatment' => $treatment, 'prescription' => $prescription,
        'next_visit' => $nextDays ? date('Y-m-d', strtotime($a['date'] . " +$nextDays days")) : '',
        'notes' => [], 'created_at' => min($a['date'] . ' ' . $a['time_slot'] . ':00', $now),
    ];
}
// Example of a correction note (records are never edited or deleted, BR-06)
$records[0]['notes'][] = [
    'text' => 'Correction: the rabies vaccine batch number is RB-2291 (not RB-2219 as told at the desk).',
    'added_by' => 'Dr. Usman Tariq',
    'created_at' => date('Y-m-d H:i:s', strtotime($records[0]['created_at'] . ' +1 day')),
];

/* =========================== NOTIFICATIONS =========================== */
$notifications = [];
$addNote = function (int $user, string $title, string $msg, string $link, bool $read, string $when) use (&$notifications) {
    $notifications[] = ['notification_id' => count($notifications) + 1, 'user_id' => $user, 'title' => $title,
                        'message' => $msg, 'link' => $link, 'is_read' => $read, 'created_at' => $when];
};
$a11 = $appointmentsById[11];
$a13 = $appointmentsById[13];
$addNote(1, 'Medical record added', 'Dr. Usman Tariq added a medical record for Max (Ligament strain healing well).', 'owner/pet-history.php?id=3', false, date('Y-m-d H:i:s', strtotime('-20 hours')));
$addNote(1, 'Appointment booked', 'Luna is booked with Dr. Usman Tariq on ' . format_date($a11['date']) . ' at ' . format_time($a11['time_slot']) . '.', 'owner/appointments.php', false, date('Y-m-d H:i:s', strtotime('-2 days')));
$addNote(1, 'Appointment booked', 'Bruno is booked with Dr. Usman Tariq on ' . format_date($a13['date']) . ' at ' . format_time($a13['time_slot']) . '.', 'owner/appointments.php', true, date('Y-m-d H:i:s', strtotime('-3 days')));
$addNote(8, 'New appointment assigned', 'Luna (Cat) was booked with you on ' . format_date($a11['date']) . ' at ' . format_time($a11['time_slot']) . '.', 'vet/appointment-details.php?id=11', false, date('Y-m-d H:i:s', strtotime('-2 days')));
$addNote(8, 'New appointment assigned', 'Rocky (Dog) was booked with you on ' . format_date($appointmentsById[12]['date']) . ' at ' . format_time('18:30') . '.', 'vet/appointment-details.php?id=12', false, date('Y-m-d H:i:s', strtotime('-1 day')));
$addNote(3, 'Appointment cancelled', 'Your appointment for Bella on ' . format_date($appointmentsById[9]['date']) . ' was cancelled.', 'owner/appointments.php', true, date('Y-m-d H:i:s', strtotime('-4 days')));
$addNote(2, 'Appointment booked', 'Rocky is booked with Dr. Usman Tariq at Green Valley Veterinary Hospital today at 6:30 PM.', 'owner/appointments.php', false, date('Y-m-d H:i:s', strtotime('-1 day')));
$addNote(4, 'Welcome to PetCare Hub', 'Your clinic is live. Add veterinarians and set your opening hours to start receiving bookings.', 'admin/manage-vets.php', true, date('Y-m-d H:i:s', strtotime('-100 days')));

/* =========================== SAVE ===================================== */
db_save_all('clinics', $clinics);
db_save_all('users', $users);
db_save_all('pets', $pets);
db_save_all('appointments', $appointments);
db_save_all('medical_records', $records);
db_save_all('notifications', $notifications);
file_put_contents(DATA_PATH . 'mail_log.txt', "PetCare Hub e-mail log (development)\n\n");

$summary = sprintf("Demo data created: %d clinics, %d users, %d pets, %d appointments, %d medical records, %d notifications.",
    count($clinics), count($users), count($pets), count($appointments), count($records), count($notifications));

if (PHP_SAPI === 'cli') {
    echo $summary . PHP_EOL;
} else {
    echo '<!DOCTYPE html><meta charset="utf-8"><title>Demo data</title><body style="font-family:sans-serif;padding:40px">' .
         '<h1>Demo data ready</h1><p>' . e($summary) . '</p><p><a href="../login.php">Go to login</a></p></body>';
}
