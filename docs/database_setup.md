# Tutu Marketplace – Database Installation Guide

Prepared by: Member 5 – Database & Back-End Developer

## 1. System Requirements

- XAMPP
- Apache Web Server
- MySQL / MariaDB
- PHP 8.1 or above (recommended)
- phpMyAdmin
- Visual Studio Code
- Web browser

## 2. Download the Project

GitHub Repository:

https://github.com/nabil105072/WEB-APP-PROJECT

1. Open the GitHub repository.
2. Click Code.
3. Select Download ZIP.
4. Extract the downloaded ZIP file.
5. Rename the extracted folder to tutu-marketplace.
6. Move the folder into:

   C:\xampp\htdocs\

The final project location should be:

C:\xampp\htdocs\tutu-marketplace\

## 3. Start XAMPP

1. Open XAMPP Control Panel.
2. Start Apache.
3. Start MySQL.
4. Ensure both services are running.

Open phpMyAdmin:

http://localhost/phpmyadmin/

## 4. Import the Database Schema

1. Open phpMyAdmin.
2. Select the Import tab.
3. Click Choose File.
4. Select database/schema.sql.
5. Click Import or Go.
6. Wait until the import completes successfully.

The SQL script automatically creates the
Tutu_marketplace database and its 12 tables.

Use a fresh database for the initial installation.
Do not delete or overwrite an existing database
containing important records.

For an existing project database, make a backup first and
apply database/migrations/001_admin_controls.sql once.
The migration maps pending orders to pending_payment and
shipped or delivered orders to completed. Do not re-import
database/schema.sql into an existing database.

## 5. Import the Seed Data

1. Select the Tutu_marketplace database.
2. Open the Import tab.
3. Select database/seed_full.sql.
4. Click Import or Go.

The full seed data provides the four required categories,
20 products and their inventory variants.

Expected initial records:

| Table | Expected Records |
|---|---:|
| categories | 4 |
| products | 20 |

Import seed_full.sql only once into a fresh database.
Do not import both seed files into the same database.

## 6. Configure the Database Connection

Open the config folder.

Copy database.example.php and rename the copy to:

database.php

Configure the following database connection values:

| Setting | Default Local Value |
|---|---|
| Host | localhost |
| Port | 3306 |
| Database | Tutu_marketplace |
| Username | root |
| Password | Empty |

These credentials are intended for the default
local XAMPP development environment only.

If your MySQL configuration is different,
update the connection settings accordingly.

The database name must match the actual database
name, including case on case-sensitive systems.

Do not upload database.php to GitHub.

## 7. Verify Database Tables

Run the following SQL query in phpMyAdmin:

```sql
SHOW TABLES;
```

Expected tables:

1. users
2. addresses
3. categories
4. products
5. product_variants
6. customisations
7. carts
8. cart_items
9. orders
10. order_items
11. payments
12. audit_logs

Total: 12 tables.

## 8. Verify Product Seed Data

Confirm there are 20 seeded products:

```sql
SELECT COUNT(*) AS product_count FROM products;
```

The result should be 20. Confirm the four categories with:

```sql
SELECT COUNT(*) AS category_count FROM categories;
```

The result should be 4. To inspect product variants, run:

```sql
SELECT variant_id, sku, colour, stock_quantity
FROM product_variants
ORDER BY variant_id;
```

Stock quantities change during testing and successful checkout.

## 9. Access the Application

Open the following URL:

http://localhost/tutu-marketplace/

The application interface depends on the
current progress of the integrated project.

## 10. Backend Function Files

The includes folder contains:

- product_functions.php
- inventory_functions.php
- order_functions.php
- payment_functions.php
- checkout_functions.php

Refer to docs/backend_integration.md for
function usage and integration instructions.

Refer to docs/database_dictionary.md for
database attributes and relationships.

## 11. Troubleshooting

### Apache or MySQL Cannot Start

Check whether another application is using
the configured service ports.

Review the XAMPP error logs before changing
port settings.

### Database Connection Failed

Check:

- MySQL is running.
- Database name is correct.
- Database username is correct.
- Database password is correct.
- Database port is correct.
- config/database.php exists.

### Table Does Not Exist

Confirm that schema.sql has been imported
successfully into the correct database.

### Products Are Not Displayed

Confirm that seed.sql has been imported.

Check that products, categories and product
variants have active statuses.

### Duplicate Entry Error

The database schema or seed data may have
already been imported.

Inspect the existing records before attempting
another import.

### PHP File Not Found

Verify that the project is located inside
the XAMPP htdocs directory and that PHP
include paths are correct.

## 12. Security Guidelines

- Never commit local database credentials.
- Never upload temporary test scripts.
- Use prepared SQL statements.
- Store hashed passwords only.
- Validate user input.
- Verify authenticated user permissions.
- Back up existing data before schema changes.
- Do not use default root credentials in production.
- Do not expose raw database error messages.

## 13. Installation Checklist

- [ ] Project downloaded.
- [ ] Project placed inside htdocs.
- [ ] Apache running.
- [ ] MySQL running.
- [ ] Database schema imported.
- [ ] All 12 tables verified.
- [ ] Seed data imported.
- [ ] Database connection configured.
- [ ] Product records verified.
- [ ] Application accessible through localhost.

For an existing installation, back up the database and apply
`database/migrations/001_admin_controls.sql` once. Do not import the full
schema again into a database that already contains project data.

## 14. Conclusion

The database is ready for application integration
once the installation checklist is completed.

Team members should follow the shared database
schema and backend integration guide to maintain
consistency across application modules.