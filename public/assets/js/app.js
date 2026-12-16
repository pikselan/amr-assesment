(function () {
  'use strict';

  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!(form instanceof HTMLFormElement)) return;
    var trigger = event.submitter || (form.querySelector('button[type="submit"]'));
    if (!trigger) return;
    var message = trigger.getAttribute('data-confirm');
    if (message && !window.confirm(message)) {
      event.preventDefault();
    }
  });

  document.querySelectorAll('input[data-preview]').forEach(function (input) {
    var target = document.querySelector(input.getAttribute('data-preview'));
    if (!target) return;
    input.addEventListener('change', function () {
      var file = input.files && input.files[0];
      if (!file) {
        target.innerHTML = '<span class="muted small">Belum ada gambar.</span>';
        return;
      }
      if (!file.type.startsWith('image/')) {
        target.innerHTML = '<span class="muted small">Format gambar tidak didukung.</span>';
        return;
      }
      var reader = new FileReader();
      reader.onload = function () {
        target.innerHTML = '<img src="' + reader.result + '" alt="Pratinjau">';
      };
      reader.readAsDataURL(file);
    });
  });

  document.querySelectorAll('button[data-gps]').forEach(function (button) {
    button.addEventListener('click', function () {
      var target = document.querySelector(button.getAttribute('data-gps-target'));
      if (!target) return;
      if (!navigator.geolocation) {
        button.setAttribute('data-error', 'Geolokasi tidak didukung browser ini.');
        return;
      }
      button.disabled = true;
      button.textContent = 'Mengambil lokasi…';
      navigator.geolocation.getCurrentPosition(
        function (position) {
          var latitude = position.coords.latitude.toFixed(6);
          var longitude = position.coords.longitude.toFixed(6);
          target.value = latitude + ',' + longitude;
          if (target.getAttribute('data-live')) {
            target.dispatchEvent(new Event('input', { bubbles: true }));
          }
          button.disabled = false;
          button.textContent = 'Ambil Lokasi';
        },
        function () {
          button.disabled = false;
          button.textContent = 'Ambil Lokasi';
          button.setAttribute('data-error', 'Tidak dapat mengambil lokasi. Izinkan akses lokasi di browser.');
        },
        { enableHighAccuracy: true, timeout: 15000, maximumAge: 60000 }
      );
    });
  });

  document.querySelectorAll('[data-remove-file]').forEach(function (button) {
    button.addEventListener('click', function () {
      var input = document.querySelector(button.getAttribute('data-remove-file'));
      if (input) input.value = '';
      var preview = document.querySelector(button.getAttribute('data-preview-target'));
      if (preview) preview.innerHTML = '<span class="muted small">Belum ada gambar.</span>';
    });
  });
})();
