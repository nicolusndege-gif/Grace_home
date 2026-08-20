<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grace Home Portal</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="apple-touch-icon" href="logo.png">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    
    <style>
        :root {
            --primary-blue: #2251cc;
            --primary-gradient: linear-gradient(135deg, #2558d9 0%, #173896 100%);
            --bg-overlay: rgba(15, 23, 42, 0.75);
        }

        * {
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(var(--bg-overlay), var(--bg-overlay)), 
                        url('https://images.unsplash.com/photo-1542810634-71277d95dcbb?q=80&w=1920&auto=format&fit=crop') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            margin: 0;
            padding: 20px 15px;
        }

        .portal-wrapper {
            width: 100%;
            max-width: 920px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .welcome-hero {
            background: rgba(255, 255, 255, 0.98);
            border-radius: 20px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.45);
            padding: 45px 35px;
            text-align: center;
            width: 100%;
            max-width: 750px;
            backdrop-filter: blur(10px);
            transition: all 0.5s ease-in-out;
        }

        .welcome-hero.d-none {
            display: none !important;
        }

        .hero-logo-img {
            width: 120px;
            height: auto;
            object-fit: contain;
            filter: drop-shadow(0 4px 6px rgba(0, 0, 0, 0.1));
        }

        .card-logo-img {
            width: 95px;
            height: auto;
            object-fit: contain;
        }

        .heading-divider {
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 15px 0 20px 0;
            width: 100%;
        }

        .heading-divider::before,
        .heading-divider::after {
            content: "";
            flex: 1;
            border-bottom: 2px solid #e2e8f0;
            margin: 0 15px;
        }

        .heading-divider-card {
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 10px 0 15px 0;
            width: 100%;
        }

        .heading-divider-card::before,
        .heading-divider-card::after {
            content: "";
            flex: 1;
            border-bottom: 1.5px solid #e2e8f0;
            margin: 0 10px;
        }

        .hero-features {
            display: flex;
            justify-content: center;
            gap: 15px;
            flex-wrap: wrap;
            margin: 25px 0;
        }

        .hero-feature-badge {
            background: #f1f5f9;
            color: #334155;
            padding: 8px 16px;
            border-radius: 30px;
            font-size: 13px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            border: 1px solid #e2e8f0;
        }

        .hero-feature-badge i {
            color: var(--primary-blue);
        }

        .portal-card {
            background-color: #ffffff;
            border-radius: 20px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.4);
            position: relative;
            overflow: hidden;
            width: 100%;
            min-height: 640px;
            max-width: 100%;
            transition: all 0.5s ease-in-out;
        }

        .portal-card.d-none {
            display: none !important;
        }

        .form-container {
            position: absolute;
            top: 0;
            height: 100%;
            transition: all 0.6s ease-in-out;
            padding: 30px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background-color: #ffffff;
        }

        .sign-in-container {
            left: 0;
            width: 50%;
            z-index: 2;
        }

        .sign-up-container {
            left: 0;
            width: 50%;
            opacity: 0;
            z-index: 1;
        }

        .portal-card.right-panel-active .sign-in-container {
            transform: translateX(100%);
            opacity: 0;
            z-index: 1;
        }

        .portal-card.right-panel-active .sign-up-container {
            transform: translateX(100%);
            opacity: 1;
            z-index: 5;
            animation: show 0.6s;
        }

        @keyframes show {
            0%, 49.99% { opacity: 0; z-index: 1; }
            50%, 100% { opacity: 1; z-index: 5; }
        }

        .overlay-container {
            position: absolute;
            top: 0;
            left: 50%;
            width: 50%;
            height: 100%;
            overflow: hidden;
            transition: transform 0.6s ease-in-out;
            z-index: 100;
        }

        .portal-card.right-panel-active .overlay-container {
            transform: translateX(-100%);
        }

        .overlay {
            background: var(--primary-gradient);
            color: #ffffff;
            position: relative;
            left: -100%;
            height: 100%;
            width: 200%;
            transform: translateX(0);
            transition: transform 0.6s ease-in-out;
        }

        .portal-card.right-panel-active .overlay {
            transform: translateX(50%);
        }

        .overlay-panel {
            position: absolute;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            padding: 0 40px;
            text-align: center;
            top: 0;
            height: 100%;
            width: 50%;
            transform: translateX(0);
            transition: transform 0.6s ease-in-out;
        }

        .overlay-left { transform: translateX(-20%); }
        .portal-card.right-panel-active .overlay-left { transform: translateX(0); }
        .overlay-right { right: 0; transform: translateX(0); }
        .portal-card.right-panel-active .overlay-right { transform: translateX(20%); }

        .input-group-custom {
            position: relative;
            margin-bottom: 12px;
        }

        .input-group-custom .input-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary-blue);
            font-size: 13px;
            z-index: 5;
        }

        .input-group-custom .form-control, 
        .input-group-custom .form-select {
            padding-left: 42px;
            padding-right: 40px;
            height: 44px;
            border-radius: 10px;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            font-size: 13.5px;
            color: #334155;
            transition: all 0.2s ease;
        }

        .input-group-custom .form-control:focus,
        .input-group-custom .form-select:focus {
            background-color: #ffffff;
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(34, 81, 204, 0.15);
        }

        .password-toggle-icon {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #94a3b8;
            z-index: 5;
            font-size: 13px;
        }

        .btn-portal-primary {
            background-color: var(--primary-blue);
            color: #ffffff;
            border-radius: 10px;
            height: 46px;
            font-weight: 600;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: background-color 0.2s ease;
        }

        .btn-portal-primary:hover {
            background-color: #183ea0;
            color: #ffffff;
        }

        .btn-portal-hero {
            background-color: var(--primary-blue);
            color: #ffffff;
            border-radius: 30px;
            padding: 12px 36px;
            font-weight: 600;
            font-size: 15px;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 10px 20px -5px rgba(34, 81, 204, 0.4);
            transition: all 0.3s ease;
        }

        .btn-portal-hero:hover {
            background-color: #183ea0;
            color: #ffffff;
            transform: translateY(-2px);
        }

        .btn-portal-outline {
            border: 1.5px solid #ffffff;
            color: #ffffff;
            border-radius: 25px;
            padding: 10px 32px;
            font-weight: 600;
            background: transparent;
            transition: all 0.3s ease;
        }

        .btn-portal-outline:hover {
            background: #ffffff;
            color: var(--primary-blue);
        }

        .strength-bar {
            height: 4px;
            border-radius: 2px;
            transition: width 0.3s ease, background-color 0.3s ease;
            width: 0%;
        }

        .otp-input-container {
            display: flex;
            gap: 8px;
            justify-content: center;
            margin: 20px 0;
        }

        .otp-box {
            width: 42px;
            height: 50px;
            text-align: center;
            font-size: 20px;
            font-weight: bold;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            background-color: #f8fafc;
        }

        .otp-box:focus {
            border-color: var(--primary-blue);
            background-color: #ffffff;
            outline: none;
        }

        .secret-admin-badge {
            display: none;
            background: #ef4444;
            color: #ffffff;
            font-size: 10px;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 15px;
            letter-spacing: 0.5px;
        }

        .portal-footer {
            margin-top: 25px;
            text-align: center;
            color: rgba(255, 255, 255, 0.85);
            font-size: 13px;
        }

        .portal-footer a {
            color: #ffffff;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.2s ease;
        }

        .portal-footer a:hover {
            color: #60a5fa;
            text-decoration: underline;
        }

        .back-to-home-btn {
            background: transparent;
            border: none;
            color: #64748b;
            font-size: 12px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: color 0.2s;
        }

        .back-to-home-btn:hover {
            color: var(--primary-blue);
        }

        @media (max-width: 768px) {
            .portal-card {
                min-height: auto;
                display: flex;
                flex-direction: column;
            }

            .form-container {
                position: relative;
                width: 100% !important;
                left: 0 !important;
                transform: none !important;
                padding: 30px 20px;
            }

            .overlay-container { display: none; }
            .sign-up-container { display: none; opacity: 1; }
            .portal-card.right-panel-active .sign-in-container { display: none; }
            .portal-card.right-panel-active .sign-up-container { display: flex; }
            .mobile-switch-link { display: block !important; margin-top: 15px; text-align: center; }
        }

        .mobile-switch-link { display: none; }
    </style>
