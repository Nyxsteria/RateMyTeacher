const requestPanel = document.getElementById("request-panel");
const resetPanel = document.getElementById("reset-panel");
const requestForm = document.getElementById("request-form");
const resetForm = document.getElementById("reset-form");
const requestMessage = document.getElementById("request-message");
const resetMessage = document.getElementById("reset-message");
const requestCsrf = document.getElementById("request-csrf-token");
const resetCsrf = document.getElementById("reset-csrf-token");
const resetToken = document.getElementById("reset-token");
const resetButton = resetForm.querySelector('button[type="submit"]');
const query = new URLSearchParams(window.location.search);
const tokenFromUrl = query.get("token") || "";
const isResetMode = /^[a-f0-9]{64}$/i.test(tokenFromUrl);

if (isResetMode) {
    requestPanel.hidden = true;
    resetPanel.hidden = false;
    resetToken.value = tokenFromUrl;
    // Keep the one-time token out of the address bar and subsequent browser history.
    window.history.replaceState(null, "", window.location.pathname);
}

async function loadCsrfToken() {
    try {
        const response = await fetch("../php/csrf-token.php", {
            credentials: "same-origin",
            cache: "no-store",
            headers: { Accept: "application/json" },
        });
        const data = await response.json();
        if (!response.ok || !data.success || !data.csrf_token) {
            throw new Error("Could not initialize the secure form.");
        }
        requestCsrf.value = data.csrf_token;
        resetCsrf.value = data.csrf_token;
        return true;
    } catch (error) {
        const message = isResetMode ? resetMessage : requestMessage;
        message.textContent = "Unable to initialize the secure form. Reload the page and try again.";
        return false;
    }
}

async function submitForm(event, form, message, button, defaultText) {
    event.preventDefault();
    if (!requestCsrf.value || !resetCsrf.value) {
        message.textContent = "The security token is not ready. Please try again.";
        if (await loadCsrfToken()) {
            message.textContent = "Security is ready. Submit the form again.";
        }
        return;
    }

    if (form === resetForm) {
        const password = document.getElementById("new-password").value;
        const confirmation = document.getElementById("confirm-password").value;
        if (password !== confirmation) {
            message.textContent = "The passwords do not match.";
            document.getElementById("confirm-password").focus();
            return;
        }
    }

    message.textContent = form === requestForm ? "If an account matches that email, a reset link will be sent shortly." : "Updating your password…";
    button.disabled = true;
    button.textContent = form === requestForm ? "Sending…" : "Updating…";

    try {
        const response = await fetch(form.action, {
            method: "POST",
            body: new FormData(form),
            credentials: "same-origin",
            cache: "no-store",
            headers: { Accept: "application/json" },
        });
        const data = await response.json();
        message.textContent = data.message || defaultText;

        if (form === resetForm && response.ok && data.success) {
            resetForm.reset();
            resetToken.value = "";
            resetButton.textContent = "Password updated";
            resetButton.disabled = true;
        } else if (response.status === 403) {
            await loadCsrfToken();
        }
    } catch (error) {
        message.textContent = "Unable to connect to the server. Please try again.";
    } finally {
        if (!(form === resetForm && resetToken.value === "")) {
            button.disabled = false;
            button.textContent = defaultText;
        }
    }
}

requestForm.addEventListener("submit", (event) => submitForm(
    event,
    requestForm,
    requestMessage,
    requestForm.querySelector('button[type="submit"]'),
    "Send reset link"
));

resetForm.addEventListener("submit", (event) => submitForm(
    event,
    resetForm,
    resetMessage,
    resetButton,
    "Update password"
));

loadCsrfToken();
