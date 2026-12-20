/* =====================================================================
   main.js — small, plain JavaScript enhancements (no libraries)
   1. Mobile menu & dashboard sidebar
   2. Closing alert messages
   3. Show / hide password
   4. Confirmation before important actions
   5. Photo preview + 2 MB check before upload
   6. Demo account quick-fill on the login page
   7. Print buttons
   8. Highlight invalid form fields
   9. Appointment booking: load free slots with fetch() (SRS 7.2)
   ===================================================================== */
document.addEventListener('DOMContentLoaded', function () {

    /* ---------- 1. Mobile menu & sidebar ---------- */
    var navToggle = document.querySelector('[data-toggle-nav]');
    var nav = document.getElementById('mainNav');
    if (navToggle && nav) {
        navToggle.addEventListener('click', function () {
            var open = nav.classList.toggle('open');
            navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    var sidebar = document.getElementById('sidebar');
    var backdrop = document.querySelector('.sidebar-backdrop');
    document.querySelectorAll('[data-toggle-sidebar]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!sidebar) return;
            sidebar.classList.toggle('open');
            if (backdrop) backdrop.classList.toggle('open');
        });
    });

    /* ---------- 2. Close alert boxes ---------- */
    document.querySelectorAll('.alert-close').forEach(function (btn) {
        btn.addEventListener('click', function () {
            btn.closest('.alert').remove();
        });
    });

    /* ---------- 3. Show / hide password ---------- */
    document.querySelectorAll('[data-password-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = btn.parentElement.querySelector('input');
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            btn.classList.toggle('showing', show);
        });
    });

    /* ---------- 4. Ask before important actions ---------- */
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });

    /* ---------- 5. Photo preview and size check ---------- */
    document.querySelectorAll('input[type=file][data-preview]').forEach(function (input) {
        input.addEventListener('change', function () {
            var file = input.files[0];
            if (!file) return;
            if (file.size > 2 * 1024 * 1024) {
                alert('This photo is larger than 2 MB. Please choose a smaller image.');
                input.value = '';
                return;
            }
            if (!/^image\/(jpeg|png)$/.test(file.type)) {
                alert('Only JPG and PNG images are allowed.');
                input.value = '';
                return;
            }
            var img = document.querySelector(input.getAttribute('data-preview'));
            if (img) {
                img.src = URL.createObjectURL(file);
            }
        });
    });

    /* ---------- 6. Demo accounts: fill the login form ---------- */
    document.querySelectorAll('.demo-fill').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('email').value = btn.getAttribute('data-email');
            document.getElementById('password').value = btn.getAttribute('data-password');
            document.getElementById('password').focus();
        });
    });

    /* ---------- 7. Print buttons (reports) ---------- */
    document.querySelectorAll('[data-print]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            window.print();
        });
    });

    /* ---------- 8. Highlight empty required fields ---------- */
    document.querySelectorAll('input, select, textarea').forEach(function (field) {
        field.addEventListener('invalid', function () {
            field.classList.add('is-invalid');
        });
        field.addEventListener('input', function () {
            field.classList.remove('is-invalid');
        });
    });

    /* ---------- Auto-submit filter dropdowns ---------- */
    document.querySelectorAll('[data-autosubmit]').forEach(function (select) {
        select.addEventListener('change', function () {
            select.form.submit();
        });
    });

    /* ---------- 9. Booking page ---------- */
    var bookingForm = document.getElementById('bookingForm');
    if (bookingForm) {
        setupBooking(bookingForm);
    }
});

/* =====================================================================
   Appointment booking
   - Changing the clinic shows only that clinic's vets.
   - Changing vet or date asks the server (api/slots.php) for the slots.
   - The server checks the slot AGAIN when the form is submitted,
     so this script only makes the page friendlier (it is not security).
   ===================================================================== */
