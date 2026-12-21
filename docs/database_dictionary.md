# Tutu Marketplace – Database Data Dictionary

## 1. Database Overview

| Item | Description |
|---|---|
| Project | Tutu Marketplace |
| Database Name | Tutu_marketplace |
| Database Type | Relational Database |
| DBMS | MySQL / MariaDB |
| Storage Engine | InnoDB |
| Character Set | utf8mb4 |
| Collation | utf8mb4_unicode_ci |
| Total Tables | 11 |
| Prepared By | Member 5 – Database & Back-End Developer |

The Tutu Marketplace database supports customer accounts,
product catalogues, product variants, customisation,
shopping carts, order processing, inventory management
and dummy payment transactions.

The system operates as a single-vendor e-commerce
platform with two application user roles: customer
and administrator.

## 2. Abbreviations

| Abbreviation | Meaning |
|---|---|
| PK | Primary Key |
| FK | Foreign Key |
| NN | NOT NULL |
| UQ | UNIQUE |
| AI | AUTO_INCREMENT |
| NULL | Nullable attribute |
| UNSIGNED | Non-negative integer |
| CASCADE | Automatically delete related records |
| RESTRICT | Prevent deletion of referenced records |
| SET NULL | Set the foreign key to NULL upon deletion |

## 3. Database Tables

### 3.1 Users

**Table Name:** users

**Purpose:** Stores customer and administrator account
information, authentication credentials and account status.

| Attribute | Data Type | Constraints / Default | Description |
|---|---|---|---|
| user_id | INT UNSIGNED | PK, AI | Unique user identifier |
| user_name | VARCHAR(100) | NN | Full name of the user |
| user_email | VARCHAR(255) | NN, UQ | Unique email address |
| user_contact | VARCHAR(20) | NULL | User contact number |
| user_role | ENUM('customer','admin') | NN, Default: customer | Application user role |
| user_status | ENUM('active','inactive') | NN, Default: active | Account status |
| user_password_hash | VARCHAR(255) | NN | Hashed user password |
| created_at | DATETIME | Default: CURRENT_TIMESTAMP | Account creation date |
| updated_at | DATETIME | Automatic timestamp update | Last account modification |

### 3.2 Addresses

**Table Name:** addresses

**Purpose:** Stores customer delivery addresses and
recipient contact information.

| Attribute | Data Type | Constraints / Default | Description |
|---|---|---|---|
| address_id | INT UNSIGNED | PK, AI | Unique address identifier |
| user_id | INT UNSIGNED | FK, NN | References users.user_id |
| recipient_name | VARCHAR(100) | NN | Recipient full name |
| recipient_phone | VARCHAR(20) | NN | Recipient contact number |
| address_line_1 | VARCHAR(255) | NN | Street or residential address |
| city | VARCHAR(100) | NN | Delivery city |
| state | VARCHAR(100) | NN | Delivery state |
| is_default | BOOLEAN | NN, Default: FALSE | Indicates default address |
| created_at | DATETIME | Default: CURRENT_TIMESTAMP | Address creation date |
| updated_at | DATETIME | Automatic timestamp update | Last address modification |
| postcode | VARCHAR(10) | NN | Postal code |
| country | VARCHAR(100) | NN, Default: Malaysia | Delivery country |

**Foreign Key:**

- user_id references users(user_id).
- ON DELETE CASCADE.

### 3.3 Categories

**Table Name:** categories

**Purpose:** Organises products into categories for
product browsing and catalogue management.

| Attribute | Data Type | Constraints / Default | Description |
|---|---|---|---|
| category_id | INT UNSIGNED | PK, AI | Unique category identifier |
| category_name | VARCHAR(100) | NN, UQ | Unique category name |
| category_desc | TEXT | NULL | Category description |
| category_status | ENUM('active','inactive') | NN, Default: active | Category availability |
| category_createdat | DATETIME | Default: CURRENT_TIMESTAMP | Category creation date |

### 3.4 Products

**Table Name:** products

**Purpose:** Stores product information, base prices,
availability and customisation eligibility.

