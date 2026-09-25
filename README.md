# Voting Management System (PHP & MySQL)

A simple web-based **Voting Management System** built with PHP and MySQL.  
It includes:

- **Admin**: manage elections, candidates, and view results.
- **Voters**: view active elections and cast a single vote per election.

## Requirements

- XAMPP (Apache + MySQL) on Windows
- PHP 8+ recommended
- Composer (optional, no external packages required)

## Installation

1. **Copy project**
   - Place this folder in your XAMPP `htdocs` directory as `voting_system`.

2. **Create database**
   - Start **Apache** and **MySQL** from XAMPP Control Panel.
   - Open phpMyAdmin (`http://localhost/phpmyadmin`).
   - Go to the **SQL** tab.
   - Paste and run the contents of `db.sql`.

3. **Configure database connection (if needed)**
   - Open `config.php`.
   - Adjust these values if your MySQL settings are different:

```php
$db_host = '127.0.0.1';
$db_user = 'root';
$db_pass = '';
$db_name = 'voting_system';
```

4. **Access the app**
   - In your browser, go to: `http://localhost/voting_system/`

## Default Admin Login

- **Email**: `admin@gmail.com`  
- **Password**: `password`

You can change this user directly in the `users` table in phpMyAdmin or by updating `db.sql` and re-importing.

## Usage

- **Admin**
  - Log in as admin.
  - Create elections with start/end date & time.
  - Add candidates to elections.
  - Activate/deactivate or delete elections.
  - View live results for each election.

- **Voter**
  - Log in as a voter (you must create voter accounts in the `users` table).
  - See currently active elections.
  - Cast exactly **one vote per election**.

## Notes

- Passwords are stored using PHP `password_hash` / `password_verify`.
- Voting is enforced at the database level with a unique constraint on `(election_id, user_id)`.
- This project is a minimal reference implementation; you can extend it with registration, audit logs, export features, etc.

