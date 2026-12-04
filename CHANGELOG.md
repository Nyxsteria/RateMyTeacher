# CHANGELOG

**Development documentation for RateMyTeacher**  
**Authored by:** Nyxsteria  
**Written:** 2026-12-04, 10:52 UTC  
**Document scope:** Repository feature history, implementation decisions, function behaviour, known limitations, and future improvements.

## Purpose

This changelog is development documentation rather than a conventional release list alone. It records why features were added, how they operate in the PHP/MySQL application, and the improvements still needed before the project is considered production-ready.

## Development timeline

### 2026-12-04 — Account settings self-service

**Feature branch:** `copilot/admin-functionality`  
**Commit:** [`129ab066bee259f4d4e4aa059c0f22446dc36b9e`](https://github.com/Nyxsteria/RateMyTeacher/commit/129ab066bee259f4d4e4aa059c0f22446dc36b9e)  
**Commit message:** `Add self-service account settings and secure update endpoint`

#### Why it was added

Users previously had no dedicated route for maintaining their account data. A profile/settings page was needed so Students, Teachers, and provisioned Administrators could update personal details without requiring database or administrator intervention.

#### What was added

- Added `pages/profile.php`, an authenticated account-settings page.
- Added `php/update-account.php`, a POST endpoint for profile and password updates.
- Added `scripts/account.js` for client-side form submission and password-confirmation checks.
- Added `styles/account.css` for the responsive settings layout.
- Added navigation between the dashboard, administrator dashboard, account settings, and logout forms.

#### How it works

1. `profile.php` rejects unauthenticated sessions and redirects to the normal login page.
2. The page loads the current user's `users` row by session `user_id` and refuses inactive accounts.
3. The form collects first name, last name, username, email, current password, and optional new password fields.
4. `update-account.php` validates the CSRF token before processing the POST request.
5. Server-side validation limits names to 100 characters, usernames to 50 characters with a restricted character set, and passwords to at least eight characters when changed.
6. The endpoint verifies the submitted current password against the stored password hash.
7. It uses a transaction and `SELECT ... FOR UPDATE` to avoid a race between account verification and update.
8. It rejects duplicate usernames or email addresses.
9. If the user is a Teacher, their `teachers.first_name` and `teachers.last_name` values are updated in the same transaction.
10. The session's display name, username, and email are refreshed after a successful commit.

#### Why these decisions were made

- Password verification was enforced rather than trusting an already logged-in session.
- The password is not changed unless a new password and matching confirmation are supplied.
- The name and username restrictions mirror existing database and application expectations.
- Database transactions keep the `users` and `teachers` records consistent.
- Error responses distinguish validation, authentication, duplicate, and server failure cases.

#### Known limitations and improvements

- Email changes are not confirmed by verification; anyone with account credentials can change the sign-in email.
- The JavaScript does not receive a refreshed CSRF token after certain session changes.
- Profile pictures are not editable despite the database schema containing `profile_picture`.
- The update endpoint should support update throttling or login-attempt monitoring.
- An audit trail should record who changed account fields and when.
- The page needs automated tests for validation, duplicate values, password failures, transaction rollback, and Teacher-record synchronization.
- The account form could use a dedicated success/error state instead of a redirect for every successful save.

### 2026-12-04 — Administration sign-in and control dashboard

**Feature branch:** `copilot/admin-functionality`  
**Commit:** [`ffa449e6bad02d1bd29cdb9b3db0e1befe63a4f3`](https://github.com/Nyxsteria/RateMyTeacher/commit/ffa449e6bad02d1bd29cdb9b3db0e1befe63a4f3)  
**Commit message:** `Add administrator sign-in, dashboard, moderation, and reports`

#### Why it was added

Student and Teacher workflows needed a separated administrative control surface. The feature was intentionally kept separate from public registration: administrator privileges must be provisioned and cannot be acquired through a normal sign-up form.

#### What was added

- Added `pages/admin-login.html` and `scripts/admin-login.js` for dedicated administrator sign-in.
- Added `php/admin-login.php` for credential verification and admin session creation.
- Added `php/admin-guard.php` for server-side role and active-account checks.
- Added `pages/admin.php`, covering summary counts and management tables.
- Added `php/admin-action.php` for user, review, and Teacher actions.
- Added `php/admin-report.php` for date-range CSV review reporting.
- Added `docs/ADMIN_SETUP.md` for secure first-administrator provisioning.
- Added a placeholder file, `__placeholder__`, during the feature commit; it should be removed if no real role is assigned to it.

#### Administrator sign-in

`php/admin-login.php` only accepts a POST request and requires a valid CSRF token. It validates the email, loads a single `users` row matching both `role = 'Admin'` and `account_status = 'Active'`, and verifies the password hash with `password_verify()`.

After verification it regenerates the session ID and stores `logged_in`, `user_id`, `username`, `email`, `first_name`, and `role` in the session. Successful sign-in redirects to `pages/admin.php`.

#### Administrator authorization guard

`php/admin-guard.php` checks the session role and user ID before connecting to the database. It then queries the database again to confirm that the session account is still an active Admin. This prevents an old session or tampered session role from receiving administrative access merely because it displays an Admin role in the browser session.

#### Manage users

`pages/admin.php` loads the latest 100 Student and Teacher accounts. `php/admin-action.php` allows an administrator to set a listed account to `Active` or `Suspended`.

Two protections are deliberate:

- Administrator accounts are not included in the target update query.
- An administrator cannot suspend their own account.

This does not delete users. It disables them as accounts by using `account_status`, which is safer for preserving review and audit relationships.

#### Moderate reviews

The dashboard loads pending, accepted, and rejected reviews, sorted with pending records first. An administrator can change a review to `pending`, `accepted`, or `rejected` through `php/admin-action.php`.

Only reviews with `status = 'accepted'` remain visible in the public teacher-review search workflow. Rejected records are preserved for history and moderation rather than deleted.

#### Manage Teacher records

The Teacher table joins `users` to `teachers` and allows names and verification status to be edited. The action endpoint writes to both tables inside a transaction:

- `users.first_name` and `users.last_name`
- `teachers.first_name` and `teachers.last_name`
- `teachers.verified`

Synchronizing both tables prevents the login/account identity and the public Teacher record from drifting apart.

#### Produce reports

`php/admin-report.php` accepts a `from` date and `to` date, validates that they are real ISO dates in ascending order, and exports matching reviews as UTF-8 CSV. The report includes review ID, submission time, status, rating, Teacher, Student, and comment.

CSV formula injection is mitigated by prefixing values beginning with whitespace, `=`, `+`, `@`, or `-` with an apostrophe.

#### Administrator provisioning and why public registration is separate

`docs/ADMIN_SETUP.md` documents database-level promotion of an existing trusted account. Public registration accepts only Student and Teacher roles and does not expose Admin registration. This keeps role escalation out of the public request path.

#### Known limitations and improvements

- The first Admin must be provisioned through direct SQL or a separately controlled operation.
- The role column must already permit `Admin` when it is an ENUM.
- The dashboard limits tables to 100 records and has no server-side search or pagination for large datasets.
- Administrator actions need an audit log containing actor, action, target, before/after values, IP address, and timestamp.
- Review moderation has no required reason or moderator comment.
- The report is limited to reviews and does not yet include account or moderation summaries.
- CSV exports expose student and Teacher names; access controls and data-retention rules should be documented and tested.
- Concurrency and row-count handling in `admin-action.php` should be tested under failed joins or missing Teacher records.
- The placeholder file should be removed.
- CSRF, role, transaction, CSV injection, and authorization behavior need automated tests.

### 2026-12-04 — Review pagination and dashboard refinement baseline

**Feature branch/commit evidence:** `fix/review-pagination`, `ebc8dc9785a3543...` and later `d8602ff42231890f82e4e7c35a934b7f387d0a41`  
**Repository evidence:** `pages/home.php`, `scripts/reviews.js`, `styles/reviews.css`, `styles/role-page.css`

#### Why it was added

The Student and Teacher review lists needed consistent presentation and pagination instead of rendering every result in one unbounded block. The same commit area also refined the role dashboard layout.

#### What was added

- Added review pagination controls for Student and Teacher activity lists.
- Added a three-item default review page size through the review JavaScript/page integration.
- Added a previous/next pagination interface with disabled states.
- Refined review cards, status badges, rating badges, comment text, timestamps, and empty states.
- Added responsive role-dashboard rules.

#### How it works

`pages/home.php` prepares review data and pagination variables, and `scripts/reviews.js` toggles review list items for the selected page while updating the previous/next controls. The current implementation separates the visible page from the underlying review data already loaded by the page.

#### Why these decisions were made

- Pagination improves readability and prevents one large activity block from dominating the dashboard.
- Status and rating badges make pending, accepted, rejected, and numeric feedback states easy to identify.
- Search remains limited to active Teachers and accepted reviews.

#### Known limitations and improvements

- Pagination may operate on already-fetched arrays rather than database offsets, so it will not scale as review counts grow.
- Pagination state should be moved to server-side SQL `LIMIT/OFFSET` or cursor pagination.
- The UI should preserve pagination state when searching or refreshing.
- Automated browser tests should verify first/last page controls and hidden-item states.

### 2026-12-04 — Student and Teacher review workflow baseline

**Baseline evidence:** `d8602ff42231890f82e4e7c35a934b7f387d0a41`  
**Related files:** `pages/home.php`, `php/submit-review.php`, `scripts/reviews.js`, `styles/reviews.css`

#### Why it was added

A logged-in Student needed a way to submit constructive feedback, while Teachers needed to view feedback associated with their account. Public search should only display content that has passed a moderation decision.

#### What was added

- Teacher selection for Students.
- Numeric ratings from 1 to 5.
- Comments requiring 20–3000 characters.
- Pending status for every new review.
- Student activity history.
- Teacher feedback history, including accepted/pending/rejected status.
- Search for accepted reviews by Teacher first and optional last name.
- Search and dashboard pagination presentation.

#### How it works

1. `submit-review.php` confirms the session is a Student and validates the CSRF token.
2. It validates the Teacher ID, rating, and comment length.
3. It confirms the Student and Teacher are active accounts with the expected roles.
4. It inserts a new `teacher_reviews` row with `status = 'pending'`.
5. `home.php` displays the Student's own reviews and Teacher-specific feedback.
6. Public search only includes active Teacher accounts and `status = 'accepted'` rows.

#### Why these decisions were made

- Pending status gives an administrator or moderator an opportunity to control publication.
- Server-side role checks prevent Teachers or anonymous users from submitting as Students.
- Accepted-only search prevents pending or rejected comments from becoming public.
- Comment length constraints limit abuse and keep list rendering manageable.

#### Known limitations and improvements

- The system has no administrator moderation interface in the original baseline except the later feature branch work.
- Duplicate review submissions are not prevented.
- Search uses wildcard SQL matching and is limited to 100 results.
- The comment and review workflow need profanity, spam, and report/flag controls.
- Student identity and review moderation/audit history need stronger traceability.

### 2026-12-04 — Authentication and registration baseline

**Baseline evidence:** Files in `php/`, `pages/`, and `scripts/` around commit `d8602ff42231890f82e4e7c35a934b7f387d0a41`

#### Why it was added

The application needed account creation and role-specific sign-in for Students and Teachers before the review and dashboard workflows could operate.

#### What was added

- Student and Teacher registration pages.
- Registration and login JavaScript using `fetch`, JSON responses, and CSRF-protected forms.
- A PHP session bootstrap with strict cookies and a generated CSRF token.
- Password hashing at registration with `password_hash()` and verification at sign-in with `password_verify()`.
- Active-account filtering during normal sign-in.
- A logout endpoint that clears the PHP session and optionally writes authentication events.
- Role-specific Student/Teacher login tabs and redirect handling.

#### How it works

`pages/login.html` posts to `php/login.php`. `php/login.php` verifies the CSRF token, validates the role and email, loads an active account matching the role, and verifies its password. On success it regenerates the session ID and stores account identity and role fields.

`php/register.php` validates names, email, password length, and role, checks for duplicate email addresses, creates a password hash, creates the `users` row, and creates a matching `teachers` row for Teacher registrations.

`php/session.php` starts sessions in strict cookie mode and ensures a CSRF token exists. `php/logout.php` validates the CSRF token, clears session data, and destroys the session cookie.

#### Why these decisions were made

- Password verification is safer than storing or comparing plaintext values.
- Strict session cookies and CSRF tokens reduce session fixation and cross-site request forgery risk.
- Separate role tabs match the existing domain workflow without allowing public Admin registration.
- Teacher account creation also creates the associated Teacher record.

#### Known limitations and improvements

- Normal login currently accepts Student and Teacher only, while Administrator sign-in is intentionally separate.
- Registration has no email verification or account activation workflow.
- Password reset functionality exists only as a placeholder page.
- Login and logout need rate limiting and account lockout protections.
- Authentication events require the optional table to exist and need formal schema documentation.
- Session role values should be periodically refreshed from the database for privilege changes and suspension events.

### 2026-12-04 — Public landing, navigation, and visual baseline

**Baseline evidence:** `pages/landing-page.html`, `styles/styles.css`, `pages/cookie-policy.html`, `pages/forgotten-password.html`

#### Why it was added

Before role dashboards, the repository needed an entry point explaining the product and directing visitors to sign-in or registration.

#### What was added

- Landing-page HTML.
- Shared global stylesheet and Poppins font loading.
- Login and registration visual themes.
- Shared dashboard and review presentation styles.
- Basic cookie policy and forgotten-password placeholder pages.
- Classroom image assets and the top-level construction document.

#### Why these decisions were made

- A global stylesheet gives every entry point consistent brand colors and typography.
- Separate login, registration, role-page, and review styles keep concerns readable despite the application being mostly static HTML/PHP.
- Placeholder policy/password pages prevent broken primary navigation links while remaining outside the core authentication implementation.

#### Known limitations and improvements

- There is no actual password-reset workflow behind the forgotten-password page.
- The cookie policy page is extremely brief and should describe actual session/storage practices.
- External Google Fonts and Font Awesome resources require network access.
- The CSS is partly duplicated and includes very compact, inline, or page-specific rules that could be modularized.
- The visual system should be consolidated into tokens and reusable components.

## Cross-cutting architecture decisions

### Server-side rendering and direct PHP endpoints

The application uses PHP pages with direct PDO SQL access rather than a framework or service layer. This is simple for a small LAMP deployment but places validation and persistence close to presentation. As features expand, domain and repository modules would reduce duplication.

### Database model assumptions

The implementation assumes these core tables and relationships:

- `users` stores credentials, roles, names, and account status.
- `teachers` stores a `user_id` reference plus public names and `verified`.
- `teacher_reviews` stores Student and Teacher user IDs, rating, comment, status, and timestamps.
- `authentication_events` may optionally record authentication activity.

These assumptions should be formalized in a SQL migration and schema file. The repository currently relies on the database being provisioned separately.

### CSRF and session security

The session bootstrap generates a random CSRF token and stores it in the PHP session. Mutating endpoints validate `$_POST['csrf_token']` with `hash_equals()`. Cookies use strict mode, HTTP-only, SameSite, and a conditional Secure flag.

Future work should rotate CSRF tokens after privileged actions or authentication changes, enforce HTTPS in production, and refresh session role/status data.

### Password handling

Registration and account updates use PHP's `password_hash()` and login/admin verification uses `password_verify()`. Password fields must never be rendered or logged.

Future work should move password policy to a shared validator and consider password-history rules and breached-password screening.

### Error handling

Mutating endpoints return JSON for AJAX forms and plain responses or redirects for HTML navigation. Raw database errors are logged and hidden from clients.

Future work should introduce consistent response helpers, request logging, and centralized exception handling.

## Highest-priority improvements

1. Add SQL migrations and seed documentation for `users`, `teachers`, `teacher_reviews`, and optional authentication events.
2. Remove the placeholder file and verify every committed file belongs to a real feature.
3. Add server-side pagination and filtering for large administrator and review datasets.
4. Add administrator and account-update audit logging.
5. Add automated PHP and browser tests.
6. Add email verification and a real password-reset process.
7. Implement rate limiting for login, registration, and account updates.
8. Formalize a password policy and role/permission model.
9. Add moderation reasons and review reporting/flagging.
10. Add CI/CD, database backups, and production configuration management.

## Version history note

The repository API returned a capped 30-result history page for the commit query, so commit-message completeness for older commits could not be guaranteed from that response alone. The changelog records every feature commit that could be verified from implementation files and exact commit metadata, plus the repository baseline sections. It does not invent commit messages for commits whose details were unavailable.

## Commit index

| Date | Commit | Message |
|---|---|---|
| 2026-12-04 10:45:52 UTC | [`129ab066...`](https://github.com/Nyxsteria/RateMyTeacher/commit/129ab066bee259f4d4e4aa059c0f22446dc36b9e) | `Add self-service account settings and secure update endpoint` |
| 2026-12-04 10:24:56 UTC | [`ffa449e6...`](https://github.com/Nyxsteria/RateMyTeacher/commit/ffa449e6bad02d1bd29cdb9b3db0e1befe63a4f3) | `Add administrator sign-in, dashboard, moderation, and reports` |
| 2026-12-04 | [`d8602ff4...`](https://github.com/Nyxsteria/RateMyTeacher/commit/d8602ff42231890f82e4e7c35a934b7f387d0a41) | Baseline implementation evidence for dashboard, authentication, registration, and review workflows |
