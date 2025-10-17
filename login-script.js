/**
 * Toggles the visibility of a password input field.
 * @param {string} inputId The ID of the password input element.
 */
function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    if (input) {
        input.type = input.type === 'password' ? 'text' : 'password';
    }
}

/**
 * Displays a message (error or success) to the user.
 * @param {string} elementId The ID of the message container element.
 * @param {string} message The message text to display.
 * @param {boolean} isError True for an error message, false for a success message.
 */
function showMessage(elementId, message, isError = true) {
    const messageEl = document.getElementById(elementId);
    if (messageEl) {
        messageEl.textContent = message;
        messageEl.className = 'form-message'; // Reset classes
        messageEl.classList.add(isError ? 'error' : 'success');
        messageEl.style.display = 'block';
    }
}

/**
 * Checks the strength of a password in real-time and updates the UI.
 * @param {string} password The password string to check.
 */
function checkPasswordStrength(password) {
    const checks = {
        length: password.length >= 8,
        upper: /[A-Z]/.test(password),
        lower: /[a-z]/.test(password),
        num: /[0-9]/.test(password)
    };
    updateRequirement('length-req', checks.length);
    updateRequirement('upper-req', checks.upper);
    updateRequirement('lower-req', checks.lower);
    updateRequirement('num-req', checks.num);
}

/**
 * Updates a single password requirement list item in the UI.
 * @param {string} elementId The ID of the <li> element.
 * @param {boolean} isValid True if the requirement is met.
 */
function updateRequirement(elementId, isValid) {
    const reqElement = document.getElementById(elementId);
    if (reqElement) {
        if (isValid) {
            reqElement.classList.remove('invalid');
            reqElement.classList.add('valid');
        } else {
            reqElement.classList.remove('valid');
            reqElement.classList.add('invalid');
        }
    }
}

/**
 * Returns true if the password meets all strength requirements.
 * @param {string} password The password string to validate.
 * @returns {boolean}
 */
function isPasswordStrong(password) {
    return password.length >= 8 && /[A-Z]/.test(password) && /[a-z]/.test(password) && /[0-9]/.test(password);
}

