
<?php
require_once __DIR__ . "/bot_config.php";

$api = "https://api.telegram.org/bot" . TELEGRAM_BOT_TOKEN . "/";
$dataFile = __DIR__ . "/bot_data.json";

$data = file_exists($dataFile)
    ? json_decode(file_get_contents($dataFile), true)
    : [];

if (!is_array($data)) {
    $data = [];
}

$data["offset"] = $data["offset"] ?? 0;
$data["contacts"] = $data["contacts"] ?? [];

function saveData() {
    global $data, $dataFile;
    file_put_contents($dataFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}

function telegram($method, $params = []) {
    global $api;

    $options = [
        "http" => [
            "method" => "POST",
            "header" => "Content-Type: application/x-www-form-urlencoded\r\n",
            "content" => http_build_query($params),
            "timeout" => 35,
            "ignore_errors" => true
        ]
    ];

    $result = file_get_contents(
        $api . $method,
        false,
        stream_context_create($options)
    );

    return $result ? json_decode($result, true) : null;
}

function sendMessage($chatId, $message, $keyboard = null) {
    $params = [
        "chat_id" => $chatId,
        "text" => $message
    ];

    if ($keyboard) {
        $params["reply_markup"] = json_encode(
            $keyboard,
            JSON_UNESCAPED_UNICODE
        );
    }

    telegram("sendMessage", $params);
}

echo "BARBERSHOP BOT STARTED\n";

while (true) {
    global $data;

    $updates = telegram("getUpdates", [
        "offset" => $data["offset"],
        "timeout" => 25
    ]);

    if (empty($updates["ok"]) || !isset($updates["result"])) {
        sleep(2);
        continue;
    }

    foreach ($updates["result"] as $update) {
        $data["offset"] = $update["update_id"] + 1;
        saveData();

        $message = $update["message"] ?? null;

        if (!$message) {
            continue;
        }

        $chatId = $message["chat"]["id"];
        $text = trim($message["text"] ?? "");
        $username = strtolower($message["from"]["username"] ?? "");

        // Запоминаем автора сайта
        if ($username === strtolower(ltrim(AUTHOR_USERNAME, "@"))) {
            $data["author_chat_id"] = $chatId;
            saveData();
        }

        // Команда автора для ответа посетителю
        if (
            isset($data["author_chat_id"]) &&
            $chatId == $data["author_chat_id"] &&
            preg_match('/^\/reply\s+(-?\d+)\s+(.+)$/us', $text, $matches)
        ) {
            sendMessage((int)$matches[1], "Ответ автора BARBERSHOP:\n\n" . $matches[2]);
            sendMessage($chatId, "Ответ отправлен посетителю.");
            continue;
        }

        // Старт
        if ($text === "/start") {
            sendMessage(
                $chatId,
                "Добро пожаловать в BARBERSHOP!\n\nЯ виртуальный помощник парикмахерской. Если у вас есть вопрос к создателю сайта, нажмите кнопку ниже.",
                [
                    "keyboard" => [
                        [["text" => "Связаться с автором"]]
                    ],
                    "resize_keyboard" => true
                ]
            );
            continue;
        }

        // Связь с автором
        if ($text === "Связаться с автором") {
            $data["contacts"][(string)$chatId] = true;
            saveData();

            sendMessage(
                $chatId,
                "Напишите ваше сообщение. Я передам его автору сайта."
            );
            continue;
        }

        // Пересылка сообщения автору
        if (!empty($data["contacts"][(string)$chatId])) {
            if (empty($data["author_chat_id"])) {
                sendMessage(
                    $chatId,
                    "Автор ещё не подключился к боту. Попробуйте немного позже."
                );
                continue;
            }

            $visitor = $message["from"]["username"] ?? "без username";

            sendMessage(
                $data["author_chat_id"],
                "Новое сообщение с сайта BARBERSHOP\n\nОт: @" . $visitor .
                "\nID для ответа: " . $chatId .
                "\n\nСообщение:\n" . $text .
                "\n\nЧтобы ответить, отправьте:\n/reply " . $chatId . " ваш текст"
            );

            sendMessage(
                $chatId,
                "Ваше сообщение отправлено автору. Спасибо!"
            );

            unset($data["contacts"][(string)$chatId]);
            saveData();
            continue;
        }

        sendMessage(
            $chatId,
            "Чтобы написать автору сайта, нажмите «Связаться с автором»."
        );
    }
}
