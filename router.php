<?php
// router.php
global $telegramService, $config;

$menu = include 'data/menu.php';
require_once 'services/CartService.php';
require_once 'services/PedidoService.php';

$cartService = new CartService();
$pedidoService = new PedidoService();

$message = $update['message'] ?? null;
$callbackQuery = $update['callback_query'] ?? null;

if ($callbackQuery) {
    $chatId = $callbackQuery['message']['chat']['id'];
    $callbackData = $callbackQuery['data'] ?? '';
    $messageId = $callbackQuery['message']['message_id'];
    
    $telegramService->answerCallbackQuery($callbackQuery['id']);

    $categoriasMenu = array_keys($menu);
    
    if (in_array($callbackData, $categoriasMenu)) {
        $telegramService->editMessageReplyMarkup($chatId, $messageId);
        enviarListaProductos($chatId, $callbackData, $menu, $telegramService);
    }
    elseif (str_starts_with($callbackData, 'add_')) {
        $productId = substr($callbackData, 4);
        $producto = $cartService->findProductById($productId, $menu);
        
        if ($producto) {
            $precio = number_format($producto['precio'], 0, ',', '.');
            $pedidoService->setEstado($chatId, 'esperando_descripcion');
            $pedidoService->setDatos($chatId, 'producto_temp', [
                'id' => $productId,
                'nombre' => $producto['nombre'],
                'precio' => $producto['precio']
            ]);
            
            $telegramService->editMessageReplyMarkup($chatId, $messageId);
            $telegramService->sendMessage($chatId, "Has seleccionado {$producto['nombre']} (\${$precio}).\nEscribe una indicación si deseas modificar el producto (ej: sin tomate, sin cebolla) o escribe 'no' para continuar.");
        }
    }
    elseif ($callbackData === 'volver_menu') {
        $telegramService->editMessageReplyMarkup($chatId, $messageId);
        $categorias = [
            ['text' => '🍟 Entradas', 'callback_data' => 'entradas'],
            ['text' => '🌽 Mazorcadas', 'callback_data' => 'mazorcadas'],
            ['text' => '🍟 Salchipapas', 'callback_data' => 'salchipapas'],
            ['text' => '🍔 Hamburguesas', 'callback_data' => 'hamburguesas'],
            ['text' => '🌯 Burros', 'callback_data' => 'burros'],
            ['text' => '🤠 Vaqueros', 'callback_data' => 'vaqueros'],
            ['text' => '🥑 Patacones', 'callback_data' => 'patacones'],
            ['text' => '🍖 Picadas', 'callback_data' => 'picadas'],
            ['text' => '🥤 Bebidas', 'callback_data' => 'bebidas'],
        ];
        
        $botones = array_chunk($categorias, 2);
        
        $telegramService->sendMessage($chatId, "Elige una categoría:", [
            'inline_keyboard' => $botones
        ]);
    }
    elseif ($callbackData === 'ver_carrito') {
        $resumen = $cartService->getResumen($chatId, $menu);
        if (!$resumen) {
            $telegramService->sendMessage($chatId, "Tu carrito está vacío.");
        } else {
            $msg = "🛒 *Tu Pedido*\n\n";
            foreach ($resumen['items'] as $item) {
                $precio = number_format($item['precio'], 0, ',', '.');
                $msg .= "• {$item['nombre']} x{$item['cantidad']} = \${$precio}\n";
                if (!empty($item['descripcion'])) {
                    $msg .= "  📝 {$item['descripcion']}\n";
                }
            }
            $msg .= "\n💰 *Total: \$" . number_format($resumen['total'], 0, ',', '.') . "*";
            
            $telegramService->sendMessage($chatId, $msg, [
                'inline_keyboard' => [
                    [['text' => '✅ Confirmar Pedido', 'callback_data' => 'confirmar_pedido']],
                    [['text' => '🗑️ Vaciar Carrito', 'callback_data' => 'vaciar_carrito']]
                ]
            ]);
        }
    }
    elseif ($callbackData === 'confirmar_pedido') {
        $resumen = $cartService->getResumen($chatId, $menu);
        if (!$resumen) {
            $telegramService->sendMessage($chatId, "Tu carrito está vacío.");
        } else {
            $pedidoService->setEstado($chatId, 'esperando_direccion');
            $pedidoService->setDatos($chatId, 'resumen', $resumen);
            $telegramService->sendMessage($chatId, "📍 *¿A dónde lo llevamos?*\n\nPor favor, ingresa la dirección de entrega:");
        }
    }
    elseif ($callbackData === 'vaciar_carrito') {
        $cartService->clearCart($chatId);
        $telegramService->sendMessage($chatId, "🗑️ Carrito vaciado.");
    }
    exit;
}

