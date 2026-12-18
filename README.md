# Contact Book Management System

A simple CRUD contact book built with HTML, CSS, JavaScript, PHP (PDO), and MySQL.

## Project structure

```text
ContactBook_Project/
├── frontend/
│   ├── index.html
│   ├── style.css
│   └── app.js
├── backend/
│   ├── config.php
│   └── api.php
├── database/
│   └── contact_book.sql
└── README.md
```

`database` is used for SQL files instead of a second folder named `Backend`, because Windows commonly treats `backend` and `Backend` as the same folder name.

## Requirements

- XAMPP (Apache, PHP, and MySQL/MariaDB), or another PHP + MySQL environment
- PHP PDO MySQL extension enabled
- A modern web browser

## Setup using XAMPP on Windows

1. Extract `ContactBook_Project.zip`.
2. Copy the extracted `ContactBook_Project` folder into `C:\xampp\htdocs\`.
3. Start **Apache** and **MySQL** from the XAMPP Control Panel.
4. Open `http://localhost/phpmyadmin`.
5. Choose **Import**, select `database/contact_book.sql`, then click **Import** / **Go**.
   - The SQL file creates the `contact_book` database and `contacts` table.
6. Open `backend/config.php`.
   - Default XAMPP settings are usually host `localhost`, database `contact_book`, user `root`, blank password.
   - If your MySQL credentials differ, update `DB_USER` and `DB_PASS`.
7. Open the application at:
   `http://localhost/ContactBook_Project/frontend/`

## Features

- Create a contact (name and phone are required)
- View contacts
- Search by name, phone, or email
- Edit a contact
- Delete a contact after confirmation

## API endpoints

Base URL: `/ContactBook_Project/backend/api.php`

| Method | URL | Purpose |
|---|---|---|
| GET | `api.php` | List contacts |
| GET | `api.php?q=amina` | Search contacts |
| GET | `api.php?id=1` | Get one contact |
| POST | `api.php` | Create contact |
| PUT | `api.php?id=1` | Update contact |
| DELETE | `api.php?id=1` | Delete contact |

POST and PUT expect JSON with `name`, `phone`, `email`, and `address`.

## Troubleshooting

- If the page loads but contacts do not, confirm Apache and MySQL are running.
- If a database error appears, import the SQL file and check `backend/config.php`.
- Do not open `index.html` by double-clicking it. Run the project through Apache using the localhost URL.
- This is a learning/demo project. Before production use, add authentication, CSRF protection, rate limiting, stricter CORS rules, and deployment secrets management.
