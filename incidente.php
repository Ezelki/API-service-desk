<?php
use \Psr\Http\Message\ServerRequestInterface as Request;
use \Psr\Http\Message\ResponseInterface as Response;

// Mapeamento de Status: String (API) <-> Int (Banco)
// 0 = aberto, 1 = resolvido
$status_map = [
    "aberto" => 0,
    "resolvido" => 1
];
$status_map_reverse = [
    0 => "aberto",
    1 => "resolvido"
];

// Função para obter a conexão com o banco de dados
function getDbConnection() {
    global $dbhost, $user, $password, $banco;
    try {
        // Usando a porta 3306, padrão do XAMPP
        $conexaoDB = new \MySQLi($dbhost, $user, $password, $banco, 3306);
        return $conexaoDB;
    } catch (\Exception $e) {
        // Retorna a exceção para ser tratada pela rota
        throw new \Exception("Falha ao conectar no banco de dados: (" . $e->getMessage() . ")");
    }
}

// Rota POST /incidente (Incluir)
$app->post('/incidente', function (Request $request, Response $response) use ($status_map) {
    $jsonRecebido = $request->getParsedBody();

    $assunto = ($jsonRecebido['titulo'] == "") ? null : $jsonRecebido['titulo'];
    $descricao = ($jsonRecebido['descricao'] == "") ? null : $jsonRecebido['descricao'];
    $data_abertura = ($jsonRecebido['data_abertura'] == "") ? null : $jsonRecebido['data_abertura'];
    $usuario = ($jsonRecebido['cod_usuario'] == "") ? null : $jsonRecebido['cod_usuario'];
    $data_previsao = ($jsonRecebido["data_previsao"] == "") ? null : $jsonRecebido["data_previsao"];
    $data_resolucao = ($jsonRecebido["data_resolucao"] == "") ? null : $jsonRecebido["data_resolucao"];
    $urgencia = ($jsonRecebido["urgencia"] == "") ? null : $jsonRecebido["urgencia"];

    try {
        $conexaoDB = getDbConnection();
    } catch (\Exception $e) {
        $retorno['mensagem'] = $e->getMessage();
        $response->getBody()->write(json_encode($retorno));
        return $response->withStatus(500);
    }
    
    try {
        $status_id = $status_map["aberto"]; // Status inicial: 0 (aberto)
        
        $sqlInsert = $conexaoDB->prepare('INSERT INTO incidentes (assunto, descricao, data_abertura, usuario, status, data_previsao, data_resolucao, urgencia) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $sqlInsert->bind_param('sssiisss', $assunto, $descricao, $data_abertura, $usuario, $status_id, $data_previsao, $data_resolucao, $urgencia);
        $sqlInsert->execute();
    } catch (mysqli_sql_exception $e) {
        $retorno['mensagem'] = 'Falha ao inserir os dados: (' . $e->getMessage() . ')';
        $response->getBody()->write(json_encode($retorno));
        return $response->withStatus(500);
    }

    $sql = $conexaoDB->prepare('SELECT MAX(cod_incidente) as "novo_id" FROM incidentes WHERE assunto = ?');
    $sql->bind_param('s', $assunto);
    $sql->execute();

    $resultado = $sql->get_result();

    if ($resultado->num_rows !== 0) {
        $idNovo = $resultado->fetch_assoc();
        $retorno['recurso'] = "incidente/" . $idNovo['novo_id'];
        $retorno['mensagem'] = "Incidente " . $idNovo['novo_id'] . " criado com sucesso!";
        $retorno['links'] = array('self' => '/incidente/' . $idNovo['novo_id']);
    } else {
        $retorno['mensagem'] = "Falha ao recuperar o ID do incidente inserido";
    }

    $jsonResposta = json_encode($retorno);
    $response->getBody()->write($jsonResposta);
    return $response->withStatus(201);
});

// Rota DELETE /incidente/{id} (Excluir)
$app->delete("/incidente/{id}", function (Request $request, Response $response, array $param) {
    $id = $param["id"];

    try {
        $conexaoDB = getDbConnection();
    } catch (\Exception $e) {
        $retorno["mensagem"] = $e->getMessage();
        $response->getBody()->write(json_encode($retorno));
        return $response->withStatus(500);
    }

    try {
        $sqlDelete = $conexaoDB->prepare("delete from incidentes where cod_incidente = ?");
        $sqlDelete->bind_param("i", $id);
        $sqlDelete->execute();

        if ($sqlDelete->affected_rows > 0) {
            $retorno["mensagem"] = "Incidente " . $id . " excluído com sucesso!";
            $retorno["links"] = array("self" => "/incidentes");
            $status = 200;
        } else {
            $retorno["mensagem"] = "Incidente " . $id . " não encontrado ou já excluído.";
            $status = 404;
        }
    } catch (mysqli_sql_exception $e) {
        $retorno["mensagem"] = "Falha ao excluir o incidente: (" . $e->getMessage() . ")";
        $response->getBody()->write(json_encode($retorno));
        return $response->withStatus(500);
    }

    $jsonResposta = json_encode($retorno);
    $response->getBody()->write($jsonResposta);
    return $response->withStatus($status);
});

// Rota PUT /incidente/{id} (Alterar)
$app->put("/incidente/{id}", function (Request $request, Response $response, array $param) use ($status_map) {
    $id = $param["id"];
    $jsonRecebido = $request->getParsedBody();

    $assunto = ($jsonRecebido["titulo"] == "") ? null : $jsonRecebido["titulo"];
    $descricao = ($jsonRecebido["descricao"] == "") ? null : $jsonRecebido["descricao"];
    $data_abertura = ($jsonRecebido["data_abertura"] == "") ? null : $jsonRecebido["data_abertura"];
    $usuario = ($jsonRecebido["cod_usuario"] == "") ? null : $jsonRecebido["cod_usuario"];
    $status_string = ($jsonRecebido["status"] == "") ? null : $jsonRecebido["status"];
    
    $data_previsao = ($jsonRecebido["data_previsao"] == "") ? null : $jsonRecebido["data_previsao"];
    $data_resolucao = ($jsonRecebido["data_resolucao"] == "") ? null : $jsonRecebido["data_resolucao"];
    $urgencia = ($jsonRecebido["urgencia"] == "") ? null : $jsonRecebido["urgencia"];
    
    // Mapeamento de Status: 0=aberto, 1=resolvido
    $status_id = $status_map[strtolower($status_string)] ?? null;

    try {
        $conexaoDB = getDbConnection();
    } catch (\Exception $e) {
        $retorno["mensagem"] = $e->getMessage();
        $response->getBody()->write(json_encode($retorno));
        return $response->withStatus(500);
    }

    try {
        $sqlUpdate = $conexaoDB->prepare("UPDATE incidentes SET assunto = ?, descricao = ?, data_abertura = ?, usuario = ?, status = ?, data_previsao = ?, data_resolucao = ?, urgencia = ? WHERE cod_incidente = ?");
        $sqlUpdate->bind_param("sssiisssi", $assunto, $descricao, $data_abertura, $usuario, $status_id, $data_previsao, $data_resolucao, $urgencia, $id);
        $sqlUpdate->execute();

        if ($sqlUpdate->affected_rows > 0) {
            $retorno["mensagem"] = "Incidente " . $id . " alterado com sucesso!";
            $retorno["links"] = array("self" => "/incidente/" . $id);
            $statusHttp = 200;
        } else {
            $retorno["mensagem"] = "Incidente " . $id . " não encontrado ou nenhum dado alterado.";
            $statusHttp = 404;
        }
    } catch (mysqli_sql_exception $e) {
        $retorno["mensagem"] = "Falha ao alterar o incidente: (" . $e->getMessage() . ")";
        $response->getBody()->write(json_encode($retorno));
        return $response->withStatus(500);
    }

    $jsonResposta = json_encode($retorno);
    $response->getBody()->write($jsonResposta);
    return $response->withStatus($statusHttp);
});

// Rota GET /incidente/{id} (Buscar por ID)
$app->get("/incidente/{id}", function (Request $request, Response $response, array $param) use ($status_map_reverse) {
    $id = $param["id"];

    try {
        $conexaoDB = getDbConnection();
    } catch (\Exception $e) {
        $retorno["mensagem"] = $e->getMessage();
        $response->getBody()->write(json_encode($retorno));
        return $response->withStatus(500);
    }

    try {
        $sqlSelect = $conexaoDB->prepare("select cod_incidente, assunto, descricao, data_abertura, usuario, status from incidentes where cod_incidente = ?");
        $sqlSelect->bind_param("i", $id);
        $sqlSelect->execute();
        
        $resultado = $sqlSelect->get_result();

        if ($resultado->num_rows === 0) {
            $retorno["mensagem"] = "Incidente " . $id . " não encontrado.";
            $status = 404;
        } else {
            $incidente = $resultado->fetch_assoc();
            $status_string = $status_map_reverse[$incidente["status"]] ?? "desconhecido";

            $retorno = array(
                "cod_incidente" => $incidente["cod_incidente"],
                "titulo" => mb_convert_encoding($incidente["assunto"], 'UTF-8', 'auto'),
                "descricao" => mb_convert_encoding($incidente["descricao"], 'UTF-8', 'auto'),
                "data_abertura" => $incidente["data_abertura"],
                "cod_usuario" => $incidente["usuario"],
                "status" => $status_string, // Retorna a string legível
                "links" => array(
                    "self" => "/incidente/" . $incidente["cod_incidente"],
                    "update" => "/incidente/" . $incidente["cod_incidente"],
                    "delete" => "/incidente/" . $incidente["cod_incidente"]
                )
            );
            $status = 200;
        }
    } catch (mysqli_sql_exception $e) {
        $retorno["mensagem"] = "Falha ao buscar o incidente: (" . $e->getMessage() . ")";
        $response->getBody()->write(json_encode($retorno));
        return $response->withStatus(500);
    }

    $jsonResposta = json_encode($retorno);
    $response->getBody()->write($jsonResposta);
    return $response->withStatus($status);
});

// Rota GET /incidentes (Buscar todos)
$app->get("/incidentes", function (Request $request, Response $response) use ($status_map_reverse) {
    try {
        $conexaoDB = getDbConnection();
    } catch (\Exception $e) {
        $retorno["mensagem"] = $e->getMessage();
        $response->getBody()->write(json_encode($retorno));
        return $response->withStatus(500);
    }

    try {
        $sqlSelect = $conexaoDB->prepare("select cod_incidente, assunto, descricao, data_abertura, usuario, status from incidentes");
        $sqlSelect->execute();
        
        $resultado = $sqlSelect->get_result();

        if ($resultado->num_rows === 0) {
            $retorno["mensagem"] = "Nenhum incidente encontrado.";
            $status = 404;
        } else {
            $incidentes = [];
            while ($incidente = $resultado->fetch_assoc()) {
                $status_string = $status_map_reverse[$incidente["status"]] ?? "desconhecido";

                $incidentes[] = array(
                    "cod_incidente" => $incidente["cod_incidente"],
                    "titulo" => mb_convert_encoding($incidente["assunto"], 'UTF-8', 'auto'),
                    "descricao" => mb_convert_encoding($incidente["descricao"], 'UTF-8', 'auto'),
                    "data_abertura" => $incidente["data_abertura"],
                    "cod_usuario" => $incidente["usuario"],
                    "status" => $status_string, // Retorna a string legível
                    "links" => array(
                        "self" => "/incidente/" . $incidente["cod_incidente"],
                        "update" => "/incidente/" . $incidente["cod_incidente"],
                        "delete" => "/incidente/" . $incidente["cod_incidente"]
                    )
                );
            }
            $retorno = array("incidentes" => $incidentes, "links" => array("self" => "/incidentes"));
            $status = 200;
        }
    } catch (mysqli_sql_exception $e) {
        $retorno["mensagem"] = "Falha ao buscar os incidentes: (" . $e->getMessage() . ")";
        $response->getBody()->write(json_encode($retorno));
        return $response->withStatus(500);
    }

    $jsonResposta = json_encode($retorno);
    $response->getBody()->write($jsonResposta);
    return $response->withStatus($status);
});

// Rota GET /incidentes/usuario/{cod_usuario}/{status} (Buscar por Usuário Solicitante e Status)
$app->get("/incidentes/usuario/{cod_usuario}/{status}", function (Request $request, Response $response, array $param) use ($status_map, $status_map_reverse) {
    $cod_usuario = $param["cod_usuario"];
    $status_string_query = $param["status"];
    
    // Converte a string de status da URL para o ID numérico
    $status_id_query = $status_map[strtolower($status_string_query)] ?? null;

    if ($status_id_query === null) {
        $retorno["mensagem"] = "Status inválido fornecido. Use 'aberto' ou 'resolvido'.";
        $response->getBody()->write(json_encode($retorno));
        return $response->withStatus(400);
    }

    try {
        $conexaoDB = getDbConnection();
    } catch (\Exception $e) {
        $retorno["mensagem"] = $e->getMessage();
        $response->getBody()->write(json_encode($retorno));
        return $response->withStatus(500);
    }

    try {
        $sqlSelect = $conexaoDB->prepare("select cod_incidente, assunto, descricao, data_abertura, usuario, status from incidentes where usuario = ? and status = ?");
        $sqlSelect->bind_param("ii", $cod_usuario, $status_id_query);
        $sqlSelect->execute();
        
        $resultado = $sqlSelect->get_result();

        if ($resultado->num_rows === 0) {
            $retorno["mensagem"] = "Nenhum incidente encontrado para o usuário " . $cod_usuario . " com status " . $status_string_query . ".";
            $statusHttp = 404;
        } else {
            $incidentes = [];
            while ($incidente = $resultado->fetch_assoc()) {
                $status_string = $status_map_reverse[$incidente["status"]] ?? "desconhecido";

                $incidentes[] = array(
                    "cod_incidente" => $incidente["cod_incidente"],
                    "titulo" => mb_convert_encoding($incidente["assunto"], 'UTF-8', 'auto'),
                    "descricao" => mb_convert_encoding($incidente["descricao"], 'UTF-8', 'auto'),
                    "data_abertura" => $incidente["data_abertura"],
                    "cod_usuario" => $incidente["usuario"],
                    "status" => $status_string, // Retorna a string legível
                    "links" => array(
                        "self" => "/incidente/" . $incidente["cod_incidente"],
                        "update" => "/incidente/" . $incidente["cod_incidente"],
                        "delete" => "/incidente/" . $incidente["cod_incidente"]
                    )
                );
            }
            $retorno = array("incidentes" => $incidentes, "links" => array("self" => "/incidentes/usuario/" . $cod_usuario . "/" . $status_string_query));
            $statusHttp = 200;
        }
    } catch (mysqli_sql_exception $e) {
        $retorno["mensagem"] = "Falha ao buscar os incidentes: (" . $e->getMessage() . ")";
        $response->getBody()->write(json_encode($retorno));
        return $response->withStatus(500);
    }

    $jsonResposta = json_encode($retorno);
    $response->getBody()->write($jsonResposta);
    return $response->withStatus($statusHttp);
});
