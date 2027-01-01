const passwordButton = document.querySelector('.password-toggle');
const passwordInput = document.querySelector('#password');

passwordButton.addEventListener('click', () => {
    const visible = passwordInput.type === 'password';
    passwordInput.type = visible ? 'text' : 'password';
    passwordButton.textContent = visible ? 'Hide' : 'Show';
    passwordButton.setAttribute('aria-pressed', String(visible));
});
