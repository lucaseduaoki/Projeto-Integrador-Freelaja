<?php

namespace app\models;

class Vaga
{
    private int $idVaga;
    private int $idContratante;
    private int $idCategoria;
    private string $titulo;
    private string $descricao;
    private ?string $bairro = null;
    private ?string $localizacao;
    private ?string $dataServico = null;
    private ?string $horario = null;
    private ?string $duracao = null;
    private ?float $remuneracao;
    private ?int $trabalhadoresLimite;
    private ?string $dataLimite;
    private ?string $observacoes = null;
    private StatusVaga $status;
    private VisibilidadeVaga $visibilidade;
    private int $totalAceitos = 0;
    private ?string $dataPublicacao = null;
    private bool $isUserActive = true;
    private ?string $excluidaEm = null;

    public function __construct(
        int $idVaga,
        int $idContratante,
        int $idCategoria,
        string $titulo,
        string $descricao,
        ?string $localizacao = null,
        ?float $remuneracao = null,
        ?string $dataLimite = null,
        ?int $trabalhadoresLimite = null,
        StatusVaga $status = StatusVaga::ATIVA,
        int $totalAceitos = 0,
        ?string $horario = null,
        ?string $duracao = null,
        ?string $observacoes = null,
        ?string $dataServico = null,
        VisibilidadeVaga $visibilidade = VisibilidadeVaga::VISIVEL,
        ?string $bairro = null,
        ?string $dataPublicacao = null,
        bool $isUserActive = true,
        ?string $excluidaEm = null
    ) {
        $this->idVaga = $idVaga;
        $this->idContratante = $idContratante;
        $this->idCategoria = $idCategoria;
        $this->titulo = $titulo;
        $this->descricao = $descricao;
        $this->localizacao = $localizacao;
        $this->remuneracao = $remuneracao;
        $this->dataLimite = $dataLimite;
        $this->trabalhadoresLimite = $trabalhadoresLimite;
        $this->status = $status;
        $this->totalAceitos = $totalAceitos;
        $this->horario = $horario;
        $this->duracao = $duracao;
        $this->observacoes = $observacoes;
        $this->dataServico = $dataServico;
        $this->visibilidade = $visibilidade;
        $this->bairro = $bairro;
        $this->dataPublicacao = $dataPublicacao;
        $this->isUserActive = $isUserActive;
        $this->excluidaEm = $excluidaEm;
    }

    /**
     * Vaga disponível: ATIVA e visível (não removida pela moderação).
     * Vagas de contratante bloqueado (RN 20) já são filtradas nas consultas do repositório.
     */
    public function estaDisponivel(): bool
    {
        return $this->status === StatusVaga::ATIVA && $this->estaVisivel();
    }

    public function getDataPublicacao(): ?string
    {
        return $this->dataPublicacao;
    }

    /** Reflexo de usuario.ativo do contratante (RN 20), mantido pelo banco. */
    public function getIsUserActive(): bool
    {
        return $this->isUserActive;
    }

    /** Data da exclusão lógica feita pelo contratante (RN 19); null enquanto não excluída. */
    public function getExcluidaEm(): ?string
    {
        return $this->excluidaEm;
    }

    public function getTotalAceitos(): int
    {
        return $this->totalAceitos;
    }

    public function setTotalAceitos(int $totalAceitos): void
    {
        $this->totalAceitos = $totalAceitos;
    }

    public function getIdVaga(): int
    {
        return $this->idVaga;
    }

    public function getIdContratante(): int
    {
        return $this->idContratante;
    }

    public function getIdCategoria(): int
    {
        return $this->idCategoria;
    }

    public function getTitulo(): string
    {
        return $this->titulo;
    }

    public function getDescricao(): string
    {
        return $this->descricao;
    }

    public function getLocalizacao(): ?string
    {
        return $this->localizacao;
    }

    public function getBairro(): ?string
    {
        return $this->bairro;
    }

    public function setBairro(?string $bairro): void
    {
        $this->bairro = $bairro;
    }

    public function getRemuneracao(): ?float
    {
        return $this->remuneracao;
    }

    public function getDuracao(): ?string
    {
        return $this->duracao;
    }

    public function setDuracao(?string $duracao): void
    {
        $this->duracao = $duracao;
    }

    public function getVisibilidade(): VisibilidadeVaga
    {
        return $this->visibilidade;
    }

    public function estaVisivel(): bool
    {
        return $this->visibilidade === VisibilidadeVaga::VISIVEL;
    }

    public function foiRemovidaPelaModeracao(): bool
    {
        return $this->visibilidade === VisibilidadeVaga::REMOVIDA;
    }

    public function getDataServico(): ?string
    {
        return $this->dataServico;
    }

    public function setDataServico(?string $dataServico): void
    {
        $this->dataServico = $dataServico;
    }

    public function getObservacoes(): ?string
    {
        return $this->observacoes;
    }

    public function setObservacoes(?string $observacoes): void
    {
        $this->observacoes = $observacoes;
    }

    public function getHorario(): ?string
    {
        return $this->horario;
    }

    public function setHorario(?string $horario): void
    {
        $this->horario = $horario;
    }

    public function getDataLimite(): ?string
    {
        return $this->dataLimite;
    }

    public function getTrabalhadoresLimite(): ?int
    {
        return $this->trabalhadoresLimite;
    }

    public function getStatus(): StatusVaga
    {
        return $this->status;
    }

    public function setIdCategoria(int $idCategoria): void
    {
        $this->idCategoria = $idCategoria;
    }

    public function setTitulo(string $titulo): void
    {
        $this->titulo = $titulo;
    }

    public function setDescricao(string $descricao): void
    {
        $this->descricao = $descricao;
    }

    public function setLocalizacao(?string $localizacao): void
    {
        $this->localizacao = $localizacao;
    }

    public function setRemuneracao(?float $remuneracao): void
    {
        $this->remuneracao = $remuneracao;
    }

    public function setDataLimite(?string $dataLimite): void
    {
        $this->dataLimite = $dataLimite;
    }

    public function setTrabalhadoresLimite(?int $trabalhadoresLimite): void
    {
        $this->trabalhadoresLimite = $trabalhadoresLimite;
    }

    public function setStatus(StatusVaga $status): void
    {
        $this->status = $status;
    }
}
