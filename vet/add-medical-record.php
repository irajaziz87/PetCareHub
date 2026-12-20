<?php
/* =====================================================================
   vet/add-medical-record.php — UC-8 Add Medical Record (PC-25, PC-27)
   BR-05: only for a Completed appointment, only by its own vet.
   BR-06: records are never edited or deleted. If a record already
          exists, the vet can only ADD a correction note to it.
   ===================================================================== */
require_once __DIR__ . '/../includes/init.php';
$user = require_role('vet');

$appt = get_appointment((int) (get_param('appointment_id') ?: post('appointment_id')));
if (!$appt) not_found('This appointment does not exist.');
if ((int) $appt['vet_id'] !== (int) $user['user_id'] || (int) $appt['clinic_id'] !== (int) $user['clinic_id']) {
    access_denied('You can only add records to your own appointments.');
}
if ($appt['status'] !== 'Completed') {
    flash('error', 'A medical record can only be added after the appointment is marked as Completed.');
    redirect('vet/appointment-details.php?id=' . (int) $appt['appointment_id']);
}

$pet = get_pet((int) $appt['pet_id']);
$existing = db_where('medical_records', ['appointment_id' => $appt['appointment_id']])[0] ?? null;
$errors = [];
$invalid = [];   // names of fields to highlight (UC-8 alternative flow 2a)

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if ($existing) {
        // ----- Add a correction note to the existing record -----
        $note = post('note');
        if ($note === '' || mb_strlen($note) > 1000) {
            $errors[] = 'Please write the correction note (max 1000 characters).';
            $invalid[] = 'note';
        } else {
            $notes = $existing['notes'] ?? [];
            $notes[] = ['text' => $note, 'added_by' => $user['name'], 'created_at' => now_string()];
            db_update('medical_records', 'record_id', $existing['record_id'], ['notes' => $notes]);
            notify((int) $appt['owner_id'], 'Medical record updated', "{$user['name']} added a note to {$pet['name']}'s record of " . format_date($existing['visit_date']) . '.', 'owner/pet-history.php?id=' . (int) $pet['pet_id']);
            flash('success', 'The correction note was added. The original record is kept unchanged.');
            redirect('vet/appointment-details.php?id=' . (int) $appt['appointment_id']);
        }
    } else {
        // ----- Create the record -----
        $data = [
            'diagnosis'    => post('diagnosis'),
            'treatment'    => post('treatment'),
            'prescription' => post('prescription'),
            'next_visit'   => post('next_visit'),
        ];
        if ($data['diagnosis'] === '')  { $errors[] = 'Diagnosis is required.'; $invalid[] = 'diagnosis'; }
        foreach (['diagnosis' => 500, 'treatment' => 1000, 'prescription' => 1000] as $f => $max) {
            if (mb_strlen($data[$f]) > $max) { $errors[] = ucfirst($f) . " can be at most $max characters."; $invalid[] = $f; }
        }
        if ($data['next_visit'] !== '' && (!is_valid_date($data['next_visit']) || $data['next_visit'] <= $appt['date'])) {
            $errors[] = 'The next visit date must be after the visit date.';
            $invalid[] = 'next_visit';
        }

        if (!$errors) {
            // Lock + check again so the same appointment never gets two records
            [$handle, $rows] = db_lock('medical_records');
            foreach ($rows as $r) {
                if ((int) $r['appointment_id'] === (int) $appt['appointment_id']) {
                    db_release($handle);
                    flash('info', 'A record for this appointment already exists.');
                    redirect('vet/add-medical-record.php?appointment_id=' . (int) $appt['appointment_id']);
                }
            }
            $rows[] = $data + [
                'record_id'      => db_next_id($rows, 'record_id'),
                'pet_id'         => (int) $appt['pet_id'],
                'appointment_id' => (int) $appt['appointment_id'],
                'clinic_id'      => (int) $appt['clinic_id'],
                'vet_id'         => (int) $user['user_id'],
                'visit_date'     => $appt['date'],
                'notes'          => [],
                'created_at'     => now_string(),
            ];
            db_commit($handle, $rows);
            notify((int) $appt['owner_id'], 'Medical record added', "{$user['name']} added a medical record for {$pet['name']} ({$data['diagnosis']}).", 'owner/pet-history.php?id=' . (int) $pet['pet_id']);
            flash('success', 'Medical record saved. It now appears in the pet\'s history for the owner.');
            redirect('vet/appointment-details.php?id=' . (int) $appt['appointment_id']);
        }
    }
}

