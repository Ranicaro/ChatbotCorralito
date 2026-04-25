<?php

class CartService {
    private $filePath;

    public function __construct() {
        $this->filePath = __DIR__ . '/../data/cart.php';
    }

    private function load() {
        if (file_exists($this->filePath)) {
            return include $this->filePath;
        }
        return [];
    }

    private function save($data) {
        $content = "<?php\nreturn " . var_export($data, true) . ";\n";
        file_put_contents($this->filePath, $content);
    }

    public function getCart($chatId) {
        $data = $this->load();
        return $data[$chatId] ?? [];
    }

    public function addProduct($chatId, $productId, $menu, $descripcion = null) {
        $data = $this->load();
        
        if (!isset($data[$chatId])) {
            $data[$chatId] = [];
        }

        if (isset($data[$chatId][$productId])) {
            $data[$chatId][$productId]['cantidad']++;
        } else {
            $data[$chatId][$productId] = [
                'cantidad' => 1,
                'descripcion' => $descripcion
            ];
        }

        $this->save($data);
        
        $producto = $this->findProduct($productId, $menu);
        return $producto ? $producto['nombre'] : $productId;
    }

    public function removeProduct($chatId, $productId) {
        $data = $this->load();
        
        if (isset($data[$chatId][$productId])) {
            if ($data[$chatId][$productId]['cantidad'] > 1) {
                $data[$chatId][$productId]['cantidad']--;
            } else {
                unset($data[$chatId][$productId]);
            }
            $this->save($data);
            return true;
        }
        return false;
    }

    public function clearCart($chatId) {
        $data = $this->load();
        
        if (isset($data[$chatId])) {
            unset($data[$chatId]);
            $this->save($data);
        }
    }

    public function getTotal($chatId, $menu) {
        $cart = $this->getCart($chatId);
        $total = 0;

        foreach ($cart as $productId => $item) {
            $cantidad = is_array($item) ? $item['cantidad'] : $item;
            $producto = $this->findProduct($productId, $menu);
            if ($producto) {
                $total += $producto['precio'] * $cantidad;
            }
        }

        return $total;
    }

    public function getResumen($chatId, $menu) {
        $cart = $this->getCart($chatId);
        
        if (empty($cart)) {
            return null;
        }

        $items = [];
        $total = 0;

        foreach ($cart as $productId => $item) {
            $cantidad = is_array($item) ? $item['cantidad'] : $item;
            $descripcion = is_array($item) ? ($item['descripcion'] ?? null) : null;
            $producto = $this->findProduct($productId, $menu);
            if ($producto) {
                $subtotal = $producto['precio'] * $cantidad;
                $total += $subtotal;
                $items[] = [
                    'id' => $productId,
                    'nombre' => $producto['nombre'],
                    'cantidad' => $cantidad,
                    'precio' => $producto['precio'],
                    'subtotal' => $subtotal,
                    'descripcion' => $descripcion
                ];
            }
        }

        return [
            'items' => $items,
            'total' => $total
        ];
    }

    private function findProduct($productId, $menu) {
        foreach ($menu as $categoria) {
            if (isset($categoria[$productId])) {
                return $categoria[$productId];
            }
        }
        return null;
    }

    public function findProductById($productId, $menu) {
        return $this->findProduct($productId, $menu);
    }
}