<?php

namespace app\controllers;

use app\core\Controller;
use app\services\VagaService;
use app\services\UsuarioService;
use app\services\CandidaturaService;
use app\helpers\Validador;

class VagaController extends Controller
{
    private VagaService $vagaService;
    private UsuarioService $usuarioService;
    private CandidaturaService $candidaturaService;

    public function __construct()
    {
        $this->vagaService = new VagaService();
        $this->usuarioService = new UsuarioService();
        $this->candidaturaService = new CandidaturaService();
    }

    /**
     * Lista todas as vagas ativas
     */
    public function listar(): void
    {
        $this->autenticacaoRequired();

        $limit = (int)($_GET['limit'] ?? 50);
        $offset = (int)($_GET['offset'] ?? 0);

        $vagas = $this->vagaService->listar($limit, $offset);

        $this->view('vaga/vaga_list', [
            'categorias' => $this->vagaService->mapaCategorias(),
            'vagas' => $vagas,
            'usuario' => $this->usuarioLogado()
        ]);
    }

    /**
     * Visualizar vaga
     */
    public function visualizar(): void
    {
        $this->autenticacaoRequired();

        $idVaga = (int)($_GET['id'] ?? 0);
        if ($idVaga <= 0) {
            $this->redirect(URL_BASE . '/vagas');
        }

        $vaga = $this->vagaService->buscarPorId($idVaga);

        if (!$vaga) {
            $this->redirect(URL_BASE . '/vagas');
        }

        $contratante = $this->usuarioService->buscarPorId($vaga->getIdContratante());

        $usuario = $this->usuarioLogado();

        if (
            !$vaga->estaVisivel() &&
            !$usuario->isAdmin() &&
            $vaga->getIdContratante() !== $usuario->getIdUsuario()
        ) {
            $this->redirect(URL_BASE . '/vagas');
        }

        $jaDemonstrouInteresse = false;

        if (
            $usuario !== null &&
            $usuario->isTrabalhador()
        ) {
            $jaDemonstrouInteresse =
                $this->candidaturaService->jaDemonstrouInteresse(
                    $idVaga,
                    $usuario->getIdUsuario()
                );
        }

        $this->view('vaga/vaga_show', [
            'categorias' => $this->vagaService->mapaCategorias(),
            'vaga' => $vaga,
            'contratante' => $contratante,
            'usuario' => $usuario,
            'jaDemonstrouInteresse' => $jaDemonstrouInteresse
        ]);
    }