$fieldClass = fn($f) => in_array($f, $invalid, true) ? 'form-group field-error' : 'form-group';

$pageTitle = $existing ? 'Add correction note' : 'Add medical record';
$layout = 'dashboard';
$activePage = 'vet/schedule.php';
require __DIR__ . '/../includes/header.php';
?>

<a class="back-link" href="<?= url('vet/appointment-details.php?id=' . (int) $appt['appointment_id']) ?>"><?= icon('arrow-left') ?> Back to appointment</a>
<div class="page-head">
    <div>
        <h1><?= $existing ? 'Add a correction note' : 'Add medical record' ?></h1>
        <p><?= e($pet['name']) ?> (<?= e($pet['species']) ?>, <?= e($pet['breed']) ?>) · Visit on <?= e(format_date($appt['date'])) ?> · <?= e($appt['reason']) ?></p>
    </div>
</div>

<div class="dash-grid">
    <div class="card">
        <?php show_errors($errors); ?>
        <?php if ($existing): ?>
            <?= alert_box('info', 'A medical record already exists for this visit. Records can never be edited or deleted (BR-06) – add a note to correct or extend it.') ?>
            <div class="timeline mb-3"><?= record_card($existing, false) ?></div>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="appointment_id" value="<?= (int) $appt['appointment_id'] ?>">
                <div class="<?= $fieldClass('note') ?>">
                    <label for="note">Correction / follow-up note <span class="req">*</span></label>
                    <textarea id="note" name="note" maxlength="1000" required><?= old('note') ?></textarea>
                </div>
                <div class="form-actions"><button class="btn btn-primary" type="submit"><?= icon('plus') ?> Add note</button></div>
            </form>
        <?php else: ?>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="appointment_id" value="<?= (int) $appt['appointment_id'] ?>">
                <div class="form-group">
                    <label for="visit_date">Visit date</label>
                    <input type="date" id="visit_date" value="<?= e($appt['date']) ?>" readonly>
                </div>
                <div class="<?= $fieldClass('diagnosis') ?>">
                    <label for="diagnosis">Diagnosis <span class="req">*</span></label>
                    <input type="text" id="diagnosis" name="diagnosis" value="<?= old('diagnosis') ?>" maxlength="500" required>
                </div>
                <div class="<?= $fieldClass('treatment') ?>">
                    <label for="treatment">Treatment</label>
                    <textarea id="treatment" name="treatment" maxlength="1000"><?= old('treatment') ?></textarea>
                </div>
                <div class="<?= $fieldClass('prescription') ?>">
                    <label for="prescription">Prescription</label>
                    <textarea id="prescription" name="prescription" maxlength="1000" placeholder="Medicine, dose and duration"><?= old('prescription') ?></textarea>
                </div>
                <div class="<?= $fieldClass('next_visit') ?>" style="max-width:280px">
                    <label for="next_visit">Next visit date</label>
                    <input type="date" id="next_visit" name="next_visit" value="<?= old('next_visit') ?>" min="<?= e(date('Y-m-d', strtotime($appt['date'] . ' +1 day'))) ?>">
                </div>
                <div class="form-actions">
                    <button class="btn btn-primary" type="submit"><?= icon('check') ?> Save record</button>
                    <span class="hint"><?= icon('lock') ?> Saved records cannot be deleted.</span>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <aside class="card">
        <img class="pet-profile-photo" src="<?= e(pet_photo_url($pet)) ?>" alt="Photo of <?= e($pet['name']) ?>">
        <dl class="info-list">
            <div><dt>Patient</dt><dd><?= e($pet['name']) ?></dd></div>
            <div><dt>Age / weight</dt><dd><?= e($pet['age']) ?> yr · <?= e($pet['weight']) ?> kg</dd></div>
            <div><dt>Status</dt><dd><?= status_badge($appt['status']) ?></dd></div>
        </dl>
    </aside>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