| Attribute | Data Type | Constraints / Default | Description |
|---|---|---|---|
| product_id | INT UNSIGNED | PK, AI | Unique product identifier |
| category_id | INT UNSIGNED | FK, NN | References categories.category_id |
| product_name | VARCHAR(150) | NN | Product name |
| product_desc | TEXT | NULL | Product description |
| product_price | DECIMAL(10,2) | NN, CHECK >= 0 | Base product price |
| product_image | VARCHAR(255) | NULL | Product image path |
| product_status | ENUM('active','inactive') | NN, Default: active | Product availability |
| procreated_at | DATETIME | Default: CURRENT_TIMESTAMP | Product creation date |
| proupdated_at | DATETIME | Automatic timestamp update | Last product modification |
| is_customisable | BOOLEAN | NN, Default: FALSE | Indicates customisation eligibility |

**Foreign Key:**

- category_id references categories(category_id).
- ON DELETE RESTRICT.

**Validation Constraint:**

- product_price must be greater than or equal to zero.

### 3.5 Product Variants

**Table Name:** product_variants

**Purpose:** Stores product variations, colours, designs,
additional prices and available inventory.

| Attribute | Data Type | Constraints / Default | Description |
|---|---|---|---|
| variant_id | INT UNSIGNED | PK, AI | Unique variant identifier |
| product_id | INT UNSIGNED | FK, NN | References products.product_id |
| sku | VARCHAR(100) | NN, UQ | Unique stock keeping unit |
| colour | VARCHAR(50) | NULL | Product variant colour |
| design | VARCHAR(100) | NULL | Product variant design |
| additional_price | DECIMAL(10,2) | NN, Default: 0.00, CHECK >= 0 | Additional variant price |
| stock_quantity | INT UNSIGNED | NN, Default: 0 | Available inventory quantity |
| status_variant | ENUM('active','inactive') | NN, Default: active | Variant availability |
| pvariants_createdat | DATETIME | Default: CURRENT_TIMESTAMP | Variant creation date |
| pvariants_updatedat | DATETIME | Automatic timestamp update | Last variant modification |

**Foreign Key:**

- product_id references products(product_id).
- ON DELETE RESTRICT.

**Validation Constraint:**

- additional_price must be greater than or equal to zero.

**Selling Price Formula:**

Selling Price = product_price + additional_price

### 3.6 Customisations

**Table Name:** customisations

**Purpose:** Stores customer-specific product
personalisation requests and additional charges.

| Attribute | Data Type | Constraints / Default | Description |
|---|---|---|---|
| customisation_id | INT UNSIGNED | PK, AI | Unique customisation identifier |
| user_id | INT UNSIGNED | FK, NN | References users.user_id |
| variant_id | INT UNSIGNED | FK, NN | References product_variants.variant_id |
| custom_text | VARCHAR(255) | NULL | Customer-requested text |
| artwork_path | VARCHAR(255) | NULL | Custom artwork file path |
| customisation_notes | TEXT | NULL | Additional customisation instructions |
| created_at | DATETIME | Default: CURRENT_TIMESTAMP | Customisation creation date |
| additional_charge | DECIMAL(10,2) | NN, Default: 0.00, CHECK >= 0 | Additional customisation fee |

**Foreign Keys:**

- user_id references users(user_id).
- variant_id references product_variants(variant_id).
- Both relationships use ON DELETE RESTRICT.

**Validation Constraint:**

- additional_charge must be greater than or equal to zero.

### 3.7 Carts

**Table Name:** carts

**Purpose:** Stores shopping carts associated with
individual users.

| Attribute | Data Type | Constraints / Default | Description |
|---|---|---|---|
| cart_id | INT UNSIGNED | PK, AI | Unique shopping cart identifier |
| user_id | INT UNSIGNED | FK, NN, UQ | References users.user_id |
| cartcreated_at | DATETIME | Default: CURRENT_TIMESTAMP | Cart creation date |
| cartupdated_at | DATETIME | Automatic timestamp update | Last modification of the cart record |

**Foreign Key:**

