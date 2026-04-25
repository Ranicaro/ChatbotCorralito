<?php

class TelegramService {
    private $token;
    private $adminChatId;

    public function __construct($token, $adminChatId = null) {
        $this->token = $token;
        $this->adminChatId = $adminChatId;
    }

    public function sendMessage($chatId, $text, $keyboard = null) {
        $url = "https://api.telegram.org/bot{$this->token}/sendMessage";

        $data = [
            "chat_id" => $chatId,
            "text" => $text,
            "parse_mode" => "Markdown"
        ];

        if ($keyboard) {
            $data["reply_markup"] = json_encode($keyboard);
        }

        $options = [
            "http" => [
                "header"  => "Content-type: application/json\r\n",
                "method"  => "POST",
                "content" => json_encode($data),
            ]
        ];

        $context  = stream_context_create($options);
        return file_get_contents($url, false, $context);
    }

    public function answerCallbackQuery($callbackId, $text = '') {
        $url = "https://api.telegram.org/bot{$this->token}/answerCallbackQuery";

        $data = [
            "callback_query_id" => $callbackId,
            "text" => $text
        ];

        $options = [
            "http" => [
                "header"  => "Content-type: application/json\r\n",
                "method"  => "POST",
                "content" => json_encode($data),
            ]
        ];

        $context  = stream_context_create($options);
        return file_get_contents($url, false, $context);
    }

    public function editMessageReplyMarkup($chatId, $messageId) {
        $url = "https://api.telegram.org/bot{$this->token}/editMessageReplyMarkup";

        $data = [
            "chat_id" => $chatId,
            "message_id" => $messageId,
            "reply_markup" => json_encode(["inline_keyboard" => []])
        ];

        $options = [
            "http" => [
                "header"  => "Content-type: application/json\r\n",
                "method"  => "POST",
                "content" => json_encode($data),
            ]
        ];

        $context  = stream_context_create($options);
        return file_get_contents($url, false, $context);
    }

    public function sendToAdmin($text, $keyboard = null) {
        if (!$this->adminChatId) {
            return false;
        }
        
        $url = "https://api.telegram.org/bot{$this->token}/sendMessage?chat_id=" . $this->adminChatId . "&text=" . urlencode($text);
        
        return file_get_contents($url);
    }
}