<?php

namespace app\services;

use app\models\Candidatura;
use app\models\StatusCandidatura;
use app\models\StatusVaga;
use app\models\Usuario;
use app\models\Vaga;
use app\repositories\CandidaturaRepository;
use app\repositories\UsuarioRepository;
use app\repositories\VagaRepository;
use Exception;

class CandidaturaService
{
    private CandidaturaRepository $repository;
    private VagaRepository $vagaRepository;
    private UsuarioRepository $usuarioRepository;

    public function __construct()
    {
        $this->usuarioRepository = new UsuarioRepository();
        $this->repository = new CandidaturaRepository();
        $this->vagaRepository = new VagaRepository();
    }

    /**
     * RN 10 – Seleção de candidato: a aceitação não pode exceder o limite
     */
    public function validarAceitacaoCandidato(Vaga $vaga, int $idCandidato): void
    {
        $aceitos = $vaga->getTotalAceitos();
        $limite = $vaga->getTrabalhadoresLimite();

        if ($aceitos >= $limite) {
            throw new Exception('Esta vaga já atingiu o limite de trabalhadores aceitos.');
        }
    }

    /**
     * RN 07 – Candidatura e RN 15 – Candidatura duplicada: trabalhador, vaga ativa, dentro do prazo, uma por vaga
     */
    public function validarCandidatura(Usuario $trabalhador, Vaga $vaga): void
    {
        // RN 07 – Candidatura: só trabalhador se candidata
        if (!$trabalhador->isTrabalhador()) {
            throw new Exception('Apenas trabalhadores podem se candidatar a vagas.');
        }

        // RN 07 – Candidatura: a vaga deve estar ativa
        if ($vaga->getStatus() !== StatusVaga::ATIVA) {
            throw new Exception('Esta vaga não está mais ativa.');
        }

        // RN 07 – Candidatura: a vaga deve estar visível
        if (!$vaga->estaVisivel()) {
            throw new Exception('Esta vaga não está disponível.');
        }

        // RN 06 – Busca de vagas: a vaga deve estar dentro do prazo (data_limite)
        if ($vaga->getDataLimite() !== null && $vaga->getDataLimite() < date('Y-m-d')) {
            throw new Exception('O prazo para se candidatar a esta vaga já expirou.');
        }

        // RN 10 – Seleção de candidato: ainda há vaga disponível (aceitos < limite)
        if ($vaga->getTotalAceitos() >= $vaga->getTrabalhadoresLimite()) {
            throw new Exception('Esta vaga já atingiu o limite de candidatos aceitos.');
        }

        // RN 15 – Candidatura duplicada: uma candidatura por vaga
        $candidaturaExistente = $this->repository->buscarPorVagaETrabalhador(
            $vaga->getIdVaga(),
            $trabalhador->getIdUsuario()
        );

        if ($candidaturaExistente !== null) {
            throw new Exception('Você já se candidatou a esta vaga.');
        }
    }

    /**
     * Trabalhador demonstra interesse em uma vaga.
     */
    public function demonstrarInteresse(
        int $idVaga,
        int $idTrabalhador
    ): int {
        $vaga = $this->vagaRepository->buscarPorId($idVaga);
        if (!$vaga) {
            throw new Exception("Vaga não encontrada.");
        }
        // RN 20 – Efeito do bloqueio de usuário: vaga de contratante bloqueado não recebe candidaturas
        $contratante = $this->usuarioRepository->buscarPorId($vaga->getIdContratante());
        if (!$contratante || !$contratante->isAtivo() || !$vaga->estaVisivel()) {
            throw new Exception("Esta vaga não está mais disponível.");
        }
        if ($vaga->getStatus() !== StatusVaga::ATIVA) {
            throw new Exception("Esta vaga já foi encerrada.");
        }
        if (
            $vaga->getDataLimite() !== null &&
            strtotime($vaga->getDataLimite()) < strtotime(date('Y-m-d'))
        ) {
            throw new Exception("O prazo para candidatura terminou.");
        }

        if ($vaga->getIdContratante() == $idTrabalhador) {
            throw new Exception("Você não pode demonstrar interesse na própria vaga.");
        }

        $jaExiste = $this->repository->buscarPorVagaETrabalhador(
            $idVaga,
            $idTrabalhador
        );
        if ($jaExiste) {
            throw new Exception("Você já demonstrou interesse nesta vaga.");
        }

        $candidatura = new Candidatura(
            0,
            $idVaga,
            $idTrabalhador,
            StatusCandidatura::PENDENTE,
            date('Y-m-d H:i:s')
        );
        return $this->repository->criar($candidatura);
    }