- user_id references users(user_id).
- ON DELETE CASCADE.

**Business Rule:**

The UNIQUE constraint on user_id ensures that each
user can have a maximum of one shopping cart.

### 3.8 Cart Items

**Table Name:** cart_items

**Purpose:** Stores selected product variants,
optional customisations and quantities within
a shopping cart.

| Attribute | Data Type | Constraints / Default | Description |
|---|---|---|---|
| citem_id | INT UNSIGNED | PK, AI | Unique cart item identifier |
| cart_id | INT UNSIGNED | FK, NN | References carts.cart_id |
| customisation_id | INT UNSIGNED | FK, NULL, Default: NULL | Optional product customisation |
| variant_id | INT UNSIGNED | FK, NN | References product_variants.variant_id |
| customisation_key | INT UNSIGNED | Generated, STORED | Normalised customisation identifier |
| quantity_citems | INT UNSIGNED | NN, Default: 1, CHECK > 0 | Selected product quantity |

**Foreign Keys:**

- cart_id references carts(cart_id), ON DELETE CASCADE.
- customisation_id references customisations(customisation_id),
  ON DELETE RESTRICT.
- variant_id references product_variants(variant_id),
  ON DELETE RESTRICT.

**Generated Column:**

customisation_key = IFNULL(customisation_id, 0)

The generated column converts a NULL customisation
identifier into zero for duplicate item checking.

**Composite Unique Constraint:**

uq_cart_item (cart_id, variant_id, customisation_key)

This prevents duplicate cart item combinations while
allowing the same product variant to have different
customisations.

**Validation Constraint:**

- quantity_citems must be greater than zero.

### 3.9 Orders

**Table Name:** orders

**Purpose:** Stores customer order information,
delivery details, order totals and order status.

| Attribute | Data Type | Constraints / Default | Description |
|---|---|---|---|
| order_id | INT UNSIGNED | PK, AI | Unique order identifier |
| user_id | INT UNSIGNED | FK, NN | References users.user_id |
| order_num | VARCHAR(50) | NN, UQ | Unique customer order number |
| recipient_name | VARCHAR(100) | NN | Delivery recipient name |
| recipient_contact | VARCHAR(20) | NN | Delivery contact number |
| recipient_address | TEXT | NN | Delivery address at checkout |
| subtotal | DECIMAL(10,2) | NN, Default: 0.00, CHECK >= 0 | Total item cost |
| delivery_fee | DECIMAL(10,2) | NN, Default: 0.00, CHECK >= 0 | Delivery charge |
| total_amount | DECIMAL(10,2) | NN, Default: 0.00, CHECK | Final order amount |
| order_status | ENUM | NN, Default: pending_payment | Current order status |
| order_createdat | DATETIME | Default: CURRENT_TIMESTAMP | Order creation date |
| order_updatedat | DATETIME | Automatic timestamp update | Last order modification |

**Foreign Key:**

- user_id references users(user_id).
- ON DELETE RESTRICT.

**Allowed Order Statuses:**

- pending_payment
- confirmed
- processing
- completed
- cancelled
- failed

Status changes must follow the application transition rules. The administrator
module records each order-status change in `audit_logs`.

**Validation Constraints:**

- subtotal must be greater than or equal to zero.
- delivery_fee must be greater than or equal to zero.
- total_amount must equal subtotal + delivery_fee.

**Order Total Formula:**

Total Amount = Subtotal + Delivery Fee

Delivery information is stored directly in the order
to preserve the original delivery details even when
a customer modifies a saved address.

### 3.10 Order Items

**Table Name:** order_items

**Purpose:** Stores individual purchased items,
product information, quantities and historical prices
associated with customer orders.

