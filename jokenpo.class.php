<?php
class Jokenpo {
    private $opcoes = ["Pedra", "Papel", "Tesoura"];
    private $jogador = null;
    private $sala = null;
    private $partida = null;
    private $usuario = null;
    private $usuarioUUID = null;
    private $conn = null;
 
    function __construct() {
        $conn = new Conexao();
        $this->conn = $conn->getConn();
        $this->getPlayer();
        $this->verificaSala();
    }
 
    private function getPlayer() {
        if (!isset($_SESSION['usuario'])) {
            die("Efetuar login");
        }
        $this->usuario = $_SESSION['usuario'];
        $this->usuarioUUID = $_SESSION['uuid'];
    }
 
    private function verificaSala() {
        if (isset($_SESSION['sala']) && $_SESSION['sala'] != "") {
            $this->sala = $_SESSION['sala'];
            $this->jogador = $_SESSION['jogador'] ?? null;
            $this->partida = $_SESSION['partida'] ?? null;
 
            try {
                if ($this->partida !== null) {
                    // Verificar se a partida atual ainda está aberta
                    $stmt = $this->conn->prepare("SELECT ganhador FROM partidas WHERE id = ?");
                    $stmt->execute([$this->partida]);
                    $row = $stmt->fetch();
                    if ($row && $row['ganhador'] !== null) {
                        // Partida fechada, resetar e buscar/criar nova
                        $_SESSION['partida'] = null;
                        $this->partida = null;
                    }
                }
 
                // Se partida for null (ou resetada), buscar ou criar a partida ativa para a sala
                if ($this->partida === null) {
                    $stmt = $this->conn->prepare("SELECT * FROM partidas WHERE idSala = ? AND ganhador IS NULL");
                    $stmt->execute([$this->sala]);
                    $dados_partida = $stmt->fetch();
                    if ($dados_partida) {
                        $this->partida = $dados_partida['id'];
                        $_SESSION['partida'] = $this->partida;
                    } else {
                        $stmt = $this->conn->prepare("INSERT INTO partidas (idSala) VALUES (?)");
                        $stmt->execute([$this->sala]);
                        $this->partida = $this->conn->lastInsertId();
                        $_SESSION['partida'] = $this->partida;
                    }
                }
            } catch (PDOException $e) {
                echo "Erro ao verificar partida: " . $e->getMessage();
            }
        }
    }
 
    private function validaRodada($p1, $p2) {
        if ($p1 == $p2) return 0;
        if ($p1 == 0 && $p2 == 2) return 1;
        if ($p1 == 2 && $p2 == 0) return 2;
        return ($p1 > $p2) ? 1 : 2;
    }
 
    public function criarSala() {
        try {
            $uuid = uniqid();
            $stmt = $this->conn->prepare("INSERT INTO sala (uuid, idJogador1) VALUES (?, ?)");
            $stmt->execute([$uuid, $this->usuarioUUID]);
            $_SESSION['sala'] = $uuid;
            $_SESSION['jogador'] = "Jogador1";
            $_SESSION['partida'] = null;
            header("Location: index.php");
            exit;
        } catch (PDOException $e) {
            die("Erro ao criar sala: " . $e->getMessage());
        }
    }
 
    public function joinSala($s) {
        try {
            $stmt = $this->conn->prepare("SELECT * FROM sala WHERE uuid = ?");
            $stmt->execute([$s]);
            $sala = $stmt->fetch();
 
            if (!$sala) {
                echo "Sala não existe.";
                return;
            }
 
            if ($sala['idJogador1'] == $this->usuarioUUID) {
                $_SESSION['jogador'] = "Jogador1";
                $this->entrarSala($s);
            } elseif ($sala['idJogador2'] == $this->usuarioUUID) {
                $_SESSION['jogador'] = "Jogador2";
                $this->entrarSala($s);
            } elseif (!$sala['idJogador2']) {
                $stmt = $this->conn->prepare("UPDATE sala SET idJogador2 = ? WHERE uuid = ?");
                $stmt->execute([$this->usuarioUUID, $s]);
                $_SESSION['sala'] = $s;
                $_SESSION['jogador'] = "Jogador2";
                // Chamar entrarSala para configurar a partida existente
                $this->entrarSala($s);
            } else {
                echo "Sala cheia ou sem permissão.";
            }
        } catch (PDOException $e) {
            die("Erro: " . $e->getMessage());
        }
    }
 
    public function entrarSala($s) {
        try {
            $stmt = $this->conn->prepare("SELECT * FROM sala WHERE uuid = ? AND (idJogador1 = ? OR idJogador2 = ?)");
            $stmt->execute([$s, $this->usuarioUUID, $this->usuarioUUID]);
            $dados = $stmt->fetch();
 
            if ($dados) {
                $_SESSION['jogador'] = ($dados['idJogador1'] == $this->usuarioUUID) ? "Jogador1" : "Jogador2";
                $_SESSION['sala'] = $s;
                $this->sala = $s;
 
                // Busca ou cria partida (mas como verificaSala fará isso no próximo load, aqui só setamos)
                header("Location: index.php");
                exit;
            } else {
                echo "Não tem permissão nesta sala.";
            }
        } catch (PDOException $e) {
            die("Erro: " . $e->getMessage());
        }
    }
 
    public function sairSala() {
        unset($_SESSION['sala'], $_SESSION['partida'], $_SESSION['jogador']);
        $this->sala = $this->partida = $this->jogador = null;
        header('Location: index.php');
        exit;
    }
 
