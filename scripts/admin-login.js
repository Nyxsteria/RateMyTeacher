const form = document.getElementById("admin-login-form");
const csrfField = document.getElementById("csrf-token-admin");
const message = document.getElementById("admin-login-message");
const submitButton = form.querySelector('button[type="submit"]');

async function loadCsrfToken() {
    submitButton.disabled = true;
    try {
        const response = await fetch("../php/csrf-token.php", {
            credentials: "same-origin",
            cache: "no-store",
            headers: { Accept: "application/json" },
        });
        const data = await response.json();
        if (!response.ok || !data.success || !data.csrf_token) {
            throw new Error("Could not initialize the secure sign-in form.");
        }
        csrfField.value = data.csrf_token;
        submitButton.disabled = false;
    } catch (error) {
        csrfField.value = "";
        message.textContent = "Unable to initialize the secure form. Reload the page and try again.";
    }
}

form.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (!csrfField.value) {
        message.textContent = "The security token is not ready. Reloading it now…";
        await loadCsrfToken();
        return;
    }
    submitButton.disabled = true;
    message.textContent = "Signing in…";
    try {
        const response = await fetch(form.action, {
            method: "POST",
            body: new FormData(form),
            credentials: "same-origin",
            cache: "no-store",
            headers: { Accept: "application/json" },
        });
        const data = await response.json();
        message.textContent = data.message || "Unable to sign in.";
        if (response.ok && data.success && data.redirect) {
            window.location.assign(data.redirect);
        } else if (response.status === 403) {
            await loadCsrfToken();
        }
    } catch (error) {
        message.textContent = "Unable to connect to the server. Please try again.";
    } finally {
        submitButton.disabled = false;
    }
});

loadCsrfToken();