| Attribute | Data Type | Constraints / Default | Description |
|---|---|---|---|
| order_item_id | INT UNSIGNED | PK, AI | Unique order item identifier |
| order_id | INT UNSIGNED | FK, NN | References orders.order_id |
| customisation_id | INT UNSIGNED | FK, NULL, Default: NULL | Optional customisation reference |
| variant_id | INT UNSIGNED | FK, NN | References product_variants.variant_id |
| product_name | VARCHAR(150) | NN | Product name at purchase |
| variant | TEXT | NULL | Variant details at purchase |
| customisation | TEXT | NULL | Customisation details at purchase |
| unit_price | DECIMAL(10,2) | NN, CHECK >= 0 | Unit selling price at purchase |
| customisation_charge | DECIMAL(10,2) | NN, Default: 0.00, CHECK >= 0 | Additional customisation fee |
| quantity | INT UNSIGNED | NN, CHECK > 0 | Purchased quantity |
| subtotal | DECIMAL(10,2) | NN, CHECK | Total order item cost |

**Foreign Keys:**

- order_id references orders(order_id),
  ON DELETE RESTRICT.
- customisation_id references customisations(customisation_id),
  ON DELETE SET NULL.
- variant_id references product_variants(variant_id),
  ON DELETE RESTRICT.

**Validation Constraints:**

- quantity must be greater than zero.
- unit_price must be greater than or equal to zero.
- customisation_charge must be greater than or equal to zero.
- subtotal must match the calculated item cost.

**Order Item Subtotal Formula:**

Subtotal = (Unit Price + Customisation Charge) × Quantity

Product names, variant details, customisation details
and prices are stored as historical snapshots to
preserve purchase information.

### 3.11 Payments

**Table Name:** payments

**Purpose:** Stores payment transaction information,
payment references, payment amounts and payment status.

| Attribute | Data Type | Constraints / Default | Description |
|---|---|---|---|
| payment_id | INT UNSIGNED | PK, AI | Unique payment identifier |
| order_id | INT UNSIGNED | FK, NN | References orders.order_id |
| payment_reference | VARCHAR(100) | NN, UQ | Unique payment reference |
| payment_method | VARCHAR(50) | NN | Selected payment method |
| payment_amount | DECIMAL(10,2) | NN, CHECK >= 0 | Transaction amount |
| payment_status | ENUM | NN, Default: pending | Payment transaction status |
| payment_paid_at | DATETIME | NULL, Default: NULL | Successful payment timestamp |
| payments_createdat | DATETIME | Default: CURRENT_TIMESTAMP | Payment record creation date |

**Foreign Key:**

- order_id references orders(order_id).
- ON DELETE RESTRICT.

**Allowed Payment Statuses:**

- pending
- successful
- failed
- refunded

**Validation Constraint:**

- payment_amount must be greater than or equal to zero.

**Implementation Note:**

The current application uses simulated dummy payments
rather than a real payment gateway.

The database supports the refunded status, but the
current payment creation function only accepts pending,
successful and failed statuses.

### 3.12 Administrator Audit Logs

**Table Name:** audit_logs

**Purpose:** Records administrative changes to products,
categories, member statuses and order statuses.

| Attribute | Data Type | Constraints / Default | Description |
|---|---|---|---|
| audit_id | BIGINT UNSIGNED | PK, AI | Unique audit entry |
| admin_user_id | INT UNSIGNED | FK, NN | Administrator who made the change |
| action_type | VARCHAR(60) | NN | Action performed |
| entity_type | VARCHAR(40) | NN | Type of record changed |
| entity_id | INT UNSIGNED | NN | Identifier of the changed record |
| old_values | TEXT | NULL | JSON snapshot of values before the change |
| new_values | TEXT | NULL | JSON snapshot of values after the change |
| created_at | DATETIME | Default: CURRENT_TIMESTAMP | Time of the action |

**Foreign Key:**

- admin_user_id references users(user_id).
- ON DELETE RESTRICT.

The application inserts an audit entry in the same transaction
as each required administrator change.

## 4. Database Relationships

