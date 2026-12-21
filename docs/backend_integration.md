# Tutu Marketplace – Backend Integration Guide

## 1. Introduction

This document provides instructions for integrating
the Tutu Marketplace backend with other application
modules.

The backend is developed using PHP, PDO and
MySQL/MariaDB.

Prepared by: Member 5 – Database & Back-End Developer.

## 2. Backend File Structure

```text
config/
    database.php
    database.example.php

database/
    schema.sql
    seed.sql

includes/
    product_functions.php
    inventory_functions.php
    order_functions.php
    payment_functions.php
    checkout_functions.php
```

## 3. Database Connection

All backend functions use a PDO database connection.

Before using the functions, configure the local
database connection in config/database.php.

Example:

```php
require_once __DIR__ . '/config/database.php';
```

The database connection is passed to backend
functions through the $pdo parameter.

Do not upload database.php containing local
database credentials to GitHub.

Adjust relative file paths according to the
location of the calling PHP file.

## 4. Product Functions

File: includes/product_functions.php

Responsible member: Member 2 – Front-End Developer.

### 4.1 getAllProducts()

Purpose:
Retrieve all active products belonging to active
categories.

Parameters:

| Parameter | Description |
|---|---|
| $pdo | PDO database connection |

Return:
Array of product records, including category names.
Returns an empty array when no records are found.

Example:

```php
require_once __DIR__ . '/includes/product_functions.php';

$products = getAllProducts($pdo);

foreach ($products as $product) {
    echo htmlspecialchars(
        $product['product_name'],
        ENT_QUOTES,
        'UTF-8'
    );
}
```

### 4.2 getProductById()

Purpose:
Retrieve a specific active product.

Parameters:

| Parameter | Description |
|---|---|
| $pdo | PDO database connection |
| $product_id | Product identifier |

Return:
Product record or false if the product is unavailable.

Example:

```php
$product = getProductById($pdo, 1);

if ($product !== false) {
    echo htmlspecialchars(
        $product['product_name'],
        ENT_QUOTES,
        'UTF-8'
    );
}
```

### 4.3 getProductVariants()

Purpose:
Retrieve active variants of a specific active product
belonging to an active category.

Parameters:

| Parameter | Description |
|---|---|
| $pdo | PDO database connection |
| $product_id | Product identifier |

Return:
Array of available product variant records.

Each record includes the calculated selling_price.

Example:

```php
$variants = getProductVariants($pdo, 1);

foreach ($variants as $variant) {
    echo htmlspecialchars(
        $variant['colour'] ?? '',
        ENT_QUOTES,
        'UTF-8'
    );

    echo ' RM ' . number_format(
        $variant['selling_price'],
        2
    );
}
```

Selling Price = product_price + additional_price

## 5. Inventory Functions

File: includes/inventory_functions.php

Relevant members: Members 4 and 6.

### 5.1 getStockQuantity()

Purpose:
Retrieve the available stock quantity of an active
product variant.

Parameters:

| Parameter | Description |
|---|---|
| $pdo | PDO database connection |
| $variant_id | Product variant identifier |

Return:
Integer stock quantity.

Returns zero if the variant does not exist or
is inactive.

Example:

```php
require_once __DIR__ . '/includes/inventory_functions.php';

$stock = getStockQuantity($pdo, 1);
```

### 5.2 checkStockAvailability()

Purpose:
Check whether sufficient inventory is available.

Parameters:

| Parameter | Description |
|---|---|
| $pdo | PDO database connection |
| $variant_id | Product variant identifier |
| $quantity | Requested positive integer quantity |

Return:
True if sufficient stock is available.
False otherwise.

Example:

```php
if (checkStockAvailability($pdo, 1, 2)) {
    echo 'Stock available';
} else {
    echo 'Insufficient stock';
}
```

This function does not reserve inventory.

Stock must be checked again during checkout.

### 5.3 deductStock()

Purpose:
Deduct inventory from a product variant.

Parameters:

| Parameter | Description |
|---|---|
| $pdo | PDO database connection |
| $variant_id | Product variant identifier |
| $quantity | Positive integer quantity to deduct |

Return:
True if exactly one variant record is updated.
False if the deduction fails.

