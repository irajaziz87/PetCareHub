<?php
/* =====================================================================
   pet-form.php — shared pet form + validation for add-pet and edit-pet
   validate_pet_form() reads $_POST and returns [$data, $errors].
   ===================================================================== */

function validate_pet_form(): array
{
    $errors = [];
    $data = [
        'name'    => post('name'),
        'species' => post('species'),
        'breed'   => post('breed'),
        'age'     => post('age'),
        'weight'  => post('weight'),
        'gender'  => post('gender'),
    ];
    if ($data['name'] === '' || mb_strlen($data['name']) > 50)    $errors[] = 'Please enter the pet name (max 50 characters).';
    if (!in_array($data['species'], SPECIES_LIST, true))           $errors[] = 'Please choose the species.';
    if (mb_strlen($data['breed']) > 60)                            $errors[] = 'Breed can be at most 60 characters.';
    if (!is_numeric($data['age']) || $data['age'] < 0 || $data['age'] > 40 || (int) $data['age'] != $data['age']) $errors[] = 'Age must be a whole number of years between 0 and 40.';
    if (!is_numeric($data['weight']) || $data['weight'] <= 0 || $data['weight'] > 200) $errors[] = 'Weight must be a positive number in kg (max 200).';
    if (!in_array($data['gender'], ['Male', 'Female'], true))      $errors[] = 'Please choose the gender.';

    $data['age'] = (int) $data['age'];
    $data['weight'] = round((float) $data['weight'], 2);
    return [$data, $errors];
}

/** Prints the form fields. $pet holds current values (empty for a new pet). */
function pet_form_fields(array $pet): void
{
    $v = fn($k) => e($_POST[$k] ?? ($pet[$k] ?? ''));
    $species = $_POST['species'] ?? ($pet['species'] ?? '');
    $gender  = $_POST['gender'] ?? ($pet['gender'] ?? '');
    ?>
    <div class="upload-row mb-3">
        <img id="petPreview" class="photo-preview" src="<?= e($pet ? pet_photo_url($pet) : url('assets/images/cat-small-pets.jpg')) ?>" alt="Pet photo preview">
        <div class="form-group">
            <label for="photo">Pet photo <span class="hint">(JPG or PNG, max 2 MB – one photo per pet)</span></label>
            <input type="file" id="photo" name="photo" accept="image/jpeg,image/png" data-preview="#petPreview">
        </div>
    </div>
    <div class="form-grid">
        <div class="form-group">
            <label for="name">Pet name <span class="req">*</span></label>
            <input type="text" id="name" name="name" value="<?= $v('name') ?>" maxlength="50" required>
        </div>
        <div class="form-group">
            <label for="species">Species <span class="req">*</span></label>
            <select id="species" name="species" required>
                <option value="">Choose species</option>
                <?php foreach (SPECIES_LIST as $s): ?>
                    <option value="<?= $s ?>" <?= $s === $species ? 'selected' : '' ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="breed">Breed</label>
            <input type="text" id="breed" name="breed" value="<?= $v('breed') ?>" maxlength="60" placeholder="e.g. Golden Retriever">
        </div>
        <div class="form-group">
            <label for="gender">Gender <span class="req">*</span></label>
            <select id="gender" name="gender" required>
                <option value="">Choose gender</option>
                <?php foreach (['Male', 'Female'] as $g): ?>
                    <option value="<?= $g ?>" <?= $g === $gender ? 'selected' : '' ?>><?= $g ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="age">Age (years) <span class="req">*</span></label>
            <input type="number" id="age" name="age" value="<?= $v('age') ?>" min="0" max="40" step="1" required>
        </div>
        <div class="form-group">
            <label for="weight">Weight (kg) <span class="req">*</span></label>
            <input type="number" id="weight" name="weight" value="<?= $v('weight') ?>" min="0.01" max="200" step="0.01" required>
        </div>
    </div>
    <?php
}
