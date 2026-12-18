
<?php
session_start();
require_once "database.php";

header("Content-Type: application/json; charset=utf-8");

function out($ok, $message, $code = 200) {
    http_response_code($code);
    echo json_encode(
        ["success" => $ok, "message" => $message],
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

if (empty($_SESSION["user"]["id"])) {
    out(false, "Сначала войдите через Google.", 401);
}

$input = json_decode(file_get_contents("php://input"), true);

if (!is_array($input)) {
    out(false, "Некорректные данные.", 400);
}

$action = $input["action"] ?? "";

try {

    if ($action === "calculation") {

        $services = $input["services"] ?? [];

        if (!is_array($services) || empty($services)) {
            out(false, "Выберите хотя бы одну услугу.", 400);
        }

        $names = [];

        foreach ($services as $service) {
            if (is_string($service)) {
                $names[] = trim($service);
            } elseif (is_array($service) && isset($service["name"])) {
                $names[] = trim($service["name"]);
            }
        }

        $names = array_values(array_unique(array_filter($names)));

        if (!$names) {
            out(false, "Не удалось определить выбранные услуги.", 400);
        }

        $placeholders = implode(",", array_fill(0, count($names), "?"));

        $stmt = $pdo->prepare(
            "SELECT name, price FROM services
             WHERE active = 1 AND name IN ($placeholders)"
        );

        $stmt->execute($names);
        $dbServices = $stmt->fetchAll();

        if (count($dbServices) !== count($names)) {
            out(false, "Некоторые услуги не найдены или недоступны.", 400);
        }

        $total = 0;
        $savedServices = [];

        foreach ($dbServices as $service) {
            $total += (int)$service["price"];

            $savedServices[] = [
                "name" => $service["name"],
                "price" => (int)$service["price"]
            ];
        }

        $stmt = $pdo->prepare(
            "INSERT INTO calculator_history
             (user_id, services_json, total)
             VALUES (?, ?, ?)"
        );

        $stmt->execute([
            $_SESSION["user"]["id"],
            json_encode($savedServices, JSON_UNESCAPED_UNICODE),
            $total
        ]);

        out(true, "Расчёт сохранён! Сумма: " .
            number_format($total, 0, ",", " ") . " ₸");
    }

    if ($action === "appointment") {

        $service = trim($input["service"] ?? "");
        $date = $input["date"] ?? "";
        $time = $input["time"] ?? "";
        $comment = trim($input["comment"] ?? "");

        if (!$service || !$date || !$time) {
            out(false, "Заполните услугу, дату и время.", 400);
        }

        $d = DateTime::createFromFormat("!Y-m-d", $date);
        $t = DateTime::createFromFormat("!H:i", $time);

        if (
            !$d || $d->format("Y-m-d") !== $date ||
            !$t || $t->format("H:i") !== $time
        ) {
            out(false, "Некорректные дата или время.", 400);
        }

        $stmt = $pdo->prepare(
            "INSERT INTO appointments
             (user_id, service_text, appointment_date,
              appointment_time, comment)
             VALUES (?, ?, ?, ?, ?)"
        );

        $stmt->execute([
            $_SESSION["user"]["id"],
            $service,
            $date,
            $time,
            $comment
        ]);

        out(true, "Заявка на запись отправлена!");
    }

    out(false, "Неизвестное действие.", 400);

} catch (PDOException $e) {
    error_log($e->getMessage());
    out(false, "Ошибка базы данных. Попробуйте позже.", 500);
}
