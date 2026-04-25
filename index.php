<?php
// index.php
$config = require_once 'config.php';
require_once 'services/TelegramService.php';

$token = $config['TELEGRAM_TOKEN'];
$adminChatId = $config['ADMIN_CHAT_ID'] ?? null;

// 1. Recibir la notificación de Telegram
$content = file_get_contents("php://input");
$update = json_decode($content, true);

// Si no hay datos (ejemplo: entras desde el navegador), salimos
if (!$update) {
    echo "Bot funcionando correctamente.";
    exit;
}

// 2. Instanciar el servicio
$telegramService = new TelegramService($token, $adminChatId);

// 3. Procesar mensaje o callback_query
$message = $update['message'] ?? null;
$callbackQuery = $update['callback_query'] ?? null;

if ($message) {
    require_once 'router.php';
} elseif ($callbackQuery) {
    require_once 'router.php';
}