The function checks that:

- The quantity is a positive integer.
- The variant is active.
- Sufficient inventory is available.

This function is called internally by
processCheckout().

Do not call it separately during normal checkout,
because this would cause duplicate stock deductions.

## 6. Order Functions

File: includes/order_functions.php

Relevant members: Members 4 and 6.

### 6.1 generateOrderNumber()

Purpose:
Generate a random customer order reference.

Parameters:
None.

Return:
String containing the generated order number.

Example format:

TUTU-20261218-A1B2C3D4E5F6

The database UNIQUE constraint enforces order
number uniqueness.

This function is called internally by createOrder().

### 6.2 getUserOrders()

Purpose:
Retrieve all orders belonging to a specific user.

Parameters:

| Parameter | Description |
|---|---|
| $pdo | PDO database connection |
| $user_id | Authenticated customer identifier |

Return:
Array of customer orders, sorted by creation
date in descending order.

Example:

```php
require_once __DIR__ . '/includes/order_functions.php';

// $user_id must come from the authenticated session.
$orders = getUserOrders($pdo, $user_id);
```

### 6.3 getOrderById()

Purpose:
Retrieve a specific order belonging to a customer.

Parameters:

| Parameter | Description |
|---|---|
| $pdo | PDO database connection |
| $order_id | Requested order identifier |
| $user_id | Authenticated customer identifier |

Return:
Order record or false if the order does not exist
or does not belong to the specified customer.

Example:

```php
$order = getOrderById(
    $pdo,
    $order_id,
    $user_id
);

if ($order === false) {
    echo 'Order not found';
}
```

### 6.4 getOrderItems()

Purpose:
Retrieve purchased items belonging to a customer order.

Parameters:

| Parameter | Description |
|---|---|
| $pdo | PDO database connection |
| $order_id | Requested order identifier |
| $user_id | Authenticated customer identifier |

Return:
Array of order item records.

Returns an empty array when no matching items
are accessible.

Example:

```php
$items = getOrderItems(
    $pdo,
    $order_id,
    $user_id
);
```

### 6.5 createOrder()

Purpose:
Create a new order with pending_payment status.

Parameters:

| Parameter | Description |
|---|---|
| $pdo | PDO database connection |
| $user_id | Customer identifier |
| $recipient_name | Delivery recipient name |
| $recipient_contact | Recipient contact number |
| $recipient_address | Delivery address |
| $subtotal | Total item cost |
| $delivery_fee | Delivery charge |

Return:
Integer identifier of the newly created order.

The total amount is calculated as:

Total Amount = Subtotal + Delivery Fee

This function is called internally by
processCheckout().

Do not call it separately during normal checkout.

### 6.6 createOrderItem()

Purpose:
Create an individual purchased item record.

Parameters:

| Parameter | Description |
|---|---|
| $pdo | PDO database connection |
| $order_id | Associated order identifier |
| $variant_id | Product variant identifier |
| $product_name | Product name at purchase |
| $variant | Variant description |
| $unit_price | Unit selling price |
| $quantity | Positive integer quantity |
| $customisation_id | Optional customisation identifier, default null |
| $customisation | Optional customisation details, default null |
| $customisation_charge | Additional charge, default 0.00 |

Return:
Integer identifier of the newly created order item.

The subtotal is calculated as:

Subtotal = (Unit Price + Customisation Charge) * Quantity

This function preserves historical product
information and prices.

It is called internally by processCheckout().

## 7. Payment Functions

File: includes/payment_functions.php

Relevant member: Member 4 – Cart and Checkout.

### 7.1 generatePaymentReference()

Purpose:
Generate a random payment transaction reference.

Parameters:
None.

Return:
String containing the payment reference.

Example format:

PAY-20261218-A1B2C3D4E5F6

The database UNIQUE constraint enforces payment
reference uniqueness.

### 7.2 recordPayment()

Purpose:
Record a simulated payment transaction.

Parameters:

| Parameter | Description |
|---|---|
| $pdo | PDO database connection |
| $order_id | Associated order identifier |
| $payment_method | Payment method |
| $payment_amount | Non-negative payment amount |
| $payment_status | Payment status, default pending |

Allowed payment statuses:

