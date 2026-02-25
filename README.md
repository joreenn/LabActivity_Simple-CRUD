# User Management System

A simple, modern **PHP + MySQL** User Management System built with Bootstrap 5.

## Features

- 🔐 Secure login with session management
- 👥 Full CRUD — Create, Read, Update, Delete users
- 📋 DataTables with search, sort & pagination
- 📊 Dashboard with user stats
- 🎨 Modern UI with gradient navbar, stat cards & toast notifications
- 📱 Fully responsive layout
- 🔒 Password hashing with `password_hash()`
- 🛡️ SQL injection prevention via prepared statements

## Tech Stack

| Layer    | Technology              |
|----------|-------------------------|
| Backend  | PHP 8+                  |
| Database | MySQL (via MySQLi)      |
| Frontend | Bootstrap 5, Font Awesome 6 |
| Tables   | DataTables 1.13         |
| Fonts    | Google Fonts — Inter    |

## Getting Started

### Requirements

- [XAMPP](https://www.apachefriends.org/) (Apache + MySQL + PHP)

### Setup

1. Clone the repository into your XAMPP `htdocs` folder:
   ```bash
   git clone https://github.com/joreenn/simple-crud-activity.git cst5
   ```

2. Start **Apache** and **MySQL** in the XAMPP Control Panel.

3. Open your browser and run the database setup:
   ```
   http://localhost/cst5/setup.php
   ```
   This creates the database, table, and a default admin account.

4. Log in at:
   ```
   http://localhost/cst5/login.php
   ```

### Default Credentials

| Field    | Value             |
|----------|-------------------|
| Email    | admin@admin.com   |
| Password | admin123          |

> ⚠️ **Delete `setup.php`** after the first run.

## Database

- **Database:** `user_management`
- **Table:** `users`

| Column           | Type         |
|------------------|--------------|
| id               | INT (PK, AI) |
| full_name        | VARCHAR(100) |
| email            | VARCHAR(100) |
| password         | VARCHAR(255) |
| address          | TEXT         |
| age              | INT          |
| date_of_birth    | DATE         |
| contact_number   | VARCHAR(20)  |
| created_at       | TIMESTAMP    |

## Project Structure

```
cst5/
├── index.php           # Redirects to login
├── login.php           # Login page
├── logout.php          # Session destroy & redirect
├── dashboard.php       # Main dashboard (user list + stats)
├── register_user.php   # Handles new user registration POST
├── edit_user.php       # Handles user update POST
├── delete_user.php     # Handles user deletion
├── setup.php           # One-time DB & seed setup
└── db.php              # Database connection config
```

## License

MIT