</head>
<body>

<div class="portal-wrapper">
    
    <!-- 1. INITIAL WELCOME HERO SECTION -->
    <div class="welcome-hero" id="welcomeHero">
        <img src="logo.png" alt="Grace Home Logo" class="hero-logo-img" onerror="this.src='https://cdn-icons-png.flaticon.com/512/3068/3068327.png'">
        
        <div class="heading-divider">
            <h2 class="fw-bold text-dark m-0 px-2">Welcome to Grace Home</h2>
        </div>

        <p class="text-secondary mb-3 fs-15 px-md-4">
            Welcome to the official <strong>Grace Home Management System</strong>. Our platform streamlines care management, record tracking, and staff communication to empower holistic support and nurturing for children in Kenya.
        </p>

        <div class="hero-features">
            <div class="hero-feature-badge"><i class="fa-solid fa-shield-heart"></i> Secure Care Tracking</div>
            <div class="hero-feature-badge"><i class="fa-solid fa-users"></i> Staff & Admin Access</div>
            <div class="hero-feature-badge"><i class="fa-solid fa-clipboard-check"></i> Real-time Updates</div>
        </div>

        <button class="btn btn-portal-hero" onclick="showAuthCard()">
            <span>Access Staff Portal</span>
            <i class="fa-solid fa-arrow-right"></i>
        </button>
    </div>

    <!-- 2. SPLIT SLIDING AUTHENTICATION CARD -->
    <div class="portal-card d-none" id="portalCard">

        <!-- SIGN IN FORM CONTAINER -->
        <div class="form-container sign-in-container">
            <button type="button" class="back-to-home-btn" onclick="showWelcomeHero()">
                <i class="fa-solid fa-chevron-left"></i> Back to Overview
            </button>

            <div class="text-center">
                <img src="logo.png" alt="Grace Home Logo" class="card-logo-img" onerror="this.src='https://cdn-icons-png.flaticon.com/512/3068/3068327.png'">
                
                <div class="heading-divider-card">
                    <div class="d-flex align-items-center gap-2">
                        <h4 class="fw-bold text-dark m-0" id="loginTitle">Sign In</h4>
                        <span id="adminBadge" class="secret-admin-badge"><i class="fa-solid fa-user-shield"></i> ADMIN PORTAL</span>
                    </div>
                </div>
            </div>

            <!-- Standard / Admin Login Form -->
            <form id="loginForm">
                <input type="hidden" name="action" value="login">
                <!-- Uses '0' or '1' to avoid PHP boolean ambiguity -->
                <input type="hidden" name="is_admin" id="isAdminInput" value="0">

                <div class="input-group-custom">
                    <i class="fa-solid fa-at input-icon"></i>
                    <input type="email" name="email" class="form-control" placeholder="Email Address" required>
                </div>

                <div class="input-group-custom">
                    <i class="fa-solid fa-key input-icon"></i>
                    <input type="password" id="loginPassword" name="password" class="form-control" placeholder="Password" required>
                    <i class="fa-solid fa-eye password-toggle-icon" onclick="togglePassword('loginPassword', this)"></i>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="rememberMe">
                        <label class="form-check-label text-secondary small" for="rememberMe">Remember me</label>
                    </div>
                    <a href="#" class="text-decoration-none small fw-semibold" style="color: var(--primary-blue);">Forgot password?</a>
                </div>

                <button type="submit" class="btn btn-portal-primary w-100" id="loginSubmitBtn">
                    <span class="btn-text">Login</span>
                    <span class="spinner-border spinner-border-sm d-none" role="status"></span>
                </button>
            </form>

            <!-- OTP Form -->
            <div id="otpContainer" class="d-none text-center mt-2">
                <h5 class="fw-bold text-dark mb-1">Security Verification</h5>
                <p class="text-muted small mb-2">Enter the 6-digit code sent to your email.</p>
                <form id="otpForm">
                    <div class="otp-input-container">
                        <input type="text" class="otp-box" maxlength="1" pattern="[0-9]" required>
                        <input type="text" class="otp-box" maxlength="1" pattern="[0-9]" required>
                        <input type="text" class="otp-box" maxlength="1" pattern="[0-9]" required>
                        <input type="text" class="otp-box" maxlength="1" pattern="[0-9]" required>
                        <input type="text" class="otp-box" maxlength="1" pattern="[0-9]" required>
                        <input type="text" class="otp-box" maxlength="1" pattern="[0-9]" required>
                    </div>

                    <button type="submit" class="btn btn-portal-primary w-100 mb-2" id="otpSubmitBtn">
                        <span class="btn-text">Verify & Sign In</span>
                        <span class="spinner-border spinner-border-sm d-none" role="status"></span>
                    </button>
                </form>

                <button id="resendOtpBtn" class="btn btn-link text-decoration-none small p-0" onclick="resendOTP()" disabled>
                    Resend Code in <span id="timer">30</span>s
                </button>
            </div>

            <div class="mobile-switch-link">
                <p class="small text-muted mb-0">Don't have an account? <a href="#" onclick="activateSignUp()" class="fw-bold text-primary">Sign Up</a></p>
            </div>
        </div>

        <!-- SIGN UP FORM CONTAINER -->
        <div class="form-container sign-up-container">
            <button type="button" class="back-to-home-btn" onclick="showWelcomeHero()">
                <i class="fa-solid fa-chevron-left"></i> Back to Overview
            </button>

            <div class="text-center">
                <img src="logo.png" alt="Grace Home Logo" class="card-logo-img" onerror="this.src='https://cdn-icons-png.flaticon.com/512/3068/3068327.png'">
                
                <div class="heading-divider-card">
                    <h4 class="fw-bold text-dark m-0">Create Account</h4>
                </div>
            </div>

            <form id="registerForm">
                <input type="hidden" name="action" value="register">

                <div class="row g-2 mb-1">
                    <div class="col-4">
                        <input type="text" name="first_name" class="form-control form-control-sm py-2" placeholder="First Name" required>
                    </div>
                    <div class="col-4">
                        <input type="text" name="second_name" class="form-control form-control-sm py-2" placeholder="Second Name" required>
                    </div>
                    <div class="col-4">
                        <input type="text" name="third_name" class="form-control form-control-sm py-2" placeholder="Third Name">
                    </div>
                </div>

                <div class="mb-2">
                    <select name="gender" class="form-select form-select-sm py-2" required>
                        <option value="" selected disabled>Select Gender</option>
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                    </select>
                </div>

                <div class="input-group-custom mb-2">
                    <i class="fa-solid fa-envelope input-icon"></i>
                    <input type="email" name="email" class="form-control" placeholder="Email Address" required>
                </div>

                <div class="input-group-custom mb-2">
                    <i class="fa-solid fa-phone input-icon"></i>
                    <input type="text" name="phone" class="form-control" placeholder="Phone Number (e.g. 0712345678)" required>
                </div>

                <div class="input-group-custom mb-1">
                    <i class="fa-solid fa-lock input-icon"></i>
                    <input type="password" id="regPassword" name="password" class="form-control" placeholder="Password" onkeyup="checkPasswordStrength(this.value)" required>
                    <i class="fa-solid fa-eye password-toggle-icon" onclick="togglePassword('regPassword', this)"></i>
                </div>

                <div class="progress mb-2" style="height: 4px;">
                    <div id="strengthBar" class="strength-bar bg-danger"></div>
                </div>

                <div class="input-group-custom mb-2">
                    <i class="fa-solid fa-shield-halved input-icon"></i>
                    <input type="password" id="confirmPassword" class="form-control" placeholder="Confirm Password" required>
                    <i class="fa-solid fa-eye password-toggle-icon" onclick="togglePassword('confirmPassword', this)"></i>
                </div>

                <button type="submit" class="btn btn-portal-primary w-100 mt-2" id="registerSubmitBtn">
                    <span class="btn-text">Register Account</span>
                    <span class="spinner-border spinner-border-sm d-none" role="status"></span>
                </button>
            </form>

            <div class="mobile-switch-link">
                <p class="small text-muted mb-0">Already registered? <a href="#" onclick="activateSignIn()" class="fw-bold text-primary">Sign In</a></p>
            </div>
        </div>

        <!-- OVERLAY SLIDING BANNER -->
        <div class="overlay-container">
            <div class="overlay">
                <div class="overlay-panel overlay-right">
                    <h2 class="fw-bold mb-3">New Staff?</h2>
                    <p class="text-white-50 mb-4 fs-14">
                        Register your account for official system access
                    </p>
                    <button class="btn btn-portal-outline" id="signUpBannerBtn">Sign Up</button>
                </div>

                <div class="overlay-panel overlay-left">
                    <h2 class="fw-bold mb-3">Already Staff?</h2>
                    <p class="text-white-50 mb-4 fs-14">
                        To keep connected with us please login with your personal info
                    </p>
                    <button class="btn btn-portal-outline" id="signInBannerBtn">Sign In</button>
                </div>
            </div>
        </div>

    </div>

    <!-- FOOTER -->
    <div class="portal-footer">
        <p class="mb-1">
            &copy; <script>document.write(new Date().getFullYear())</script> Grace Home. All Rights Reserved.
        </p>
        <p class="mb-0">
            Developed by <a href="https://nicolusndegeportfolio.infinityfreeapp.com" target="_blank" rel="noopener noreferrer">NicoDev Solutions</a>
        </p>
    </div>