- pending
- successful
- failed

Return:
Integer identifier of the newly created payment.

The payment timestamp is recorded only when
the payment status is successful.

This function is called internally by
processCheckout().

The current implementation uses dummy payments
and does not process real financial transactions.

Payment amounts and statuses must be controlled
by the server.

## 8. Checkout Functions

File: includes/checkout_functions.php

Relevant member: Member 4 – Cart and Checkout.

### 8.1 getCheckoutItems()

Purpose:
Retrieve the customer's shopping cart items
together with product, variant, customisation,
pricing and inventory information.

Parameters:

| Parameter | Description |
|---|---|
| $pdo | PDO database connection |
| $user_id | Customer identifier |

Return:
Array of checkout item records.

This function uses SELECT ... FOR UPDATE
and is intended to run within the checkout
database transaction.

It is an internal checkout helper.

### 8.2 validateCheckoutItems()

Purpose:
Validate shopping cart items before creating
an order.

Parameters:

| Parameter | Description |
|---|---|
| $items | Array of checkout item records |
| $user_id | Customer identifier |

Validation includes:

- Empty shopping cart.
- Product availability.
- Category availability.
- Variant availability.
- Positive item quantities.
- Combined stock requirements for each variant.
- Customisation ownership.
- Customisation variant matching.
- Product customisation eligibility.
- Non-negative prices.

Return:
Calculated shopping cart subtotal.

Throws an exception if validation fails.

This function is called internally by
processCheckout().

### 8.3 processCheckout()

Purpose:
Process the complete customer checkout operation
using a database transaction.

Parameters:

| Parameter | Description |
|---|---|
| $pdo | PDO database connection |
| $user_id | Authenticated customer identifier |
| $recipient_name | Delivery recipient name |
| $recipient_contact | Delivery contact number |
| $recipient_address | Delivery address |

Return:
Associative array containing:

- success
- order_id
- payment_id
- total_amount

The function performs the following operations:

1. Validate delivery information.
2. Start a database transaction.
3. Lock the customer's shopping cart.
4. Retrieve and validate cart items.
5. Calculate the order total.
6. Create the order.
7. Create order item records.
8. Deduct inventory.
9. Record successful dummy payment.
10. Update order status to confirmed.
11. Remove purchased cart items.
12. Commit the database transaction.

If an operation fails before the transaction
is committed, the transaction is rolled back.

The exception is then passed to the calling code.

Current checkout settings:

| Setting | Value |
|---|---|
| Delivery Fee | RM 0.00 |
| Payment Method | dummy |
| Payment Status | successful |
| Final Order Status | confirmed |

These settings are provisional for the current
prototype.

### Checkout Integration Example

The following is an integration example, not a
complete checkout endpoint.

Before calling this code, the application must
verify authentication, the request method, CSRF
protection and delivery input.

```php
require_once __DIR__ . '/includes/checkout_functions.php';

try {
    $result = processCheckout(
        $pdo,
        $user_id,
        $recipient_name,
        $recipient_contact,
        $recipient_address
    );

    if ($result['success']) {
        echo 'Checkout successful';

        echo 'Order ID: ' .
            $result['order_id'];

        echo 'Total: RM ' .
            number_format(
                $result['total_amount'],
                2
            );
    }

} catch (Throwable $e) {
    error_log($e->getMessage());

    echo 'Checkout could not be completed.';
}
```

Do not expose raw database exception messages
to customers.

## 9. Authentication Integration

Relevant member: Member 3.

The users table supports two application roles:

- customer
- admin

The authentication module must use secure password
hashing and password verification.

The application must obtain the current user_id
from an authenticated server-side session.

Example session structure:

```php
$_SESSION['user_id']
$_SESSION['user_role']
```

The actual session key names must be agreed upon
with Member 3.

Before accessing customer orders or processing
checkout, verify that the user is authenticated,
active and authorised.

Do not trust user_id values submitted directly
through GET or POST requests.

## 10. Cart Integration

Relevant member: Member 4.

The shopping cart uses:

- carts
- cart_items
- product_variants
- customisations

Each user can have a maximum of one cart.

Each cart item must contain a valid variant_id
and a positive integer quantity_citems.

Customisation is optional.

