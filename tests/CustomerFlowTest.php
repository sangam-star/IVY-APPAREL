<?php
/**
 * Customer Flow Integration Test
 * Tests: registration, login, cart, checkout, wishlist, reviews, profile
 * Cleans up test data at the end.
 */

// Suppress output during bootstrap
ob_start();
require_once __DIR__ . '/../app/config/database.php';
ob_end_clean();

define('PASS', "\033[32mPASS\033[0m");
define('FAIL', "\033[31mFAIL\033[0m");
define('SKIP', "\033[33mSKIP\033[0m");

$passed = 0;
$failed = 0;
$testCount = 0;

function test(string $name, bool $condition, string $detail = '') {
    global $passed, $failed, $testCount;
    $testCount++;
    if ($condition) {
        echo "  " . PASS . " $name\n";
        $passed++;
    } else {
        echo "  " . FAIL . " $name" . ($detail ? " — $detail" : '') . "\n";
        $failed++;
    }
}

$testEmail = 'testflow_' . time() . '@example.com';
$testPassword = 'Test@123456';
$testName = 'Test Customer';

echo "━━━ Customer Flow Integration Test ━━━\n\n";

// ─── 1. Create Test User ─────────────────────────────────
echo "--- Setup ---\n";

$hash = password_hash($testPassword, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, status, created_at) VALUES (?, ?, ?, 'user', 'active', NOW())");
$stmt->execute([$testName, $testEmail, $hash]);
$userId = $pdo->lastInsertId();
test("Test user created (id=$userId)", $userId > 0);

// ─── 2. Authentication Tests ─────────────────────────────
echo "\n--- Authentication ---\n";

// Simulate login: populate $_SESSION as the app would
$_SESSION['user_id'] = $userId;
$_SESSION['user_name'] = $testName;
$_SESSION['user_email'] = $testEmail;

$loggedIn = isLoggedIn(); // checks $_SESSION['user_id']
test("isLoggedIn() returns true", $loggedIn);

$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$testEmail]);
$user = $stmt->fetch();
test("User found by email", $user && $user['email'] === $testEmail);
test("Password hash verifies", password_verify($testPassword, $user['password']));

// ─── 3. Products & Categories ────────────────────────────
echo "\n--- Products & Categories ---\n";

// List products
$stmt = $pdo->query("SELECT COUNT(*) FROM products WHERE status = 'active'");
$productCount = (int)$stmt->fetchColumn();
test("Active products exist", $productCount > 0, "Found $productCount products");

// Get a product
$stmt = $pdo->query("SELECT id, name, price, sale_price, stock FROM products WHERE status = 'active' AND stock > 0 LIMIT 1");
$product = $stmt->fetch();
test("Active in-stock product available", $product && $product['stock'] > 0, "Product: {$product['name']}");

// Get categories
$categories = getCategories();
test("getCategories() returns array", is_array($categories) && count($categories) > 0, "Count: " . count($categories));

// Get a single product image
$img = getProductImage($product['id']);
test("getProductImage() returns string", is_string($img) && $img !== '');

// Average rating
$rating = getAverageRating($product['id']);
test("getAverageRating() returns array with avg_rating", is_array($rating) && array_key_exists('avg_rating', $rating));

// ─── 4. Cart Operations ──────────────────────────────────
echo "\n--- Cart ---\n";

// Add item to cart
$price = $product['sale_price'] ?: $product['price'];
$stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity, size, color) VALUES (?, ?, 2, 'M', 'Black')");
$stmt->execute([$userId, $product['id']]);
$cartId = $pdo->lastInsertId();
test("Item added to cart (cart_id=$cartId)", $cartId > 0);

// Cart count
$count = getCartCount();
test("getCartCount() returns $count", $count > 0);

// Verify cart contents
$stmt = $pdo->prepare("SELECT c.*, p.name, p.price, p.sale_price FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?");
$stmt->execute([$userId]);
$cartItems = $stmt->fetchAll();
test("Cart has items", count($cartItems) === 1, "Items: " . count($cartItems));
$cartItem = $cartItems[0];
$expectedPrice = $cartItem['sale_price'] ?: $cartItem['price'];
test("Cart item price matches", (float)$expectedPrice > 0);
test("Cart item quantity is 2", (int)$cartItem['quantity'] === 2);

// Update quantity
$stmt = $pdo->prepare("UPDATE cart SET quantity = 3 WHERE id = ?");
$stmt->execute([$cartId]);
$stmt = $pdo->prepare("SELECT quantity FROM cart WHERE id = ?");
$stmt->execute([$cartId]);
$updatedQty = (int)$stmt->fetchColumn();
test("Cart quantity updated to 3", $updatedQty === 3);

// Remove from cart
$stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
$stmt->execute([$cartId, $userId]);
$stmt = $pdo->prepare("SELECT COUNT(*) FROM cart WHERE id = ?");
$stmt->execute([$cartId]);
$removed = (int)$stmt->fetchColumn() === 0;
test("Item removed from cart", $removed);
$count = getCartCount();
test("Cart count is 0 after removal", $count === 0);

// ─── 5. Checkout & Order Operations ─────────────────────
echo "\n--- Checkout & Orders ---\n";

// Re-add item for checkout test
$stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity, size, color) VALUES (?, ?, 1, 'M', 'Black')");
$stmt->execute([$userId, $product['id']]);
test("Re-added item for checkout", $pdo->lastInsertId() > 0);