function setupBooking(form) {
    var clinicSelect = document.getElementById('clinic_id');
    var vetSelect    = document.getElementById('vet_id');
    var petSelect    = document.getElementById('pet_id');
    var dateInput    = document.getElementById('date');
    var slotGrid     = document.getElementById('slotGrid');
    var slotStatus   = document.getElementById('slotStatus');
    var apiUrl       = form.getAttribute('data-slots-url');
    var ignoreId     = form.getAttribute('data-ignore') || '0';
    var preselected  = form.getAttribute('data-selected-time') || '';
    var vets         = JSON.parse(document.getElementById('vetData').textContent);

    // Show only the vets of the chosen clinic
    function fillVets() {
        if (!clinicSelect || clinicSelect.tagName !== 'SELECT') return;
        var clinicId = clinicSelect.value;
        var current  = vetSelect.value;
        vetSelect.innerHTML = '<option value="">Choose a veterinarian</option>';
        vets.forEach(function (vet) {
            if (String(vet.clinic_id) === clinicId) {
                var option = document.createElement('option');
                option.value = vet.id;
                option.textContent = vet.name + ' – ' + vet.specialization;
                if (String(vet.id) === current) option.selected = true;
                vetSelect.appendChild(option);
            }
        });
        vetSelect.disabled = clinicId === '';
    }

    function showStatus(text) {
        slotGrid.innerHTML = '';
        slotStatus.textContent = text;
        slotStatus.hidden = false;
    }

    // Ask the server for the slots of the chosen vet and date
    function loadSlots() {
        var clinicId = clinicSelect.value;
        var vetId = vetSelect.value;
        var date = dateInput.value;
        if (!clinicId || !vetId || !date) {
            showStatus('Choose a clinic, a veterinarian and a date to see the free time slots.');
            updateSummary();
            return;
        }
        showStatus('Loading available slots…');

        var query = '?clinic_id=' + encodeURIComponent(clinicId) +
                    '&vet_id=' + encodeURIComponent(vetId) +
                    '&date=' + encodeURIComponent(date) +
                    '&ignore=' + encodeURIComponent(ignoreId);

        fetch(apiUrl + query, { credentials: 'same-origin' })
            .then(function (response) { return response.json(); })
            .then(function (data) {
                if (data.error) {
                    showStatus(data.error);
                    return;
                }
                slotGrid.innerHTML = '';
                data.slots.forEach(function (slot) {
                    var label = document.createElement('label');
                    label.className = 'slot';
                    var input = document.createElement('input');
                    input.type = 'radio';
                    input.name = 'time_slot';
                    input.value = slot.time;
                    input.required = true;
                    input.disabled = slot.status !== 'free';
                    if (slot.time === preselected && slot.status === 'free') input.checked = true;
                    var span = document.createElement('span');
                    span.textContent = slot.label;
                    span.title = slot.status === 'free' ? 'Available' : 'Not available (' + slot.status + ')';
                    label.appendChild(input);
                    label.appendChild(span);
                    slotGrid.appendChild(label);
                });
                if (data.message) {
                    slotStatus.textContent = data.message;
                    slotStatus.hidden = false;
                } else {
                    slotStatus.hidden = true;
                }
                updateSummary();
            })
            .catch(function () {
                showStatus('Could not load slots. Please check your connection and try again.');
            });
    }

    // Live summary box on the right side
    function selectedText(select) {
        if (!select) return '—';
        if (select.tagName !== 'SELECT') return select.getAttribute('data-label') || '—';
        var option = select.options[select.selectedIndex];
        return option && option.value ? option.textContent : '—';
    }
    function updateSummary() {
        var set = function (id, text) { var el = document.getElementById(id); if (el) el.textContent = text; };
        set('sumClinic', selectedText(clinicSelect));
        set('sumVet', selectedText(vetSelect));
        set('sumPet', selectedText(petSelect));
        set('sumDate', dateInput.value ? new Date(dateInput.value + 'T00:00:00').toDateString() : '—');
        var checked = form.querySelector('input[name=time_slot]:checked');
        set('sumTime', checked ? checked.nextElementSibling.textContent : '—');
    }

    if (clinicSelect && clinicSelect.tagName === 'SELECT') {
        clinicSelect.addEventListener('change', function () { fillVets(); loadSlots(); });
        fillVets();
    }
    if (vetSelect.tagName === 'SELECT') vetSelect.addEventListener('change', loadSlots);
    dateInput.addEventListener('change', loadSlots);
    if (petSelect) petSelect.addEventListener('change', updateSummary);
    slotGrid.addEventListener('change', updateSummary);

    form.addEventListener('submit', function (event) {
        if (!form.querySelector('input[name=time_slot]:checked')) {
            event.preventDefault();
            slotStatus.hidden = false;
            slotStatus.textContent = 'Please select a free time slot.';
            slotStatus.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });

    loadSlots();
}
