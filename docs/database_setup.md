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
Tutu_marketplace database and its 11 tables.

Use a fresh database for the initial installation.
Do not delete or overwrite an existing database
containing important records.

## 5. Import the Seed Data

1. Select the Tutu_marketplace database.
2. Open the Import tab.
3. Select database/seed.sql.
4. Click Import or Go.

The seed data provides the initial product
catalogue and inventory records.

Expected initial records:

| Table | Expected Records |
|---|---:|
| categories | 1 |
| products | 2 |
| product_variants | 5 |

Import seed.sql only once into a fresh database
to avoid duplicate records.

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

Total: 11 tables.

## 8. Verify Product Seed Data

Run:

```sql
SELECT product_id,
       product_name,
       product_price
FROM products;
```

Expected initial products:

| Product | Base Price |
|---|---:|
| Ori-Asli | RM 8.00 |
| Vari-Candy | RM 12.00 |

Verify product variants:

```sql
SELECT variant_id,
       sku,
       colour,
       stock_quantity
FROM product_variants;
```

Expected initial inventory:

| SKU | Colour | Stock |
|---|---|---:|
| ORI-NAT-001 | Natural | 30 |
| ORI-BLK-002 | Black | 20 |
| VAR-PNK-001 | Pink | 25 |
| VAR-BLU-002 | Blue | 25 |
| VAR-GRN-003 | Green | 20 |

These are initial development values.
Stock quantities will change during testing
and successful checkout operations.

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
- [ ] All 11 tables verified.
- [ ] Seed data imported.
- [ ] Database connection configured.
- [ ] Product records verified.
- [ ] Application accessible through localhost.

## 14. Conclusion

The database is ready for application integration
once the installation checklist is completed.

Team members should follow the shared database
schema and backend integration guide to maintain
consistency across application modules.