    public function removerInteresse(int $idVaga, int $idTrabalhador): void
    {
        $candidatura = $this->repository->buscarPorVagaETrabalhador(
            $idVaga,
            $idTrabalhador
        );

        if (!$candidatura) {
            throw new Exception("Você não possui candidatura nesta vaga.");
        }

        // Se o contratante já aceitou, não dá mais para desistir sozinho
        if ($candidatura->getStatus() === StatusCandidatura::ACEITO) {
            throw new Exception("Sua candidatura já foi aceita. Entre em contato com o contratante para cancelar.");
        }

        $this->repository->remover($candidatura->getIdCandidatura());
    }

    public function buscarPorId(int $idInteresse): ?Candidatura
    {
        return $this->repository->buscarPorId($idInteresse);
    }

    /**
     * Lista interessados de uma vaga.
     */
    public function listarInteressados(int $idVaga): array
    {
        return $this->repository->listarPorVaga($idVaga);
    }

public function aceitarInteressado(
    int $idInteressado,
    int $idContratante
): bool {

    $interesse = $this->repository->buscarPorId($idInteressado);

    if (!$interesse) {
        throw new Exception("Interesse não encontrado.");
    }

    $vaga = $this->vagaRepository->buscarPorId(
        $interesse->getIdVaga()
    );

    if (!$vaga) {
        throw new Exception("Vaga não encontrada.");
    }

    if ($vaga->getIdContratante() !== $idContratante) {
        throw new Exception("Sem permissão.");
    }

    if ($vaga->getStatus() !== StatusVaga::ATIVA) {
        throw new Exception("A vaga está encerrada.");
    }

    if (!$vaga->estaVisivel()) {
        throw new Exception("O anúncio foi removido pela moderação.");
    }

    // Impede aceitar o mesmo trabalhador duas vezes
    if ($interesse->getStatus() === StatusCandidatura::ACEITO) {
        throw new Exception("Este trabalhador já foi aceito.");
    }

    // Verifica se ainda há vagas disponíveis
    $totalAceitos = $this->repository->contarAceitos(
        $vaga->getIdVaga()
    );

    if ($totalAceitos >= $vaga->getTrabalhadoresLimite()) {
        throw new Exception(
            "Esta vaga já atingiu o número máximo de trabalhadores."
        );
    }

    $this->repository->aceitar($idInteressado);

    return true;
}

    public function listarContatosAceitos(
    int $idVaga,
    int $idContratante
): array {

    $vaga = $this->vagaRepository->buscarPorId($idVaga);

    if (!$vaga) {
        throw new Exception("Vaga não encontrada.");
    }

    if ($vaga->getIdContratante() !== $idContratante) {
        throw new Exception("Sem permissão.");
    }

    return $this->repository->listarContatosAceitos($idVaga);
}

    /**
     * Lista histórico de candidaturas de um trabalhador.
     */
    public function listarHistorico(int $idTrabalhador): array
    {
        return $this->repository->listarPorTrabalhador($idTrabalhador);
    }

    /**
     * Verifica se um trabalhador já demonstrou interesse.
     */
    public function jaDemonstrouInteresse(
        int $idVaga,
        int $idTrabalhador
    ): bool {

        return $this->repository
            ->buscarPorVagaETrabalhador(
                $idVaga,
                $idTrabalhador
                
            ) !== null;
    }
}