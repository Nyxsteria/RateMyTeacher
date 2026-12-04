# Administrator access setup

The administrator sign-in endpoint does not expose a public registration path. It accepts only an existing `users` row whose role is `Admin` and whose account status is `Active`, and it verifies the stored password hash using the same password hashing scheme as normal accounts.

## Provision the first administrator

1. Create a normal account through the existing registration page, or identify an existing trusted account.
2. Using a trusted database administrator connection (not the web application), promote that account's role to `Admin`. For example:

   ```sql
   UPDATE users
   SET role = 'Admin'
   WHERE email = 'admin@example.edu';
   ```

3. If the `role` column is an `ENUM`, update its definition to include `Admin` while retaining the existing role values before running the update. Confirm the current column definition with `SHOW COLUMNS FROM users LIKE 'role';` and preserve its nullability/default when applying that database-specific alteration.
4. Confirm the promoted account has `account_status = 'Active'`, then sign in at `pages/admin-login.html`.

Do not add an Admin option to public registration or expose role promotion in the admin panel. Keep database backups and provision only trusted administrators. Existing admins can manage student/teacher accounts, but the management endpoint deliberately prevents changing Admin accounts and the current administrator's own status.