The generated customisation_key prevents duplicate
cart item combinations.

Member 4 is responsible for implementing:

- Add to cart.
- Update cart quantity.
- Remove cart item.
- Retrieve shopping cart.
- Validate cart ownership.
- Validate customisation ownership.
- Checkout page integration.

Cart modification operations should use compatible
transaction and cart-locking behaviour to prevent
conflicts with checkout.

The processCheckout() function must be used as the
main checkout operation.

Do not separately create orders, record payments
or deduct stock during the same checkout.

## 11. Administrator Integration

Relevant member: Member 6.

The administrator dashboard may use the following
database tables:

| Table | Purpose |
|---|---|
| users | Customer management |
| categories | Category management |
| products | Product management |
| product_variants | Inventory management |
| orders | Order management |
| order_items | Purchased item details |
| payments | Transaction records |
| customisations | Customer personalisation requests |

Administrator functions must verify the admin role
before allowing access.

The existing customer order functions are scoped
to individual users and are not unrestricted
administrator retrieval functions.

Member 6 must implement the required administrator
queries and reporting operations.

The order-status values are:

- pending_payment
- confirmed
- processing
- completed
- cancelled
- failed

Allowed transitions are pending_payment to confirmed, cancelled or failed;
confirmed to processing; and processing to completed. Confirmation requires
a successful payment, and marking an order failed requires a failed payment.
Completed, cancelled and failed are final statuses. Each administrator change
must be written to `audit_logs` in the same database transaction.

## 12. Security Requirements

All application modules must follow these
integration requirements:

1. Use PDO prepared statements for dynamic SQL.
2. Validate all submitted input.
3. Use authenticated session identifiers.
4. Verify customer ownership of protected records.
5. Verify administrator permissions.
6. Escape output using htmlspecialchars().
7. Use CSRF protection for state-changing requests.
8. Do not expose database credentials.
9. Do not expose raw database error messages.
10. Calculate prices and payment amounts on the server.
11. Validate uploaded artwork files securely.
12. Use transactions for related database changes.

These are integration requirements and do not
represent confirmation that every application
module has already implemented them.

## 13. Transaction Management

The checkout operation uses an InnoDB database
transaction to maintain data consistency.

If checkout succeeds:

- Order records are created.
- Order item records are created.
- Inventory is deducted.
- Dummy payment is recorded.
- Order status becomes confirmed.
- Purchased cart items are removed.

If checkout fails before commit:

- Uncommitted order records are rolled back.
- Uncommitted order items are rolled back.
- Inventory deductions are reversed.
- Uncommitted payment records are rolled back.
- Cart item deletions are reversed.

The calling application must not start a separate
transaction around processCheckout() using the
same PDO connection.

## 14. Team Integration Responsibilities

| Member | Responsibility |
|---|---|
| Member 1 | Project management and integration |
| Member 2 | Product catalogue and front-end integration |
| Member 3 | Authentication and customer profile |
| Member 4 | Cart and checkout integration |
| Member 5 | Database and backend support |
| Member 6 | Administrator dashboard and reporting |
| Member 7 | Testing, security and deployment |

## 15. Testing Summary

The backend has undergone local testing for:

- Product retrieval.
- Product variant retrieval.
- Inventory availability.
- Inventory deduction.
- Order retrieval.
- Successful checkout.
- Dummy payment recording.
- Empty cart rejection.
- Insufficient stock rejection.
- Transaction rollback.
- Customer order ownership filtering.

Full application integration and concurrent
checkout testing remain necessary.

## 16. Current Limitations

- Real payment gateway integration is not implemented.
- Delivery fee is currently fixed at RM 0.00.
- Refund processing is not implemented.
- Independent duplicate successful payment
  prevention is not implemented.
- Authentication and role-based access control
  depend on the integrated application.
- Cart modification locking must be coordinated
  with the checkout transaction.
- Full end-to-end testing remains pending.

## 17. Conclusion

The Tutu Marketplace backend provides reusable
functions for product retrieval, inventory
management, order processing, simulated payments
and transactional checkout.

These functions are prepared for integration
with the remaining application modules.

Team members should follow this guide to avoid
duplicate operations, database inconsistencies
and unauthorised access.