document.addEventListener('DOMContentLoaded', () => {
    // --- Voter/Admin Toggle ---
    const voterToggle = document.getElementById('voter-toggle');
    const adminToggle = document.getElementById('admin-toggle');
    const voterLoginBox = document.getElementById('voter-login-box');
    const adminLoginBox = document.getElementById('admin-login-box');
    const registerBox = document.getElementById('register-box');
    const forgotPasswordBox = document.getElementById('forgot-password-box');

    if (voterToggle && adminToggle && voterLoginBox && adminLoginBox) {
        voterToggle.addEventListener('click', () => {
            voterToggle.classList.add('active');
            adminToggle.classList.remove('active');
            voterLoginBox.style.display = 'block';
            adminLoginBox.style.display = 'none';
            registerBox.style.display = 'none';
            forgotPasswordBox.style.display = 'none';
            // Clear messages when switching forms
            showMessage('voter-login-message', '', false);
            showMessage('admin-login-message', '', false);
        });

        adminToggle.addEventListener('click', () => {
            adminToggle.classList.add('active');
            voterToggle.classList.remove('active');
            adminLoginBox.style.display = 'block';
            voterLoginBox.style.display = 'none';
            registerBox.style.display = 'none';
            forgotPasswordBox.style.display = 'none';
            // Clear messages when switching forms
            showMessage('voter-login-message', '', false);
            showMessage('admin-login-message', '', false);
        });
    }

    // --- Register Toggle (from Voter Login) ---
    const showRegisterLink = document.getElementById('show-register-link');
    const showVoterLoginLink = document.getElementById('show-voter-login-link');
    if (showRegisterLink) {
        showRegisterLink.addEventListener('click', (e) => {
            e.preventDefault();
            voterLoginBox.style.display = 'none';
            registerBox.style.display = 'block';
            forgotPasswordBox.style.display = 'none';
            showMessage('voter-login-message', '', false); // Clear message
            showMessage('register-message', '', false); // Clear message
        });
    }
    if (showVoterLoginLink) {
        showVoterLoginLink.addEventListener('click', (e) => {
            e.preventDefault();
            registerBox.style.display = 'none';
            voterLoginBox.style.display = 'block';
            forgotPasswordBox.style.display = 'none';
            showMessage('register-message', '', false); // Clear message
            showMessage('voter-login-message', '', false); // Clear message
        });
    }

    // --- Forgot Password Toggle (from Voter Login) ---
    const showForgotPasswordLink = document.getElementById('show-forgot-password-link');
    const showVoterLoginFromForgotLink = document.getElementById('show-voter-login-from-forgot-link');
    if (showForgotPasswordLink) {
        showForgotPasswordLink.addEventListener('click', (e) => {
            e.preventDefault();
            voterLoginBox.style.display = 'none';
            forgotPasswordBox.style.display = 'block';
            registerBox.style.display = 'none';
            showMessage('voter-login-message', '', false); // Clear message
            showMessage('forgot-password-message', '', false); // Clear message
        });
    }
    if (showVoterLoginFromForgotLink) {
        showVoterLoginFromForgotLink.addEventListener('click', (e) => {
            e.preventDefault();
            forgotPasswordBox.style.display = 'none';
            voterLoginBox.style.display = 'block';
            registerBox.style.display = 'none';
            showMessage('forgot-password-message', '', false); // Clear message
            showMessage('voter-login-message', '', false); // Clear message
        });
    }

    // --- Password Toggle Buttons ---
    const toggleVoterPasswordBtn = document.getElementById('toggle-voter-password');
    const toggleAdminPasswordBtn = document.getElementById('toggle-admin-password');
    const toggleRegisterPasswordBtn = document.getElementById('toggle-register-password');
    const toggleConfirmPasswordBtn = document.getElementById('toggle-confirm-password'); // Corrected typo here

    if (toggleVoterPasswordBtn) toggleVoterPasswordBtn.addEventListener('click', () => togglePassword('voter-password'));
    if (toggleAdminPasswordBtn) toggleAdminPasswordBtn.addEventListener('click', () => togglePassword('admin-password'));
    if (toggleRegisterPasswordBtn) toggleRegisterPasswordBtn.addEventListener('click', () => togglePassword('register-password'));
    if (toggleConfirmPasswordBtn) toggleConfirmPasswordBtn.addEventListener('click', () => togglePassword('confirm-password'));

    // --- Real-time Password Strength Checker for Register ---
    const registerPasswordInput = document.getElementById('register-password');
    if (registerPasswordInput) {
        registerPasswordInput.addEventListener('input', () => {
            checkPasswordStrength(registerPasswordInput.value);
        });
    }

    // --- Voter Login Form Submission ---
    const voterLoginForm = document.getElementById('voter-login-form');
    if (voterLoginForm) {
        voterLoginForm.addEventListener('submit', (event) => {
            event.preventDefault();
            const formData = new FormData(voterLoginForm);
            fetch('api/login.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    showMessage('voter-login-message', data.message, !data.success);
                    if (data.success) {
                        setTimeout(() => { window.location.href = '/Ethio Online Voting/index.php'; }, 1500);
                    }
                })
                .catch(err => {
                    console.error('Voter Login Error:', err);
                    showMessage('voter-login-message', 'A network or server error occurred. Please try again.');
                });
        });
    }
    // --- Admin Login Form Submission ---
    const adminLoginForm = document.getElementById('admin-login-form');
    if (adminLoginForm) {
        adminLoginForm.addEventListener('submit', (event) => {
            event.preventDefault();
            const formData = new FormData(adminLoginForm);
            fetch('api/admin_login.php', { method: 'POST', body: formData })
                .then(res => {
                    if (!res.ok) {
                        throw new Error('Network response was not ok ' + res.statusText);
                    }
                    return res.json();
                })
                .then(data => {
                    showMessage('admin-login-message', data.message, !data.success);
                    if (data.success) {
                        setTimeout(() => {
                            // Redirect to the admin dashboard
                            window.location.href = 'admin/admin.php'; // or '/Ethio Online Voting/admin/admin.php'
                        }, 1500);
                    }
                })
                .catch(err => {
                    console.error('Admin Login Error:', err);
                    showMessage('admin-login-message', 'A network or server error occurred. Please try again.');
                });
        });
    }

    // --- Forgot Password Form Submission ---
    const forgotPasswordForm = document.getElementById('forgot-password-form');
    if (forgotPasswordForm) {
        forgotPasswordForm.addEventListener('submit', (event) => {
            event.preventDefault();
            const formData = new FormData(forgotPasswordForm);
            fetch('api/forgot_password.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    showMessage('forgot-password-message', data.message, !data.success);
                    if (data.success) {
                        forgotPasswordForm.reset();
                        setTimeout(() => {
                            forgotPasswordBox.style.display = 'none';
                            voterLoginBox.style.display = 'block';
                            showMessage('voter-login-message', 'Password reset instructions sent. Please check your phone.', false);
                        }, 2500);
                    }
                })
                .catch(err => {
                    console.error('Forgot Password Error:', err);
                    showMessage('forgot-password-message', 'A network or server error occurred. Please try again.');
                });
        });
    }

    // --- Registration Form Submission (Voters Only) ---
    const registerForm = document.getElementById('register-form');
    if (registerForm) {
        registerForm.addEventListener('submit', (event) => {
            event.preventDefault();

            // Client-side validation for FAN
            const fanInput = document.getElementById('register-fan');
            const fanValue = fanInput.value;
            if (!/^\d{16}$/.test(fanValue)) {
                return showMessage('register-message', 'National ID (FAN) must be exactly 16 digits long.');
            }

            // Client-side validation for Name fields (first, last, grandfather)
            const firstNameInput = document.getElementById('register-firstname');
            const lastNameInput = document.getElementById('register-lastname');
            const grandFNameInput = document.getElementById('register-grandfname');

            const nameRegex = /^[A-Za-z\s.'-]+$/; // Allows letters, spaces, periods, apostrophes, hyphens

            if (!nameRegex.test(firstNameInput.value)) {
                return showMessage('register-message', 'First Name can only contain letters, spaces, periods, apostrophes, or hyphens.');
            }
            if (!nameRegex.test(lastNameInput.value)) {
                return showMessage('register-message', 'Last Name can only contain letters, spaces, periods, apostrophes, or hyphens.');
            }
            if (!nameRegex.test(grandFNameInput.value)) {
                return showMessage('register-message', 'Grandfather\'s Name can only contain letters, spaces, periods, apostrophes, or hyphens.');
            }

            // Client-side validation for Phone Number
            const phoneInput = document.getElementById('register-phone');
            const phoneValue = phoneInput.value;
            const phoneRegex = /^09\d{8}$/; // Starts with 09, followed by 8 digits (total 10)

            if (!phoneRegex.test(phoneValue)) {
                return showMessage('register-message', 'Phone Number must be exactly 10 digits and start with "09".');
            }


            const password = document.getElementById('register-password').value;
            const confirmPassword = document.getElementById('confirm-password').value;
            if (password !== confirmPassword) {
                return showMessage('register-message', "Passwords do not match.");
            }
            if (!isPasswordStrong(password)) {
                return showMessage('register-message', 'Password is not strong enough. Please meet all requirements.');
            }
            const formData = new FormData(registerForm);
            fetch('api/register.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    showMessage('register-message', data.message, !data.success);
                    if (data.success) {
                        registerForm.reset();
                        checkPasswordStrength('');
                        setTimeout(() => {
                            registerBox.style.display = 'none';
                            voterLoginBox.style.display = 'block';
                            showMessage('voter-login-message', 'Registration submitted. Please wait for approval to log in.', false);
                        }, 2500);
                    }
                })
                .catch(err => {
                    console.error('Registration Error:', err);
                    showMessage('register-message', 'A network or server error occurred. Please try again.');
                });
        });
    }
});
/**
 * Toggles the visibility of a password input field.
 * @param {string} inputId The ID of the password input element.
 */
