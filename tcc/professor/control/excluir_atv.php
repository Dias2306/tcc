<?php

// Excluir UMA atividade do professor, com tela de confirmação.
// GET  = mostra a confirmação (e quantas entregas serão apagadas junto)
// POST = exclui de verdade
// Uso: excluir_atividade.php?num=3   (num = número da atividade deste professor)

require '../../banco/verifica_login.php';
exigirLogin('professor');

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
<title>Excluir atividade</title>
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


// A atividade (só se for deste professor), com a turma, a matéria e o total de entregas
$stmt = $con->prepare(
    "SELECT a.titulo, ptm.id_turma, t.nome AS turma, m.nome AS materia,
            (SELECT COUNT(*) FROM entrega e
              WHERE e.rm_professor = a.rm_professor
                AND e.num_atividade = a.num_atividade) AS entregues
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
    // atividade inexistente, de outro professor ou já excluída
    paginaErro('Atividade nº ' . $num . ' não encontrada para o professor de RM ' . $rm . '.', $paginaInicio);
}

$paginaVoltar = '../atividade_turm.php?id=' . (int) $atividade['id_turma'];


if ($_SERVER['REQUEST_METHOD'] === 'POST')
{
    $con->begin_transaction();

    try
    {
        // as entregas apontam para a atividade, então saem primeiro
        $stmt = $con->prepare("DELETE FROM entrega WHERE rm_professor = ? AND num_atividade = ?");
        $stmt->bind_param('si', $rm, $num);
        $stmt->execute();

        $stmt = $con->prepare("DELETE FROM atividade WHERE rm_professor = ? AND num_atividade = ?");
        $stmt->bind_param('si', $rm, $num);
        $stmt->execute();

        $con->commit();

        $_SESSION['aviso_atividade'] = ['tipo' => 'ok', 'texto' => 'Atividade excluída.'];
    }
    catch (mysqli_sql_exception $e)
    {
        $con->rollback();

        $_SESSION['aviso_atividade'] = ['tipo' => 'erro', 'texto' => 'Não foi possível excluir a atividade. Tente de novo.'];
    }

    header('Location: ' . $paginaVoltar);
    exit;
}

$entregues = (int) $atividade['entregues'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Excluir atividade</title>
<link rel="stylesheet" href="../css/editar_excluir.css">
</head>
<body>

<div class="pagina">

  <div class="cabecalho">
    <h1>Excluir atividade</h1>
    <div class="usuario">
      <a href="./turma_Atv">Voltar</a>
    </div>
  </div>

  <div class="caixa perigo">
    <div class="etiquetas">
      <span class="etiqueta"><?= h($atividade['materia']) ?></span>
      <span class="etiqueta turma">Turma <?= h($atividade['turma']) ?></span>
    </div>

    <h2><?= h($atividade['titulo']) ?></h2>

    <p class="descricao">Tem certeza que quer excluir esta atividade? Essa ação não pode ser desfeita.</p>

    <?php if ($entregues > 0): ?>
      <div class="alerta">
        <strong>Atenção:</strong> as <?= $entregues ?> entrega(s) dos alunos e as notas dadas nelas serão apagadas junto.
      </div>
    <?php else: ?>
      <p class="descricao">Nenhum aluno entregou esta atividade ainda.</p>
    <?php endif; ?>

    <form class="acoes" method="post" action="./excluir_atv.php?num=<?= $num ?>">
      <button class="botao perigo" type="submit">Sim, excluir</button>
      <a class="botao claro" href="<?= h($paginaVoltar) ?>">Cancelar</a>
    </form>
  </div>

</div>

</body>
</html>