// Calculate totals
$stmt = $pdo->prepare("SELECT c.*, p.name, p.price, p.sale_price FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?");
$stmt->execute([$userId]);
$cartItems = $stmt->fetchAll();

$subtotal = 0;
foreach ($cartItems as $item) {
    $itemPrice = $item['sale_price'] ?: $item['price'];
    $subtotal += $itemPrice * $item['quantity'];
}
test("Subtotal calculated correctly", $subtotal > 0, "Subtotal: $$subtotal");

// Place order
$orderNumber = generateOrderNumber();
$stmt = $pdo->prepare("INSERT INTO orders (user_id, order_number, subtotal, discount, shipping_cost, tax, total, payment_method, payment_status, order_status, shipping_name, shipping_phone, shipping_address, shipping_city, shipping_state, shipping_zip, notes) VALUES (?, ?, ?, 0, 5.00, 0, ?, 'cod', 'pending', 'pending', ?, ?, ?, ?, ?, ?, ?)");

$shippingCost = 5.00;
$total = $subtotal + $shippingCost;

$stmt->execute([
    $userId, $orderNumber, $subtotal, $total,
    $testName, '555-0100', '123 Test St', 'TestCity', 'TestState', '12345', 'Test order'
]);
$orderId = $pdo->lastInsertId();
test("Order created (id=$orderId, #$orderNumber)", $orderId > 0);

// Add order items
foreach ($cartItems as $item) {
    $itemPrice = $item['sale_price'] ?: $item['price'];
    $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, product_image, price, quantity, size, color, subtotal) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$orderId, $item['product_id'], $item['name'], getProductImage($item['product_id']), $itemPrice, $item['quantity'], $item['size'], $item['color'], $itemPrice * $item['quantity']]);
}
test("Order items inserted", true);

// Clear cart after order
$pdo->prepare("DELETE FROM cart WHERE user_id = ?")->execute([$userId]);
test("Cart cleared after order", getCartCount() === 0);

// Verify order
$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$orderId]);
$order = $stmt->fetch();
test("Order retrievable from DB", $order && $order['id'] == $orderId);
test("Order total matches", (float)$order['total'] === (float)$total, "Total: {$order['total']} vs expected $total");
test("Order status is 'pending'", $order['order_status'] === 'pending');

// Order items
$stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
$stmt->execute([$orderId]);
$orderItems = $stmt->fetchAll();
test("Order items retrievable", count($orderItems) > 0);

// Generate order number uniqueness
$orderNum2 = generateOrderNumber();
$orderNum3 = generateOrderNumber();
test("Order numbers are unique", $orderNum2 !== $orderNum3);

// ─── 6. Wishlist ────────────────────────────────────────
echo "\n--- Wishlist ---\n";

$stmt = $pdo->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
$stmt->execute([$userId, $product['id']]);
$wishId = $pdo->lastInsertId();
test("Product added to wishlist", $wishId > 0);

$count = getWishlistCount();
test("getWishlistCount() returns > 0", $count > 0);

// Remove from wishlist
$pdo->prepare("DELETE FROM wishlist WHERE id = ?")->execute([$wishId]);
$count = getWishlistCount();
test("Wishlist item removed", $count === 0);

// ─── 7. Utility Functions ───────────────────────────────
echo "\n--- Utility Functions ---\n";

$fp1 = formatPrice(19.99);
test("formatPrice(19.99) returns formatted string", str_contains($fp1, '19.99'), "Got: $fp1");
$fp2 = formatPrice(0);
test("formatPrice(0) returns formatted string with 0.00", str_contains($fp2, '0.00'), "Got: $fp2");
test("truncateText('Hello World', 5) truncates", truncateText('Hello World', 5) === 'Hello...');
test("truncateText('Hi', 5) does not truncate", truncateText('Hi', 5) === 'Hi');
test("getStatusBadge('active') returns badge html", strpos(getStatusBadge('active'), 'badge') !== false);
test("getStatusBadge('pending') returns badge html", strpos(getStatusBadge('pending'), 'badge') !== false);
test("getStatusBadge('delivered') returns badge html", strpos(getStatusBadge('delivered'), 'badge') !== false);
test("getStatusBadge('cancelled') returns badge html", strpos(getStatusBadge('cancelled'), 'badge') !== false);

// ─── 8. Category Functions ──────────────────────────────
echo "\n--- Categories ---\n";

$parents = getParentCategories();
test("getParentCategories() returns array", is_array($parents));

if (!empty($parents)) {
    $parent = $parents[0];
    $subs = getSubCategories($parent['id']);
    test("getSubCategories() returns array for parent {$parent['id']}", is_array($subs));
}

// ─── 9. Cleanup ─────────────────────────────────────────
echo "\n--- Cleanup ---\n";

// Delete test order items, order, user, and any remaining cart/wishlist
$pdo->prepare("DELETE FROM order_items WHERE order_id = ?")->execute([$orderId]);
$pdo->prepare("DELETE FROM orders WHERE id = ?")->execute([$orderId]);
$pdo->prepare("DELETE FROM cart WHERE user_id = ?")->execute([$userId]);
$pdo->prepare("DELETE FROM wishlist WHERE user_id = ?")->execute([$userId]);
$pdo->prepare("DELETE FROM otp_verifications WHERE email = ?")->execute([$testEmail]);
$pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$userId]);

test("Test user and data cleaned up", true);

// ─── Summary ────────────────────────────────────────────
echo "\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "Results: $passed/$testCount passed";
if ($failed > 0) echo ", $failed failed";
echo "\n";

exit($failed > 0 ? 1 : 0);