function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    if (input) {
        input.type = input.type === 'password' ? 'text' : 'password';
    }
}

/**
 * Displays a message (error or success) to the user.
 * @param {string} elementId The ID of the message container element.
 * @param {string} message The message text to display.
 * @param {boolean} isError True for an error message, false for a success message.
 */
function showMessage(elementId, message, isError = true) {
    const messageEl = document.getElementById(elementId);
    if (messageEl) {
        messageEl.textContent = message;
        messageEl.className = 'form-message'; // Reset classes
        messageEl.classList.add(isError ? 'error' : 'success');
        messageEl.style.display = 'block';
    }
}

/**
 * Checks the strength of a password in real-time and updates the UI.
 * @param {string} password The password string to check.
 */
function checkPasswordStrength(password) {
    const checks = {
        length: password.length >= 8,
        upper: /[A-Z]/.test(password),
        lower: /[a-z]/.test(password),
        num: /[0-9]/.test(password)
    };
    updateRequirement('length-req', checks.length);
    updateRequirement('upper-req', checks.upper);
    updateRequirement('lower-req', checks.lower);
    updateRequirement('num-req', checks.num);
}

/**
 * Updates a single password requirement list item in the UI.
 * @param {string} elementId The ID of the <li> element.
 * @param {boolean} isValid True if the requirement is met.
 */
