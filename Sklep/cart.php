<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = 'localhost';
$db   = 'gamestore';
$user = 'root'; 
$pass = '';     
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     die("Błąd połączenia z bazą danych: " . $e->getMessage());
}

$message = '';

if (isset($_POST['action']) && $_POST['action'] === 'update_cart') {
    $product_id = (int)$_POST['product_id'];
    $quantity = (int)$_POST['quantity'];
    
    if ($quantity <= 0) {
        unset($_SESSION['cart'][$product_id]);
    } else {
        $_SESSION['cart'][$product_id] = $quantity;
    }
    $message = "Koszyk został zaktualizowany!";
}

if (isset($_POST['action']) && $_POST['action'] === 'place_order') {
    if (!empty($_SESSION['cart'])) {
        try {
            $pdo->beginTransaction();

            $full_name = htmlspecialchars($_POST['full_name']);
            $email = filter_var($_POST['email'], FILTER_VALIDATE_EMAIL);
            $phone = htmlspecialchars($_POST['phone']);
            $address = htmlspecialchars($_POST['address']);
            $payment_method = htmlspecialchars($_POST['payment_method']);
            $delivery_method = htmlspecialchars($_POST['delivery_method']);
            $total_amount = (float)$_POST['total_amount'];

            $stmt = $pdo->prepare("INSERT INTO orders (full_name, email, phone, address, payment_method, delivery_method, total_amount_before_discount, discount_amount, total_amount) VALUES (?, ?, ?, ?, ?, ?, ?, 0.00, ?)");
            $stmt->execute([$full_name, $email, $phone, $address, $payment_method, $delivery_method, $total_amount, $total_amount]);
            
            $order_id = $pdo->lastInsertId();

            $ids = array_keys($_SESSION['cart']);
            $in = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("SELECT id, price FROM products WHERE id IN ($in)");
            $stmt->execute($ids);
            $products = $stmt->fetchAll(PDO::FETCH_UNIQUE);

            $stmt_item = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, unit_price, line_total) VALUES (?, ?, ?, ?, ?)");

            foreach ($_SESSION['cart'] as $pid => $qty) {
                if (isset($products[$pid])) {
                    $unit_price = (float)$products[$pid]['price'];
                    $line_total = $unit_price * $qty;
                    $stmt_item->execute([$order_id, $pid, $qty, $unit_price, $line_total]);
                }
            }

            $pdo->commit();
            unset($_SESSION['cart']);
            $message = "Zamówienie zostało złożone pomyślnie i zapisane w bazie danych!";
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = "Błąd podczas składania zamówienia: " . $e->getMessage();
        }
    } else {
        $message = "Twój koszyk jest pusty!";
    }
}

$cart_products = [];
$total_price = 0;

if (!empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);
    $in = implode(',', array_fill(0, count($ids), '?'));
    
    $stmt = $pdo->prepare("SELECT p.*, c.name AS category_name, pl.name AS platform_name 
                           FROM products p
                           JOIN categories c ON p.category_id = c.id
                           JOIN platforms pl ON p.platform_id = pl.id
                           WHERE p.id IN ($in) AND p.is_active = 1");
    $stmt->execute($ids);
    $db_products = $stmt->fetchAll();

    foreach ($db_products as $product) {
        $qty = $_SESSION['cart'][$product['id']];
        $line_total = $product['price'] * $qty;
        $total_price += $line_total;
        
        $product['quantity'] = $qty;
        $product['line_total'] = $line_total;
        $cart_products[] = $product;
    }
}

