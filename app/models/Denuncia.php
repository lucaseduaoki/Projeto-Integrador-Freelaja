<?php

namespace app\models;

class Denuncia
{
    // RN 12 – Denúncia: motivos padronizados, com listas distintas para anúncio e para usuário.
    // A chave é o valor gravado em denuncia.motivo; o texto é o que a pessoa vê.
    public const MOTIVOS_ANUNCIO = [
        'CONTEUDO_IMPROPRIO' => 'Conteúdo impróprio',
        'VAGA_SUSPEITA' => 'Vaga suspeita',
        'DISCRIMINACAO' => 'Discriminação',
        'SPAM' => 'Spam',
    ];

    public const MOTIVOS_USUARIO = [
        'COMPORTAMENTO_INADEQUADO' => 'Comportamento inadequado',
        'FRAUDE' => 'Fraude',
        'ASSEDIO' => 'Assédio',
        'OUTRAS_CONDUTAS' => 'Outras condutas',
    ];

    // RN 16 – Não comparecimento: registrado pelo contratante da vaga sobre o trabalhador selecionado.
    // Fluxo próprio (alvo = usuário + vaga), fora das listas de motivos acima.
    public const MOTIVO_NAO_COMPARECIMENTO = 'NAO_COMPARECIMENTO';

    public const TIPO_ANUNCIO = 'ANUNCIO';
    public const TIPO_USUARIO = 'USUARIO';

    // RN 13 – Moderação de denúncias: texto exibido para cada ação gravada em denuncia.acao_moderacao.
    public const ACOES_MODERACAO = [
        'NENHUMA' => 'Arquivada (sem ação)',
        'BLOQUEIO' => 'Conta bloqueada',
        'VAGA_REMOVIDA' => 'Anúncio removido',
    ];

    /**
     * Texto legível da ação de moderação aplicada.
     */
    public static function rotuloAcaoModeracao(?string $acao): string
    {
        if ($acao === null) {
            return 'Analisada';
        }

        return self::ACOES_MODERACAO[$acao] ?? $acao;
    }

    /**
     * Motivos válidos para o tipo de alvo da denúncia (ANUNCIO ou USUARIO).
     */
    public static function motivosPara(string $tipo): array
    {
        return $tipo === self::TIPO_ANUNCIO ? self::MOTIVOS_ANUNCIO : self::MOTIVOS_USUARIO;
    }

    /**
     * Texto legível do motivo. Denúncias antigas guardam texto livre: nesse caso é devolvido como está.
     */
    public static function rotuloMotivo(string $motivo): string
    {
        if ($motivo === self::MOTIVO_NAO_COMPARECIMENTO) {
            return 'Não comparecimento';
        }

        return self::MOTIVOS_ANUNCIO[$motivo] ?? self::MOTIVOS_USUARIO[$motivo] ?? $motivo;
    }

    private int $idDenuncia;
    private int $idDenunciante;
    private ?int $idUsuarioDenunciado;
    private ?int $idVagaDenunciada;
    private string $motivo;
    private ?string $descricao;
    private StatusDenuncia $status;
    private ?AcaoModeracao $acaoModeracao;
    private ?string $dataDenuncia;
    private ?int $idAdmin;
    private ?string $analisadaEm;

    public function __construct(
        int $idDenuncia,
        int $idDenunciante,
        ?int $idUsuarioDenunciado,
        ?int $idVagaDenunciada,
        string $motivo,
        ?string $descricao = null,
        StatusDenuncia $status = StatusDenuncia::PENDENTE,
        ?string $dataDenuncia = null,
        ?AcaoModeracao $acaoModeracao = null,
        ?int $idAdmin = null,
        ?string $analisadaEm = null
    ) {
        $this->idDenuncia = $idDenuncia;
        $this->idDenunciante = $idDenunciante;
        $this->idUsuarioDenunciado = $idUsuarioDenunciado;
        $this->idVagaDenunciada = $idVagaDenunciada;
        $this->motivo = $motivo;
        $this->descricao = $descricao;
        $this->status = $status;
        $this->dataDenuncia = $dataDenuncia;
        $this->acaoModeracao = $acaoModeracao;
        $this->idAdmin = $idAdmin;
        $this->analisadaEm = $analisadaEm;
    }

    public static function arrayParaObjeto(array $dados): Denuncia
    {
        return new Denuncia(
            (int)$dados['id_denuncia'],
            (int)$dados['id_denunciante'],
            isset($dados['id_usuario_denunciado'])
                ? (int)$dados['id_usuario_denunciado']
                : null,
            isset($dados['id_vaga_denunciada'])
                ? (int)$dados['id_vaga_denunciada']
                : null,
            $dados['motivo'],
            $dados['descricao'] ?? null,
            StatusDenuncia::from($dados['status'] ?? StatusDenuncia::PENDENTE->value),
            $dados['data_denuncia'] ?? null,
            isset($dados['acao_moderacao']) ? AcaoModeracao::from($dados['acao_moderacao']) : null,
            isset($dados['id_admin']) ? (int)$dados['id_admin'] : null,
            $dados['analisada_em'] ?? null
        );
    }

    /** Administrador que analisou a denúncia (RN 13); null enquanto pendente. */
    public function getIdAdmin(): ?int
    {
        return $this->idAdmin;
    }

    /** Data e hora da análise pela moderação; null enquanto pendente. */
    public function getAnalisadaEm(): ?string
    {
        return $this->analisadaEm;
    }

    public function getIdDenuncia(): int
    {
        return $this->idDenuncia;
    }

    public function getIdDenunciante(): int
    {
        return $this->idDenunciante;
    }

    public function getIdUsuarioDenunciado(): ?int
    {
        return $this->idUsuarioDenunciado;
    }

    public function getIdVagaDenunciada(): ?int
    {
        return $this->idVagaDenunciada;
    }

    public function getMotivo(): string
    {
        return $this->motivo;
    }

    public function getDescricao(): ?string
    {
        return $this->descricao;
    }

    public function getAcaoModeracao(): ?AcaoModeracao
    {
        return $this->acaoModeracao;
    }

    public function getStatus(): StatusDenuncia
    {
        return $this->status;
    }

    public function getDataDenuncia(): ?string
    {
        return $this->dataDenuncia;
    }

    public function setMotivo(string $motivo): void
    {
        $this->motivo = $motivo;
    }

    public function setDescricao(?string $descricao): void
    {
        $this->descricao = $descricao;
    }

    public function setStatus(StatusDenuncia $status): void
    {
        $this->status = $status;
    }

    public function isPendente(): bool
    {
        return $this->status === StatusDenuncia::PENDENTE;
    }

}
