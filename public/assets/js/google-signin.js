
function initializeGoogleSignIn() {
    const googleContainer = document.getElementById('google-signin');

    if (!googleContainer || !window.google?.accounts?.id) {
        return;
    }

    const clientId = googleContainer.dataset.clientId;
    const csrfToken = googleContainer.dataset.csrfToken;
    const errorBox = document.getElementById('google-error');
    const privacyCheckbox = document.querySelector(
    'input[name="privacy_agreement"]'
);

if (privacyCheckbox) {
    privacyCheckbox.addEventListener('change', function () {
        if (this.checked && errorBox) {
            errorBox.textContent = '';
            errorBox.style.display = 'none';
        }
    });
}

    google.accounts.id.initialize({
        client_id: clientId,
        callback: handleGoogleCredential
    });

    google.accounts.id.renderButton(googleContainer, {
    theme: 'outline',
    size: 'large',
    shape: 'rectangular',
    text: 'continue_with',
    width: googleContainer.clientWidth
});

    async function handleGoogleCredential(response) {
        console.log('Google credential received:', !!response.credential);
        if (errorBox) {
            errorBox.textContent = '';
            errorBox.style.display = 'none';
        }

        // Require privacy policy acceptance for new registrations.
        let privacyAgreement = '';

        if (document.body.classList.contains('register-page')) {
            const checkbox = document.querySelector(
                'input[name="privacy_agreement"]'
            );

            if (!checkbox || !checkbox.checked) {
                showError(
                    'Please accept the Data Privacy Policy before continuing.'
                );
                return;
            }

            privacyAgreement = '1';
        }

        try {
            const formData = new URLSearchParams();

            formData.append('credential', response.credential);
            formData.append('csrf_token', csrfToken);
            formData.append('privacy_agreement', privacyAgreement);

            console.log('Sending Google credential to PHP...');
            const result = await fetch(
                '../app/auth/google_process.php',
                {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    credentials: 'same-origin',
                    body: formData
                }
            );

            const data = await result.json();

            if (!result.ok || !data.success) {
                throw new Error(
                    data.message || 'Google sign-in failed.'
                );
            }

            window.location.href = data.redirect;

        } catch (error) {
            showError(error.message);
        }
    }

    function showError(message) {
        if (errorBox) {
            errorBox.textContent = message;
            errorBox.style.display = 'block';
        } else {
            alert(message);
        }
    }
}