$cart_count = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $qty) {
        $cart_count += $qty;
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GameStore — Koszyk</title>
    <style>
        :root {
            --bg-main: #0a0b0d;
            --bg-card: #14161d;
            --bg-input: #1e222b;
            --primary-neon: #00ff66;
            --primary-glow: rgba(0, 255, 102, 0.15);
            --text-main: #f5f6f9;
            --text-muted: #7d8b9b;
            --border-color: #222631;
            --font-family: 'Inter', system-ui, -apple-system, sans-serif;
        }

        body {
            font-family: var(--font-family);
            margin: 0;
            padding: 0;
            background-color: var(--bg-main);
            color: var(--text-main);
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            letter-spacing: -0.01em;
        }

        header {
            background-color: rgba(20, 22, 29, 0.85);
            backdrop-filter: blur(12px);
            position: sticky;
            top: 0;
            z-index: 100;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--border-color);
        }

        .logo {
            font-size: 22px;
            font-weight: 800;
            color: #fff;
            text-decoration: none;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .logo span {
            color: var(--primary-neon);
        }

        nav {
            display: flex;
            align-items: center;
            gap: 25px;
        }

        nav a {
            text-decoration: none;
            color: var(--text-muted);
            font-weight: 600;
            font-size: 14px;
            transition: color 0.25s ease;
        }

        nav a:hover {
            color: #fff;
        }

        nav a.btn-cart {
            background: transparent;
            border: 1px solid var(--primary-neon);
            color: var(--primary-neon);
            padding: 8px 16px;
            border-radius: 6px;
            box-shadow: 0 0 10px var(--primary-glow);
        }

        nav a.btn-cart:hover {
            background: var(--primary-neon);
            color: var(--bg-main);
            box-shadow: 0 0 20px rgba(0, 255, 102, 0.4);
        }

        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 24px;
            flex: 1;
        }

        .alert {
            background-color: rgba(0, 255, 102, 0.05);
            color: var(--primary-neon);
            border: 1px solid rgba(0, 255, 102, 0.2);
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 30px;
            text-align: center;
            font-weight: 600;
            font-size: 15px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        h2 {
            font-size: 28px;
            font-weight: 800;
            color: #fff;
            margin-bottom: 30px;
            border-left: 4px solid var(--primary-neon);
            padding-left: 14px;
            letter-spacing: -0.02em;
        }

        .cart-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            background: var(--bg-card);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 8px 24px rgba(0,0,0,0.3);
            margin-bottom: 40px;
            border: 1px solid var(--border-color);
        }

        .cart-table th {
            background-color: #1a1d26;
            color: var(--text-main);
            font-weight: 700;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 18px 20px;
            border-bottom: 1px solid var(--border-color);
        }

        .cart-table td {
            padding: 20px;
            color: var(--text-main);
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle;
        }

        .cart-table tr:last-child td {
            border-bottom: none;
        }

        .cart-table tr:hover td {
            background-color: rgba(255, 255, 255, 0.01);
        }

        .platform-badge {
            background: var(--bg-input);
            color: var(--text-main);
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            border: 1px solid var(--border-color);
            text-transform: uppercase;
        }

        .order-section {
            background: var(--bg-card);
            padding: 35px;
            border-radius: 12px;
            border: 1px solid var(--border-color);
            box-shadow: 0 8px 24px rgba(0,0,0,0.3);
            max-width: 600px;
            margin: 40px auto 0 auto;
        }

        .order-section h3 {
            font-size: 22px;
            font-weight: 700;
            color: #fff;
            margin: 0 0 25px 0;
            letter-spacing: -0.01em;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            font-size: 14px;
            color: var(--text-muted);
        }

        .form-group input, .form-group textarea, .form-group select {
            width: 100%;
            padding: 12px 16px;
            background-color: var(--bg-input);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            color: #fff;
            font-size: 14px;
            font-family: var(--font-family);
            box-sizing: border-box;
            transition: border-color 0.2s, box-shadow 0.2s;
            outline: none;
        }

        .form-group input:focus, .form-group textarea:focus, .form-group select:focus {
            border-color: var(--primary-neon);
            box-shadow: 0 0 10px var(--primary-glow);
        }

        .form-group textarea {
            resize: vertical;
        }

        .btn {
            display: inline-block;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            font-weight: 700;
            font-size: 14px;
            transition: all 0.2s ease;
        }

        .btn-blue {
            background-color: var(--bg-input);
            color: #fff;
            border: 1px solid var(--border-color);
        }

        .btn-blue:hover {
            background-color: var(--primary-neon);
            color: var(--bg-main);
            border-color: var(--primary-neon);
            box-shadow: 0 0 15px rgba(0, 255, 102, 0.3);
        }

        .btn-submit {
            background-color: var(--primary-neon);
            color: var(--bg-main);
            box-shadow: 0 4px 15px rgba(0, 255, 102, 0.2);
        }

        .btn-submit:hover {
            box-shadow: 0 6px 20px rgba(0, 255, 102, 0.4);
            background-color: rgba(0, 255, 102, 0.85);
        }

        footer {
            background-color: #08090c;
            border-top: 1px solid var(--border-color);
            color: var(--text-muted);
            padding: 30px 20px;
            margin-top: 60px;
            text-align: center;
            font-size: 14px;
        }

        a {
            color: var(--primary-neon);
            text-decoration: none;
            transition: color 0.2s;
        }
        
        a:hover {
            color: #fff;
        }
    </style>
