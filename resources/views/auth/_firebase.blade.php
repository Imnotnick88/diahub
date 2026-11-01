{{-- Firebase sign-in for the User Management module. --}}
<script type="module">
  import { initializeApp } from "https://www.gstatic.com/firebasejs/{{ config('diahub.firebase_sdk_version') }}/firebase-app.js";
  import {
    getAuth,
    signInWithEmailAndPassword,
    createUserWithEmailAndPassword,
    updateProfile,
    sendPasswordResetEmail,
    GoogleAuthProvider,
    signInWithPopup,
  } from "https://www.gstatic.com/firebasejs/{{ config('diahub.firebase_sdk_version') }}/firebase-auth.js";

  const app  = initializeApp(@json(config('diahub.firebase_web')));
  const auth = getAuth(app);
  auth.useDeviceLanguage();

  const errorBox  = document.getElementById('auth-error');
  const infoBox   = document.getElementById('auth-info');
  const submitBtn = document.getElementById('submit-btn');
  const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

  const MESSAGES = {
    'auth/invalid-email':          "That email address doesn't look right.",
    'auth/user-not-found':         'Email or password is incorrect.',
    'auth/wrong-password':         'Email or password is incorrect.',
    'auth/invalid-credential':     'Email or password is incorrect.',
    'auth/email-already-in-use':   'An account with that email already exists. Try signing in instead.',
    'auth/weak-password':          'Your password must be at least 8 characters, with a capital letter, a number and a symbol.',
    'auth/password-does-not-meet-requirements':
      'Your password must be at least 8 characters, with a capital letter, a number and a symbol.',
    'auth/too-many-requests':      'Too many attempts. Please wait a moment and try again.',
    'auth/network-request-failed': 'Network problem. Check your connection and try again.',
    'auth/operation-not-allowed':  'That way of signing in has not been enabled in the Firebase console.',

    // Signing in with a Google account.
    'auth/popup-blocked':          'Your browser blocked the Google window. Allow pop-ups for this site, then try again.',
    'auth/unauthorized-domain':    'This address has not been authorised for Google sign-in in the Firebase console.',
    'auth/account-exists-with-different-credential':
      'An account already exists for that email address with a password. Please sign in with your email and password instead.',
  };

  /** Closing the Google popup is not an error, so no message is shown. */
  const QUIET_CODES = ['auth/popup-closed-by-user', 'auth/cancelled-popup-request'];

  function showError(message) {
    errorBox.textContent = message;
    errorBox.hidden = false;
    errorBox.classList.remove('hidden');
    infoBox.classList.add('hidden');
  }

  function showInfo(message) {
    infoBox.textContent = message;
    infoBox.classList.remove('hidden');
    errorBox.classList.add('hidden');
  }

  function clearMessages() {
    errorBox.classList.add('hidden');
    infoBox.classList.add('hidden');
  }

  function busy(isBusy, label) {
    submitBtn.disabled = isBusy;
    submitBtn.querySelector('[data-label]').textContent = label;
  }

  function describe(error) {
    return MESSAGES[error?.code] || error?.message || 'Something went wrong. Please try again.';
  }

  /** Send the Firebase ID token to Laravel, then follow its redirect. */
  // Set on the admin login page so non-admins are refused.
  const adminOnly = @json((bool) ($adminOnly ?? false));

  async function openSession(user, role) {
    const idToken = await user.getIdToken();

    const requestBody = { idToken };
    if (role) { requestBody.role = role; }
    if (adminOnly) { requestBody.adminOnly = true; }

    const response = await fetch(@json(route('auth.session')), {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrfToken,
      },
      body: JSON.stringify(requestBody),
    });

    const payload = await response.json().catch(() => ({}));

    if (!response.ok) {
      throw new Error(payload.message || 'Your sign-in could not be completed.');
    }

    window.location.href = payload.redirect;
  }

  // Signing in with a Google account

  const googleBtn = document.getElementById('google-btn');

  function chosenRole() {
    return document.querySelector('input[name="role"]:checked')?.value ?? null;
  }

  if (googleBtn) {
    const provider = new GoogleAuthProvider();

    // Ask which account, every time.
    provider.setCustomParameters({ prompt: 'select_account' });

    const googleLabel = googleBtn.querySelector('[data-label]');
    const googleLabelText = googleLabel ? googleLabel.textContent : '';

    function googleBusy(isBusy, label) {
      googleBtn.disabled = isBusy;
      if (googleLabel) { googleLabel.textContent = label; }
    }

    googleBtn.addEventListener('click', async () => {
      clearMessages();
      googleBusy(true, 'Waiting for Google…');

      try {
        const credential = await signInWithPopup(auth, provider);
        await openSession(credential.user, chosenRole());
      } catch (error) {
        if (!QUIET_CODES.includes(error?.code)) {
          showError(describe(error));
        }

        googleBusy(false, googleLabelText);
      }
    });
  }

