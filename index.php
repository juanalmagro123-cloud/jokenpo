<?php
session_start();
 
require_once 'Conexao.class.php';
require_once 'Player.class.php';
require_once 'Jokenpo.class.php';
 
$player = new Player();
 
if (!$player->getLogado()) {
    if (isset($_POST['usuario']) && isset($_POST['senha'])) {
        $player->fazerLogin($_POST['usuario'], $_POST['senha']);
        header('Location: index.php');
        exit;
    } else {
        echo '<form method="POST">
                Usuário: <input type="text" name="usuario"><br>
                Senha: <input type="password" name="senha"><br>
                <input type="submit" value="Login">
              </form>';
        exit;
    }
}
 
$jokenpo = new Jokenpo();
 
if (isset($_GET['criar'])) {
    $jokenpo->criarSala();
}
if (isset($_GET['convite'])) {
    $jokenpo->joinSala($_GET['convite']);
}
if (isset($_GET['sala'])) {
    $jokenpo->entrarSala($_GET['sala']);
}
if (isset($_GET['sair'])) {
    $jokenpo->sairSala();
}
if (isset($_GET['jogada'])) {
    $jokenpo->fazerJogada((int)$_GET['jogada']);
}
 
$jokenpo->iniciarJogo();
?>