<?php

namespace app\models;

class Categoria
{
    private int $idCategoria;
    private string $nome;

    public function __construct(int $idCategoria, string $nome)
    {
        $this->idCategoria = $idCategoria;
        $this->nome = $nome;
    }

    // Getters
    public function getIdCategoria(): int
    {
        return $this->idCategoria;
    }

    public function getNome(): string
    {
        return $this->nome;
    }

    // Setters
    public function setNome(string $nome): self
    {
        $this->nome = $nome;
        return $this;
    }

}
