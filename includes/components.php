<?php
/* =====================================================================
   components.php — reusable HTML pieces (cards) used on many pages.
   Each function RETURNS html, so a page can simply: echo clinic_card($c);
   All user-entered text is escaped with e().
   ===================================================================== */

/** Photo of a pet, or a default picture for its species. */
function pet_photo_url(array $pet): string
{
    $defaults = [
        'Dog' => 'assets/images/pet-golden-puppy.jpg', 'Cat' => 'assets/images/pet-kitten.jpg',
        'Bird' => 'assets/images/pet-parrot.jpg', 'Rabbit' => 'assets/images/pet-rabbit.jpg',
    ];
    return image_url($pet['photo'] ?? '', $defaults[$pet['species'] ?? ''] ?? 'assets/images/cat-small-pets.jpg');
}

/** Clinic logo image, or a coloured square with the clinic initials. */
function clinic_logo(array $clinic, string $extraClass = ''): string
{
    if (has_image($clinic['logo'] ?? '')) {
        return '<img class="clinic-logo ' . e($extraClass) . '" src="' . e(image_url($clinic['logo'])) . '" alt="' . e($clinic['name']) . ' logo">';
    }
    return '<span class="clinic-logo clinic-logo-initials ' . e($extraClass) . '" aria-hidden="true">' . e(initials($clinic['name'])) . '</span>';
}

/** Vet photo, or initials in a circle. */
function vet_avatar(array $vet, string $size = ''): string
{
    if (has_image($vet['photo'] ?? '')) {
        return '<img class="avatar ' . e($size) . '" src="' . e(image_url($vet['photo'])) . '" alt="Photo of ' . e($vet['name']) . '">';
    }
    return '<span class="avatar avatar-initials ' . e($size) . '" aria-hidden="true">' . e(initials($vet['name'])) . '</span>';
}

/** Card for the clinic lists (homepage and clinics.php). */
function clinic_card(array $clinic, int $vetCount): string
{
    $link = url('clinic-details.php?id=' . (int) $clinic['clinic_id']);
    ob_start(); ?>
    <article class="card card-hover clinic-card">
        <a class="clinic-card-img" href="<?= e($link) ?>" tabindex="-1">
            <img src="<?= e(image_url($clinic['cover'] ?? '', 'assets/images/clinic-reception.jpg')) ?>" alt="Inside <?= e($clinic['name']) ?>" loading="lazy">
            <span class="badge"><?= icon('map-pin') ?> <?= e($clinic['city']) ?></span>
            <?= clinic_logo($clinic) ?>
        </a>
        <div class="clinic-card-body">
            <h3><a href="<?= e($link) ?>"><?= e($clinic['name']) ?></a></h3>
            <p class="meta"><?= icon('map-pin') ?> <?= e($clinic['address']) ?></p>
            <p class="meta"><?= icon('clock') ?> <?= e(clinic_hours_text($clinic)) ?></p>
            <div class="chips mt-1">
                <?php foreach (array_slice($clinic['services'] ?? [], 0, 3) as $service): ?>
                    <span class="chip"><?= e($service) ?></span>
                <?php endforeach; ?>
            </div>
            <div class="clinic-card-foot">
                <span class="meta mb-0"><?= icon('stethoscope') ?> <?= $vetCount ?> vet<?= $vetCount === 1 ? '' : 's' ?></span>
                <a class="btn btn-soft btn-sm" href="<?= e($link) ?>">View clinic <?= icon('arrow-right') ?></a>
            </div>
        </div>
    </article>
    <?php return ob_get_clean();
}

/** Card for a veterinarian. */
function vet_card(array $vet, ?array $clinic): string
{
    ob_start(); ?>
    <article class="card card-hover vet-card">
        <div class="vet-card-photo">
            <?php if (!empty($vet['photo'])): ?>
                <img src="<?= e(image_url($vet['photo'], 'assets/images/vet-1.jpg')) ?>" alt="Portrait of <?= e($vet['name']) ?>" loading="lazy">
            <?php else: ?>
                <div class="empty-state"><div class="empty-icon"><?= icon('stethoscope') ?></div></div>
            <?php endif; ?>
        </div>
        <div class="vet-card-body">
            <h3><?= e($vet['name']) ?></h3>
            <span class="chip"><?= icon('stethoscope') ?> <?= e($vet['specialization'] ?: 'General Practice') ?></span>
            <?php if ($clinic): ?>
                <p><a href="<?= e(url('clinic-details.php?id=' . (int) $clinic['clinic_id'])) ?>"><?= e($clinic['name']) ?></a> · <?= e($clinic['city']) ?></p>
            <?php endif; ?>
            <p class="small mt-1"><?= icon('calendar') ?> <?= e(days_text($vet['working_days'] ?? [])) ?></p>
        </div>
    </article>
    <?php return ob_get_clean();
}

/** Card for a pet (owner pages). */
function pet_card(array $pet, bool $withActions = true): string
{
    ob_start(); ?>
    <article class="card card-hover pet-card">
        <div class="pet-card-photo">
            <img src="<?= e(pet_photo_url($pet)) ?>" alt="Photo of <?= e($pet['name']) ?>" loading="lazy">
            <span class="badge"><?= e($pet['species']) ?></span>
        </div>
        <div class="pet-card-body">
            <h3><?= e($pet['name']) ?></h3>
            <span class="text-muted small"><?= e($pet['breed'] ?: 'Mixed / unknown breed') ?> · <?= e($pet['gender']) ?></span>
            <div class="pet-facts">
                <div><span>Age</span><strong><?= e($pet['age']) ?> yr</strong></div>
                <div><span>Weight</span><strong><?= e($pet['weight']) ?> kg</strong></div>
                <div><span>Visits</span><strong><?= count(pet_records((int) $pet['pet_id'])) ?></strong></div>
            </div>
            <?php if ($withActions): ?>
                <div class="pet-card-actions">
                    <a class="btn btn-soft btn-sm" href="<?= e(url('owner/pet-history.php?id=' . (int) $pet['pet_id'])) ?>"><?= icon('file') ?> History</a>
                    <a class="btn btn-ghost btn-sm" href="<?= e(url('owner/edit-pet.php?id=' . (int) $pet['pet_id'])) ?>"><?= icon('edit') ?> Edit</a>
                    <a class="btn btn-primary btn-sm" href="<?= e(url('owner/book-appointment.php?pet_id=' . (int) $pet['pet_id'])) ?>"><?= icon('calendar-plus') ?> Book</a>
                </div>
            <?php endif; ?>
        </div>
    </article>
    <?php return ob_get_clean();
}