function updateRequirement(elementId, isValid) {
    const reqElement = document.getElementById(elementId);
    if (reqElement) {
        if (isValid) {
            reqElement.classList.remove('invalid');
            reqElement.classList.add('valid');
        } else {
            reqElement.classList.remove('valid');
            reqElement.classList.add('invalid');
        }
    }
}

/**
 * Returns true if the password meets all strength requirements.
 * @param {string} password The password string to validate.
 * @returns {boolean}
 */
function isPasswordStrong(password) {
    return password.length >= 8 && /[A-Z]/.test(password) && /[a-z]/.test(password) && /[0-9]/.test(password);
}

document.addEventListener('DOMContentLoaded', () => {
    // --- Voter/Admin Toggle ---
    const voterToggle = document.getElementById('voter-toggle');
    const adminToggle = document.getElementById('admin-toggle');
    const voterLoginBox = document.getElementById('voter-login-box');
    const adminLoginBox = document.getElementById('admin-login-box');
    const registerBox = document.getElementById('register-box');
    const forgotPasswordBox = document.getElementById('forgot-password-box');

    if (voterToggle && adminToggle && voterLoginBox && adminLoginBox) {
        voterToggle.addEventListener('click', () => {
            voterToggle.classList.add('active');
            adminToggle.classList.remove('active');
            voterLoginBox.style.display = 'block';
            adminLoginBox.style.display = 'none';
            registerBox.style.display = 'none';
            forgotPasswordBox.style.display = 'none';
            // Clear messages when switching forms
            showMessage('voter-login-message', '', false);
            showMessage('admin-login-message', '', false);
        });

        adminToggle.addEventListener('click', () => {
            adminToggle.classList.add('active');
            voterToggle.classList.remove('active');
            adminLoginBox.style.display = 'block';
            voterLoginBox.style.display = 'none';
            registerBox.style.display = 'none';
            forgotPasswordBox.style.display = 'none';
            // Clear messages when switching forms
            showMessage('voter-login-message', '', false);
            showMessage('admin-login-message', '', false);
        });
    }

    // --- Register Toggle (from Voter Login) ---
    const showRegisterLink = document.getElementById('show-register-link');
    const showVoterLoginLink = document.getElementById('show-voter-login-link');
    if (showRegisterLink) {
        showRegisterLink.addEventListener('click', (e) => {
            e.preventDefault();
            voterLoginBox.style.display = 'none';
            registerBox.style.display = 'block';
            forgotPasswordBox.style.display = 'none';
            showMessage('voter-login-message', '', false); // Clear message
            showMessage('register-message', '', false); // Clear message
        });
    }
    if (showVoterLoginLink) {
        showVoterLoginLink.addEventListener('click', (e) => {
            e.preventDefault();
            registerBox.style.display = 'none';
            voterLoginBox.style.display = 'block';
            forgotPasswordBox.style.display = 'none';
            showMessage('register-message', '', false); // Clear message
            showMessage('voter-login-message', '', false); // Clear message
        });
    }

    // --- Forgot Password Toggle (from Voter Login) ---
    const showForgotPasswordLink = document.getElementById('show-forgot-password-link');
    const showVoterLoginFromForgotLink = document.getElementById('show-voter-login-from-forgot-link');
    if (showForgotPasswordLink) {
        showForgotPasswordLink.addEventListener('click', (e) => {
            e.preventDefault();
            voterLoginBox.style.display = 'none';
            forgotPasswordBox.style.display = 'block';
            registerBox.style.display = 'none';
            showMessage('voter-login-message', '', false); // Clear message
            showMessage('forgot-password-message', '', false); // Clear message
        });
    }
    if (showVoterLoginFromForgotLink) {
        showVoterLoginFromForgotLink.addEventListener('click', (e) => {
            e.preventDefault();
            forgotPasswordBox.style.display = 'none';
            voterLoginBox.style.display = 'block';
            registerBox.style.display = 'none';
            showMessage('forgot-password-message', '', false); // Clear message
            showMessage('voter-login-message', '', false); // Clear message
        });
    }

    // --- Password Toggle Buttons ---
    const toggleVoterPasswordBtn = document.getElementById('toggle-voter-password');
    const toggleAdminPasswordBtn = document.getElementById('toggle-admin-password');
    const toggleRegisterPasswordBtn = document.getElementById('toggle-register-password');
    const toggleConfirmPasswordBtn = document.getElementById('toggle-confirm-password'); // Corrected typo here

    if (toggleVoterPasswordBtn) toggleVoterPasswordBtn.addEventListener('click', () => togglePassword('voter-password'));
    if (toggleAdminPasswordBtn) toggleAdminPasswordBtn.addEventListener('click', () => togglePassword('admin-password'));
    if (toggleRegisterPasswordBtn) toggleRegisterPasswordBtn.addEventListener('click', () => togglePassword('register-password'));
    if (toggleConfirmPasswordBtn) toggleConfirmPasswordBtn.addEventListener('click', () => togglePassword('confirm-password'));

    // --- Real-time Password Strength Checker for Register ---
    const registerPasswordInput = document.getElementById('register-password');
    if (registerPasswordInput) {
        registerPasswordInput.addEventListener('input', () => {
            checkPasswordStrength(registerPasswordInput.value);
        });
    }

    // --- Voter Login Form Submission ---
    const voterLoginForm = document.getElementById('voter-login-form');
    if (voterLoginForm) {
        voterLoginForm.addEventListener('submit', (event) => {
            event.preventDefault();
            const formData = new FormData(voterLoginForm);
            fetch('api/login.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    showMessage('voter-login-message', data.message, !data.success);
                    if (data.success) {
                        setTimeout(() => { window.location.href = '/Ethio Online Voting/index.php'; }, 1500);
                    }
                })
                .catch(err => {
                    console.error('Voter Login Error:', err);
                    showMessage('voter-login-message', 'A network or server error occurred. Please try again.');
                });
        });
    }
    // --- Admin Login Form Submission ---
    const adminLoginForm = document.getElementById('admin-login-form');
    if (adminLoginForm) {
        adminLoginForm.addEventListener('submit', (event) => {
            event.preventDefault();
            const formData = new FormData(adminLoginForm);
            fetch('api/admin_login.php', { method: 'POST', body: formData })
                .then(res => {
                    if (!res.ok) {
                        throw new Error('Network response was not ok ' + res.statusText);
                    }
                    return res.json();
                })
                .then(data => {
                    showMessage('admin-login-message', data.message, !data.success);
                    if (data.success) {
                        setTimeout(() => {
                            // Redirect to the admin dashboard
                            window.location.href = 'admin/admin.php'; // or '/Ethio Online Voting/admin/admin.php'
                        }, 1500);
                    }
                })
                .catch(err => {
                    console.error('Admin Login Error:', err);
                    showMessage('admin-login-message', 'A network or server error occurred. Please try again.');
                });
        });
    }

    // --- Forgot Password Form Submission ---
    const forgotPasswordForm = document.getElementById('forgot-password-form');
    if (forgotPasswordForm) {
        forgotPasswordForm.addEventListener('submit', (event) => {
            event.preventDefault();
            const formData = new FormData(forgotPasswordForm);
            fetch('api/forgot_password.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    showMessage('forgot-password-message', data.message, !data.success);
                    if (data.success) {
                        forgotPasswordForm.reset();
                        setTimeout(() => {
                            forgotPasswordBox.style.display = 'none';
                            voterLoginBox.style.display = 'block';
                            showMessage('voter-login-message', 'Password reset instructions sent. Please check your phone.', false);
                        }, 2500);
                    }
                })
                .catch(err => {
                    console.error('Forgot Password Error:', err);
                    showMessage('forgot-password-message', 'A network or server error occurred. Please try again.');
                });
        });
    }

    // --- Registration Form Submission (Voters Only) ---
    const registerForm = document.getElementById('register-form');
    if (registerForm) {
        registerForm.addEventListener('submit', (event) => {
            event.preventDefault();

            // Client-side validation for FAN
            const fanInput = document.getElementById('register-fan');
            const fanValue = fanInput.value;
            if (!/^\d{16}$/.test(fanValue)) {
                return showMessage('register-message', 'National ID (FAN) must be exactly 16 digits long.');
            }

            // Client-side validation for Name fields (first, last, grandfather)
            const firstNameInput = document.getElementById('register-firstname');
            const lastNameInput = document.getElementById('register-lastname');
            const grandFNameInput = document.getElementById('register-grandfname');

            const nameRegex = /^[A-Za-z\s.'-]+$/; // Allows letters, spaces, periods, apostrophes, hyphens

            if (!nameRegex.test(firstNameInput.value)) {
                return showMessage('register-message', 'First Name can only contain letters, spaces, periods, apostrophes, or hyphens.');
            }
            if (!nameRegex.test(lastNameInput.value)) {
                return showMessage('register-message', 'Last Name can only contain letters, spaces, periods, apostrophes, or hyphens.');
            }
            if (!nameRegex.test(grandFNameInput.value)) {
                return showMessage('register-message', 'Grandfather\'s Name can only contain letters, spaces, periods, apostrophes, or hyphens.');
            }

            // Client-side validation for Phone Number
            const phoneInput = document.getElementById('register-phone');
            const phoneValue = phoneInput.value;
            const phoneRegex = /^09\d{8}$/; // Starts with 09, followed by 8 digits (total 10)

            if (!phoneRegex.test(phoneValue)) {
                return showMessage('register-message', 'Phone Number must be exactly 10 digits and start with "09".');
            }


            const password = document.getElementById('register-password').value;
            const confirmPassword = document.getElementById('confirm-password').value;
            if (password !== confirmPassword) {
                return showMessage('register-message', "Passwords do not match.");
            }
            if (!isPasswordStrong(password)) {
                return showMessage('register-message', 'Password is not strong enough. Please meet all requirements.');
            }
            const formData = new FormData(registerForm);
            fetch('api/register.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    showMessage('register-message', data.message, !data.success);
                    if (data.success) {
                        registerForm.reset();
                        checkPasswordStrength('');
                        setTimeout(() => {
                            registerBox.style.display = 'none';
                            voterLoginBox.style.display = 'block';
                            showMessage('voter-login-message', 'Registration submitted. Please wait for approval to log in.', false);
                        }, 2500);
                    }
                })
                .catch(err => {
                    console.error('Registration Error:', err);
                    showMessage('register-message', 'A network or server error occurred. Please try again.');
                });
        });
    }
});