/**
 * Client-side progressive enhancement:
 * 1. Dependent dropdown: Campus -> Study Programs (/api/study-programs)
 * 2. Confirmation dialogs on sensitive/destructive submissions
 * 3. Dynamic verifier scope target inputs (PROVINCE / CITY / CAMPUS)
 * 4. Accessible mobile navigation & filter drawer toggle
 */
(function () {
  'use strict';

  var baseUrl = document.documentElement.getAttribute('data-base-url') || '';

  // 1. Dependent dropdown for any select[data-program-target]
  document.querySelectorAll('select[data-program-target]').forEach(function (campusSelect) {
    var targetSelector = campusSelect.getAttribute('data-program-target');
    var programSelect = document.querySelector(targetSelector);
    if (!programSelect) return;

    var allLabel = programSelect.getAttribute('data-empty-label') || 'Pilih Program Studi…';

    campusSelect.addEventListener('change', function () {
      var campusId = campusSelect.value;
      programSelect.innerHTML = '';
      var defaultOpt = document.createElement('option');
      defaultOpt.value = '';
      defaultOpt.textContent = campusId ? 'Memuat program studi…' : allLabel;
      programSelect.appendChild(defaultOpt);

      if (!campusId) return;

      fetch(baseUrl + '/api/study-programs?campus_id=' + encodeURIComponent(campusId), {
        headers: { 'Accept': 'application/json' }
      })
        .then(function (res) { return res.json(); })
        .then(function (data) {
          programSelect.innerHTML = '';
          var first = document.createElement('option');
          first.value = '';
          first.textContent = allLabel;
          programSelect.appendChild(first);

          (data.items || []).forEach(function (item) {
            var opt = document.createElement('option');
            opt.value = String(item.id);
            opt.textContent = item.degree_level + ' — ' + item.name;
            programSelect.appendChild(opt);
          });
        })
        .catch(function () {
          programSelect.innerHTML = '';
          var errOpt = document.createElement('option');
          errOpt.value = '';
          errOpt.textContent = 'Gagal memuat program studi';
          programSelect.appendChild(errOpt);
        });
    });
  });

  // 2. Confirmation on sensitive forms
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      var msg = form.getAttribute('data-confirm') || 'Lanjutkan tindakan ini?';
      if (!window.confirm(msg)) {
        e.preventDefault();
      }
    });
  });

  // 3. Submit button loading indicator
  document.querySelectorAll('form[data-loading]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (e.defaultPrevented) return;
      var btn = form.querySelector('button[type="submit"]');
      if (btn && !btn.disabled) {
        btn.setAttribute('data-orig-text', btn.textContent);
        btn.textContent = form.getAttribute('data-loading') || 'Memproses…';
        btn.disabled = true;
      }
    });
  });

  // 4. Dynamic verifier scope fields in Admin Roles & Scopes
  var scopeTypeSelect = document.getElementById('scope_type_select');
  if (scopeTypeSelect) {
    var syncScopeFields = function () {
      var val = scopeTypeSelect.value;
      document.querySelectorAll('[data-scope-panel]').forEach(function (panel) {
        var match = panel.getAttribute('data-scope-panel') === val;
        panel.classList.toggle('hidden', !match);
        panel.querySelectorAll('input, select').forEach(function (el) {
          el.disabled = !match;
        });
      });
    };
    scopeTypeSelect.addEventListener('change', syncScopeFields);
    syncScopeFields();
  }

  // 5. Mobile navigation & filter toggles
  document.querySelectorAll('[data-toggle-target]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var target = document.getElementById(btn.getAttribute('data-toggle-target'));
      if (!target) return;
      var isHidden = target.classList.toggle('hidden');
      btn.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
    });
  });
})();
