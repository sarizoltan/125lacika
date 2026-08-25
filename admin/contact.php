<?php
$pageTitle = 'Kapcsolati adatok';
require_once __DIR__ . '/layout/header.php';

// ── MENTÉS ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::verifyCsrf($_POST['csrf_token'] ?? '');

    $fields = [
        'contact_company_name',
        'contact_tagline',
        'contact_address_country',
        'contact_address_zip',
        'contact_address_city',
        'contact_address_street',
        'contact_phone_primary',
        'contact_phone_secondary',
        'contact_email_primary',
        'contact_email_secondary',
        'contact_tax_number',
        'contact_company_number',
        'contact_bank_name',
        'contact_bank_account',
        'contact_open_hours',
        'contact_map_embed',
        'contact_map_lat',
        'contact_map_lng',
        'contact_facebook',
        'contact_instagram',
        'contact_youtube',
        'contact_linkedin',
        'contact_tiktok',
        'contact_twitter',
        'contact_whatsapp',
        'contact_extra_info',
    ];

    foreach ($fields as $field) {
        setSetting($field, trim($_POST[$field] ?? ''));
    }

    setFlash('success', 'Kapcsolati adatok mentve.');
    redirect(ADMIN_URL . '/contact.php');
}

// Beállítások betöltése
$s = [];
$keys = [
    'contact_company_name', 'contact_tagline',
    'contact_address_country', 'contact_address_zip',
    'contact_address_city', 'contact_address_street',
    'contact_phone_primary', 'contact_phone_secondary',
    'contact_email_primary', 'contact_email_secondary',
    'contact_tax_number', 'contact_company_number',
    'contact_bank_name', 'contact_bank_account',
    'contact_open_hours', 'contact_map_embed',
    'contact_map_lat', 'contact_map_lng',
    'contact_facebook', 'contact_instagram',
    'contact_youtube', 'contact_linkedin',
    'contact_tiktok', 'contact_twitter',
    'contact_whatsapp', 'contact_extra_info',
];
foreach ($keys as $key) {
    $s[$key] = getSetting($key);
}
?>

<div class="page-header">
    <h2>Kapcsolati adatok</h2>
    <button form="contactForm" type="submit" class="btn btn-primary">💾 Mentés</button>
</div>

