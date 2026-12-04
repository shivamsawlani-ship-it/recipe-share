(function () {
  const emailRx = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

  function setError(input, msg) {
    let s = input.nextElementSibling;
    if (!s || !s.classList.contains('error')) {
      s = input.parentElement.querySelector('.error');
    }
    if (!s) {
      s = document.createElement('span');
      s.className = 'error';
      input.insertAdjacentElement('afterend', s);
    }
    s.textContent = msg || '';
    return !msg;
  }
  const val = (f, n) => (f.elements[n] ? f.elements[n].value.trim() : '');

  const rules = {
    register(f) {
      let ok = true;
      const name = val(f, 'name');
      const email = val(f, 'email');
      ok = setError(f.name, name && name.length <= 100 ? '' : 'Name is required (max 100 characters).') && ok;
      ok = setError(f.email, emailRx.test(email) && email.length <= 150 ? '' : 'Enter a valid email.') && ok;
      ok = setError(f.password, f.password.value.length >= 6 ? '' : 'Password must be at least 6 characters.') && ok;
      ok = setError(f.confirm, f.confirm.value === f.password.value && f.confirm.value ? '' : 'Passwords do not match.') && ok;
      return ok;
    },
    login(f) {
      let ok = true;
      ok = setError(f.email, emailRx.test(val(f, 'email')) ? '' : 'Enter a valid email.') && ok;
      ok = setError(f.password, f.password.value ? '' : 'Password is required.') && ok;
      return ok;
    },
    contact(f) {
      let ok = true;
      const name = val(f, 'name');
      const email = val(f, 'email');
      const msg = val(f, 'message');
      ok = setError(f.name, name && name.length <= 100 ? '' : 'Name is required (max 100 characters).') && ok;
      ok = setError(f.email, emailRx.test(email) && email.length <= 150 ? '' : 'Enter a valid email.') && ok;
      ok = setError(f.message, msg.length >= 10 && msg.length <= 2000 ? '' : 'Message must be 10 to 2000 characters.') && ok;
      return ok;
    },
    recipe(f) {
      let ok = true;
      const title = val(f, 'title');
      ok = setError(f.title, title && title.length <= 150 ? '' : 'Title is required (max 150 characters).') && ok;
      ok = setError(f.category_id, f.category_id.value ? '' : 'Choose a category.') && ok;
      ok = setError(f.ingredients, val(f, 'ingredients') ? '' : 'Ingredients are required.') && ok;
      ok = setError(f.instructions, val(f, 'instructions') ? '' : 'Instructions are required.') && ok;
      const img = f.image && f.image.files[0];
      if (img) {
        const good = ['image/jpeg', 'image/png'].includes(img.type) && img.size <= 2 * 1024 * 1024;
        ok = setError(f.image, good ? '' : 'JPG/PNG only, max 2MB.') && ok;
      }
      return ok;
    },
    rating(f) {
      const checked = f.querySelector('input[name="stars"]:checked');
      const errSpan = f.querySelector('.error');
      if (!checked) {
        if (errSpan) errSpan.textContent = 'Please select 1 to 5 stars.';
        return false;
      }
      if (errSpan) errSpan.textContent = '';
      return true;
    },
    comment(f) {
      const body = val(f, 'body');
      let msg = '';
      if (body.length < 2) msg = 'Comment must be at least 2 characters.';
      else if (body.length > 1000) msg = 'Comment must be 1000 characters or fewer.';
      return setError(f.body, msg);
    },
    password(f) {
      let ok = true;
      ok = setError(f.current_password, f.current_password.value ? '' : 'Current password is required.') && ok;
      ok = setError(f.new_password, f.new_password.value.length >= 6 ? '' : 'New password must be at least 6 characters.') && ok;
      ok = setError(f.confirm_password, f.confirm_password.value === f.new_password.value && f.confirm_password.value ? '' : 'New passwords do not match.') && ok;
      return ok;
    }
  };

  document.querySelectorAll('form[data-validate]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (!rules[f.dataset.validate](f)) e.preventDefault();
    });
  });

  // Delete confirmation
  document.querySelectorAll('form.confirm-delete').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (!confirm('Are you sure you want to delete this? This cannot be undone.')) e.preventDefault();
    });
  });

  // Hamburger
  const t = document.getElementById('navToggle');
  if (t) t.addEventListener('click', () => document.getElementById('navLinks').classList.toggle('open'));

  // Live search filter on recipes page
  const ls = document.getElementById('liveSearch');
  if (ls) ls.addEventListener('input', function () {
    const q = ls.value.toLowerCase();
    document.querySelectorAll('.grid .card').forEach(function (c) {
      c.style.display = c.dataset.title.includes(q) ? '' : 'none';
    });
  });
})();