    /**
     * Buscar vagas por palavra-chave e localização (RN 06)
     */
    public function buscar(): void
    {
        $this->autenticacaoRequired();

        $ordenar = trim((string)($_GET['ordenar'] ?? ''));
        if (!in_array($ordenar, ['recentes', 'maior_salario', 'menor_salario'], true)) {
            $ordenar = 'recentes';
        }

        $filtros = [
            'titulo' => trim((string)($_GET['keywords'] ?? '')),
            'localizacao' => trim((string)($_GET['localizacao'] ?? '')),
            'categoria' => trim((string)($_GET['categoria'] ?? '')),
            'ordenar' => $ordenar,
        ];

        // Data a partir de: formato válido ou ignorada, com aviso
        $erros = [];
        $dataFrom = trim((string)($_GET['data_from'] ?? ''));
        if ($dataFrom !== '') {
            $validador = new Validador();
            $validador->dataValida('data_from', $dataFrom, false, 'A data do filtro é inválida e foi ignorada.');
            if ($validador->temErros()) {
                $erros = $validador->getErros();
            } else {
                $filtros['data_from'] = $dataFrom;
            }
        }

        // Remuneração mínima: numérica e não negativa
        $validador = new Validador();
        $valorMin = trim((string)($_GET['remuneracao_min'] ?? ''));
        if ($valorMin !== '') {
            $validador->numerico('remuneracao_min', $valorMin, 'A remuneração mínima deve ser um número e foi ignorada.');
            if (!isset($validador->getErros()['remuneracao_min']) && (float)$valorMin < 0) {
                $validador->erro('remuneracao_min', 'A remuneração mínima não pode ser negativa e foi ignorada.');
            }

            if (!isset($validador->getErros()['remuneracao_min'])) {
                $filtros['remuneracao_min'] = (string)(float)$valorMin;
            }
        }

        $erros += $validador->getErros();

        $vagas = $this->vagaService->buscar($filtros);

        $this->view('vaga/vaga_busca', [
            'categorias' => $this->vagaService->mapaCategorias(),
            'vagas' => $vagas,
            'usuario' => $this->usuarioLogado(),
            'filtros' => $_GET,
            'erros' => $erros,
            'totalResultados' => count($vagas)
        ]);
    }

/**
 * Exibir formulário de criação
 */
public function exibirFormCriar(): void
{
    $this->contratanteRequired();

    $this->viewFormVaga([
        'acao' => 'criar'
    ]);
}

/**
 * Criar vaga (RN 04)
 */
public function criar(): void
{
    $this->contratanteRequired();

    $usuario = $this->usuarioLogado();

    // RN 04: Validar que contratante está ativo
    try {
        $this->vagaService->validarCriadorVaga($usuario);
    } catch (\Exception $e) {
        $this->viewFormVaga([
            'erro' => $e->getMessage(),
            'acao' => 'criar'
        ]);
        return;
    }

    $idCategoria = (int)($_POST['id_categoria'] ?? 0);
    $titulo = trim($_POST['titulo'] ?? '');
    $descricao = trim($_POST['descricao'] ?? '');
    $localizacao = trim($_POST['localizacao'] ?? '');
    $bairro = trim($_POST['bairro'] ?? '');
    $remuneracao = str_replace(',', '.', trim((string)($_POST['remuneracao'] ?? '')));
    $dataServico = trim($_POST['data_servico'] ?? '');
    $horario = trim($_POST['horario'] ?? '');
    $duracao = trim($_POST['duracao'] ?? '');
    $observacoes = trim($_POST['observacoes'] ?? '');
    $trabalhadoresLimite = trim((string)($_POST['trabalhadores_limite'] ?? ''));

    $validador = $this->validarDadosVaga(compact(
        'idCategoria', 'titulo', 'descricao', 'localizacao', 'bairro', 'remuneracao', 'dataServico', 'horario', 'duracao', 'observacoes', 'trabalhadoresLimite'
    ));

    if ($validador->temErros()) {
        $this->viewFormVaga([
            'erros' => $validador->getErros(),
            'acao' => 'criar'
        ]);
        return;
    }

    // Prazo para candidatura: sempre 1 dia antes da data do serviço, não é mais escolhido pelo contratante
    $dataLimite = date('Y-m-d', strtotime($dataServico . ' -1 day'));

    try {
        $id = $this->vagaService->criar(
            $usuario->getIdUsuario(),
            $idCategoria,
            $titulo,
            $descricao,
            $localizacao ?: null,
            $remuneracao !== '' ? (float)$remuneracao : null,
            $dataLimite,
            (int)$trabalhadoresLimite,
            $horario,
            $duracao ?: null,
            $observacoes ?: null,
            $dataServico ?: null,
            $bairro ?: null
        );

        $this->flashSucesso('Vaga publicada com sucesso!');

        $this->redirect(URL_BASE . '/vagas/visualizar?id=' . $id);

    } catch (\Exception $e) {
        $this->viewFormVaga([
            'erro' => $this->mensagemAmigavel($e, 'Não foi possível salvar o anúncio agora. Tente novamente em instantes.'),
            'acao' => 'criar'
        ]);
    }
}

/**
 * Exibe o formulário de vaga com a lista de categorias vinda do banco.
 */
private function viewFormVaga(array $dados): void
{
    $dados['categorias'] = $this->vagaService->listarCategorias();
    $this->view('vaga/vaga_form', $dados);
}

/**
 * Valida os campos do formulário de vaga. Criação e edição compartilham as mesmas regras.
 */
private function validarDadosVaga(array $d, ?string $dataServicoPermitida = null): Validador
{
    $validador = new Validador();

    $validador
        ->obrigatorio('titulo', $d['titulo'], 'Informe a função (título) da vaga.')
        ->obrigatorio('descricao', $d['descricao'], 'Informe a descrição da vaga.')
        ->obrigatorio('bairro', $d['bairro'], 'Informe o bairro.')
        ->obrigatorio('id_categoria', $d['idCategoria'], 'Selecione a categoria.')
        ->obrigatorio('remuneracao', $d['remuneracao'], 'Informe a remuneração.')
        ->monetario('remuneracao', $d['remuneracao'])
        ->obrigatorio('data_servico', $d['dataServico'], 'Informe a data do serviço.')
        ->dataValida('data_servico', $d['dataServico'], false, 'A data do serviço deve ser uma data válida (aaaa-mm-dd).')
        ->dataNaoAnterior('data_servico', $d['dataServico'], 'A data do serviço deve ser a partir de amanhã, pois o prazo de candidatura encerra um dia antes.', $dataServicoPermitida)
        ->obrigatorio('horario', $d['horario'], 'Informe o horário (hh:mm).')
        ->horaValida('horario', $d['horario'], 'O horário deve estar no formato hh:mm.')
        ->obrigatorio('duracao', $d['duracao'], 'Informe a duração do serviço (ex.: 3 dias).')
        ->tamanhoMax('duracao', $d['duracao'], 50, 'A duração deve ter no máximo 50 caracteres.')
        ->tamanhoMax('observacoes', $d['observacoes'], 500, 'As observações devem ter no máximo 500 caracteres.');

    // Quantidade de trabalhadores: número inteiro, mínimo 1 (Quadro 5, item i)
    $validador->obrigatorio('trabalhadores_limite', $d['trabalhadoresLimite'], 'Informe a quantidade de trabalhadores.');
    if ($d['trabalhadoresLimite'] !== '' && (!ctype_digit($d['trabalhadoresLimite']) || (int)$d['trabalhadoresLimite'] < 1 || (int)$d['trabalhadoresLimite'] > 999)) {
        $validador->erro('trabalhadores_limite', 'A quantidade de trabalhadores deve ser um número inteiro entre 1 e 999.');
    }

    // A categoria precisa existir na tabela categoria
    if ($d['idCategoria'] > 0 && !$this->vagaService->categoriaExiste((int)$d['idCategoria'])) {
        $validador->erro('id_categoria', 'Selecione uma categoria válida.');
    }

    if ($d['titulo'] !== '') {
        $validador->tamanhoMinMax('titulo', $d['titulo'], 2, 100, 'A função (título) deve ter entre 2 e 100 caracteres.');
    }

    if ($d['bairro'] !== '') {
        $validador->tamanhoMinMax('bairro', $d['bairro'], 2, 100, 'O bairro deve ter entre 2 e 100 caracteres.');
    }

    if ($d['descricao'] !== '') {
        $validador->tamanhoMinMax('descricao', $d['descricao'], 10, 1000, 'A descrição deve ter entre 10 e 1000 caracteres.');
    }

    return $validador;
}

public function minhas(): void
{
    $this->contratanteRequired();

    $usuario = $this->usuarioLogado();

    $vagas = $this->vagaService
        ->listarPorContratante(
            $usuario->getIdUsuario()
        );

    $this->view('vaga/minhas', [
            'categorias' => $this->vagaService->mapaCategorias(),
        'vagas' => $vagas,
        'usuario' => $usuario
    ]);
}
    /**
 * Exibir formulário de edição
 */
public function exibirFormEditar(): void
{
    $this->contratanteRequired();

    $idVaga = (int)($_GET['id'] ?? 0);

    if ($idVaga <= 0) {
        $this->redirect(URL_BASE . '/vagas');
    }

    $vaga = $this->vagaService->buscarPorId($idVaga);

    if (!$vaga || !$this->podeGerenciarVaga($vaga)) {
        $this->redirect(URL_BASE . '/403');
    }

    if ($vaga->foiRemovidaPelaModeracao()) {
        $this->flashErro('Este anúncio foi removido pela moderação e não pode ser editado.');
        $this->redirect(URL_BASE . '/vagas/visualizar?id=' . $idVaga);
        return;
    }

    $this->viewFormVaga([
        'vaga' => $vaga,
        'acao' => 'editar',
        'temCandidaturas' => $this->vagaService->possuiCandidaturas($idVaga)
    ]);
}

/**
 * Editar vaga (RN 17 – Edição com candidaturas)
 */
public function editar(): void
{
    $this->contratanteRequired();

    $usuario = $this->usuarioLogado();
    $idVaga = (int)($_POST['id'] ?? 0);

    $vaga = $this->vagaService->buscarPorId($idVaga);

    if (!$vaga || !$this->podeGerenciarVaga($vaga)) {
        $this->redirect(URL_BASE . '/403');
    }

    $idCategoria = (int)($_POST['id_categoria'] ?? 0);
    $titulo = trim($_POST['titulo'] ?? '');
    $descricao = trim($_POST['descricao'] ?? '');
    $localizacao = trim($_POST['localizacao'] ?? '');
    $bairro = trim($_POST['bairro'] ?? '');
    $remuneracao = str_replace(',', '.', trim((string)($_POST['remuneracao'] ?? '')));
    $dataServico = trim($_POST['data_servico'] ?? '');
    $horario = trim($_POST['horario'] ?? '');
    $duracao = trim($_POST['duracao'] ?? '');
    $observacoes = trim($_POST['observacoes'] ?? '');
    $trabalhadoresLimite = trim((string)($_POST['trabalhadores_limite'] ?? ''));

    // RN 17 – Edição com candidaturas: título e categoria travados quando há candidaturas
    try {
        $this->vagaService->validarEdicaoVaga($vaga, $titulo, $idCategoria);
        $this->vagaService->validarNovoLimite((int)$trabalhadoresLimite, $vaga->getTotalAceitos());
    } catch (\Exception $e) {
        $this->viewFormVaga([
            'vaga' => $vaga,
            'erro' => $e->getMessage(),
            'acao' => 'editar',
            'temCandidaturas' => $this->vagaService->possuiCandidaturas($idVaga)
        ]);
        return;
    }

    // A data já gravada continua aceita, mesmo que passada, para não travar a edição dos outros campos
    $validador = $this->validarDadosVaga(compact(
        'idCategoria', 'titulo', 'descricao', 'localizacao', 'bairro', 'remuneracao', 'dataServico', 'horario', 'duracao', 'observacoes', 'trabalhadoresLimite'
    ), $vaga->getDataServico());

    if ($validador->temErros()) {
        $this->viewFormVaga([
            'vaga' => $vaga,
            'erros' => $validador->getErros(),
            'acao' => 'editar',
            'temCandidaturas' => $this->vagaService->possuiCandidaturas($idVaga)
        ]);
        return;
    }

    try {
        $vaga->setTitulo($titulo);
        $vaga->setDescricao($descricao);
        $vaga->setLocalizacao($localizacao ?: null);
        $vaga->setBairro($bairro ?: null);
        $vaga->setRemuneracao($remuneracao !== '' ? (float)$remuneracao : null);
        // Prazo para candidatura: sempre 1 dia antes da data do serviço, não é mais escolhido pelo contratante
        $vaga->setDataLimite(date('Y-m-d', strtotime($dataServico . ' -1 day')));
        $vaga->setTrabalhadoresLimite((int)$trabalhadoresLimite);
        $vaga->setHorario($horario);
        $vaga->setDuracao($duracao ?: null);
        $vaga->setObservacoes($observacoes ?: null);
        $vaga->setDataServico($dataServico ?: null);
        $vaga->setIdCategoria($idCategoria);

        $this->vagaService->atualizar($vaga);

        $this->flashSucesso('Vaga atualizada com sucesso!');

        $this->redirect(URL_BASE . '/vagas/visualizar?id=' . $idVaga);

    } catch (\Exception $e) {
        $this->viewFormVaga([
            'vaga' => $vaga,
            'erro' => $this->mensagemAmigavel($e, 'Não foi possível salvar as alterações agora. Tente novamente em instantes.'),
            'acao' => 'editar',
            'temCandidaturas' => $this->vagaService->possuiCandidaturas($idVaga)
        ]);
    }
}
    /**
 * Excluir vaga
 */
public function excluir(): void
{
    $this->contratanteRequired();

    $usuario = $this->usuarioLogado();

    $idVaga = (int)($_POST['id'] ?? 0);

    $vaga = $this->vagaService->buscarPorId($idVaga);

    if (!$vaga || !$this->podeGerenciarVaga($vaga)) {
        $this->redirect(URL_BASE . '/403');
    }

    try {

        $this->vagaService->deletar($idVaga);

        $this->flashSucesso('Vaga excluída com sucesso!');

        $this->redirect(URL_BASE . '/vagas');

    } catch (\Exception $e) {

        $this->flashErro($this->mensagemAmigavel($e, 'Não foi possível excluir a vaga agora. Tente novamente em instantes.'));

        $this->redirect(URL_BASE . '/vagas/visualizar?id=' . $idVaga);
    }
}

/**
 * Encerrar vaga (RN 05)
 */
public function encerrar(): void
{
    $this->contratanteRequired();

    $usuario = $this->usuarioLogado();
    $idVaga = (int)($_POST['id'] ?? 0);

    $vaga = $this->vagaService->buscarPorId($idVaga);

    if (!$vaga || !$this->podeGerenciarVaga($vaga)) {
        $this->redirect(URL_BASE . '/403');
    }

    // RN 05: Validar que limite de aceitos foi atingido
    try {
        $this->vagaService->validarEncerramentoVaga($vaga);
        $this->vagaService->encerrar($idVaga);
        $this->flashSucesso('Vaga encerrada com sucesso!');
    } catch (\Exception $e) {
        error_log("Erro ao encerrar vaga: " . $e->getMessage());
        $this->flashErro($this->mensagemAmigavel($e, 'Não foi possível encerrar a vaga agora. Tente novamente em instantes.'));
    }

    $this->redirect(URL_BASE . '/vagas/visualizar?id=' . $idVaga);
}

}