<form method="POST" id="contactForm">
    <?= csrfField() ?>

    <div class="contact-layout">

        <!-- BAL OSZLOP -->
        <div class="contact-main">

            <!-- Cég alapadatok -->
            <div class="meta-box">
                <div class="meta-box-header"><h4>🏢 Cég / Vállalkozás adatai</h4></div>
                <div class="meta-box-body">
                    <div class="form-group">
                        <label>Cégnév / Vállalkozás neve</label>
                        <input type="text" name="contact_company_name"
                               value="<?= e($s['contact_company_name']) ?>"
                               placeholder="Pl.: Weboldal Kft.">
                    </div>
                    <div class="form-group">
                        <label>Szlogen / Tagline</label>
                        <input type="text" name="contact_tagline"
                               value="<?= e($s['contact_tagline']) ?>"
                               placeholder="Pl.: Megbízható webfejlesztés">
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                        <div class="form-group">
                            <label>Adószám</label>
                            <input type="text" name="contact_tax_number"
                                   value="<?= e($s['contact_tax_number']) ?>"
                                   placeholder="12345678-1-42">
                        </div>
                        <div class="form-group">
                            <label>Cégjegyzékszám</label>
                            <input type="text" name="contact_company_number"
                                   value="<?= e($s['contact_company_number']) ?>"
                                   placeholder="01-09-123456">
                        </div>
                        <div class="form-group">
                            <label>Bank neve</label>
                            <input type="text" name="contact_bank_name"
                                   value="<?= e($s['contact_bank_name']) ?>"
                                   placeholder="OTP Bank">
                        </div>
                        <div class="form-group">
                            <label>Bankszámlaszám</label>
                            <input type="text" name="contact_bank_account"
                                   value="<?= e($s['contact_bank_account']) ?>"
                                   placeholder="11111111-22222222-33333333">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Cím -->
            <div class="meta-box">
                <div class="meta-box-header"><h4>📍 Cím</h4></div>
                <div class="meta-box-body">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                        <div class="form-group">
                            <label>Ország</label>
                            <input type="text" name="contact_address_country"
                                   value="<?= e($s['contact_address_country'] ?: 'Magyarország') ?>"
                                   placeholder="Magyarország">
                        </div>
                        <div class="form-group">
                            <label>Irányítószám</label>
                            <input type="text" name="contact_address_zip"
                                   value="<?= e($s['contact_address_zip']) ?>"
                                   placeholder="1234">
                        </div>
                        <div class="form-group">
                            <label>Város</label>
                            <input type="text" name="contact_address_city"
                                   value="<?= e($s['contact_address_city']) ?>"
                                   placeholder="Budapest">
                        </div>
                        <div class="form-group">
                            <label>Utca, házszám</label>
                            <input type="text" name="contact_address_street"
                                   value="<?= e($s['contact_address_street']) ?>"
                                   placeholder="Fő utca 1.">
                        </div>
                    </div>
                    <!-- Térkép koordináták -->
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                        <div class="form-group">
                            <label>GPS – Szélesség (lat)</label>
                            <input type="text" name="contact_map_lat"
                                   value="<?= e($s['contact_map_lat']) ?>"
                                   placeholder="47.497913">
                        </div>
                        <div class="form-group">
                            <label>GPS – Hosszúság (lng)</label>
                            <input type="text" name="contact_map_lng"
                                   value="<?= e($s['contact_map_lng']) ?>"
                                   placeholder="19.040236">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Google Maps beágyazó kód (iframe)</label>
                        <textarea name="contact_map_embed" rows="3"
                                  placeholder='<iframe src="https://www.google.com/maps/embed?...">'><?= e($s['contact_map_embed']) ?></textarea>
                        <p class="help-text">Google Maps → Megosztás → Térkép beágyazása → HTML másolása</p>
                    </div>
                    <?php if ($s['contact_map_embed']): ?>
                        <div class="map-preview">
                            <?= $s['contact_map_embed'] ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Elérhetőségek -->
            <div class="meta-box">
                <div class="meta-box-header"><h4>📞 Elérhetőségek</h4></div>
                <div class="meta-box-body">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                        <div class="form-group">
                            <label>Elsődleges telefonszám</label>
                            <div class="input-icon-wrap">
                                <span class="input-icon">📞</span>
                                <input type="text" name="contact_phone_primary"
                                       value="<?= e($s['contact_phone_primary']) ?>"
                                       placeholder="+36 1 234 5678">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Másodlagos telefonszám</label>
                            <div class="input-icon-wrap">
                                <span class="input-icon">📞</span>
                                <input type="text" name="contact_phone_secondary"
                                       value="<?= e($s['contact_phone_secondary']) ?>"
                                       placeholder="+36 30 123 4567">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Elsődleges e-mail</label>
                            <div class="input-icon-wrap">
                                <span class="input-icon">✉️</span>
                                <input type="email" name="contact_email_primary"
                                       value="<?= e($s['contact_email_primary']) ?>"
                                       placeholder="info@weboldal.hu">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Másodlagos e-mail</label>
                            <div class="input-icon-wrap">
                                <span class="input-icon">✉️</span>
                                <input type="email" name="contact_email_secondary"
                                       value="<?= e($s['contact_email_secondary']) ?>"
                                       placeholder="support@weboldal.hu">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>WhatsApp szám</label>
                            <div class="input-icon-wrap">
                                <span class="input-icon">💬</span>
                                <input type="text" name="contact_whatsapp"
                                       value="<?= e($s['contact_whatsapp']) ?>"
                                       placeholder="+36301234567">
                            </div>
                            <p class="help-text">Nemzetközi formátum, szóköz nélkül</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Nyitvatartás -->
            <div class="meta-box">
                <div class="meta-box-header"><h4>🕐 Nyitvatartás</h4></div>
                <div class="meta-box-body">
                    <div class="open-hours-grid" id="openHoursGrid">
                        <!-- JS tölti be -->
                    </div>
                    <textarea name="contact_open_hours" id="openHoursRaw"
                              style="display:none;"><?= e($s['contact_open_hours']) ?></textarea>
                    <p class="help-text" style="margin-top:8px;">
                        A nyitvatartás automatikusan JSON formátumban tárolódik.
                    </p>
                </div>
            </div>

            <!-- Extra információk -->
            <div class="meta-box">
                <div class="meta-box-header"><h4>ℹ️ Extra információk</h4></div>
                <div class="meta-box-body">
                    <div class="form-group">
                        <textarea name="contact_extra_info" rows="4"
                                  placeholder="Egyéb fontos tudnivalók, megjegyzések..."><?= e($s['contact_extra_info']) ?></textarea>
                    </div>
                </div>
            </div>

        </div>

        <!-- JOBB OSZLOP -->
        <div class="contact-sidebar">

            <!-- Közösségi média -->
            <div class="meta-box">
                <div class="meta-box-header"><h4>📱 Közösségi média</h4></div>
                <div class="meta-box-body">

                    <div class="form-group">
                        <label class="social-label facebook">Facebook</label>
                        <input type="url" name="contact_facebook"
                               value="<?= e($s['contact_facebook']) ?>"
                               placeholder="https://facebook.com/...">
                    </div>
                    <div class="form-group">
                        <label class="social-label instagram">Instagram</label>
                        <input type="url" name="contact_instagram"
                               value="<?= e($s['contact_instagram']) ?>"
                               placeholder="https://instagram.com/...">
                    </div>
                    <div class="form-group">
                        <label class="social-label youtube">YouTube</label>
                        <input type="url" name="contact_youtube"
                               value="<?= e($s['contact_youtube']) ?>"
                               placeholder="https://youtube.com/...">
                    </div>
                    <div class="form-group">
                        <label class="social-label linkedin">LinkedIn</label>
                        <input type="url" name="contact_linkedin"
                               value="<?= e($s['contact_linkedin']) ?>"
                               placeholder="https://linkedin.com/...">
                    </div>
                    <div class="form-group">
                        <label class="social-label tiktok">TikTok</label>
                        <input type="url" name="contact_tiktok"
                               value="<?= e($s['contact_tiktok']) ?>"
                               placeholder="https://tiktok.com/...">
                    </div>
                    <div class="form-group">
                        <label class="social-label twitter">X (Twitter)</label>
                        <input type="url" name="contact_twitter"
                               value="<?= e($s['contact_twitter']) ?>"
                               placeholder="https://x.com/...">
                    </div>

                    <!-- Előnézet -->
                    <div class="social-preview" id="socialPreview"></div>
                </div>
            </div>

            <!-- Gyors előnézet -->
            <div class="meta-box">
                <div class="meta-box-header"><h4>👁️ Előnézet</h4></div>
                <div class="meta-box-body">
                    <div class="contact-preview-card" id="contactPreviewCard">
                        <div class="preview-company" id="previewCompany">—</div>
                        <div class="preview-address" id="previewAddress">—</div>
                        <div class="preview-phone"   id="previewPhone">—</div>
                        <div class="preview-email"   id="previewEmail">—</div>
                    </div>
                </div>
            </div>

        </div>
    </div>

