<?php
class Player {
    private $usuario = NULL;
    private $uuid = NULL;
    private $conn = NULL;
    private $logado = false;
 
    function __construct() {
        $conn = new Conexao();
        $this->conn = $conn->getConn();
        $this->verificaLogin();
    }
 
    private function verificaLogin() {
        if (isset($_SESSION['usuario']) && $_SESSION['usuario'] != "") {
            $this->usuario = $_SESSION['usuario'];
            $this->uuid = $_SESSION['uuid'];
            $this->logado = true;
        }
    }
 
    public function getLogado() {
        return $this->logado;
    }
 
    public function fazerLogin($u, $s) {
        try {
            $stmt = $this->conn->prepare("SELECT * FROM usuario WHERE usuario = :u AND senha = :s");
            $stmt->execute(["u" => $u, "s" => $s]);
            $dados = $stmt->fetchAll();
            if (count($dados)) {
                $_SESSION['usuario'] = $u;
                $_SESSION['uuid'] = $dados[0]['uuid'];
            } else {
                echo "Usuário ou senha incorretos";
            }
        } catch (PDOException $e) {
            echo "Erro: " . $e->getMessage();
        }
    }
}
?>