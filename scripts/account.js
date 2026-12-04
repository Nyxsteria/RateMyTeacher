const form = document.getElementById("account-form");
const message = document.getElementById("account-message");
const submitButton = document.getElementById("save-account");
const newPassword = document.getElementById("new-password");
const confirmPassword = document.getElementById("confirm-password");

if (form) {
    form.addEventListener("submit", async (event) => {
        event.preventDefault();
        if (newPassword.value !== confirmPassword.value) {
            message.textContent = "New password and confirmation do not match.";
            confirmPassword.focus();
            return;
        }

        submitButton.disabled = true;
        message.textContent = "Saving your account details…";
        try {
            const response = await fetch(form.action, {
                method: "POST",
                body: new FormData(form),
                credentials: "same-origin",
                cache: "no-store",
                headers: { Accept: "application/json" },
            });
            const data = await response.json();
            message.textContent = data.message || "Unable to update your account.";
            if (response.ok && data.success && data.redirect) {
                window.location.assign(data.redirect);
            } else if (response.status === 403 && /session expired/i.test(data.message || "")) {
                window.location.reload();
            }
        } catch (error) {
            message.textContent = "Unable to connect to the server. Please try again.";
        } finally {
            submitButton.disabled = false;
        }
    });
}
