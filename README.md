# SSS Family Backup - PHP + MySQL

This project is now a shared-hosting friendly PHP + MySQL application. It uses plain HTML, CSS, JavaScript, procedural PHP, MySQLi, PHP sessions, and the PHP `ZipArchive` extension.

## Folder Structure

```text
drawing-portfolio-vscode/
|-- index.html
|-- style.css
|-- script.js
|-- database.sql
|-- api/
|   |-- config.example.php
|   |-- config.php              (create this on hosting; do not publish passwords)
|   |-- db.php
|   |-- session.php
|   |-- login.php
|   |-- logout.php
|   |-- get_artworks.php
|   |-- upload.php
|   |-- delete.php
|   |-- get_categories.php
|   |-- create_category.php
|   |-- update_category.php
|   |-- delete_category.php
|   |-- download_category.php
|   `-- download_all.php
`-- uploads/
    |-- .htaccess
    |-- Amma_Artworks/
    |-- Family_Videos/
    |-- Kumar/
    |-- Sandhib/
    `-- Saranya/
```

## Hostinger Setup

1. Upload all files and folders in this directory to your hosting `public_html` folder.
2. Create a MySQL database in Hostinger.
3. Import `database.sql` using phpMyAdmin.
4. Copy `api/config.example.php` to `api/config.php`.
5. Edit `api/config.php` and set your Hostinger database host, username, password, and database name.
6. Make sure the `uploads/` folder is writable. Usually `755` works; use `775` only if your host requires it.
7. Keep `uploads/.htaccess` uploaded so PHP/scripts cannot execute from the uploads folder.

Default login:

```text
Username: sss
Password: sss2006
```

## PHP API Endpoints

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `api/login.php` | Admin login |
| GET | `api/session.php` | Check current session |
| GET | `api/logout.php` | Admin logout |
| GET | `api/get_artworks.php` | List uploaded files |
| GET | `api/get_artworks.php?stats=1` | Dashboard stats |
| POST | `api/upload.php` | Upload files |
| DELETE | `api/delete.php?id=ID` | Delete one uploaded file |
| GET | `api/get_categories.php` | List categories |
| POST | `api/create_category.php` | Create category |
| PUT/POST | `api/update_category.php` | Rename category |
| DELETE/POST | `api/delete_category.php` | Delete empty category |
| GET | `api/download_category.php?id=ID` | Download one category ZIP |
| GET | `api/download_all.php` | Download all category backups |

## Notes

- All PHP endpoints return JSON for normal API responses.
- Uploads are stored in `uploads/{category}/`.
- ZIP backup endpoints require PHP `ZipArchive`, which is commonly available on shared hosting.
- Change the default password after first login by updating the `users.password` hash in phpMyAdmin or by adding a password-change endpoint.
- Do not leave real database credentials in `config.example.php`; use `api/config.php` on the server.
