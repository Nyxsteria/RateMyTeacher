// -----------------------------------------------------------------------------
// ELEMENTS
// -----------------------------------------------------------------------------

const studentTab = document.getElementById("student-tab");
const teacherTab = document.getElementById("teacher-tab");

const description = document.getElementById("login-description");
const registerLink = document.getElementById("register-link");

const passwordField = document.getElementById("password");
const togglePassword = document.querySelector(".toggle-password");

const roleField = document.getElementById("role");

// -----------------------------------------------------------------------------
// STUDENT LOGIN
// -----------------------------------------------------------------------------

studentTab.addEventListener("click", () => {

    studentTab.classList.add("active");
    teacherTab.classList.remove("active");

    roleField.value = "Student";

    description.textContent =
        "Sign in to review teachers, write feedback and manage your account.";

    registerLink.textContent =
        "Create Student Account";

    registerLink.href =
        "../pages/register.php";
});

// -----------------------------------------------------------------------------
// TEACHER LOGIN
// -----------------------------------------------------------------------------

teacherTab.addEventListener("click", () => {

    teacherTab.classList.add("active");
    studentTab.classList.remove("active");

    roleField.value = "Teacher";

    description.textContent =
        "Sign in to manage your profile, monitor reviews and view feedback.";

    registerLink.textContent =
        "Claim Teacher Profile";

    registerLink.href =
        "../pages/claim-teacher.php";
});

// -----------------------------------------------------------------------------
// SHOW / HIDE PASSWORD
// -----------------------------------------------------------------------------

togglePassword.addEventListener("click", () => {

    if (passwordField.type === "password") {

        passwordField.type = "text";

        togglePassword.classList.remove("fa-eye");
        togglePassword.classList.add("fa-eye-slash");

    } else {

        passwordField.type = "password";

        togglePassword.classList.remove("fa-eye-slash");
        togglePassword.classList.add("fa-eye");
    }
});

// -----------------------------------------------------------------------------
// DEFAULT VALUES
// -----------------------------------------------------------------------------

roleField.value = "Student";