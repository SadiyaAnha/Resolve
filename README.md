
# Campus Issue Reporting & Resolution Management System

CSE470 project. Students report campus problems, admins assign them to staff, staff update
their progress, and everyone involved gets in-app notifications.

Sprint 1 covers Features 1, 5, 6, 16 and 17.

## Technology

- Language: PHP 8.2 or newer
- Framework: Laravel 12 (MVC)
- Frontend: Blade (HTML) and plain CSS, with no JavaScript or build step
- Database: SQLite by default, MySQL supported
- Third-party packages: only Laravel's defaults

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```

Open http://127.0.0.1:8000. With SQLite, create an empty `database/database.sqlite` file first
if it does not exist.

## Demo accounts

The password for every account is `password` except Admin, Admin password is 1234. They are for local use only.

| Role | Email |
|---|---|
| Student | student@campus.test |
| Student | student2@campus.test |
| Staff | staff@campus.test |
| Staff | staff2@campus.test |
| Admin | admin@gmail.com |

## Tests

```bash
php artisan test
```
