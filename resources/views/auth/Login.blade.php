@php
    // After a failed login the controller sends back the role + username the person typed.
    $role = old('role') === 'driver' ? 'driver' : 'guard';
    $roleLabel = ucfirst($role);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login | Smart Parking</title>
<link rel="icon" type="image/png" href="{{ asset('img/parking-logo.png') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn-uicons.flaticon.com/3.0.0/uicons-bold-rounded/css/uicons-bold-rounded.css">
<style>
  :root {
    --blue: #3c6fe0;
    --blue-dark: #0a0a5f;
    --ink: #1f1f1f;
    --muted: #b0b0b0;
    --field: #f6f6f6;
    --radius: 28px;

  --bg-image: url("/img/parking-bg.jpg");

  }

  * { box-sizing: border-box; margin: 0; }

  html, body { height: 100%; }

  body {
    font-family: "Inter", system-ui, sans-serif;
    color: var(--ink);

    background:
        linear-gradient(
            rgba(0, 0, 0, 0.50),
            rgba(0, 0, 0, 0.50)
        ),
        var(--bg-image);

    background-position: center;
    background-size: cover;
    background-repeat: no-repeat;
    background-attachment: fixed;

    display: grid;
    grid-template-columns: 1fr 1fr;
    align-items: center;
    padding: 24px;
    gap: 24px;
  }

  /* ---------- Left: logo ---------- */
  .brand {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 16px;
    color: #fff;
    text-shadow: 0 2px 12px rgba(0,0,0,.25);
  }

  .logo {
    width: 140px;
    height: 140px;
    border-radius: 36px;
    border: 3px dashed rgba(255,255,255,.8);
    display: grid;
    place-items: center;
    font-size: 14px;
    font-weight: 500;
    background: rgba(255,255,255,.15);
    backdrop-filter: blur(6px);
    text-shadow: none;
  }
  img.logo {
    width: 300px;
    height: 300px;
    object-fit: contain;
    border: none;
    background: transparent;
    filter: drop-shadow(0 4px 10px rgba(0,0,0,0.2));
  }

  .brand h1 { font-size: 50px; font-weight: 600; letter-spacing: -.01em; }

  /* ---------- Right: card ---------- */
  .card-wrap {
    justify-self: center;
    align-self: center;
    width: min(550px, 100%);
    min-height: 500px;
    padding: 12px;
    border-radius: calc(var(--radius) + 10px);
    background: rgba(255, 255, 255, .55);
    backdrop-filter: blur(10px);
    box-sizing: border-box;
    display: flex;
  }

  .card {
    background: #fff;
    text-align: center;
    border-radius: var(--radius);
    padding: 45px 40px;
    width: 100%;
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    justify-content: center;
  }

  .card h2 {
    font-size: 34px;
    font-weight: 500;
    letter-spacing: -.02em;
    margin-bottom: 28px;
  }

  .field { margin-bottom: 16px; }

  .field input {
    width: 100%;
    height: 58px;
    border: 2px solid transparent;
    border-radius: 20px;
    background: var(--field);
    padding: 0 24px;
    font: inherit;
    font-size: 17px;
    color: var(--ink);
    transition: border-color .15s, background .15s;
  }
  .field input::placeholder { color: var(--muted); }
  .field input:focus {
    outline: none;
    background: #fff;
    border-color: var(--blue);
  }

  .error {
    color: #dc2626;
    font-size: 13px;
    text-align: left;
    margin: 8px 0;
  }
  .error:empty {
    display: none;
  }

  .btn {
    width: 100%;
    height: 56px;
    margin-top: 10px;
    border: 0;
    border-radius: 20px;
    background: #000080;
    color: #fff;
    font: inherit;
    font-size: 20px;
    font-weight: 500;
    cursor: pointer;
    transition: background .15s, transform .1s;
  }
  .btn:hover { background: var(--blue-dark); }
  .btn:active { transform: scale(.99); }
  .btn:focus-visible {
    outline: 3px solid rgba(33, 41, 116, 0.4);
    outline-offset: 3px;
  }
  .btn[disabled] { opacity: .7; cursor: progress; }

  .password-field {
    position: relative;
    display: flex;
    align-items: center;
  }

  .password-field input {
    width: 100%;
    padding-right: 50px;
  }

  .show-password {
    position: absolute;
    right: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: none;
    background: transparent;
    color: #888;
    cursor: pointer;
    font-size: 18px;
  }

  .login-options {
    display: flex;
    justify-content: space-between;
    align-items: center;
    width: 100%;
    margin: 22px 0 0;
    padding: 0;
    box-sizing: border-box;
    font-size: 16px;
    color: #555;
  }

  .login-links {
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .login-links a {
    color: #888;
    text-decoration: underline;
    font-weight: 500;
    cursor: pointer;
    transition: color 0.25s ease, font-weight 0.25s ease;
  }

  .login-links a.active {
    color: #000080;
    font-weight: 700;
  }

  .login-links a:not(.active) {
    color: #888;
    font-weight: 500;
  }

  /* ---------- Mobile: logo stacks above the card ---------- */
  @media (max-width: 800px) {
    body { grid-template-columns: 1fr; align-content: center; }
    img.logo { width: 100px; height: 100px; }
    .brand h1 { font-size: 22px; }
    .card { padding: 32px 24px 28px; }
  }
</style>
</head>
<body>

  <!-- Left: logo -->
  <section class="brand">
    <img src="{{ asset('img/parking-logo.png') }}" alt="Smart Parking Logo" class="logo">
    <h1>Smart Parking System</h1>
  </section>

  <!-- Right: login card -->
  <main class="card-wrap">
    <div class="card">
      <h2>Login</h2>

      <form id="loginForm" method="POST" action="{{ route('login.submit') }}">
        @csrf

        {{-- Role is restored after a failed login, so a Driver stays on the Driver tab --}}
        <input type="hidden" name="role" id="loginRole" value="{{ $role }}">

        <div class="field">
          <input
            type="text"
            name="username"
            id="username"
            placeholder="{{ $roleLabel }} Username"
            value="{{ old('username') }}"
            autocomplete="username"
            required
          >
        </div>

        <div class="field password-field">
          <input
            type="password"
            name="password"
            id="password"
            placeholder="{{ $roleLabel }} Password"
            autocomplete="current-password"
            required
          >

          <button type="button" id="togglePassword" class="show-password" aria-label="Show or hide password">
            <i class="fi fi-br-eye" id="eyeIcon"></i>
          </button>
        </div>

        <p id="error" class="error">@error('login'){{ $message }}@enderror</p>

        <button type="submit" class="btn" id="submitBtn">
          Login
        </button>
      </form>

      <div class="login-options">
        <span>Log in as:</span>

        <div class="login-links">
          <a href="#" class="{{ $role === 'guard' ? 'active' : '' }}" id="guardLink">Guard</a>
          <span>|</span>
          <a href="#" class="{{ $role === 'driver' ? 'active' : '' }}" id="driverLink">Driver</a>
        </div>
      </div>
    </div>
  </main>


<script>

const roleInput = document.getElementById("loginRole");

const guardLink = document.getElementById("guardLink");
const driverLink = document.getElementById("driverLink");

const usernameInput = document.getElementById("username");
const passwordInput = document.getElementById("password");
const togglePassword = document.getElementById("togglePassword");
const eyeIcon = document.getElementById("eyeIcon");
const errorBox = document.getElementById("error");

togglePassword.addEventListener("click", function () {

    const currentlyHidden = passwordInput.type === "password";

    if (currentlyHidden) {
        passwordInput.type = "text";
        eyeIcon.className = "fi fi-br-eye-crossed";
    } else {
        passwordInput.type = "password";
        eyeIcon.className = "fi fi-br-eye";
    }

});

function selectRole(role) {

    // Update selected role
    roleInput.value = role;

    // Activate selected role and deactivate the other
    guardLink.classList.toggle("active", role === "guard");
    driverLink.classList.toggle("active", role === "driver");

    // Update input placeholders
    if (role === "guard") {
        usernameInput.placeholder = "Guard Username";
        passwordInput.placeholder = "Guard Password";
    } else {
        usernameInput.placeholder = "Driver Username";
        passwordInput.placeholder = "Driver Password";
    }

    // Clear previous inputs and any old error message
    usernameInput.value = "";
    passwordInput.value = "";
    errorBox.textContent = "";
}

// Guard click
guardLink.addEventListener("click", function (e) {
    e.preventDefault();
    selectRole("guard");
});

// Driver click
driverLink.addEventListener("click", function (e) {
    e.preventDefault();
    selectRole("driver");
});
</script>

</body>
</html>