</form>

<script>
// ── Nyitvatartás szerkesztő ───────────────────────────────
const days = [
    { key: 'mon', label: 'Hétfő' },
    { key: 'tue', label: 'Kedd' },
    { key: 'wed', label: 'Szerda' },
    { key: 'thu', label: 'Csütörtök' },
    { key: 'fri', label: 'Péntek' },
    { key: 'sat', label: 'Szombat' },
    { key: 'sun', label: 'Vasárnap' },
];

const defaultHours = {
    mon: { open: true,  from: '08:00', to: '17:00' },
    tue: { open: true,  from: '08:00', to: '17:00' },
    wed: { open: true,  from: '08:00', to: '17:00' },
    thu: { open: true,  from: '08:00', to: '17:00' },
    fri: { open: true,  from: '08:00', to: '15:00' },
    sat: { open: false, from: '',      to: ''       },
    sun: { open: false, from: '',      to: ''       },
};

let hoursData = defaultHours;
const rawVal  = document.getElementById('openHoursRaw').value.trim();
if (rawVal) {
    try { hoursData = JSON.parse(rawVal); } catch(e) {}
}

function renderHours() {
    const grid = document.getElementById('openHoursGrid');
    grid.innerHTML = '';

    days.forEach(day => {
        const d   = hoursData[day.key] || { open: false, from: '', to: '' };
        const row = document.createElement('div');
        row.className = 'hours-row';
        row.innerHTML = `
            <div class="hours-day">
                <label class="checkbox-label">
                    <input type="checkbox" class="hours-open" data-day="${day.key}"
                           ${d.open ? 'checked' : ''}>
                    ${day.label}
                </label>
            </div>
            <div class="hours-time ${!d.open ? 'disabled' : ''}">
                <input type="time" class="hours-from" data-day="${day.key}"
                       value="${d.from || ''}" ${!d.open ? 'disabled' : ''}>
                <span>–</span>
                <input type="time" class="hours-to" data-day="${day.key}"
                       value="${d.to || ''}" ${!d.open ? 'disabled' : ''}>
            </div>
            <div class="hours-closed ${d.open ? 'hidden' : ''}">Zárva</div>
        `;
        grid.appendChild(row);
    });

    // Checkbox események
    grid.querySelectorAll('.hours-open').forEach(cb => {
        cb.addEventListener('change', function() {
            const day  = this.dataset.day;
            const open = this.checked;
            hoursData[day].open = open;

            const row    = this.closest('.hours-row');
            const time   = row.querySelector('.hours-time');
            const closed = row.querySelector('.hours-closed');
            const inputs = row.querySelectorAll('input[type=time]');

            time.classList.toggle('disabled', !open);
            closed.classList.toggle('hidden', open);
            inputs.forEach(i => i.disabled = !open);

            saveHours();
        });
    });

    grid.querySelectorAll('.hours-from, .hours-to').forEach(input => {
        input.addEventListener('change', function() {
            const day  = this.dataset.day;
            const type = this.classList.contains('hours-from') ? 'from' : 'to';
            hoursData[day][type] = this.value;
            saveHours();
        });
    });
}

