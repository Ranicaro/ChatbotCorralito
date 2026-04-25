<?php
// data/pedidos.php - gestiona el estado del flujo de pedidos
class PedidoService {
    private $filePath;

    public function __construct() {
        $this->filePath = __DIR__ . '/pedidos.php';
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

    public function setEstado($chatId, $estado) {
        $data = $this->load();
        $data[$chatId]['estado'] = $estado;
        $this->save($data);
    }

    public function getEstado($chatId) {
        $data = $this->load();
        return $data[$chatId]['estado'] ?? null;
    }

    public function setDatos($chatId, $clave, $valor) {
        $data = $this->load();
        $data[$chatId][$clave] = $valor;
        $this->save($data);
    }

    public function getDatos($chatId) {
        $data = $this->load();
        return $data[$chatId] ?? null;
    }

    public function clear($chatId) {
        $data = $this->load();
        unset($data[$chatId]);
        $this->save($data);
    }
}