<?php
use \Psr\Http\Message\ServerRequestInterface as Request;
use \Psr\Http\Message\ResponseInterface as Response;

require 'vendor/autoload.php';

$config = [
    'settings' => [
        'displayErrorDetails' => true,
        'addContentLengthHeader' => false,
    ],
];
$app = new \Slim\App($config);

require 'incidente.php';

error_reporting(E_ERROR | E_PARSE);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$dbhost     = "localhost";
$banco      = "bd_servicedesk";
$user       = "root";
$password   = "";


$app->get('/login/{login}/{senha}', function (Request $request, Response $response, array $param) {
    $login = $param['login'];
    $senha = $param['senha'];

    //Dados globais de acesso ao banco de dados
    global $dbhost;
    global $user;
    global $password;
    global $banco;

    try{
        $conexaoDB = new \MySQLi($dbhost, $user, $password, $banco, 3306); 
    }catch(\Exception $e){
        $retorno['mensagem'] = "Falha ao conectar banco de dados: (".$e->getMessage().")"; 
        $response->getBody()->write(json_encode($retorno));
        return $response->withStatus(500);
    }

    $sqlSelect = $conexaoDB->prepare("select nome, cod_usuario from usuarios where email = ? and senha = ?");
    
    $sqlSelect->bind_param("ss", $login, $senha);
    $sqlSelect->execute();
    
    $resultado = $sqlSelect->get_result();

    if($resultado->num_rows === 0){
        $dadosLogin = array(
            "id_usuario" => null,
            "email" => null,
            "nome" => null,
            "autenticado" => false,
            "links" => null
        );
        $status = 400;
     }else{
        While($linha = $resultado->fetch_assoc()){
            $dadosLogin = array(
                "cod_usuario" => $linha['cod_usuario'],
                "email" => $login,
                "nome" => mb_convert_encoding($linha['nome'], 'UTF-8', 'auto'),
                "autenticado" => true,
                "links" => array("linkRecurso" => "usuarios/".$linha['cod_usuario'])
            );
            $status = 200;
        }
        
     }
    
    
    $jsonRetorno = json_encode($dadosLogin);
    $response->getBody()->write($jsonRetorno);

    return $response->withStatus($status);

    $app->stop();
});

/**
 * Rota para incluir usuário
 */
$app->post('/usuario', function (Request $request, Response $response){
    $jsonRecebido = $request->getParsedBody();

    $nome = ($jsonRecebido['nome'] == "") ? null : $jsonRecebido['nome'];
    $email = ($jsonRecebido['email'] == "") ? null : $jsonRecebido['email'];
    $cpf = ($jsonRecebido['cpf'] == "") ? null : $jsonRecebido['cpf'];
    $senha = ($jsonRecebido['senha'] == "") ? null : $jsonRecebido['senha'];
    $nivel = ($jsonRecebido['nivel'] == "") ? null : $jsonRecebido['nivel'];

    // Variáveis globais de conexão com o banco
    global $dbhost;
    global $user;
    global $password;
    global $banco;

    try{
        // 1. Altere a porta de 3312 para 3306 (porta padrão do XAMPP)
        $conexaoDB = new \MySQLi($dbhost, $user, $password, $banco, 3306); 
    }catch(\Exception $e){
        // 2. Use a mensagem de erro da exceção ($e)
        $retorno['mensagem'] = "Falha ao conectar banco de dados: (".$e->getMessage().")"; 
        $response->getBody()->write(json_encode($retorno));
        return $response->withStatus(500);
    }
    
    try{
        $sqlInsert = $conexaoDB->prepare('INSERT INTO usuarios
                                          (nome, email, cpf, nivel, senha)
                                          VALUES
                                          (?, ?, ?, ?, ?)');
        
        $sqlInsert->bind_param('sssss', $nome, $email, $cpf, $nivel, $senha);
        $sqlInsert->execute();
    }catch(mysqli_sql_exception $e){
        $retorno['mensagem'] = 'Falha ao inserir os dados: ('.$e->getMessage().')';
        $response->getBody()->write(json_encode($retorno));
        return $response->withStatus(500);
    }

    $sql = $conexaoDB->prepare('SELECT MAX(cod_usuario) as "novo_id" FROM usuarios
                                WHERE
                                email = ?');
    $sql->bind_param('s', $email);
    $sql->execute();

    $resultado = $sql->get_result();

    if($resultado->num_rows !== 0){
        $idNovo = $resultado->fetch_assoc();
        $retorno['recurso'] = "usuario/".$idNovo['novo_id'];
        $retorno['mensagem'] = "Usuário ".$idNovo['novo_id']. " criado com sucesso!";
    }else{
        $retorno['mensagem'] = "Falha ao recuperar o ID do usuário inserido";
    }

    $jsonResposta = json_encode($retorno);
    $response->getBody()->write($jsonResposta);
    return $response->withStatus(201);
    
    $sqlInsert->close();
    $sql->close();
    $conexaoDB->close();

    
});

$app->run();
?>