function saveHours() {
    document.getElementById('openHoursRaw').value = JSON.stringify(hoursData);
}

renderHours();
saveHours();

// ── Élő előnézet ─────────────────────────────────────────
function updatePreview() {
    const company = document.querySelector('[name=contact_company_name]').value;
    const zip     = document.querySelector('[name=contact_address_zip]').value;
    const city    = document.querySelector('[name=contact_address_city]').value;
    const street  = document.querySelector('[name=contact_address_street]').value;
    const phone   = document.querySelector('[name=contact_phone_primary]').value;
    const email   = document.querySelector('[name=contact_email_primary]').value;

    document.getElementById('previewCompany').textContent = company || '—';
    document.getElementById('previewAddress').textContent =
        [zip, city, street].filter(Boolean).join(', ') || '—';
    document.getElementById('previewPhone').textContent  = phone || '—';
    document.getElementById('previewEmail').textContent  = email || '—';
}

document.querySelectorAll('#contactForm input, #contactForm textarea').forEach(el => {
    el.addEventListener('input', updatePreview);
});
updatePreview();

// ── Közösségi média előnézet ──────────────────────────────
const socialIcons = {
    contact_facebook:  { icon: '📘', label: 'Facebook'  },
    contact_instagram: { icon: '📸', label: 'Instagram' },
    contact_youtube:   { icon: '▶️',  label: 'YouTube'   },
    contact_linkedin:  { icon: '💼', label: 'LinkedIn'  },
    contact_tiktok:    { icon: '🎵', label: 'TikTok'    },
    contact_twitter:   { icon: '🐦', label: 'X'         },
};

function updateSocialPreview() {
    const preview = document.getElementById('socialPreview');
    preview.innerHTML = '';
    Object.entries(socialIcons).forEach(([name, info]) => {
        const val = document.querySelector(`[name=${name}]`)?.value;
        if (val) {
            const a = document.createElement('a');
            a.href   = val;
            a.target = '_blank';
            a.className = 'social-preview-item';
            a.innerHTML = `${info.icon} ${info.label}`;
            preview.appendChild(a);
        }
    });
}

document.querySelectorAll('[name^=contact_facebook],[name^=contact_instagram],[name^=contact_youtube],[name^=contact_linkedin],[name^=contact_tiktok],[name^=contact_twitter]')
    .forEach(el => el.addEventListener('input', updateSocialPreview));
updateSocialPreview();
</script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>