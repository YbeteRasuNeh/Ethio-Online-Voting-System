document.addEventListener('DOMContentLoaded', () => {
    const loginForm = document.getElementById('admin-login-form');
    const messageEl = document.getElementById('login-message');

    if (loginForm) {
        loginForm.addEventListener('submit', (event) => {
            event.preventDefault();
            const formData = new FormData(loginForm);
            const submitButton = loginForm.querySelector('button[type="submit"]');
            submitButton.disabled = true;
            submitButton.textContent = 'Signing In...';

            fetch('../api/admin_login.php', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    messageEl.textContent = data.message;
                    messageEl.className = `form-message ${data.success ? 'success' : 'error'}`;
                    messageEl.style.display = 'block';

                    if (data.success) {
                        setTimeout(() => {
                            window.location.href = 'admin.php';
                        }, 1000);
                    } else {
                        submitButton.disabled = false;
                        submitButton.textContent = 'Sign In';
                    }
                })
                .catch(error => {
                    console.error('Admin Login Error:', error);
                    messageEl.textContent = 'A network or server error occurred. Please try again.';
                    messageEl.className = 'form-message error';
                    messageEl.style.display = 'block';
                    submitButton.disabled = false;
                    submitButton.textContent = 'Sign In';
                });
        });
    }
});