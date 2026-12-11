/* MediiLink front-end behaviour */
document.addEventListener('DOMContentLoaded', function () {

  // Mobile sidebar toggle
  var menuBtn = document.getElementById('menuBtn');
  var sidebar = document.getElementById('sidebar');
  if (menuBtn && sidebar) {
    menuBtn.addEventListener('click', function () { sidebar.classList.toggle('open'); });
    document.querySelector('.main').addEventListener('click', function () { sidebar.classList.remove('open'); });
  }

  // Confirm dialogs for delete buttons (forms with data-confirm)
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      if (!window.confirm(form.getAttribute('data-confirm'))) ev.preventDefault();
    });
  });

  // Dependent dropdown: <select data-filter-by="HID"> shows only options whose
  // data-group matches the value chosen in the select named HID (Doctor by Hospital).
  document.querySelectorAll('select[data-filter-by]').forEach(function (child) {
    var parent = document.querySelector('select[name="' + child.getAttribute('data-filter-by') + '"]');
    if (!parent) return;

    function apply(keepSelection) {
      var chosen = parent.value;
      Array.prototype.forEach.call(child.options, function (opt) {
        if (!opt.value) return;                       // placeholder option
        var show = chosen !== '' && opt.getAttribute('data-group') === chosen;
        opt.hidden = !show;
        opt.disabled = !show;
      });
      if (!keepSelection || (child.selectedOptions[0] && child.selectedOptions[0].disabled)) {
        child.value = '';
      }
    }
    parent.addEventListener('change', function () { apply(false); });
    apply(true);
  });

  // Auto-format CNIC as 12345-1234567-1 while typing
  var cnic = document.querySelector('input[name="CNIC"]');
  if (cnic) {
    cnic.addEventListener('input', function () {
      var d = cnic.value.replace(/\D/g, '').slice(0, 13);
      var out = d.slice(0, 5);
      if (d.length > 5) out += '-' + d.slice(5, 12);
      if (d.length > 12) out += '-' + d.slice(12);
      cnic.value = out;
    });
  }

  // Client-side check before submit (server validates again)
  document.querySelectorAll('form.form-grid').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      if (!form.checkValidity()) { ev.preventDefault(); form.reportValidity(); }
    });
  });
});
