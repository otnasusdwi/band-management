//

// Tampilkan/sembunyikan kata sandi.
document.querySelectorAll('[data-toggle-password]').forEach((button) => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.togglePassword);
        if (!input) return;
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.textContent = show ? 'Sembunyikan' : 'Tampilkan';
        input.focus();
    });
});

// Cegah pengiriman ganda dan tampilkan status proses.
document.querySelectorAll('[data-auth-form]').forEach((form) => {
    form.addEventListener('submit', () => {
        const button = form.querySelector('[data-submit-button]');
        if (!button) return;
        button.disabled = true;
        if (button.dataset.loadingText) button.textContent = button.dataset.loadingText;
    });
});
