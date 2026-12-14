<?php

namespace app\models;

class Candidatura
{
    private int $idCandidatura;
    private int $idVaga;
    private int $idTrabalhador;
    private StatusCandidatura $status;
    private string $dataCandidatura;

    public function __construct(
        int $idCandidatura,
        int $idVaga,
        int $idTrabalhador,
        StatusCandidatura $status = StatusCandidatura::PENDENTE,
        string $dataCandidatura = ''
    ) {
        $this->idCandidatura = $idCandidatura;
        $this->idVaga = $idVaga;
        $this->idTrabalhador = $idTrabalhador;
        $this->status = $status;
        $this->dataCandidatura = $dataCandidatura ?: date('Y-m-d H:i:s');
    }

    // Getters
    public function getIdCandidatura(): int
    {
        return $this->idCandidatura;
    }

    public function getIdVaga(): int
    {
        return $this->idVaga;
    }

    public function getIdTrabalhador(): int
    {
        return $this->idTrabalhador;
    }

    public function getStatus(): StatusCandidatura
    {
        return $this->status;
    }

    public function getDataCandidatura(): string
    {
        return $this->dataCandidatura;
    }

    // Setters
    public function setStatus(StatusCandidatura $status): self
    {
        $this->status = $status;
        return $this;
    }

    // Métodos utilitários
    public function isPendente(): bool
    {
        return $this->status === StatusCandidatura::PENDENTE;
    }

    // Método estático para converter array em objeto
    public static function arrayParaObjeto(array $data): static
    {
        return new self(
            (int)$data['id_candidatura'],
            (int)$data['id_vaga'],
            (int)$data['id_trabalhador'],
            StatusCandidatura::from($data['status'] ?? StatusCandidatura::PENDENTE->value),
            $data['data_candidatura'] ?? date('Y-m-d H:i:s')
        );
    }
}
