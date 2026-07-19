const togglePassword = document.querySelector('#togglePassword');
const password = document.querySelector('#password');

togglePassword.addEventListener('change', function () {
    // Toggle the type attribute
    const type = this.checked ? 'text' : 'password';
    password.setAttribute('type', type);
});

document.addEventListener('DOMContentLoaded', () => {
    const backBtn = document.getElementById('timedBackButton');
    
    if (backBtn) {
        // 1. Force the button to slide out immediately
        backBtn.classList.add('show-temp');

        // 2. Wait 5 seconds, then hide it
        setTimeout(() => {
            backBtn.classList.remove('show-temp');
        }, 5000);
    }
});

// Real-time Password Strength Meter
const passInput = document.getElementById('reg-password');
const strengthBar = document.getElementById('strength-bar');
const strengthText = document.getElementById('strength-text');

passInput.addEventListener('input', () => {
    const val = passInput.value;
    const hasLetters = /[a-zA-Z]/.test(val);
    const hasNumbers = /[0-9]/.test(val);
    
    strengthBar.className = 'bar'; // Reset classes

    if (val.length === 0) {
        strengthText.innerText = "Enter letters and numbers";
    } else if (val.length < 6) {
        strengthBar.classList.add('weak');
        strengthText.innerText = "Too weak (Need 6+ chars)";
    } else if (hasLetters && hasNumbers) {
        strengthBar.classList.add('strong');
        strengthText.innerText = "Strong password!";
    } else {
        strengthBar.classList.add('medium');
        strengthText.innerText = "Good, but add both letters/numbers";
    }
});

// This works for both login and registration pages
document.querySelectorAll('.toggle-pass').forEach(checkbox => {
    checkbox.addEventListener('change', function() {
        const targetId = this.getAttribute('data-target');
        const targetInput = document.getElementById(targetId);
        if (targetInput) {
            targetInput.type = this.checked ? 'text' : 'password';
        }
    });
});

// Auto-show back button for 5 seconds on page load
document.addEventListener('DOMContentLoaded', () => {
    const backButton = document.querySelector('.back-pill');
    
    if (backButton) {
        // Force the button to show immediately
        backButton.classList.add('force-show');

        // Remove the force-show class after 5 seconds
        setTimeout(() => {
            backButton.classList.remove('force-show');
        }, 5000);
    }
});

// Admin Login Redirection Logic
const adminForm = document.getElementById('adminLoginForm');

if (adminForm) {
    adminForm.addEventListener('submit', function (e) {
        e.preventDefault(); // Stop the form from actually trying to send data to a server

        const usernameInput = document.getElementById('admin-user').value;
        const passwordInput = document.getElementById('admin-pass').value;

        // The specific credentials you requested
        if (usernameInput === 'admin' && passwordInput === '1998') {
            // Redirect to the dashboard
            window.location.href = 'admin_dashboard.html';
        } else {
            // Error handling
            alert('Invalid Admin Credentials. Please try again.');
        }
    });
}