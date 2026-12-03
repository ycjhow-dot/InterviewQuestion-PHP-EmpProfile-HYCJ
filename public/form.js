const form = document.getElementById('employee-form');
const alertBox = document.getElementById('alert');
const MIN_AGE = 18;
const MAX_AGE = 100;

const messages = {
  name: 'Name must be 2-100 letters (spaces, . \' - allowed).',
  phone: 'Phone must be 8-20 digits, optionally starting with +.',
  email: 'Please enter a valid email address.',
  address: 'Address must be 5-255 characters.',
  nationality: 'Nationality must be 2-50 characters.',
};

const addYears = (iso, n) => {
  const [y, m, d] = iso.split('-').map(Number);
  return new Date(Date.UTC(y + n, m - 1, d)).toISOString().slice(0, 10);
};
// en-CA formats as YYYY-MM-DD in the user's local time zone (toISOString would give the UTC date)
const todayIso = () => new Date().toLocaleDateString('en-CA');

function setError(field, msg) {
  const input = form.elements[field];
  document.getElementById(`${field}-error`).textContent = msg || '';
  input.setAttribute('aria-invalid', msg ? 'true' : 'false');
  input.setCustomValidity(msg || '');
}

// Mirrors the server-side rules so the user gets instant feedback; the server is still the authority.
function validateField(field) {
  const input = form.elements[field];
  input.setCustomValidity('');
  input.value = input.value.trimStart();
  let msg = '';
  if (!input.checkValidity()) {
    msg = input.validity.valueMissing ? 'This field is required.' : (messages[field] || input.validationMessage);
  } else if (field === 'dob' && addYears(input.value, MIN_AGE) > todayIso()) {
    msg = `Employee must be at least ${MIN_AGE} years old.`;
  } else if (field === 'dob' && addYears(input.value, MAX_AGE) < todayIso()) {
    msg = `Date of birth cannot be more than ${MAX_AGE} years ago.`;
  } else if (field === 'hireDate' && input.value > addYears(todayIso(), 1)) {
    msg = 'Hire date cannot be more than 1 year from today.';
  } else if (field === 'hireDate' && form.dob.value && input.value < addYears(form.dob.value, MIN_AGE)) {
    msg = `Hire date must be on or after the employee turned ${MIN_AGE}.`;
  }
  setError(field, msg);
  return !msg;
}

const fields = [...form.elements].filter((el) => el.name).map((el) => el.name);

form.addEventListener('blur', (e) => e.target.name && validateField(e.target.name), true);
form.addEventListener('input', (e) => {
  if (e.target.getAttribute('aria-invalid') === 'true') validateField(e.target.name);
});
form.dob.addEventListener('change', () => form.hireDate.value && validateField('hireDate'));
form.addEventListener('reset', () => {
  fields.forEach((f) => setError(f, ''));
  alertBox.hidden = true;
});

function showAlert(type, html) {
  alertBox.className = `alert ${type}`;
  alertBox.innerHTML = html;
  alertBox.hidden = false;
  alertBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

form.addEventListener('submit', async (e) => {
  e.preventDefault();
  const valid = fields.map(validateField).every(Boolean);
  if (!valid) {
    form.querySelector('[aria-invalid="true"]').focus();
    return;
  }

  const button = form.querySelector('[type=submit]');
  button.disabled = true;
  button.textContent = 'Saving…';
  try {
    const res = await fetch('api/employees.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(Object.fromEntries(new FormData(form))),
    });
    const body = await res.json().catch(() => ({})); // a PHP crash may return HTML, not JSON
    if (res.ok) {
      form.reset();
      showAlert('success', 'Employee saved. <a href="employees.html">View all employees →</a>');
    } else if (res.status === 422 && body.errors) {
      Object.entries(body.errors).forEach(([f, msg]) => setError(f, msg));
      showAlert('error', 'Please fix the highlighted fields.');
    } else {
      showAlert('error', 'Could not save employee. Please try again.');
    }
  } catch {
    showAlert('error', 'Network error. Please check your connection and try again.');
  } finally {
    button.disabled = false;
    button.textContent = 'Save employee';
  }
});