</div>

<!-- SweetAlert2 JS -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
const welcomeHero = document.getElementById('welcomeHero');
const portalCard = document.getElementById('portalCard');
const signUpBannerBtn = document.getElementById('signUpBannerBtn');
const signInBannerBtn = document.getElementById('signInBannerBtn');

let isAdminMode = false;
let resendTimer = null;
let countdownSeconds = 30;

function showAuthCard() {
    welcomeHero.classList.add('d-none');
    portalCard.classList.remove('d-none');
}

function showWelcomeHero() {
    portalCard.classList.add('d-none');
    welcomeHero.classList.remove('d-none');
}

signUpBannerBtn.addEventListener('click', () => activateSignUp());
signInBannerBtn.addEventListener('click', () => activateSignIn());

function activateSignUp() {
    if (isAdminMode) {
        Swal.fire({
            icon: 'warning',
            title: 'Admin Mode Active',
            text: 'Admin account creation is disabled.',
            confirmButtonColor: '#2251cc'
        });
        return;
    }
    portalCard.classList.add('right-panel-active');
}

function activateSignIn() {
    portalCard.classList.remove('right-panel-active');
}

function togglePassword(inputId, icon) {
    const input = document.getElementById(inputId);
    if (input.type === "password") {
        input.type = "text";
        icon.classList.replace("fa-eye", "fa-eye-slash");
    } else {
        input.type = "password";
        icon.classList.replace("fa-eye-slash", "fa-eye");
    }
}

