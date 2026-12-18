<?php
session_start();
require_once "database.php";

// Укажите здесь Google-почту администратора.
$adminEmail = "250256@turan-edu.kz";
if (empty($_SESSION["user"]["email"]) || strtolower($_SESSION["user"]["email"]) !== strtolower($adminEmail)) {
    http_response_code(403);
    exit("Доступ запрещён. Войдите под аккаунтом администратора.");
}
$usersCount = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$appointmentsCount = (int)$pdo->query("SELECT COUNT(*) FROM appointments")->fetchColumn();
$history = $pdo->query("SELECT h.*, u.name, u.email FROM calculator_history h JOIN users u ON u.id=h.user_id ORDER BY h.created_at DESC LIMIT 50")->fetchAll();
$appointments = $pdo->query("SELECT a.*, u.name, u.email FROM appointments a JOIN users u ON u.id=a.user_id ORDER BY a.appointment_date DESC, a.appointment_time DESC")->fetchAll();
?>
<!DOCTYPE html><html lang="ru"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>BARBERSHOP — Админ</title><link rel="stylesheet" href="style.css"></head>
<body><header class="topbar"><a class="logo" href="index.php">BARBER<span>SHOP</span></a><a href="logout.php">Выйти</a></header>
<main class="container"><h1>Панель администратора</h1>
<div class="stats"><div class="stat"><b><?= $usersCount ?></b><span>Пользователей</span></div><div class="stat"><b><?= $appointmentsCount ?></b><span>Записей</span></div></div>
<h2>Записи клиентов</h2><div class="table-wrap"><table><tr><th>Клиент</th><th>Email</th><th>Услуги</th><th>Дата</th><th>Время</th><th>Статус</th></tr>
<?php foreach ($appointments as $a): ?><tr><td><?= htmlspecialchars($a["name"]) ?></td><td><?= htmlspecialchars($a["email"]) ?></td><td><?= htmlspecialchars($a["service_text"]) ?></td><td><?= htmlspecialchars($a["appointment_date"]) ?></td><td><?= htmlspecialchars(substr($a["appointment_time"],0,5)) ?></td><td><?= htmlspecialchars($a["status"]) ?></td></tr><?php endforeach; ?>
</table></div>
<h2>История калькулятора</h2><div class="table-wrap"><table><tr><th>Клиент</th><th>Email</th><th>Услуги</th><th>Сумма</th><th>Дата</th></tr>
<?php foreach ($history as $h): ?><tr><td><?= htmlspecialchars($h["name"]) ?></td><td><?= htmlspecialchars($h["email"]) ?></td><td><?= htmlspecialchars($h["services_json"]) ?></td><td><?= number_format($h["total"],0,","," ") ?> ₸</td><td><?= htmlspecialchars($h["created_at"]) ?></td></tr><?php endforeach; ?>
</table></div></main></body></html>
