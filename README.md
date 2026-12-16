# Tutu Marketplace

## Project Overview

Tutu Marketplace is a web-based e-commerce application
developed for TMN3223 Web Application Development Project 2.

The platform focuses on selling customisable tote bags,
including Ori-Asli and Vari-Candy collections.

## Technologies Used

- HTML, CSS and JavaScript
- PHP
- MariaDB / MySQL
- XAMPP
- GitHub
- Visual Studio Code

## Project Structure

```text
WEB-APP-PROJECT/
├── config/
│   └── database.example.php
├── database/
│   ├── schema.sql
│   └── seed.sql
├── includes/
│   ├── product_functions.php
│   └── inventory_functions.php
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
9. Import database/seed.sql once.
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
- [x] Product retrieval functions
- [ ] Inventory management testing
- [ ] User authentication
- [ ] Shopping cart and checkout
- [ ] Order management
- [ ] Admin dashboard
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