// Shortcut: Ctrl + Shift + A toggles Admin Mode
document.addEventListener('keydown', function(e) {
    if (e.ctrlKey && e.shiftKey && (e.key === 'A' || e.key === 'a')) {
        e.preventDefault();
        isAdminMode = !isAdminMode;
        
        const badge = document.getElementById('adminBadge');
        const loginTitle = document.getElementById('loginTitle');
        const isAdminInput = document.getElementById('isAdminInput');

        if (isAdminMode) {
            showAuthCard();
            activateSignIn();
            badge.style.display = 'inline-block';
            loginTitle.innerText = 'Admin Portal';
            isAdminInput.value = '1';
            
            Swal.fire({
                icon: 'info',
                title: 'Admin Mode Active',
                text: 'System switched to Administrator Portal Login',
                timer: 1800,
                showConfirmButton: false
            });
        } else {
            badge.style.display = 'none';
            loginTitle.innerText = 'Sign In';
            isAdminInput.value = '0';

            Swal.fire({
                icon: 'info',
                title: 'Standard Mode',
                text: 'System reset to Standard Staff Sign In',
                timer: 1800,
                showConfirmButton: false
            });
        }
    }
});

function toggleButtonLoading(btnId, isLoading) {
    const btn = document.getElementById(btnId);
    if (!btn) return;
    const textSpan = btn.querySelector('.btn-text');
    const spinner = btn.querySelector('.spinner-border');

    if (isLoading) {
        btn.disabled = true;
        if (textSpan) textSpan.classList.add('d-none');
        if (spinner) spinner.classList.remove('d-none');
    } else {
        btn.disabled = false;
        if (textSpan) textSpan.classList.remove('d-none');
        if (spinner) spinner.classList.add('d-none');
    }
}

