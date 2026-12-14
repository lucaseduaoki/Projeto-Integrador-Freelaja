<?php

namespace app\services;

use app\models\AcaoModeracao;
use app\models\Denuncia;
use app\models\StatusCandidatura;
use app\models\StatusDenuncia;
use app\models\VisibilidadeVaga;
use app\models\Candidatura;
use app\database\ConnectionFactory;
use app\repositories\DenunciaRepository;
use app\repositories\CandidaturaRepository;
use app\repositories\UsuarioRepository;
use app\repositories\VagaRepository;
use Exception;

class DenunciaService
{
    private DenunciaRepository $repository;
    private UsuarioRepository $usuarioRepository;
    private VagaRepository $vagaRepository;
    private CandidaturaRepository $candidaturaRepository;

    public function __construct()
    {
        $this->repository = new DenunciaRepository();
        $this->usuarioRepository = new UsuarioRepository();
        $this->vagaRepository = new VagaRepository();
        $this->candidaturaRepository = new CandidaturaRepository();
    }

    /**
     * Criar denúncia
     * RN 12 – Denúncia: motivo é obrigatório
     */
    public function criar(
        int $idDenunciante,
        ?int $idDenunciado,
        string $motivo,
        ?string $descricao = null,
        ?int $idVaga = null
    ): int {
        if (empty($motivo)) {
            throw new Exception('Motivo da denúncia é obrigatório.');
        }

        // RN 12 – Denúncia: o motivo precisa pertencer à lista do tipo de alvo. Anúncio: só a vaga;
        // usuário: só a pessoa. Qualquer outra combinação de alvo é inválida.
        if ($idVaga !== null && $idDenunciado === null) {
            $tipo = Denuncia::TIPO_ANUNCIO;
        } elseif ($idDenunciado !== null && $idVaga === null) {
            $tipo = Denuncia::TIPO_USUARIO;
        } else {
            throw new Exception('Alvo da denúncia inválido.');
        }
        if (!array_key_exists($motivo, Denuncia::motivosPara($tipo))) {
            throw new Exception('Motivo inválido para este tipo de denúncia.');
        }

        // RN 12 – Denúncia: o usuário denunciado é sempre um contratante (o dono do anúncio).
        // Administrador não é alvo de denúncia; o trabalhador só é denunciado por não comparecimento (RN 16).
        if ($tipo === Denuncia::TIPO_USUARIO) {
            $this->validarUsuarioDenunciavel($idDenunciado, $idDenunciante);
        }

        $denuncia = new Denuncia(
            0,
            $idDenunciante,
            $idDenunciado,
            $idVaga,
            $motivo,
            $descricao,
            StatusDenuncia::PENDENTE,
            date('Y-m-d H:i:s')
        );
        return $this->repository->criar($denuncia);
    }

    /**
     * RN 12 – Denúncia: quem pode ser denunciado como usuário.
     * - Contratante: qualquer usuário pode denunciar.
     * - Trabalhador: só o contratante de uma vaga em que ele se candidatou.
     * - Administrador e a própria pessoa: nunca.
     */
    public function validarUsuarioDenunciavel(int $idDenunciado, int $idDenunciante): void
    {
        $denunciado = $this->usuarioRepository->buscarPorId($idDenunciado);

        if ($denunciado === null) {
            throw new Exception('Usuário não encontrado.');
        }
        if ($idDenunciado === $idDenunciante) {
            throw new Exception('Você não pode denunciar a si mesmo.');
        }
        if ($denunciado->isAdmin()) {
            throw new Exception('Não é possível denunciar um administrador.');
        }
        if ($denunciado->isContratante()) {
            return;
        }
        if ($denunciado->isTrabalhador()
            && $this->candidaturaRepository->existeCandidaturaEmVagaDoContratante($idDenunciado, $idDenunciante)) {
            return;
        }

        throw new Exception('Você só pode denunciar trabalhadores que se candidataram às suas vagas.');
    }

    /**
     * Valida o registro de não comparecimento (RN 16) e devolve a candidatura selecionada.
     * Regras: quem registra é o contratante dono da vaga; o trabalhador precisa ter sido
     * selecionado (ACEITO) e um único registro por trabalhador/vaga.
     */
    public function validarNaoComparecimento(int $idInteresse, int $idContratante): Candidatura
    {
        $candidatura = $this->candidaturaRepository->buscarPorId($idInteresse);
        $vaga = $candidatura ? $this->vagaRepository->buscarPorId($candidatura->getIdVaga()) : null;

        if (!$candidatura || !$vaga) {
            throw new Exception('Candidatura não encontrada.');
        }

        if ($vaga->getIdContratante() !== $idContratante) {
            throw new Exception('Você só pode registrar não comparecimento nas suas próprias vagas.');
        }

        if ($candidatura->getStatus() !== StatusCandidatura::ACEITO) {
            throw new Exception('Só é possível registrar não comparecimento de um trabalhador selecionado.');
        }

        if ($this->repository->existeNaoComparecimento($candidatura->getIdTrabalhador(), $vaga->getIdVaga())) {
            throw new Exception('O não comparecimento deste trabalhador nesta vaga já foi registrado.');
        }

        return $candidatura;
    }

