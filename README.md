# Tutu Marketplace

## Project Overview

Tutu Marketplace is a web-based e-commerce application
developed for TMN3223 Web Application Development Project 2.

The platform focuses on selling customisable tote bags,
including Ori-Asli and Vari-Candy collections.
Its catalogue also includes Sarawak-inspired accessories and
handicrafts to meet the assessment's product requirements.

## Technologies Used

- HTML, CSS and JavaScript
- PHP
- MariaDB / MySQL
- XAMPP
- GitHub
- Visual Studio Code
- Chart.js 4.4.8 (loaded from jsDelivr for the admin dashboard charts)

## Admin Dashboard

Open `admin/` from the public site's **Admin Login** link. Access is limited to
active accounts with the `admin` role. New registrations are customer accounts;
there is no public administrator registration. Create the administrator test
account from the project directory with
`php database/create_admin_account.php`. The script is CLI-only, validates the
assessment password rules, and stores an Argon2id hash. Do not put its password
in the public repository; provide the test credentials through the private
assessment submission.

Products can be permanently deleted only when their variants have no cart,
order, or customisation references. Categories can be deleted only when they
contain no products. Customer accounts with order, customisation, or audit
history must be deactivated instead. Orders and audit logs are retained.

The dashboard reports successful sales using the selected date range and
category. The category comparison chart continues to show every category.
Low stock means five or fewer units across active product variants. Chart.js is
loaded from a CDN, so the dashboard charts require an internet connection.
Include Chart.js and its source/version in the required third-party usage report.

For an existing database, back it up and apply
`database/migrations/001_admin_controls.sql` once. Do not re-import
`database/schema.sql` into a database that already contains project data.

## Project Structure

```text
WEB-APP-PROJECT/
├── config/
│   └── database.example.php
├── admin/
│   ├── login.php
│   ├── index.php
│   ├── products.php
│   ├── categories.php
│   ├── members.php
│   ├── orders.php
│   └── audit_logs.php
├── database/
│   ├── schema.sql
│   ├── seed_full.sql
│   ├── create_admin_account.php
│   └── migrations/
│       └── 001_admin_controls.sql
├── includes/
│   ├── product_functions.php
│   ├── inventory_functions.php
│   ├── admin_auth.php
│   └── admin_functions.php
├── css/admin.css
├── js/admin-dashboard.js
├── index.php
├── .gitignore
└── README.md
```

## Installation Guide

1. Install XAMPP.
2. Download or clone this repository.
3. Rename the project folder to tutu-marketplace.
4. Place the folder inside C:\xampp\htdocs.
5. Start Apache and MySQL in XAMPP.
6. Open http://localhost/phpmyadmin.
7. Import database/schema.sql.
8. Select the Tutu_marketplace database.
9. Import database/seed_full.sql once to add the four categories and 20 products.
10. Copy config/database.example.php to config/database.php.
11. Configure the database credentials if necessary.
12. Open http://localhost/tutu-marketplace/.

## Team Responsibilities

| Member | Responsibility |
|--------|----------------|
| 1 | Project Management and Integration |
| 2 | Front-End Development |
| 3 | User Authentication and Profile |
| 4 | Cart, Checkout and Payment |
| 5 | Database and Back-End Development |
| 6 | Admin Dashboard and Reporting |
| 7 | Testing, Security and Deployment |

## Development Status

- [x] Database schema
- [x] Sample product data
- [x] Database connection
- [x] Admin dashboard and management module (local implementation)
- [x] Product retrieval functions
- [ ] Inventory management testing
- [ ] User authentication
- [ ] Shopping cart and checkout
- [ ] Order management
- [ ] System integration
- [ ] Final testing and deployment

## Security Guidelines

- Do not upload actual database credentials.
- Do not commit config/database.php.
- Use prepared SQL statements.
- Store passwords using secure password hashing.
- Coordinate with team members before merging changes.

## Project Status

Currently under development for academic purposes.