    public function fazerJogada($j) {
        try {
            if (!$this->partida) {
                throw new Exception("Nenhuma partida ativa.");
            }
            $field = ($this->jogador == "Jogador1") ? "j1Escolha" : "j2Escolha";
            $stmt = $this->conn->prepare("UPDATE partidas SET $field = ? WHERE id = ?");
            $stmt->execute([$j, $this->partida]);
            header('Location: index.php');
            exit;
        } catch (Exception $e) {
            echo "Erro: " . $e->getMessage();
        } catch (PDOException $e) {
            echo "Erro: " . $e->getMessage();
        }
    }
 
    public function novaRodada($p) {
        try {
            if ($this->partida) {
                $stmt = $this->conn->prepare("UPDATE partidas SET ganhador = ? WHERE id = ? AND ganhador IS NULL");
                $stmt->execute([$p, $this->partida]);
            }
            // Verificar se já existe uma nova partida aberta
            $stmt = $this->conn->prepare("SELECT * FROM partidas WHERE idSala = ? AND ganhador IS NULL");
            $stmt->execute([$this->sala]);
            $dados_partida = $stmt->fetch();
            if ($dados_partida) {
                $_SESSION['partida'] = $dados_partida['id'];
                $this->partida = $dados_partida['id'];
            } else {
                $stmt = $this->conn->prepare("INSERT INTO partidas (idSala) VALUES (?)");
                $stmt->execute([$this->sala]);
                $_SESSION['partida'] = $this->conn->lastInsertId();
                $this->partida = $this->conn->lastInsertId();
            }
        } catch (PDOException $e) {
            echo "Erro: " . $e->getMessage();
        }
    }
 
    public function iniciarJogo() {
        echo "Jogador: {$this->usuario}<br>";
        echo "ID do Jogador: {$this->usuarioUUID}<br>";
        echo "Sou o {$this->jogador}<br>";
        echo "Sala: {$this->sala}<br>";
        echo "Partida: {$this->partida}<hr>";
 
        if (!$this->sala) {
            echo "<a href='?criar=1'>Criar nova sala</a><br><hr>";
            echo "<form method='GET' action='index.php'>";
            echo "<input type='text' name='convite' placeholder='Insira o UUID da sala' required>";
            echo "<button type='submit'>Entrar como convidado</button>";
            echo "</form><hr>";
 
            try {
                $stmt = $this->conn->prepare("SELECT * FROM sala WHERE idJogador1 = ? OR idJogador2 = ?");
                $stmt->execute([$this->usuarioUUID, $this->usuarioUUID]);
                echo "<b>Salas disponíveis</b><br>";
                while ($lista = $stmt->fetch()) {
                    echo "<a href='?sala={$lista['uuid']}'>Sala: {$lista['uuid']} | Entrar</a><br>";
                    echo "Convite: http://localhost:8080/index.php?convite={$lista['uuid']}<br><br>";
                }
            } catch (PDOException $e) {
                echo "Erro: " . $e->getMessage();
            }
        } else {
            echo "Sala: {$this->sala} | <a href='?sair=1'>Sair</a><hr>";
            $j1Escolha = null;
            $j2Escolha = null;
            $ganhador = null;
 
            try {
                $stmt = $this->conn->prepare("SELECT * FROM partidas WHERE id = ?");
                $stmt->execute([$this->partida]);
                $lista = $stmt->fetch();
                if ($lista) {
                    $j1Escolha = $lista['j1Escolha'];
                    $j2Escolha = $lista['j2Escolha'];
                    $ganhador = $lista['ganhador'];
                } else {
                    // Se não encontrar, recria (segurança)
                    $_SESSION['partida'] = null;
                    $this->verificaSala(); // Chamada para corrigir
                }
            } catch (PDOException $e) {
                echo "Erro: " . $e->getMessage();
            }
 
            $menu = false;
            if ($j1Escolha === null || $j2Escolha === null) {
                $aguardando = ($j1Escolha === null) ? "Jogador 1" : "Jogador 2";
                echo "Status: Aguardando {$aguardando}<br>";
                $menu = (($this->jogador == "Jogador1" && $j1Escolha === null) || ($this->jogador == "Jogador2" && $j2Escolha === null));
                echo "<script>setTimeout(() => location.reload(), 4000);</script>";
            } else if ($ganhador === null) {
                echo "Jogador 1 escolheu: {$this->opcoes[$j1Escolha]}<br>";
                echo "Jogador 2 escolheu: {$this->opcoes[$j2Escolha]}<br>";
                $winner = $this->validaRodada($j1Escolha, $j2Escolha);
                echo "Resultado: " . ($winner == 0 ? "Empate!" : "Player {$winner} ganhou!") . "<br>";
                $this->novaRodada($winner);
                echo "<script>setTimeout(() => location.reload(), 4000);</script>";
            } else {
                echo "Jogador 1 escolheu: {$this->opcoes[$j1Escolha]}<br>";
                echo "Jogador 2 escolheu: {$this->opcoes[$j2Escolha]}<br>";
                echo "Resultado: " . ($ganhador == 0 ? "Empate!" : "Player {$ganhador} ganhou!") . "<br>";
                echo "<script>setTimeout(() => location.reload(), 4000);</script>";
            }
 
            if ($menu) {
                echo "<hr>";
                echo "<a href='?jogada=0'>Pedra</a><br>";
                echo "<a href='?jogada=1'>Papel</a><br>";
                echo "<a href='?jogada=2'>Tesoura</a><br>";
            }
        }
    }
}
?>