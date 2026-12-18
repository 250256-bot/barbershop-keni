<?php
session_start();
require_once "database.php";
header("Content-Type: application/json; charset=utf-8");

function respond($success, $message, $code = 200) {
    http_response_code($code);
    echo json_encode(["success" => $success, "message" => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

$input = json_decode(file_get_contents("php://input"), true);
$idToken = $input["idToken"] ?? "";
if (!$idToken) respond(false, "Не получен токен Google.", 400);

// Проверка Firebase ID token через Google tokeninfo.
$firebaseApiKey = "AIzaSyBC_HyoWSKQ6rqXvIfndat4U4JPDpH_Ljo"; // Тот же apiKey, что в script.js
$url = "https://identitytoolkit.googleapis.com/v1/accounts:lookup?key=" . urlencode($firebaseApiKey);
$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode(["idToken" => $idToken]),
    CURLOPT_HTTPHEADER => ["Content-Type: application/json"],
    CURLOPT_RETURNTRANSFER => true,
CURLOPT_TIMEOUT => 15,
CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA
]);
$response = curl_exec($ch);
$curlError = curl_error($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($response === false) respond(false, "Ошибка проверки авторизации: " . $curlError, 502);
$data = json_decode($response, true);
$user = $data["users"][0] ?? null;
if ($status !== 200 || !$user || empty($user["localId"]) || empty($user["email"])) {
    respond(false, "Firebase не подтвердил пользователя. Проверьте настройки Firebase.", 401);
}

$uid = $user["localId"];
$email = $user["email"];
$name = $user["displayName"] ?? $email;

$stmt = $pdo->prepare(
    "INSERT INTO users (firebase_uid, name, email) VALUES (?, ?, ?)
     ON DUPLICATE KEY UPDATE name = VALUES(name), email = VALUES(email)"
);
$stmt->execute([$uid, $name, $email]);

$stmt = $pdo->prepare("SELECT id, name, email FROM users WHERE firebase_uid = ?");
$stmt->execute([$uid]);
$dbUser = $stmt->fetch();

session_regenerate_id(true);
$_SESSION["user"] = $dbUser;
respond(true, "Добро пожаловать, " . $dbUser["name"] . "!");
