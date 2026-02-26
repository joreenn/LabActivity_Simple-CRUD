# LabExam - User Management System

A PHP-based User Management System with product management capabilities, built using PHP, MySQL, and vanilla CSS.

## Features

- **User Authentication** – Secure login and logout with session management
- **User Management** – Register, edit, and delete users
- **Product Management** – Add, edit, delete products with image uploads
- **Dashboard** – Overview of users and products

## Requirements

- PHP 7.4+
- MySQL / MariaDB
- XAMPP (or any Apache + PHP + MySQL stack)

## Setup

1. Clone the repository into your XAMPP `htdocs` folder:
   ```bash
   git clone https://github.com/joreenn/LabExam_UserManagement.git
   ```

2. Import the database — create a MySQL database and set up the `users` and `products` tables.

3. Configure the database connection in `db.php`:
   ```php
   $conn = mysqli_connect("localhost", "root", "", "your_database_name");
   ```

4. Start Apache and MySQL in XAMPP, then navigate to:
   ```
   http://localhost/LabExam_UserManagement/
   ```

## Project Structure

```
├── index.php            # Entry point (redirects to login)
├── login.php            # User login page
├── logout.php           # Session logout
├── dashboard.php        # Main dashboard
├── register_user.php    # Register new users
├── edit_user.php        # Edit existing user
├── delete_user.php      # Delete user
├── products.php         # Product list
├── add_product.php      # Add new product
├── edit_product.php     # Edit existing product
├── delete_product.php   # Delete product
├── db.php               # Database connection
└── uploads/             # Uploaded product images
```

## Technologies Used

- PHP (procedural)
- MySQL with MySQLi
- HTML5 / CSS3
- Session-based authentication
- `password_hash` / `password_verify` for secure password storage
