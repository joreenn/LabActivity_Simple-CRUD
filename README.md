# User Management System

A simple PHP-based user management system with login, dashboard, and CRUD operations.

## Features

- ✅ User authentication (Login/Logout)
- ✅ Session-based access control
- ✅ Dashboard with user list
- ✅ DataTables integration (search, sort, pagination)
- ✅ Update user information via Bootstrap modal
- ✅ Delete users with confirmation
- ✅ Responsive Bootstrap UI
- ✅ Secure (prepared statements, password hashing)

## Technologies Used

- PHP 7.4+
- MySQL
- Bootstrap 5
- DataTables
- jQuery

## Setup Instructions

1. **Import Database**
   - Create a MySQL database named `user_management`
   - Import the provided SQL schema or create tables manually

2. **Configure Database**
   - Update `db.php` with your database credentials

3. **Run the Application**
   ```bash
   php -S localhost:8000
   ```

4. **Login Credentials**
   - Email: john@example.com
   - Password: password123

## File Structure

```
├── index.php           # Redirects to login
├── login.php           # User login page
├── dashboard.php       # Main dashboard with user list
├── edit_user.php       # Update user handler
├── delete_user.php     # Delete user handler
├── logout.php          # Logout handler
└── db.php             # Database connection
```

## Security Features

- Session protection on all pages
- Prepared statements to prevent SQL injection
- Password hashing with PHP's password_hash()
- Input validation and sanitization

## Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx or PHP built-in server

## License

MIT License
