# Act of Valor Website Setup Guide

## Database Setup

### 1. Configure Database Credentials

Create or edit `.env` at the project root. For MAMP defaults (Mac):
```
DB_HOST=localhost
DB_PORT=8889
DB_NAME=actofvalor_db
DB_USER=root
DB_PASS=root
DB_SOCKET=/Applications/MAMP/tmp/mysql/mysql.sock
```
Adjust these values if your setup differs (port/socket/path).

### 2. Create the Database & Tables

Option A: Run the schema SQL directly:
```bash
mysql -u root -proot -S /Applications/MAMP/tmp/mysql/mysql.sock -P8889 < database/schema.sql
```

Option B: Run the PHP setup script (creates DB, tables, and seeds default admin):
```bash
php admin/setup-db.php > /tmp/setup-db.html
open /tmp/setup-db.html   # view results
```

Tables created: `admin_users`, `contact_submissions`.
Default admin (optional seeding): set `ADMIN_DEFAULT_USER` and `ADMIN_DEFAULT_PASSWORD` in `.env` before first login if `admin_users` is empty, then remove/rotate them.

### 3. File Structure

```
actofvalor/
├── .env                    # Database credentials (update as needed)
├── .env.example            # Example .env file
├── index.html              # Homepage with contact form
├── styles.css              # All styles including form styles
├── script.js               # JavaScript including form handler
├── config/
│   └── database.php        # Database connection configuration
├── api/
│   └── submit-contact.php  # Form submission handler
└── database/
    └── schema.sql          # Database schema
```

### 4. Testing the Contact Form

1. Make sure MAMP is running and MySQL is active
2. Visit `http://localhost:8888`
3. Fill out the contact form in the hero section
4. Submit the form
5. Check the database table `contact_submissions` to verify data was stored

### 5. Admin Login
- URL: `http://localhost:8888/admin/login.php`
- Initial admin credentials: configure `ADMIN_DEFAULT_USER` and `ADMIN_DEFAULT_PASSWORD` in `.env` if `admin_users` is empty, or insert a user with a `password_hash()` value directly in MySQL.
- If you need to reset the password, update `admin_users.password_hash` with a new `password_hash()` value.

### 6. Troubleshooting

**Database Connection Issues:**
- Verify MySQL is running in MAMP
- Check `.env` file credentials match your MySQL setup
- Ensure the database `actofvalor_db` exists
- Check file permissions on `config/database.php`

**Form Not Submitting:**
- Check browser console for JavaScript errors
- Verify `api/submit-contact.php` is accessible
- Check PHP error logs in MAMP
- Ensure the database table exists

**Permission Issues:**
- Make sure PHP has read access to `.env` file
- Check that `api/` directory is accessible via web server

### 7. Viewing Submissions

You can view form submissions by:

1. Using phpMyAdmin:
   - Navigate to `actofvalor_db` database
   - Click on `contact_submissions` table
   - Browse the data

2. Or create an admin page (optional):
   - Create `admin/view-submissions.php` to display submissions in a table

## Notes

- The contact form stores: first name, last name, phone, email, service selection, IP address, and timestamp
- All form submissions are stored in the `contact_submissions` table
- The form includes client-side and server-side validation
- Form submissions return JSON responses for AJAX handling

