<?php

namespace app\models;

class Usuario
{
    private int $idUsuario;
    private string $nome;
    private string $email;
    private string $senha;
    private ?string $telefone;
    private ?string $bairro;
    private ?string $fotoPerfil;
    private ?string $descricao;
    private ?string $documento;
    private TipoPessoa $tipoPessoa;
    private bool $ativo;
    private bool $isAdmin = false;
    private bool $isTrabalhador = false;
    private bool $isContratante = false;
    private ?string $dataCadastro;

    public function __construct(
        int $idUsuario,
        string $nome,
        string $email,
        string $senha,
        bool $isAdmin,
        bool $isTrabalhador,
        bool $isContratante,
        ?string $telefone = null,
        ?string $fotoPerfil = null,
        ?string $descricao = null,
        ?string $documento = null,
        bool $ativo = true,
        TipoPessoa $tipoPessoa = TipoPessoa::PF,
        ?string $bairro = null,
        ?string $dataCadastro = null
    ) {
        $this->idUsuario = $idUsuario;
        $this->nome = $nome;
        $this->email = $email;
        $this->senha = $senha;
        $this->isAdmin = $isAdmin;
        $this->isTrabalhador = $isTrabalhador;
        $this->isContratante = $isContratante;
        $this->telefone = $telefone;
        $this->fotoPerfil = $fotoPerfil;
        $this->descricao = $descricao;
        $this->documento = $documento;
        $this->ativo = $ativo;
        $this->tipoPessoa = $tipoPessoa;
        $this->bairro = $bairro;
        $this->dataCadastro = $dataCadastro;
    }

    // Getters
    public function getIdUsuario(): int
    {
        return $this->idUsuario;
    }

    public function getNome(): string
    {
        return $this->nome;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getSenha(): string
    {
        return $this->senha;
    }

    public function getTelefone(): ?string
    {
        return $this->telefone;
    }

    public function getBairro(): ?string
    {
        return $this->bairro;
    }

    public function getDataCadastro(): ?string
    {
        return $this->dataCadastro;
    }

    /**
     * Localização exibida no perfil: bairro + cidade atendida (Foz do Iguaçu).
     */
    public function getLocalizacao(): string
    {
        return ($this->bairro ? $this->bairro . ', ' : '') . 'Foz do Iguaçu, PR';
    }

    /**
     * Rótulo dos papéis para exibição (ex.: "Trabalhador e contratante").
     */
    public function getRotuloPapeis(): string
    {
        if ($this->isAdmin) {
            return 'Admin';
        }

        if ($this->isTrabalhador && $this->isContratante) {
            return 'Trabalhador e contratante';
        }

        return $this->isContratante ? 'Contratante' : 'Trabalhador';
    }

    public function getTipoPessoa(): TipoPessoa
    {
        return $this->tipoPessoa;
    }

    /**
     * URL pública da foto, ou null quando o usuário não tem foto.
     */
    public function getFotoUrl(): ?string
    {
        return $this->fotoPerfil ? URL_BASE . '/' . $this->fotoPerfil : null;
    }

    public function getFotoPerfil(): ?string
    {
        return $this->fotoPerfil;
    }

    public function getDescricao(): ?string
    {
        return $this->descricao;
    }

    public function getDocumento(): ?string
    {
        return $this->documento;
    }

    public function getAtivo(): bool
    {
        return $this->ativo;
    }

    // Setters
    public function setNome(string $nome): self
    {
        $this->nome = $nome;
        return $this;
    }

    public function setEmail(string $email): self
    {
        $this->email = $email;
        return $this;
    }

    public function setSenha(string $senha): self
    {
        $this->senha = $senha;
        return $this;
    }

    public function setTelefone(?string $telefone): self
    {
        $this->telefone = $telefone;
        return $this;
    }

    public function setBairro(?string $bairro): self
    {
        $this->bairro = $bairro;
        return $this;
    }

    public function setFotoPerfil(?string $fotoPerfil): self
    {
        $this->fotoPerfil = $fotoPerfil;
        return $this;
    }

    public function setDescricao(?string $descricao): self
    {
        $this->descricao = $descricao;
        return $this;
    }

    public function setDocumento(?string $documento): self
    {
        $this->documento = $documento;
        return $this;
    }

    public function setAtivo(bool $ativo): self
    {
        $this->ativo = $ativo;
        return $this;
    }

    public function setIdUsuario(int $idUsuario): self
    {
        $this->idUsuario = $idUsuario;
        return $this;
    }

    // Métodos utilitários
    public function isAtivo(): bool
    {
        return $this->ativo;
    }

    public function isAdmin(): bool
    {
        return $this->isAdmin;
    }

    public function isTrabalhador(): bool
    {
        return $this->isTrabalhador;
    }

    public function isContratante(): bool
    {
        return $this->isContratante;
    }

    public function isPessoaJuridica(): bool
    {
        return $this->tipoPessoa === TipoPessoa::PJ;
    }

    // Método estático para converter array em objeto
    public static function arrayParaObjeto(array $data): static
    {
        return new self(
            (int)$data['id_usuario'],
            $data['nome'],
            $data['email'],
            $data['senha'],
            (bool)$data['is_admin'],
            (bool)$data['is_trabalhador'],
            (bool)$data['is_contratante'],
            $data['telefone'] ?? null,
            $data['foto_perfil'] ?? null,
            $data['descricao'] ?? null,
            $data['documento'] ?? null,
            (bool)($data['ativo'] ?? true),
            TipoPessoa::from($data['tipo_pessoa'] ?? TipoPessoa::PF->value),
            $data['bairro'] ?? null,
            $data['data_cadastro'] ?? null
        );
    }
}