function startOtpTimer() {
    const resendBtn = document.getElementById('resendOtpBtn');
    const timerDisplay = document.getElementById('timer');
    
    clearInterval(resendTimer);
    countdownSeconds = 30;
    resendBtn.disabled = true;
    timerDisplay.innerText = countdownSeconds;

    resendTimer = setInterval(() => {
        countdownSeconds--;
        timerDisplay.innerText = countdownSeconds;

        if (countdownSeconds <= 0) {
            clearInterval(resendTimer);
            resendBtn.disabled = false;
            resendBtn.innerHTML = 'Resend Code';
        } else {
            resendBtn.innerHTML = `Resend Code in <span id="timer">${countdownSeconds}</span>s`;
        }
    }, 1000);
}

function resendOTP() {
    toggleButtonLoading('otpSubmitBtn', true);
    
    const formData = new FormData();
    formData.append('action', 'resend_otp');

    fetch('auth_handler.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        toggleButtonLoading('otpSubmitBtn', false);
        if (data.status === 'success') {
            Swal.fire({ icon: 'success', title: 'New OTP Sent', text: data.message, timer: 2000, showConfirmButton: false });
            startOtpTimer();
        } else {
            Swal.fire({ icon: 'error', title: 'Failed', text: data.message, confirmButtonColor: '#2251cc' });
        }
    })
    .catch(() => {
        toggleButtonLoading('otpSubmitBtn', false);
        Swal.fire({ icon: 'error', title: 'Error', text: 'Server connection failed.', confirmButtonColor: '#2251cc' });
    });
}