$text = $message['text'] ?? '';
$chatId = $message['chat']['id'];

$estado = $pedidoService->getEstado($chatId);

if ($estado === 'esperando_descripcion') {
    $datosTemp = $pedidoService->getDatos($chatId);
    $productoTemp = $datosTemp['producto_temp'] ?? null;
    
    if ($productoTemp) {
        $descripcion = mb_strtolower($text) === 'no' ? null : $text;
        $nombre = $cartService->addProduct($chatId, $productoTemp['id'], $menu, $descripcion);
        $carrito = $cartService->getCart($chatId);
        $cantidad = 0;
        foreach ($carrito as $item) {
            $cantidad += is_array($item) ? $item['cantidad'] : $item;
        }
        
        $msg = "✅ Producto agregado:\n{$productoTemp['nombre']}";
        if ($descripcion) {
            $msg .= "\n📝 {$descripcion}";
        }
        $msg .= "\n\nTienes {$cantidad} producto(s).\n\n¿Deseas algo más?";
        
        $pedidoService->setEstado($chatId, null);
        $pedidoService->setDatos($chatId, 'producto_temp', null);
        
        $telegramService->sendMessage($chatId, $msg, [
            'inline_keyboard' => [
                [['text' => '🛒 Ver Carrito', 'callback_data' => 'ver_carrito']],
                [['text' => '➕ Agregar más', 'callback_data' => 'volver_menu']]
            ]
        ]);
        exit;
    }
}

if ($estado === 'esperando_direccion') {
    $pedidoService->setDatos($chatId, 'direccion', $text);
    $pedidoService->setEstado($chatId, 'esperando_telefono');
    $telegramService->sendMessage($chatId, "📞 *Perfecto*\n\nAhora ingresa un número de teléfono para contactarte:");
    exit;
}

if ($estado === 'esperando_telefono') {
    $datos = $pedidoService->getDatos($chatId);
    $resumen = $datos['resumen'];
    $direccion = $datos['direccion'];
    $telefono = $text;
    
    $msg = "🎉 *¡Pedido Confirmado!*\n\n";
    $msg .= "📦 *Detalles:*\n";
    foreach ($resumen['items'] as $item) {
        $msg .= "• {$item['nombre']} x{$item['cantidad']}\n";
        if (!empty($item['descripcion'])) {
            $msg .= "  📝 {$item['descripcion']}\n";
        }
    }
    $msg .= "\n💰 *Total: $" . number_format($resumen['total'], 0, ',', '.') . "*";
 
    $msg .= "\n📍 *Dirección:* {$direccion}";
    $msg .= "\n📞 *Teléfono:* {$telefono}";
    
    $telegramService->sendMessage($chatId, $msg);
    
    $adminMsg = "🛎️ *NUEVO PEDIDO*\n\n";
    $adminMsg .= "📦 *Productos:*\n";
    foreach ($resumen['items'] as $item) {
        $adminMsg .= "• {$item['nombre']} x{$item['cantidad']}\n";
        if (!empty($item['descripcion'])) {
            $adminMsg .= "  📝 {$item['descripcion']}\n";
        }
    }
    $adminMsg .= "\n💰 *Total:* $" . number_format($resumen['total'], 0, ',', '.') . "*";
    $adminMsg .= "\n📍 *Dirección:* {$direccion}";
    $adminMsg .= "\n📞 *Teléfono:* {$telefono}";
    $adminMsg .= "\n👤 *Chat ID:* {$chatId}";
    
    $debugInfo = date('Y-m-d H:i:s') . " - adminChatId: " . $config['ADMIN_CHAT_ID'] . " | chatId del cliente: {$chatId}\n";
    file_put_contents(__DIR__ . '/debug.log', $debugInfo, FILE_APPEND);
    
    $telegramService->sendToAdmin($adminMsg);
    
    $cartService->clearCart($chatId);
    $pedidoService->clear($chatId);
    
    $telegramService->sendMessage($chatId, "¡Gracias por tu compra! 🎉\nPronto recibirás tu pedido.");
    exit;
}

