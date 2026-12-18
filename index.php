```php
<?php
session_start();
require_once "database.php";

$services = $pdo->query(
    "SELECT id, name, description, price
     FROM services
     WHERE active=1
     ORDER BY id"
)->fetchAll();

$user = $_SESSION["user"] ?? null;
?>

<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>BARBERSHOP | Мужской стиль</title>
<link rel="stylesheet" href="style.css">
</head>

<body>

<header class="topbar">
    <a class="logo" href="#home">BARBER<span>SHOP</span></a>

    <nav>
        <a href="#home">Главная</a>
        <a href="#services">Услуги</a>
        <a href="#calculator">Калькулятор</a>
        <a href="#booking">Запись</a>
        <a href="https://t.me/BarbershopKeniBot" target="_blank" rel="noopener">
            Связаться с автором
        </a>
    </nav>

    <div class="account">
        <?php if ($user): ?>
            <span><?= htmlspecialchars($user["name"]) ?></span>
            <a class="small-link" href="logout.php">Выйти</a>
        <?php else: ?>
            <button class="btn btn-outline" id="googleLogin">
                Войти через Google
            </button>
        <?php endif; ?>
    </div>
</header>

<main>

<section class="hero" id="home">
    <div class="hero-content">
        <p class="eyebrow">BARBERSHOP • ALMATY</p>
        <h1>МУЖСКОЙ СТИЛЬ<br>И ХАРАКТЕР</h1>
        <p class="hero-sub">ТВОЙ СТИЛЬ. ТВОИ ПРАВИЛА.</p>
        <p>Профессиональные стрижки и уход за бородой.</p>
        <a class="btn" href="#services">Выбрать услугу</a>
    </div>
</section>

<section class="section container" id="services">
    <p class="eyebrow">НАШИ УСЛУГИ</p>
    <h2>Классика и современный стиль</h2>

    <div class="service-grid">
        <?php foreach ($services as $s): ?>
            <article class="service-card">
                <div class="service-icon">✂</div>
                <h3><?= htmlspecialchars($s["name"]) ?></h3>
                <p><?= htmlspecialchars($s["description"]) ?></p>
                <strong>
                    <?= number_format($s["price"], 0, ",", " ") ?> ₸
                </strong>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section class="section calculator-section" id="calculator">
    <div class="container narrow">

        <p class="eyebrow">ПОДБЕРИ СВОЙ КОМПЛЕКС</p>
        <h2>Калькулятор услуг</h2>

        <p class="muted">
            Выбери одну или несколько услуг — стоимость посчитается автоматически.
        </p>

        <div class="panel">

            <div id="serviceChoices" class="choices">
                <?php foreach ($services as $s): ?>
                    <label class="choice">
                        <input
                            type="checkbox"
                            class="service-check"
                            value="<?= (int)$s["price"] ?>"
                            data-name="<?= htmlspecialchars($s["name"], ENT_QUOTES) ?>"
                        >

                        <span><?= htmlspecialchars($s["name"]) ?></span>

                        <b>
                            <?= number_format($s["price"], 0, ",", " ") ?> ₸
                        </b>
                    </label>
                <?php endforeach; ?>
            </div>

            <div class="total-row">
                <span>Итого:</span>
                <strong id="totalPrice">0 ₸</strong>
            </div>

            <div class="button-row">
                <button
                    type="button"
                    class="btn btn-outline"
                    id="saveCalculationBtn"
                    disabled
                >
                    Сохранить расчёт
                </button>
            </div>

            <p id="calcMessage" class="message"></p>

        </div>
    </div>
</section>

<section class="section container narrow" id="booking">
    <p class="eyebrow">ЖДЁМ ТЕБЯ</p>
    <h2>Записаться к барберу</h2>

    <div class="panel booking-form">

        <label>
            Услуга
            <input
                id="bookingService"
                placeholder="Например: Fade + оформление бороды"
            >
        </label>

        <div class="form-row">
            <label>
                Дата
                <input type="date" id="bookingDate">
            </label>

            <label>
                Время
                <input type="time" id="bookingTime">
            </label>
        </div>

        <label>
            Комментарий
            <textarea
                id="bookingComment"
                rows="3"
                placeholder="Пожелания (необязательно)"
            ></textarea>
        </label>

        <button type="button" class="btn" id="bookBtn">
            Отправить заявку
        </button>

        <p id="bookingMessage" class="message"></p>

    </div>
</section>

</main>

<footer>
    <a class="logo" href="#home">BARBER<span>SHOP</span></a>
    <p>ТВОЙ СТИЛЬ. ТВОИ ПРАВИЛА.</p>
</footer>

<script>
window.BARBER_SERVICES = <?= json_encode($services, JSON_UNESCAPED_UNICODE) ?>;
</script>

<script type="module" src="script.js"></script>

</body>
</html>
```