const form = document.getElementById('review-form');

if (form) {
    const submitButton = document.getElementById('submit-review');
    const message = document.getElementById('review-message');

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        submitButton.disabled = true;
        message.textContent = 'Submitting your review…';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin',
                cache: 'no-store',
                headers: { Accept: 'application/json' },
            });
            const data = await response.json();
            message.textContent = data.message || 'Unable to submit your review.';
            message.classList.toggle('success-message', response.ok && data.success);
            message.classList.toggle('error-message', !response.ok || !data.success);

            if (response.ok && data.success) {
                form.reset();
                window.setTimeout(() => window.location.reload(), 700);
            }
        } catch (error) {
            message.textContent = 'Unable to connect to the server. Please try again.';
            message.classList.add('error-message');
        } finally {
            submitButton.disabled = false;
        }
    });
}