</head>
<body>

<header>
    <a href="index.php" class="logo">🎮 Game<span>Store</span></a>
    <nav>
        <a href="index.php">Główna</a>
        <a href="index.php#katalog">Produkty</a>
        <a href="contact.php">Kontakt</a>
        <a href="cart.php" class="btn-cart">
            Koszyk (<?= $cart_count ?>)
        </a>
    </nav>
</header>

<div class="container">

    <?php if (!empty($message)): ?>
        <div class="alert"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <h2>Twój Koszyk</h2>

    <?php if (empty($cart_products)): ?>
        <p style="color: var(--text-muted); font-size: 15px;">Koszyk jest pusty. <a href="index.php#katalog">Przejdź do produktów</a>, aby dodać gry.</p>
    <?php else: ?>
        <table class="cart-table">
            <thead>
                <tr>
                    <th>Gra</th>
                    <th>Platforma</th>
                    <th>Cena</th>
                    <th>Ilość</th>
                    <th>Suma</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cart_products as $item): ?>
                    <tr>
                        <td style="font-weight: 600; font-size: 16px; color: #fff;"><?= htmlspecialchars($item['title']) ?></td>
                        <td><span class="platform-badge"><?= htmlspecialchars($item['platform_name']) ?></span></td>
                        <td style="color: var(--text-muted); font-weight: 500;"><?= number_format($item['price'], 2, '.', '') ?> PLN</td>
                        <td>
                            <form method="POST" action="cart.php" style="display: flex; gap: 8px; align-items: center;">
                                <input type="hidden" name="action" value="update_cart">
                                <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                <input type="number" name="quantity" value="<?= $item['quantity'] ?>" min="0" style="width: 55px; padding: 8px; background: var(--bg-input); color: #fff; border: 1px solid var(--border-color); border-radius: 6px; text-align: center; outline: none;">
                                <button type="submit" class="btn btn-blue" style="padding: 8px 14px; font-size: 13px;">Zmień</button>
                            </form>
                        </td>
                        <td style="font-weight: 700; color: #fff;"><?= number_format($item['line_total'], 2, '.', '') ?> PLN</td>
                    </tr>
                <?php endforeach; ?>
                <tr>
                    <td colspan="4" style="text-align: right; font-weight: 700; font-size: 18px; color: var(--text-muted); background-color: rgba(0,0,0,0.15);">Łącznie:</td>
                    <td style="font-weight: 800; font-size: 20px; color: var(--primary-neon); background-color: rgba(0,0,0,0.15);"><?= number_format($total_price, 2, '.', '') ?> PLN</td>
                </tr>
            </tbody>
        </table>

        <div class="order-section">
            <h3>Formularz zamówienia</h3>
            <form method="POST" action="cart.php">
                <input type="hidden" name="action" value="place_order">
                <input type="hidden" name="total_amount" value="<?= $total_price ?>">

                <div class="form-group">
                    <label>Imię i Nazwisko</label>
                    <input type="text" name="full_name" required>
                </div>
                <div class="form-group">
                    <label>Adres E-mail</label>
                    <input type="email" name="email" required>
                </div>
                <div class="form-group">
                    <label>Numer telefonu</label>
                    <input type="text" name="phone" required>
                </div>
                <div class="form-group">
                    <label>Adres dostawy</label>
                    <textarea name="address" rows="3" required></textarea>
                </div>
                <div class="form-group">
                    <label>Metoda płatności</label>
                    <select name="payment_method">
                        <option value="Blik">Blik</option>
                        <option value="Karta płatnicza">Karta płatnicza</option>
                        <option value="Przelew bankowy">Przelew bankowy</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Sposób dostawy</label>
                    <select name="delivery_method">
                        <option value="E-mail (Klucz cyfrowy)">E-mail (Klucz cyfrowy)</option>
                        <option value="Paczkomat InPost">Paczkomat InPost (aha, dyskiem)</option>
                        <option value="Kurier">Kurier (aha, też dyskiem)</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-submit" style="width: 100%; font-size: 15px; margin-top: 10px;">Złóż zamówienie</button>
            </form>
        </div>
    <?php endif; ?>

</div>

<footer>
    <p>&copy; 2026 GameStore. Wszystkie prawa zastrzeżone.</p>
</footer>

</body>
</html>