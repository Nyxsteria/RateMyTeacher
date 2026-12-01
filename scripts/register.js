const studentTab = document.getElementById("student-tab");
const teacherTab = document.getElementById("teacher-tab");
const roleField = document.getElementById("role");
const description = document.getElementById("register-description");
const form = document.getElementById("register-form");
const csrfField = document.getElementById("csrf-token-register");
const message = document.getElementById("register-message");
const passwordField = document.getElementById("password");
const togglePassword = document.querySelector(".toggle-password");
const submitButton = form.querySelector('button[type="submit"]');

function selectRole(role) {
    const isTeacher = role === "Teacher";
n    roleField.value = isTeacher ? "Teacher" : "Student";
    studentTab.classList.toggle("active", !isTeacher);
    teacherTab.classList.toggle("active", isTeacher);
    studentTab.setAttribute("aria-pressed", String(!isTeacher));
    teacherTab.setAttribute("aria-pressed", String(isTeacher));
    description.textContent = isTeacher
        ? "Join as a teacher to manage your profile and view feedback."
        : "Join as a student to review teachers and share feedback.";
}

studentTab.addEventListener("click", () => selectRole("Student"));
teacherTab.addEventListener("click", () => selectRole("Teacher"));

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
            throw new Error("Could not initialize the secure registration form.");
        }
        csrfField.value = data.csrf_token;
        submitButton.disabled = false;
        return true;
    } catch (error) {
        csrfField.value = "";
        message.textContent = "Unable to initialize the secure form. Please reload and try again.";
        return false;
    }
}

form.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (!csrfField.value) {
        message.textContent = "The security token is not ready. Please try again.";
        await loadCsrfToken();
        return;
    }

    message.textContent = "Creating your account…";
    submitButton.disabled = true;

    try {
        const response = await fetch(form.action, {
            method: "POST",
            body: new FormData(form),
            credentials: "same-origin",
            cache: "no-store",
            headers: { Accept: "application/json" },
        });
        const data = await response.json();
        message.textContent = data.message || "Unable to create the account.";

        if (response.ok && data.success) {
            form.reset();
            selectRole("Student");
            // register.php rotates the CSRF token after a successful insert.
            await loadCsrfToken();
        } else if (response.status === 403) {
            await loadCsrfToken();
        }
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