if ($text === '/start') {
    $categorias = [
        ['text' => '🍟 Entradas', 'callback_data' => 'entradas'],
        ['text' => '🌽 Mazorcadas', 'callback_data' => 'mazorcadas'],
        ['text' => '🍟 Salchipapas', 'callback_data' => 'salchipapas'],
        ['text' => '🍔 Hamburguesas', 'callback_data' => 'hamburguesas'],
        ['text' => '🌯 Burros', 'callback_data' => 'burros'],
        ['text' => '🤠 Vaqueros', 'callback_data' => 'vaqueros'],
        ['text' => '🥑 Patacones', 'callback_data' => 'patacones'],
        ['text' => '🍖 Picadas', 'callback_data' => 'picadas'],
        ['text' => '🥤 Bebidas', 'callback_data' => 'bebidas'],
    ];
    
    $botones = array_chunk($categorias, 2);
    
    $telegramService->sendMessage($chatId, "¡Bienvenido al ChatBot Del Corralito! Elige una categoría:", [
        'inline_keyboard' => $botones
    ]);
    exit; 
}

if ($text === '/ver_carrito' || $text === 'ver_carrito') {
    $resumen = $cartService->getResumen($chatId, $menu);
    if (!$resumen) {
        $telegramService->sendMessage($chatId, "Tu carrito está vacío.");
    } else {
        $msg = "🛒 *Tu Pedido*\n\n";
        foreach ($resumen['items'] as $item) {
            $precio = number_format($item['precio'], 0, ',', '.');
            $msg .= "• {$item['nombre']} x{$item['cantidad']} = \${$precio}\n";
            if (!empty($item['descripcion'])) {
                $msg .= "  📝 {$item['descripcion']}\n";
            }
        }
        $msg .= "\n💰 *Total: \$" . number_format($resumen['total'], 0, ',', '.') . "*";
        
        $telegramService->sendMessage($chatId, $msg, [
            'inline_keyboard' => [
                [['text' => '✅ Confirmar Pedido', 'callback_data' => 'confirmar_pedido']],
                [['text' => '🗑️ Vaciar Carrito', 'callback_data' => 'vaciar_carrito']]
            ]
        ]);
    }
    exit;
}

$cleanText = mb_strtolower($text);

if (str_contains($cleanText, 'hamburguesas')) {
    enviarListaProductos($chatId, 'hamburguesas', $menu, $telegramService);
} 
elseif (str_contains($cleanText, 'salchipapas')) {
    enviarListaProductos($chatId, 'salchipapas', $menu, $telegramService);
} 
elseif (str_contains($cleanText, 'burros')) {
    enviarListaProductos($chatId, 'burros', $menu, $telegramService);
} 
else {
    $telegramService->sendMessage($chatId, "Escribe /start para comenzar");
}

function enviarListaProductos($chatId, $categoriaKey, $menu, $telegramService) {
    if (!isset($menu[$categoriaKey])) {
        $telegramService->sendMessage($chatId, "Lo siento, categoría no disponible.");
        return;
    }

    $productos = $menu[$categoriaKey];
    $textoRespuesta = "✨ *Lista de " . ucfirst($categoriaKey) . "* ✨\n\n";
    $botonesInline = [];

    foreach ($productos as $id => $p) {
        $precio = number_format($p['precio'], 0, ',', '.');
        $textoRespuesta .= "🔸 *{$p['nombre']}*: \${$precio}\n";
        
        $botonesInline[] = [['text' => "🛒 Añadir {$p['nombre']}", 'callback_data' => "add_$id"]];
    }

    $keyboardInline = [
        "inline_keyboard" => $botonesInline
    ];

    $telegramService->sendMessage($chatId, $textoRespuesta, $keyboardInline);
}