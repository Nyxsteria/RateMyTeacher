const studentTab = document.getElementById("student-tab");
const teacherTab = document.getElementById("teacher-tab");
const description = document.getElementById("login-description");
const registerLink = document.getElementById("register-link");
const roleField = document.getElementById("role");
const form = document.getElementById("login-form");
const passwordField = document.getElementById("password");
const togglePassword = document.querySelector(".toggle-password");
const message = document.getElementById("login-message");
const csrfField = document.getElementById("csrf-token-login");

function selectRole(role) {
    const isTeacher = role === "Teacher";
    roleField.value = isTeacher ? "Teacher" : "Student";
    studentTab.classList.toggle("active", !isTeacher);
    teacherTab.classList.toggle("active", isTeacher);
    studentTab.setAttribute("aria-pressed", String(!isTeacher));
    teacherTab.setAttribute("aria-pressed", String(isTeacher));
    description.textContent = isTeacher
        ? "Sign in to manage your profile, monitor reviews and view feedback."
        : "Sign in to review teachers, write feedback and manage your account.";
    registerLink.textContent = isTeacher ? "Create Teacher Account" : "Create Student Account";
    registerLink.href = isTeacher ? "register.html?role=teacher" : "register.html";
}

studentTab.addEventListener("click", () => selectRole("Student"));
teacherTab.addEventListener("click", () => selectRole("Teacher"));

async function loadCsrfToken() {
    try {
        const response = await fetch("../php/csrf-token.php", { credentials: "same-origin" });
        const data = await response.json();
        if (!response.ok || !data.success) throw new Error("Could not initialize the secure login form.");
        csrfField.value = data.csrf_token;
    } catch (error) {
        message.textContent = "Unable to connect to the server. Please reload and try again.";
        form.querySelector("button[type=submit]").disabled = true;
    }
}

form.addEventListener("submit", async (event) => {
    event.preventDefault();
    message.textContent = "Signing in…";
    const submitButton = form.querySelector("button[type=submit]");
    submitButton.disabled = true;

    try {
        const response = await fetch(form.action, {
            method: "POST",
            body: new FormData(form),
            credentials: "same-origin",
            headers: { Accept: "application/json" },
        });
        const data = await response.json();
        message.textContent = data.message || "Unable to sign in.";
        if (response.ok && data.success && data.redirect) {
            window.location.assign(data.redirect);
            return;
        }
        if (response.status === 403) await loadCsrfToken();
    } catch (error) {
        message.textContent = "Unable to connect to the server. Please try again.";
    } finally {
        submitButton.disabled = false;
    }
});

function togglePasswordVisibility() {
    const showing = passwordField.type === "password";
    passwordField.type = showing ? "text" : "password";
    togglePassword.classList.toggle("fa-eye", !showing);
    togglePassword.classList.toggle("fa-eye-slash", showing);
    togglePassword.setAttribute("aria-label", showing ? "Hide password" : "Show password");
}

togglePassword.addEventListener("click", togglePasswordVisibility);
togglePassword.addEventListener("keydown", (event) => {
    if (event.key === "Enter" || event.key === " ") {
        event.preventDefault();
        togglePasswordVisibility();
    }
});

const requestedRole = new URLSearchParams(window.location.search).get("role");
selectRole(requestedRole && requestedRole.toLowerCase() === "teacher" ? "Teacher" : "Student");
loadCsrfToken();