// Handle Login Form Submission
document.getElementById('loginForm').addEventListener('submit', function(e) {
    e.preventDefault();
    toggleButtonLoading('loginSubmitBtn', true);

    fetch('auth_handler.php', { method: 'POST', body: new FormData(this) })
    .then(res => res.json())
    .then(data => {
        toggleButtonLoading('loginSubmitBtn', false);
        if (data.status === 'otp_required') {
            document.getElementById('loginForm').classList.add('d-none');
            document.getElementById('otpContainer').classList.remove('d-none');
            startOtpTimer();
            Swal.fire({ icon: 'info', title: 'OTP Code Sent', text: data.message, timer: 2000, showConfirmButton: false });
        } else {
            // Form reset on wrong credentials
            document.getElementById('loginForm').reset();
            Swal.fire({
                icon: 'error',
                title: 'Access Denied',
                text: data.message,
                confirmButtonColor: '#2251cc'
            });
        }
    })
    .catch(() => {
        toggleButtonLoading('loginSubmitBtn', false);
        document.getElementById('loginForm').reset();
        Swal.fire({ icon: 'error', title: 'Error', text: 'Server connection failed. Please try again.', confirmButtonColor: '#2251cc' });
    });
});

// Handle Registration Form Submission
document.getElementById('registerForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const pass = document.getElementById('regPassword').value;
    const confirmPass = document.getElementById('confirmPassword').value;

    if (pass !== confirmPass) {
        Swal.fire({
            icon: 'warning',
            title: 'Password Mismatch',
            text: 'Your password and confirm password fields do not match.',
            confirmButtonColor: '#2251cc'
        });
        return;
    }

    toggleButtonLoading('registerSubmitBtn', true);

    fetch('auth_handler.php', { method: 'POST', body: new FormData(this) })
    .then(res => res.json())
    .then(data => {
        toggleButtonLoading('registerSubmitBtn', false);
        Swal.fire({
            icon: data.status === 'success' ? 'success' : 'error',
            title: data.status === 'success' ? 'Registration Request Sent' : 'Registration Failed',
            text: data.message,
            confirmButtonColor: '#2251cc'
        });

        // Always reset form after submit attempt
        this.reset();
        document.getElementById('confirmPassword').value = '';

        if (data.status === 'success') {
            setTimeout(() => activateSignIn(), 2000);
        }
    })
    .catch(() => {
        toggleButtonLoading('registerSubmitBtn', false);
        this.reset();
        Swal.fire({ icon: 'error', title: 'Error', text: 'Server connection failed. Please try again.', confirmButtonColor: '#2251cc' });
    });
});

