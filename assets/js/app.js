/**
 * SiPresensi - JavaScript native (tanpa library)
 * Fitur: sidebar mobile, validasi form client-side, modal popup,
 *        live search AJAX, kalkulasi otomatis, pratinjau file, cetak.
 */
(function () {
    'use strict';

    var $ = function (sel, ctx) { return (ctx || document).querySelector(sel); };
    var $$ = function (sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); };

    /* ------------------------ Sidebar (mobile) ------------------------ */
    var menuToggle = $('#menuToggle');
    var sidebar = $('#sidebar');
    if (menuToggle && sidebar) {
        menuToggle.addEventListener('click', function () { sidebar.classList.toggle('open'); });
        document.addEventListener('click', function (e) {
            if (sidebar.classList.contains('open') && !sidebar.contains(e.target) && e.target !== menuToggle) {
                sidebar.classList.remove('open');
            }
        });
    }

    /* --------------------- Auto-submit filter & flash ------------------ */
    $$('[data-autosubmit]').forEach(function (el) {
        el.addEventListener('change', function () { el.form.submit(); });
    });
    $$('.alert-success').forEach(function (el) {
        setTimeout(function () { el.style.opacity = '0'; setTimeout(function () { el.remove(); }, 400); }, 5000);
    });
    $$('[data-print]').forEach(function (btn) {
        btn.addEventListener('click', function () { window.print(); });
    });

    /* --------------------- Konfirmasi sebelum hapus -------------------- */
    document.addEventListener('submit', function (e) {
        var msg = e.target.getAttribute && e.target.getAttribute('data-confirm');
        if (msg && !window.confirm(msg)) { e.preventDefault(); }
    });

    /* ====================== VALIDASI FORM CLIENT-SIDE ==================== */
    function errorBox(field) {
        var group = field.closest('.form-group');
        return group ? group.querySelector('.field-error') : null;
    }
    function setError(field, message) {
        field.classList.add('invalid');
        var box = errorBox(field);
        if (box) { box.textContent = message; }
    }
    function clearError(field) {
        field.classList.remove('invalid');
        var box = errorBox(field);
        if (box) { box.textContent = ''; }
    }

    /** Mengembalikan pesan error (string) atau '' jika valid. */
    function validateField(field, form, submitValue) {
        if (field.disabled || field.type === 'hidden' || field.closest('[hidden]')) { return ''; }

        var isFile = field.type === 'file';
        var value = isFile ? (field.files.length ? 'file' : '') : field.value.trim();

        var required = field.required ||
            (field.dataset.requiredWhen && field.dataset.requiredWhen === submitValue);

        if (value === '') {
            return required ? (field.dataset.msgRequired || 'Kolom ini wajib diisi.') : '';
        }

        if (field.minLength > 0 && value.length < field.minLength) {
            return 'Minimal ' + field.minLength + ' karakter.';
        }

        var pattern = field.getAttribute('pattern');
        if (pattern && !new RegExp('^(?:' + pattern + ')$').test(value)) {
            return field.dataset.msgPattern || 'Format tidak sesuai.';
        }

        if (field.dataset.after) {
            var other = form.elements[field.dataset.after];
            if (other && other.value) {
                var bad = field.hasAttribute('data-after-equal') ? value < other.value : value <= other.value;
                if (bad) { return field.dataset.msgAfter || 'Nilai tidak valid.'; }
            }
        }

        if (isFile) {
            var file = field.files[0];
            var maxMb = parseFloat(field.dataset.maxMb || '0');
            if (maxMb && file.size > maxMb * 1024 * 1024) { return 'Ukuran file maksimal ' + maxMb + ' MB.'; }
            if (field.dataset.accept && field.dataset.accept.split(',').indexOf(file.type) === -1) {
                return 'Tipe file tidak diizinkan (gunakan JPG atau PNG).';
            }
        }
        return '';
    }

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form.hasAttribute || !form.hasAttribute('data-validate')) { return; }

        var submitValue = e.submitter ? e.submitter.value : '';
        var first = null;

        $$('input, select, textarea', form).forEach(function (field) {
            clearError(field);
            var message = validateField(field, form, submitValue);
            if (message) {
                setError(field, message);
                if (!first) { first = field; }
            }
        });

        if (first) {          // tahan submit & fokus ke kolom bermasalah pertama
            e.preventDefault();
            first.focus();
        }
    });

    document.addEventListener('input', function (e) {
        if (e.target.classList && e.target.classList.contains('invalid')) { clearError(e.target); }
    });
    document.addEventListener('change', function (e) {
        if (e.target.classList && e.target.classList.contains('invalid')) { clearError(e.target); }
    });

    /* ============================ MODAL POPUP ============================ */
    function toggleRoleFields(form) {
        var roleSelect = form.elements.role;
        if (!roleSelect) { return; }
        $$('[data-for-role]', form).forEach(function (box) {
            var show = roleSelect.value === box.dataset.forRole;
            box.hidden = !show;
            var input = box.querySelector('select, input');
            if (input) { input.required = show; if (!show) { input.value = ''; } }
        });
    }

    function fillModal(modal, data) {
        var form = $('form', modal);
        Object.keys(data).forEach(function (key) {
            if (form && form.elements[key] && typeof form.elements[key].value !== 'undefined') {
                var el = form.elements[key];
                if (el.type === 'checkbox') { el.checked = !!data[key]; }
                else { el.value = data[key] === null ? '' : data[key]; }
            }
            $$('[data-text="' + key + '"]', modal).forEach(function (n) { n.textContent = data[key]; });
            $$('[data-src="' + key + '"]', modal).forEach(function (img) {
                img.hidden = !data[key];
                if (data[key]) { img.src = data[key]; } else { img.removeAttribute('src'); }
            });
            $$('[data-empty-src="' + key + '"]', modal).forEach(function (n) { n.hidden = !!data[key]; });
        });
        if (!('bukti_url' in data)) {
            $$('[data-src]', modal).forEach(function (img) { img.hidden = true; });
        }
    }

    function openModal(modal, trigger) {
        var form = $('form', modal);
        if (form) {
            form.reset();
            $$('.invalid', form).forEach(clearError);
            $$('.field-error', form).forEach(function (n) { n.textContent = ''; });
        }

        var data = {};
        if (trigger.dataset.fill) {
            try { data = JSON.parse(trigger.dataset.fill); } catch (err) { data = {}; }
        }
        fillModal(modal, data);

        var title = $('[data-modal-title]', modal);
        if (title && trigger.dataset.title) { title.textContent = trigger.dataset.title; }

        if (form) {
            var isNew = !form.elements.id || form.elements.id.value === '';
            $$('[data-required-create]', form).forEach(function (el) { el.required = isNew; });
            $$('[data-edit-hint]', form).forEach(function (el) { el.hidden = isNew; });
            toggleRoleFields(form);
            if (form.elements.role) { form.elements.role.onchange = function () { toggleRoleFields(form); }; }
        }

        modal.classList.add('open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');

        var focusable = $('input:not([type=hidden]):not([disabled]), select, textarea', modal);
        if (focusable) { setTimeout(function () { focusable.focus(); }, 50); }
    }

    function closeModals() {
        $$('.modal.open').forEach(function (m) {
            m.classList.remove('open');
            m.setAttribute('aria-hidden', 'true');
        });
        document.body.classList.remove('modal-open');
    }

    document.addEventListener('click', function (e) {
        var opener = e.target.closest('[data-modal-open]');
        if (opener) {
            var modal = document.getElementById(opener.dataset.modalOpen);
            if (modal) { openModal(modal, opener); }
            return;
        }
        if (e.target.closest('[data-modal-close]') || e.target.classList.contains('modal')) { closeModals(); }
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeModals(); } });

    /* ======================= LIVE SEARCH (AJAX) ========================= */
    $$('[data-live-search]').forEach(function (input) {
        var target = $(input.dataset.target);
        var pager = input.dataset.pager ? $(input.dataset.pager) : null;
        var info = input.dataset.info ? $(input.dataset.info) : null;
        if (!target) { return; }

        var initial = {
            rows: target.innerHTML,
            pager: pager ? pager.innerHTML : '',
            info: info ? info.textContent : ''
        };
        var startedEmpty = input.defaultValue.trim() === '';
        var timer = null;
        var requestId = 0;

        function run() {
            var q = input.value.trim();
            if (q === '' && startedEmpty) {      // kembali ke tampilan awal (dengan pagination)
                target.innerHTML = initial.rows;
                if (pager) { pager.innerHTML = initial.pager; }
                if (info) { info.textContent = initial.info; }
                return;
            }
            var params = new URLSearchParams(new FormData(input.form));
            params.set('q', q);
            var current = ++requestId;
            target.classList.add('loading');

            fetch(input.dataset.endpoint + '?' + params.toString(), { credentials: 'same-origin' })
                .then(function (res) { return res.json(); })
                .then(function (json) {
                    if (current !== requestId) { return; }
                    target.innerHTML = json.html;
                    if (pager) { pager.innerHTML = ''; }
                    if (info) { info.textContent = 'Menampilkan ' + json.shown + ' dari ' + json.total + ' hasil pencarian'; }
                })
                .catch(function () { window.location.reload(); })   // mis. sesi habis -> kembali ke login
                .then(function () { target.classList.remove('loading'); });
        }

        input.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(run, 300); });
    });

    /* ============ Kalkulasi otomatis lama izin + pratinjau bukti ========= */
    var izinForm = $('#formIzin');
    if (izinForm) {
        var mulai = izinForm.elements.tanggal_mulai;
        var selesai = izinForm.elements.tanggal_selesai;
        var out = $('#lamaIzin');

        function hitungHariSekolah() {
            if (!mulai.value || !selesai.value || selesai.value < mulai.value) { out.hidden = true; return; }
            var d = new Date(mulai.value + 'T00:00:00');
            var end = new Date(selesai.value + 'T00:00:00');
            var count = 0;
            for (var i = 0; d <= end && i < 120; i++) {
                var day = d.getDay();
                if (day !== 0 && day !== 6) { count++; }
                d.setDate(d.getDate() + 1);
            }
            out.hidden = false;
            out.textContent = 'Lama pengajuan: ' + count + ' hari sekolah (Senin-Jumat)' + (count > 14 ? ' - melebihi batas 14 hari!' : '');
        }
        mulai.addEventListener('change', hitungHariSekolah);
        selesai.addEventListener('change', hitungHariSekolah);
        hitungHariSekolah();

        var fileInput = izinForm.elements.bukti;
        var preview = $('#previewBukti');
        fileInput.addEventListener('change', function () {
            var f = fileInput.files[0];
            if (f && f.type.indexOf('image/') === 0) {
                preview.src = URL.createObjectURL(f);
                preview.hidden = false;
            } else {
                preview.hidden = true;
            }
        });
    }

    /* ===================== Presensi: tandai semua hadir ================== */
    $$('[data-set-all]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            $$('input[type=radio][value="' + btn.dataset.setAll + '"]').forEach(function (r) { r.checked = true; });
        });
    });
})();
