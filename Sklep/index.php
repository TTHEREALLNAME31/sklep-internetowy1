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

if (isset($_POST['action']) && $_POST['action'] === 'add_to_cart') {
    $product_id = (int)$_POST['product_id'];
    
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id]++;
    } else {
        $_SESSION['cart'][$product_id] = 1;
    }
    $message = "Gra została dodana do koszyka!";
}

if (isset($_POST['action']) && $_POST['action'] === 'subscribe_newsletter') {
    $email = filter_var($_POST['email'], FILTER_VALIDATE_EMAIL);
    
    if ($email) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM newsletter_subscribers WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $message = "Ten e-mail jest już zapisany do newslettera!";
            } else {
                $stmt = $pdo->prepare("INSERT INTO newsletter_subscribers (email) VALUES (?)");
                $stmt->execute([$email]);
                $message = "Dziękujemy za zapisanie się do newslettera!";
            }
        } catch (\PDOException $e) {
            $message = "Wystąpił błąd podczas zapisu: " . $e->getMessage();
        }
    } else {
        $message = "Błędny format adresu e-mail!";
    }
}

$cart_count = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $qty) {
        $cart_count += $qty;
    }
}

$sql = "SELECT p.*, c.name AS category_name, pl.name AS platform_name 
        FROM products p
        JOIN categories c ON p.category_id = c.id
        JOIN platforms pl ON p.platform_id = pl.id
        WHERE p.is_active = 1";