// OTP Input Navigation
const otpInputs = document.querySelectorAll('.otp-box');
otpInputs.forEach((input, index) => {
    input.addEventListener('keyup', (e) => {
        if (e.key >= '0' && e.key <= '9') {
            if (index < otpInputs.length - 1) otpInputs[index + 1].focus();
        } else if (e.key === 'Backspace') {
            if (index > 0) otpInputs[index - 1].focus();
        }
    });
});

// OTP Form Submit
document.getElementById('otpForm').addEventListener('submit', function(e) {
    e.preventDefault();
    let otpVal = '';
    otpInputs.forEach(i => otpVal += i.value);

    toggleButtonLoading('otpSubmitBtn', true);

    const formData = new FormData();
    formData.append('action', 'verify_otp');
    formData.append('otp', otpVal);

    fetch('auth_handler.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        toggleButtonLoading('otpSubmitBtn', false);
        if (data.status === 'success') {
            // Reset forms on success
            document.getElementById('loginForm').reset();
            document.getElementById('otpForm').reset();
            
            Swal.fire({
                icon: 'success',
                title: 'Authorized!',
                text: 'Redirecting to dashboard...',
                timer: 1500,
                showConfirmButton: false
            }).then(() => {
                window.location.href = data.redirect;
            });
        } else {
            // Reset OTP boxes on invalid OTP entry
            otpInputs.forEach(input => input.value = '');
            otpInputs[0].focus();
            Swal.fire({
                icon: 'error',
                title: 'Verification Failed',
                text: data.message,
                confirmButtonColor: '#2251cc'
            });
        }
    })
    .catch(() => {
        toggleButtonLoading('otpSubmitBtn', false);
        otpInputs.forEach(input => input.value = '');
        Swal.fire({ icon: 'error', title: 'Error', text: 'Server connection failed. Please try again.', confirmButtonColor: '#2251cc' });
    });
});
</script>
</body>
</html>