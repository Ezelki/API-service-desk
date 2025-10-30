<?php
$dbhost     = "localhost";
$banco      = "bd_servicedesk";
$user       = "root";
$password   = "";

$login = 'paulo@eu.com.br';
$senha = '123';

try{
    $conexaoDB = new \MySQLi($dbhost, $user, $password, $banco);
}catch(\Exception $e){
    $retorno['mensagem'] = "Falha ao conectar no banco de dados: (" . mysqli_error($conexaoDB) . ") ";
    $response->getBody()->write(json_encode($retorno));    
    return $response->withStatus(500);
}

$sqlSelect = $conexaoDB->prepare("select nome, cod_usuario from usuarios where email = ? and senha = ?");

$sqlSelect->bind_param("ss", $login, $senha);
$sqlSelect->execute();

$resultado = $sqlSelect->get_result();

if($resultado->num_rows === 0){
    $dadosLogin = array(
        "login" => null,
        "nome" => null,
        "autenticado" => false,
        "links" => null
    );
    $status = 400;
    }else{
    While($linha = $resultado->fetch_assoc()){
        $dadosLogin = array(
            "login" => $login,
            "nome" => $linha['nome'],
            "autenticado" => true,
            "links" => array("linkRecurso" => "usuarios/".$linha['cod_usuario'])
        );
        $status = 200;
    }
    print_r($dadosLogin);
}
?>