| Parent Table | Child Table | Relationship | Foreign Key | Delete Rule |
|---|---|---|---|---|
| users | addresses | One-to-Many | user_id | CASCADE |
| users | customisations | One-to-Many | user_id | RESTRICT |
| users | carts | One-to-Zero-or-One | user_id | CASCADE |
| users | orders | One-to-Many | user_id | RESTRICT |
| categories | products | One-to-Many | category_id | RESTRICT |
| products | product_variants | One-to-Many | product_id | RESTRICT |
| product_variants | customisations | One-to-Many | variant_id | RESTRICT |
| product_variants | cart_items | One-to-Many | variant_id | RESTRICT |
| product_variants | order_items | One-to-Many | variant_id | RESTRICT |
| customisations | cart_items | One-to-Many, Optional FK | customisation_id | RESTRICT |
| customisations | order_items | One-to-Many, Optional FK | customisation_id | SET NULL |
| carts | cart_items | One-to-Many | cart_id | CASCADE |
| orders | order_items | One-to-Many | order_id | RESTRICT |
| orders | payments | One-to-Many | order_id | RESTRICT |
| users | audit_logs | One-to-Many | admin_user_id | RESTRICT |

For one-to-many relationships, a parent record may
have zero or multiple child records.

## 5. Database Integrity and Security

### 5.1 Entity Integrity

Each database table contains an auto-incrementing
primary key to uniquely identify individual records.

### 5.2 Referential Integrity

Foreign key constraints maintain valid relationships
between related database tables and prevent invalid
foreign key references.

### 5.3 Domain Integrity

Data types, ENUM values, NOT NULL constraints,
default values and CHECK constraints restrict
invalid database values.

### 5.4 Unique Constraints

Unique constraints prevent duplicate values for:

- User email addresses.
- Category names.
- Product variant SKUs.
- Shopping carts associated with the same user.
- Identical cart item combinations.
- Order numbers.
- Payment references.

### 5.5 Password Protection

The users table provides a user_password_hash
attribute for storing hashed passwords instead of
plaintext passwords.

The authentication module is responsible for
generating and verifying password hashes securely.

### 5.6 SQL Injection Prevention

The PHP back-end functions use PDO prepared
statements for SQL queries containing dynamic
input values.

### 5.7 Transaction Management

The InnoDB storage engine supports database
transactions used during checkout and administrator changes.

The checkout transaction groups the following
operations:

1. Order creation.
2. Order item creation.
3. Inventory deduction.
4. Dummy payment recording.
5. Order status confirmation.
6. Shopping cart item removal.

Administrator changes that update a record and its audit entry are also
committed in a single transaction.

If an operation fails before the transaction is
committed, the checkout function performs a rollback.

### 5.8 Inventory Protection

The stock_quantity attribute uses an unsigned
integer data type.

The back-end inventory deduction function also
checks that sufficient stock is available before
deducting the requested quantity.

### 5.9 Customer Order Ownership

Customer order retrieval functions filter records
using the associated user_id.

The integrated application must obtain this user_id
from the authenticated session rather than trusting
a customer-supplied identifier.

## 6. Database Design Considerations

The database separates customer information,
product catalogues, inventory, shopping carts,
orders and payment transactions into related tables.

Product variants allow multiple colours and designs
to be associated with a single product.

Optional customisation relationships support both
standard and personalised product purchases.

Historical order details are retained separately
from current product information to preserve
purchase records.

The database uses DECIMAL(10,2) for monetary values
to support fixed-precision financial storage.

## 7. Current Implementation Limitations

- Payments are simulated and do not involve real
  financial transactions.
- The database permits multiple payment records
  per order, but does not independently prevent
  multiple successful payments.
- Refund processing is not implemented in the
  current payment helper.
- Customer authentication and administrator access
  control require application-level integration.
- The database does not independently enforce
  a single default address per user.
- Customisation ownership and product eligibility
  are validated by the checkout back-end.
- Concurrent checkout and full system integration
  require further testing.

## 8. Conclusion

The Tutu Marketplace database provides a relational
foundation for a single-vendor e-commerce system.

Its 12 interconnected tables support customer
management, product catalogues, product
customisation, inventory tracking, shopping carts,
order processing, simulated payments and
administrator audit history.

Database constraints and transactional back-end
operations help maintain data consistency and
support reliable order processing.

The database is prepared for integration with
the remaining application modules.