$products = $pdo->query($sql)->fetchAll();
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GameStore</title>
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

        .hero {
            text-align: left;
            padding: 60px 40px;
            background: linear-gradient(135deg, #14161d 0%, #0d0f14 100%);
            border-radius: 12px;
            margin-bottom: 50px;
            border: 1px solid var(--border-color);
            position: relative;
            overflow: hidden;
        }

        .hero::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 400px;
            height: 400px;
            background: var(--primary-neon);
            filter: blur(150px);
            opacity: 0.08;
            pointer-events: none;
        }

        .hero h1 {
            font-size: 42px;
            font-weight: 800;
            color: #fff;
            margin: 0 0 16px 0;
            letter-spacing: -0.02em;
            line-height: 1.1;
        }

        .hero p {
            color: var(--text-muted);
            font-size: 16px;
            max-width: 600px;
            line-height: 1.6;
            margin: 0 0 28px 0;
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 30px;
        }

        .product-card {
            background: var(--bg-card);
            border-radius: 12px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transition: transform 0.3s cubic-bezier(0.25, 0.8, 0.25, 1), border-color 0.3s ease, box-shadow 0.3s ease;
            border: 1px solid var(--border-color);
        }

        .product-card:hover {
            transform: translateY(-6px);
            border-color: rgba(0, 255, 102, 0.3);
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.4), 0 0 15px var(--primary-glow);
        }

        .img-container {
            width: 100%;
            height: 210px;
            overflow: hidden;
            background: #1a1d26;
        }

        .product-card img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .product-card:hover img {
            transform: scale(1.06);
        }

        .product-info {
            padding: 24px;
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }

        .product-title {
            font-size: 20px;
            margin: 0 0 12px 0;
            font-weight: 700;
            color: #fff;
            letter-spacing: -0.01em;
        }

        .product-meta {
            display: flex;
            gap: 8px;
            margin-bottom: 16px;
            flex-wrap: wrap;
        }

        .product-meta span {
            background: var(--bg-input);
            padding: 4px 10px;
            border-radius: 6px;
            color: var(--text-main);
            font-size: 12px;
            font-weight: 600;
            border: 1px solid var(--border-color);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .product-price {
            font-size: 24px;
            font-weight: 800;
            color: var(--primary-neon);
            margin-top: auto;
            margin-bottom: 20px;
            display: flex;
            align-items: baseline;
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

        .btn-hero {
            background-color: var(--primary-neon);
            color: var(--bg-main);
            box-shadow: 0 4px 15px rgba(0, 255, 102, 0.2);
        }

        .btn-hero:hover {
            box-shadow: 0 6px 20px rgba(0, 255, 102, 0.4);
            transform: translateY(-1px);
        }

        footer {
            background-color: #08090c;
            color: var(--text-main);
            padding: 40px 20px;
            margin-top: 60px;
            text-align: center;
            border-top: 1px solid var(--border-color);
        }

        .footer-content h3 {
            font-size: 22px;
            font-weight: 700;
            margin: 0 0 8px 0;
        }

        .newsletter-form {
            margin-top: 24px;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .newsletter-form input[type="email"] {
            padding: 14px 20px;
            width: 280px;
            border: 1px solid var(--border-color);
            background-color: var(--bg-input);
            color: #fff;
            border-radius: 8px 0 0 8px;
            outline: none;
            font-size: 14px;
            transition: border-color 0.2s;
        }

        .newsletter-form input[type="email"]:focus {
            border-color: var(--primary-neon);
        }

        .newsletter-form button {
            padding: 14px 24px;
            border: 1px solid var(--primary-neon);
            background-color: var(--primary-neon);
            color: var(--bg-main);
            border-radius: 0 8px 8px 0;
            cursor: pointer;
            font-weight: 700;
            font-size: 14px;
            transition: all 0.2s;
        }

        .newsletter-form button:hover {
            background-color: rgba(0, 255, 102, 0.85);
            box-shadow: 0 0 15px rgba(0, 255, 102, 0.2);
        }
    </style>
</head>
<body>

<header>
    <a href="index.php" class="logo">🎮 Game<span>Store</span></a>
    <nav>
        <a href="index.php">Główna</a>
        <a href="#katalog">Produkty</a>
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

    <div class="hero">
        <h1>Najlepsze Gry<br>w Jednym Miejscu</h1>
        <p>Przeglądaj naszą kolekcję, dodawaj produkty do koszyka i zapisz się на nasz newsletter!</p>
        <a href="#katalog" class="btn btn-hero">Zobacz produkty</a>
    </div>

    <h2 id="katalog" style="margin-bottom: 30px; font-size: 26px; font-weight: 800; color: #fff; border-left: 4px solid var(--primary-neon); padding-left: 14px; letter-spacing: -0.02em;">
        Nasza Oferta Gier
    </h2>
    
    <div class="products-grid">
        <?php foreach ($products as $product): ?>
            <div class="product-card">
                <div class="img-container">
                    <img src="<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['title']) ?>" onerror="this.src='https://via.placeholder.com/300x210/14161d/7d8b9b?text=Brak+Ok%C5%82adki'">
                </div>
                
                <div class="product-info">
                    <div class="product-title"><?= htmlspecialchars($product['title']) ?></div>
                    
                    <div class="product-meta">
                        <span><?= htmlspecialchars($product['category_name']) ?></span>
                        <span><?= htmlspecialchars($product['platform_name']) ?></span>
                    </div>
                    
                    <p style="font-size: 14px; color: var(--text-muted); line-height: 1.5; margin: 0 0 20px 0; flex-grow: 1;">
                        <?= htmlspecialchars($product['description']) ?>
                    </p>
                    
                    <div class="product-price"><?= number_format($product['price'], 2, '.', '') ?> PLN</div>
                    
                    <form method="POST" action="index.php#katalog">
                        <input type="hidden" name="action" value="add_to_cart">
                        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                        <button type="submit" class="btn btn-blue" style="width: 100%;">
                            Dodaj do koszyka
                        </button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

</div>

<footer>
    <div class="footer-content">
        <h3>Zapisz się do Newslettera!</h3>
        <p style="color: var(--text-muted); font-size: 14px; margin: 0;">Bądź na bieżąco z najlepszymi promocjami gier.</p>
        
        <form method="POST" action="index.php" class="newsletter-form">
            <input type="hidden" name="action" value="subscribe_newsletter">
            <input type="email" name="email" placeholder="Twój adres e-mail" required>
            <button type="submit">Zapisz się</button>
        </form>
        
        <p style="margin-top: 40px; font-size: 12px; color: var(--text-muted);">&copy; 2026 GameStore. Wszystkie prawa zastrzeżone.</p>
    </div>
</footer>

</body>
</html>