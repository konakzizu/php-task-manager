# PHP Task Manager

A clean and responsive task management application built with PHP, MySQL, Bootstrap 5 and JavaScript.

## Features

- Secure user registration and login
- Password hashing with PHP `password_hash`
- Create, edit and delete tasks
- Task status: To do, In progress and Done
- Priority levels: Low, Medium and High
- Due dates
- Search and status filtering
- Responsive Bootstrap 5 interface
- PDO prepared statements
- CSRF protection
- User-specific task access

## Technologies

- PHP 8+
- MySQL / MariaDB
- Bootstrap 5
- JavaScript
- HTML5
- CSS3

## Installation with XAMPP

1. Copy the project to:

```text
C:\xampp\htdocs\php-task-manager
```

2. Start **Apache** and **MySQL** in XAMPP.

3. Open phpMyAdmin:

```text
http://localhost/phpmyadmin
```

4. Import:

```text
database/task_manager.sql
```

5. Check the database settings in:

```text
config/database.php
```

Default XAMPP configuration:

```php
'host' => '127.0.0.1',
'database' => 'php_task_manager',
'username' => 'root',
'password' => '',
```

6. Open:

```text
http://localhost/php-task-manager
```

## GitHub

After testing the app:

```bash
git add .
git commit -m "Add complete PHP task manager"
git push
```

## Security notes

Do not publish real database passwords. The `.gitignore` file excludes `config/database.php`.
Use `config/database.example.php` as the public template.

## Author

Naser Osmani
