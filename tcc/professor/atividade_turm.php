<?php

// Atividades que o professor postou em UMA turma (de todas as matérias dele nela).
// Cada atividade tem: Ver entregas, Editar e Excluir.
// Uso: atividades_turma.php?id=1   (id = turma.id_turma)

require '../banco/verifica_login.php';
exigirLogin('professor');

date_default_timezone_set('America/Sao_Paulo');

try
{
    require '../banco/conexao.php';
}
catch (mysqli_sql_exception $e)
{
    die('Erro ao conectar no banco.');
}

function h($texto)
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

function formatarData($data)
{
    return $data ? date('d/m/Y H:i', strtotime($data)) : 'Sem prazo';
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
<title>Atividades</title>
<link rel="stylesheet" href="./css/entregas_prof.css">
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

$paginaVoltar = './turma_atv.php';

$rm      = $_SESSION['rm'];
$idTurma = (int) ($_GET['id'] ?? 0);

if ($idTurma === 0)
{
    paginaErro('Nenhuma turma foi informada no endereço (falta o ?id=...).', $paginaVoltar);
}

// Aviso que o editar/excluir deixou na sessão (aparece uma vez só)
$aviso = $_SESSION['aviso_atividade'] ?? null;
unset($_SESSION['aviso_atividade']);


// Nome do professor (aparece no topo)
$stmt = $con->prepare("SELECT nome FROM professor WHERE rm = ?");
$stmt->bind_param('s', $rm);
$stmt->execute();
$professor = $stmt->get_result()->fetch_assoc();

if (!$professor)
{
    paginaErro('Professor não encontrado no banco (RM ' . $rm . ').', $paginaVoltar);
}


// A turma (só se o professor der aula nela)
$stmt = $con->prepare(
    "SELECT t.id_turma, t.nome, c.nome AS curso
       FROM turma t
       JOIN curso c ON c.codigo = t.codigo_curso
      WHERE t.id_turma = ?
        AND EXISTS (SELECT 1 FROM professor_turma_materia ptm
                     WHERE ptm.id_turma = t.id_turma AND ptm.rm_professor = ?)"
);
$stmt->bind_param('is', $idTurma, $rm);
$stmt->execute();
$turma = $stmt->get_result()->fetch_assoc();

if (!$turma)
{
    // turma inexistente ou de outro professor
    paginaErro('Turma não encontrada para o professor de RM ' . $rm . '.', $paginaVoltar);
}


// Atividades que ESTE professor postou nesta turma, com quantas entregas cada uma tem
$stmt = $con->prepare(
    "SELECT a.num_atividade, a.titulo, a.descricao, a.data_publicacao, a.prazo,
            m.nome AS materia,
            (SELECT COUNT(*) FROM entrega e
              WHERE e.rm_professor = a.rm_professor
                AND e.num_atividade = a.num_atividade) AS entregues
       FROM atividade a
       JOIN professor_turma_materia ptm ON ptm.id = a.id_professor_turma_materia
       JOIN materia m ON m.id_materia = ptm.id_materia
      WHERE a.rm_professor = ? AND ptm.id_turma = ?
      ORDER BY a.data_publicacao DESC, a.num_atividade DESC"
);
$stmt->bind_param('si', $rm, $idTurma);
$stmt->execute();
$atividades = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Atividades - Turma <?= h($turma['nome']) ?></title>
<link rel="stylesheet" href="./css/entregas_prof.css">
<style>
  .acoes { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 14px; }
  .botao.perigo { border-color: #dc2626; color: #f87171; }
</style>
</head>
<body>

<div class="pagina">

  <div class="cabecalho">
    <h1>Atividades da turma <?= h($turma['nome']) ?></h1>
    <div class="usuario">
      Prof. <?= h($professor['nome']) ?>
      <a href="<?= h($paginaVoltar) ?>">Voltar</a>
    </div>
  </div>

  <?php if ($aviso): ?>
    <div class="aviso <?= h($aviso['tipo']) ?>"><?= h($aviso['texto']) ?></div>
  <?php endif; ?>

  <?php if (count($atividades) === 0): ?>
    <div class="vazio">Você ainda não postou nenhuma atividade para esta turma.</div>
  <?php endif; ?>

  <?php foreach ($atividades as $at): ?>
    <?php $num = (int) $at['num_atividade']; ?>
    <div class="caixa">
      <div class="etiquetas">
        <span class="etiqueta"><?= h($at['materia']) ?></span>
        <span class="etiqueta turma">Turma <?= h($turma['nome']) ?></span>
      </div>

      <h2><?= h($at['titulo']) ?></h2>

      <?php if ($at['descricao']): ?>
        <p class="descricao"><?= nl2br(h($at['descricao'])) ?></p>
      <?php endif; ?>

      <div class="rodape">
        <span>Postada em <?= formatarData($at['data_publicacao']) ?></span>
        <span>Prazo: <?= formatarData($at['prazo']) ?></span>
        <span><?= (int) $at['entregues'] ?> entrega(s)</span>
      </div>

      <div class="acoes">
        <a class="botao claro" href="./entregas_prof.php?num=<?= $num ?>">Ver entregas</a>
        <a class="botao" href="./control/editar_atv.php?num=<?= $num ?>">Editar</a>
        <a class="botao claro perigo" href="./control/excluir_atv.php?num=<?= $num ?>">Excluir</a>
      </div>
    </div>
  <?php endforeach; ?>

</div>

</body>
</html>