/** Password input with a show/hide eye button. */
function password_input(string $name, string $label, string $autocomplete = 'current-password', bool $required = true, string $hint = '', int $minLength = 0): string
{
    ob_start(); ?>
    <div class="form-group">
        <label for="<?= e($name) ?>"><?= e($label) ?><?= $required ? ' <span class="req">*</span>' : '' ?></label>
        <div class="password-wrap">
            <input type="password" id="<?= e($name) ?>" name="<?= e($name) ?>" autocomplete="<?= e($autocomplete) ?>" <?= $required ? 'required' : '' ?> <?= $minLength ? 'minlength="' . $minLength . '"' : '' ?>>
            <button type="button" class="password-toggle" data-password-toggle aria-label="Show password"><?= icon('eye') ?></button>
        </div>
        <?php if ($hint): ?><span class="hint"><?= e($hint) ?></span><?php endif; ?>
    </div>
    <?php return ob_get_clean();
}

/**
 * Vet action buttons for one appointment:
 *  Booked (today or earlier)  -> Completed / No-Show (PC-24)
 *  Completed without record   -> Add record (PC-25)
 * $return is the page to come back to after the action.
 */
function vet_actions(array $a, bool $hasRecord, string $return): string
{
    ob_start();
    $canMark = $a['status'] === 'Booked' && $a['date'] <= date('Y-m-d');
    if ($canMark): ?>
        <form method="post" action="<?= e(url('vet/appointment-details.php?id=' . (int) $a['appointment_id'])) ?>" data-confirm="Mark this appointment as Completed?">
            <?= csrf_field() ?><input type="hidden" name="status" value="Completed"><input type="hidden" name="return" value="<?= e($return) ?>">
            <button class="btn btn-primary btn-xs" type="submit"><?= icon('check') ?> Completed</button>
        </form>
        <form method="post" action="<?= e(url('vet/appointment-details.php?id=' . (int) $a['appointment_id'])) ?>" data-confirm="Mark this appointment as No-Show (the owner did not come)?">
            <?= csrf_field() ?><input type="hidden" name="status" value="No-Show"><input type="hidden" name="return" value="<?= e($return) ?>">
            <button class="btn btn-danger btn-xs" type="submit"><?= icon('x') ?> No-Show</button>
        </form>
    <?php endif;
    if ($a['status'] === 'Completed' && !$hasRecord): ?>
        <a class="btn btn-accent btn-xs" href="<?= e(url('vet/add-medical-record.php?appointment_id=' . (int) $a['appointment_id'])) ?>"><?= icon('plus') ?> Add record</a>
    <?php endif; ?>
    <a class="btn btn-ghost btn-xs" href="<?= e(url('vet/appointment-details.php?id=' . (int) $a['appointment_id'])) ?>"><?= icon('eye') ?> Details</a>
    <?php return ob_get_clean();
}

/** One medical record in the timeline, including correction notes. */
function record_card(array $record, bool $showClinic = true): string
{
    $vet    = get_user((int) $record['vet_id']);
    $clinic = get_clinic((int) $record['clinic_id']);
    ob_start(); ?>
    <div class="timeline-item">
        <span class="timeline-dot"></span>
        <article class="card record-card">
            <div class="record-head">
                <div>
                    <h3><?= e($record['diagnosis']) ?></h3>
                    <span class="text-muted small">
                        <?= icon('calendar') ?> <?= e(format_date($record['visit_date'])) ?>
                        · <?= icon('stethoscope') ?> <?= e($vet['name'] ?? 'Veterinarian') ?>
                        <?php if ($showClinic && $clinic): ?> · <?= icon('building') ?> <?= e($clinic['name']) ?><?php endif; ?>
                    </span>
                </div>
                <?php if (!empty($record['next_visit'])): ?>
                    <span class="badge badge-accent"><?= icon('calendar') ?> Next visit: <?= e(format_date($record['next_visit'])) ?></span>
                <?php endif; ?>
            </div>
            <div class="record-grid">
                <div class="record-field"><span><?= icon('activity') ?> Diagnosis</span><p><?= e($record['diagnosis']) ?></p></div>
                <div class="record-field"><span><?= icon('stethoscope') ?> Treatment</span><p><?= e($record['treatment'] ?: '—') ?></p></div>
                <div class="record-field"><span><?= icon('pill') ?> Prescription</span><p><?= e($record['prescription'] ?: '—') ?></p></div>
            </div>
            <?php if (!empty($record['notes'])): ?>
                <div class="record-notes">
                    <strong class="small">Correction / follow-up notes</strong>
                    <?php foreach ($record['notes'] as $note): ?>
                        <div class="record-note"><?= e($note['text']) ?><small>Added by <?= e($note['added_by']) ?> on <?= e(date('d M Y, g:i A', strtotime($note['created_at']))) ?></small></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </article>
    </div>
    <?php return ob_get_clean();
}