@if ($mode === 'login')

  document.getElementById('login-form').addEventListener('submit', async (event) => {
    event.preventDefault();
    clearMessages();

    const email    = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;

    if (!email || !password) {
      showError('Please enter both your email address and password.');
      return;
    }

    busy(true, 'Signing in…');

    try {
      const credential = await signInWithEmailAndPassword(auth, email, password);
      await openSession(credential.user, null);
    } catch (error) {
      showError(describe(error));
      busy(false, 'Sign in');
    }
  });

  document.getElementById('forgot-password').addEventListener('click', async (event) => {
    event.preventDefault();
    clearMessages();

    const email = document.getElementById('email').value.trim();

    if (!email) {
      showError('Enter your email address above first, then click "Forgot password?".');
      return;
    }

    try {
      await sendPasswordResetEmail(auth, email);
      showInfo('If an account exists for ' + email + ', a reset link is on its way.');
    } catch (error) {
      showError(describe(error));
    }
  });

@else

  // The password, typed twice.
  const confirmField = document.getElementById('password_confirmation');
  const passwordField = document.getElementById('password');
  const matchHint = document.getElementById('match-hint');

  const TICK = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>';
  const CROSS = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg>';

  function passwordsMatch() {
    return passwordField.value === confirmField.value;
  }

  function describeMatch() {
    const typed = confirmField.value.length > 0;

    matchHint.classList.remove('is-good', 'is-bad');
    confirmField.classList.remove('is-bad');

    // Nothing to report until the second copy has been started.
    if (!typed) {
      matchHint.innerHTML = '';
      return;
    }

    if (passwordsMatch()) {
      matchHint.classList.add('is-good');
      matchHint.innerHTML = TICK + '<span>Both passwords match.</span>';
      return;
    }

    matchHint.classList.add('is-bad');
    confirmField.classList.add('is-bad');
    matchHint.innerHTML = CROSS + '<span>The two passwords are not the same yet.</span>';
  }

  confirmField.addEventListener('input', describeMatch);

  // Also re-check when the first field is edited after the second.
  passwordField.addEventListener('input', describeMatch);

  // The same rules as the Firebase password policy and App\Support\PasswordRules.
  const SYMBOLS = '^$*.[]{}()?"!@#%&/\\,><\':;|_~`';
  const RULES = {
    length: (p) => p.length >= 8,
    upper:  (p) => /[A-Z]/.test(p),
    number: (p) => /[0-9]/.test(p),
    symbol: (p) => [...p].some((c) => SYMBOLS.includes(c)),
  };
  const rulesList = document.getElementById('pw-rules');

  function missingRules(password) {
    return Object.keys(RULES).filter((rule) => !RULES[rule](password));
  }

  function describeRules() {
    const missing = missingRules(passwordField.value);

    rulesList.querySelectorAll('li').forEach((item) => {
      item.classList.toggle('is-met', !missing.includes(item.dataset.rule));
    });

    return missing;
  }

  passwordField.addEventListener('input', describeRules);

  document.getElementById('register-form').addEventListener('submit', async (event) => {
    event.preventDefault();
    clearMessages();

    const name     = document.getElementById('name').value.trim();
    const email    = document.getElementById('email').value.trim();
    const password = passwordField.value;
    const confirm  = confirmField.value;
    const role     = document.querySelector('input[name="role"]:checked')?.value ?? 'user';

    if (!name || !email || !password || !confirm) {
      showError('Please fill in your name, email address and both password fields.');
      return;
    }

    // The missing rules turn red so it is clear what is still needed.
    if (describeRules().length > 0) {
      rulesList.classList.add('show-missing');
      showError('Your password must be at least 8 characters, with a capital letter, a number and a symbol.');
      passwordField.focus();
      return;
    }

    // Checked before the account is created.
    if (!passwordsMatch()) {
      showError('The two passwords are not the same. Please check them and try again.');
      describeMatch();
      confirmField.focus();
      return;
    }

    busy(true, 'Creating account…');

    try {
      const credential = await createUserWithEmailAndPassword(auth, email, password);
      await updateProfile(credential.user, { displayName: name });
      await openSession(credential.user, role);
    } catch (error) {
      showError(describe(error));
      busy(false, 'Create account');
    }
  });

@endif

  // Lets the fallback below know the module loaded and the submit handler is attached.
  window.__diahubAuthReady = true;
</script>

<script>
/** If the Firebase library fails to load, show an error instead of a dead form. */
(function () {
  var WARN_AFTER = 12000;
  var GIVE_UP_AFTER = 60000;

  var started = Date.now();
  var box = document.getElementById('auth-error');

  // Both ways in depend on the same library, so both are held back together.
  var buttons = [
    document.getElementById('submit-btn'),
    document.getElementById('google-btn'),
  ].filter(Boolean);
  var warned = false;

  function setDisabled(state) {
    buttons.forEach(function (button) { button.disabled = state; });
  }

  function check() {
    var waited = Date.now() - started;

    if (window.__diahubAuthReady) {
      // It arrived. Undo the warning if one was already shown.
      if (warned && box) { box.classList.add('hidden'); }
      setDisabled(false);
      return;
    }

    if (waited >= WARN_AFTER && !warned) {
      warned = true;

      if (box) {
        box.textContent = 'The Firebase sign-in library has not loaded. Sign-in cannot work '
          + 'without it, because passwords are verified by Firebase rather than by DiaHub. '
          + 'Check your internet connection, then reload. If you are online, open the '
          + 'browser console (F12) and look for a blocked request to gstatic.com.';
        box.classList.remove('hidden');
      }

      setDisabled(true);
    }

    if (waited < GIVE_UP_AFTER) {
      setTimeout(check, warned ? 2000 : 400);
    }
  }

  check();
})();
</script>