    /**
     * Registra, via denúncia, o não comparecimento do trabalhador selecionado (RN 16).
     */
    public function registrarNaoComparecimento(int $idContratante, int $idInteresse, ?string $descricao = null): int
    {
        $interesse = $this->validarNaoComparecimento($idInteresse, $idContratante);

        $denuncia = new Denuncia(
            0,
            $idContratante,
            $interesse->getIdTrabalhador(),
            $interesse->getIdVaga(),
            Denuncia::MOTIVO_NAO_COMPARECIMENTO,
            $descricao,
            StatusDenuncia::PENDENTE,
            date('Y-m-d H:i:s')
        );

        return $this->repository->criar($denuncia);
    }

    /**
     * Buscar denúncia por ID
     */
    public function buscarPorId(int $id): ?Denuncia
    {
        return $this->repository->buscarPorId($id);
    }

    /**
     * Listar denúncias pendentes (admin)
     */
    public function listarPendentes(): array
    {
        return $this->repository->listarPendentes();
    }

    /**
     * Listar todas as denúncias (admin)
     */
    public function listarTodas(): array
    {
        return $this->repository->listarTodas();
    }

    /**
     * Denúncia ainda pendente, ou exceção: a moderação decide uma única vez.
     */
    private function denunciaPendente(int $idDenuncia): Denuncia
    {
        $denuncia = $this->repository->buscarPorId($idDenuncia);

        if (!$denuncia) {
            throw new Exception('Denúncia não encontrada.');
        }

        if (!$denuncia->isPendente()) {
            throw new Exception('Esta denúncia já foi analisada.');
        }

        return $denuncia;
    }

    /**
     * Usuário atingido pela denúncia: o denunciado, ou o dono do anúncio denunciado.
     */
    private function usuarioAlvo(Denuncia $denuncia): int
    {
        if ($denuncia->getIdUsuarioDenunciado() !== null) {
            return $denuncia->getIdUsuarioDenunciado();
        }

        $vaga = $denuncia->getIdVagaDenunciada() !== null
            ? $this->vagaRepository->buscarPorId($denuncia->getIdVagaDenunciada())
            : null;

        if ($vaga === null) {
            throw new Exception('O alvo da denúncia não existe mais.');
        }

        return $vaga->getIdContratante();
    }

    /**
     * Moderar denúncia (admin) - bloquear a conta do usuário atingido
     */
    public function bloquearPorDenuncia(int $idDenuncia, int $idAdmin): bool
    {
        $denuncia = $this->denunciaPendente($idDenuncia);

        $pdo = ConnectionFactory::getConnection();
        $pdo->beginTransaction();

        $idAlvo = $this->usuarioAlvo($denuncia);
        $alvo = $this->usuarioRepository->buscarPorId($idAlvo);

        // Conta de administrador não é bloqueada pela moderação
        if ($alvo !== null && $alvo->isAdmin()) {
            throw new Exception('Não é possível bloquear uma conta de administrador.');
        }

        try {
            $this->usuarioRepository->bloquear($idAlvo);
            $this->repository->registrarModeracao($idDenuncia, AcaoModeracao::BLOQUEIO, $idAdmin);
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        return true;
    }

    /**
     * Moderar denúncia de anúncio (admin): remove o anúncio (exclusão lógica), sem apagá-lo (RN 19).
     * O anúncio some da listagem e o dono não pode mais editá-lo nem excluí-lo.
     */
    public function moderarAnuncio(int $idDenuncia, int $idAdmin): bool
    {
        $denuncia = $this->denunciaPendente($idDenuncia);

        if ($denuncia->getIdVagaDenunciada() === null || $denuncia->getIdUsuarioDenunciado() !== null) {
            throw new Exception('Esta denúncia não é de um anúncio.');
        }

        $pdo = ConnectionFactory::getConnection();
        $pdo->beginTransaction();

        try {
            $this->vagaRepository->mudarVisibilidade($denuncia->getIdVagaDenunciada(), VisibilidadeVaga::REMOVIDA);
            $this->repository->registrarModeracao($idDenuncia, AcaoModeracao::VAGA_REMOVIDA, $idAdmin);
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        return true;
    }

    /**
     * Moderar denúncia (admin) - apenas marcar como analisada, sem sanção
     */
    public function arquivar(int $idDenuncia, int $idAdmin): bool
    {
        $this->denunciaPendente($idDenuncia);

        return $this->repository->registrarModeracao($idDenuncia, AcaoModeracao::NENHUMA, $idAdmin);
    }

    /**
     * Contar denúncias contra um usuário
     */
    public function contarDenuncias(int $idUsuario): int
    {
        return $this->repository->contarDenunciasAoPorUsuario($idUsuario);
    }
}
