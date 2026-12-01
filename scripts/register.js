const studentTab = document.getElementById("student-tab");
const teacherTab = document.getElementById("teacher-tab");
const roleField = document.getElementById("role");
const description = document.getElementById("register-description");

function selectRole(role) {
    const isTeacher = role === "Teacher";

    roleField.value = isTeacher ? "Teacher" : "Student";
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

// Honor an optional role context, for example register.html?role=teacher.
const requestedRole = new URLSearchParams(window.location.search).get("role");
if (requestedRole && requestedRole.toLowerCase() === "teacher") {
    selectRole("Teacher");
} else {
    selectRole("Student");
}
