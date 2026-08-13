# WorkTracker Platform

A simple, self-contained PHP + MySQL web app for tracking daily tasks: login/register, dashboard stats, create/edit/delete tasks, status tracking, and search/filter.

## Tech Stack
- PHP (vanilla, PDO for MySQL)
- MySQL
- HTML/CSS (no framework, no build step needed)

## Folder Structure
```
worktracker/
├── admin/
│   ├── tasks.php            # view all users' tasks (search/filter/pagination)
│   ├── edit.php              # edit any user's task
│   ├── delete.php            # delete any user's task
│   ├── create.php            # assign a new task to any user
│   ├── users.php             # promote/demote/delete user accounts
│   └── activity.php          # activity log viewer
├── config/
│   └── db.php              # DB connection settings — edit this
├── includes/
│   ├── auth_check.php      # protects pages that require login
│   ├── admin_check.php     # protects pages that require the admin role
│   ├── csrf.php             # CSRF token helpers
│   ├── activity_log.php     # writes entries to the activity_log table
│   ├── header.php
│   └── footer.php
├── tasks/
│   ├── create.php
│   ├── edit.php
│   ├── delete.php
│   └── list.php             # search + filter + pagination + status update
├── assets/css/style.css
├── sql/
│   ├── worktracker.sql      # full schema (fresh install)
│   └── migration_v2.sql     # adds role + activity_log to an existing database
├── index.php                 # redirects to login/dashboard
├── login.php
├── register.php
├── logout.php
├── dashboard.php
└── README.md
```

## Setup (XAMPP, local machine)

1. **Install XAMPP** (if you haven't) and start **Apache** and **MySQL** from the XAMPP control panel.

2. **Copy the project folder**
   Copy the entire `worktracker` folder into your XAMPP `htdocs` directory:
   - Windows: `C:\xampp\htdocs\worktracker`
   - Mac: `/Applications/XAMPP/htdocs/worktracker`
   - Linux: `/opt/lampp/htdocs/worktracker`

3. **Create the database**

   **Fresh install** (no existing WorkTracker database):
   - Open `http://localhost/phpmyadmin`
   - Click **Import**, choose `sql/worktracker.sql`, click **Go**.
   - This creates `worktracker_db` with `users`, `tasks`, and `activity_log` tables.

   **Already have a WorkTracker database from before?**
   - Select your existing database in phpMyAdmin.
   - Go to the **SQL** tab, paste the contents of `sql/migration_v2.sql`, and click **Go**.
   - This adds the `role` column and the `activity_log` table without touching your existing data.

4. **Check your DB config**
   Open `config/db.php` and confirm `$DB_NAME` matches whatever database you actually created (defaults work for a stock XAMPP install: user `root`, empty password).

   While you're in there, note `$ADMIN_SIGNUP_CODE` — this is the access code anyone must enter on the registration page if they choose to sign up as an Admin. **Change it** to something private (e.g. only your team lead knows it), so random visitors can't just tick "Admin" and grant themselves full access.

5. **A default admin account is already seeded for you**
   No manual database editing needed — `sql/worktracker.sql` (and `migration_v2.sql`) automatically create one ready-made admin account:
   ```
   Username: admin
   Password: Admin@123
   ```
   **Log in with this immediately and either change the password, or delete this account** once you've registered your own admin account through the app (see below). Don't leave the default password in place if this ever runs anywhere beyond your own machine.

6. **Run the app**
   Visit: `http://localhost/worktracker/`

   On the registration page, you'll now see a choice: **Register as User** or **Register as Admin**.
   - Choosing **User** works exactly as before.
   - Choosing **Admin** reveals an extra "Admin Access Code" field — enter the value of `$ADMIN_SIGNUP_CODE` from `config/db.php`. Get this wrong and the registration is rejected with an error, so it can't be guessed by accident.

   Either way, submit the form, then log in.

## Features Implemented

**For every user**
- ✅ Secure login (passwords hashed with `password_hash`/`password_verify`, PDO prepared statements)
- ✅ Registration with validation
- ✅ Dashboard with Total / Completed / Pending / In Progress counts + recent tasks
- ✅ Create, edit, and delete tasks (title, description, priority, due date, category)
- ✅ Change task status via quick dropdown or full edit form
- ✅ Search by task name, filter by priority/status/due date
- ✅ Pagination on long task lists
- ✅ Automatic overdue flag on open tasks past their due date
- ✅ Logout (destroys session)

**For admins**
- ✅ View every user's tasks in one place, with the same search/filter/pagination
- ✅ Edit or delete any user's task
- ✅ Assign a new task directly to any user
- ✅ Promote/demote users, or delete accounts
- ✅ Activity log — a record of who created, edited, deleted, assigned, or changed roles, and when

**Security**
- ✅ CSRF tokens on every form that writes data
- ✅ Role-gated routes — admin pages check the session role server-side
- ✅ All output escaped with `htmlspecialchars()`

## Also included: a static showcase site
See the separate `worktracker-site/` folder (outside this one) — plain HTML/CSS, meant for deploying to GitHub Pages to showcase the project. It has its own README with deployment steps. It's a landing page *about* the app, not the app itself (GitHub Pages can't run PHP/MySQL).

## Possible Next Steps
- CSRF protection is in place on write actions; consider rate-limiting login attempts if you deploy this beyond localhost.
- For production use beyond localhost, add HTTPS.
