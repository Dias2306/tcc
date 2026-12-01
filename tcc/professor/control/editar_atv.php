<?php

// Editar UMA atividade do professor (título, descrição e prazo).
// Uso: editar_atividade.php?num=3   (num = número da atividade deste professor)

require '../../banco/verifica_login.php';
exigirLogin('professor');

date_default_timezone_set('America/Sao_Paulo');

try
{
    require '../../banco/conexao.php';
}
catch (mysqli_sql_exception $e)
{
    die('Erro ao conectar no banco.');
}

function h($texto)
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

// Mostra uma mensagem clara na tela em vez de redirecionar sem explicar o motivo
function paginaErro($mensagem, $voltar)
{
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Editar atividade</title>
<link rel="stylesheet" href="./css/editar_excluir.css">
</head>
<body>
  <div class="pagina">
    <div class="vazio">
      <?= h($mensagem) ?><br><br>
      <a class="botao claro" href="<?= h($voltar) ?>">Voltar</a>
    </div>
  </div>
</body>
</html>
<?php
    exit;
}

$paginaInicio = './turmas_atividades.php';

$rm  = $_SESSION['rm'];
$num = (int) ($_GET['num'] ?? 0);

if ($num === 0)
{
    paginaErro('Nenhuma atividade foi informada no endereço (falta o ?num=...).', $paginaInicio);
}


// A atividade (só se for deste professor), com a turma e a matéria dela
$stmt = $con->prepare(
    "SELECT a.titulo, a.descricao, a.prazo,
            ptm.id_turma, t.nome AS turma, m.nome AS materia
       FROM atividade a
       JOIN professor_turma_materia ptm ON ptm.id = a.id_professor_turma_materia
       JOIN turma   t ON t.id_turma   = ptm.id_turma
       JOIN materia m ON m.id_materia = ptm.id_materia
      WHERE a.rm_professor = ? AND a.num_atividade = ?"
);
$stmt->bind_param('si', $rm, $num);
$stmt->execute();
$atividade = $stmt->get_result()->fetch_assoc();

if (!$atividade)
{
    // atividade inexistente ou de outro professor
    paginaErro('Atividade nº ' . $num . ' não encontrada para o professor de RM ' . $rm . '.', $paginaInicio);
}

$paginaVoltar = '../atividade_turm.php?id=' . (int) $atividade['id_turma'];

// valores que aparecem no formulário (os do banco, ou os digitados quando deu erro)
$titulo    = $atividade['titulo'];
$descricao = $atividade['descricao'] ?? '';
$prazo     = $atividade['prazo'] ? date('Y-m-d\TH:i', strtotime($atividade['prazo'])) : '';
$erro      = null;


if ($_SERVER['REQUEST_METHOD'] === 'POST')
{
    $titulo    = trim($_POST['titulo'] ?? '');
    $descricao = trim($_POST['descricao'] ?? '');
    $prazo     = trim($_POST['prazo'] ?? '');

    $prazoBanco = null;

    if ($titulo === '')
    {
        $erro = 'Informe o título.';
    }
    elseif (mb_strlen($titulo) > 150)
    {
        $erro = 'O título pode ter no máximo 150 caracteres.';
    }
    elseif ($prazo !== '')
    {
        // o campo datetime-local envia 2026-12-04T23:59
        $data = DateTime::createFromFormat('Y-m-d\TH:i', $prazo)
             ?: DateTime::createFromFormat('Y-m-d\TH:i:s', $prazo);

        if (!$data)
        {
            $erro = 'Prazo inválido.';
        }
        else
        {
            $prazoBanco = $data->format('Y-m-d H:i:s');
        }
    }

    if ($erro === null)
    {
        $descricaoBanco = ($descricao === '') ? null : $descricao;

        try
        {
            $stmt = $con->prepare(
                "UPDATE atividade
                    SET titulo = ?, descricao = ?, prazo = ?
                  WHERE rm_professor = ? AND num_atividade = ?"
            );
            $stmt->bind_param('ssssi', $titulo, $descricaoBanco, $prazoBanco, $rm, $num);
            $stmt->execute();

            $_SESSION['aviso_atividade'] = ['tipo' => 'ok', 'texto' => 'Atividade atualizada com sucesso!'];

            header('Location: ' . $paginaVoltar);
            exit;
        }
        catch (mysqli_sql_exception $e)
        {
            $erro = 'Não foi possível salvar as alterações. Tente de novo.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Editar atividade</title>
<link rel="stylesheet" href="../css/editar_excluir.css">
</head>
<body>

<div class="pagina">

  <div class="cabecalho">
    <h1>Editar atividade</h1>
    <div class="usuario">
      <a href="<?= h($paginaVoltar) ?>">Voltar</a>
    </div>
  </div>

  <div class="caixa">
    <div class="etiquetas">
      <span class="etiqueta"><?= h($atividade['materia']) ?></span>
      <span class="etiqueta turma">Turma <?= h($atividade['turma']) ?></span>
    </div>

    <?php if ($erro): ?>
      <div class="aviso erro"><?= h($erro) ?></div>
    <?php endif; ?>

    <form class="formulario" method="post" action="./editar_atv.php?num=<?= $num ?>">

      <label>Título
        <input type="text" name="titulo" maxlength="150" required value="<?= h($titulo) ?>">
      </label>

      <label>Descrição
        <textarea name="descricao"><?= h($descricao) ?></textarea>
      </label>

      <label>Prazo
        <input type="datetime-local" name="prazo" value="<?= h($prazo) ?>">
        <span class="dica">Deixe vazio para a atividade ficar sem prazo.</span>
      </label>

      <div class="acoes">
        <button class="botao" type="submit">Salvar alterações</button>
        <a class="botao claro" href="<?= h($paginaVoltar) ?>">Cancelar</a>
      </div>

    </form>
  </div>

</div>

</body>
</html>