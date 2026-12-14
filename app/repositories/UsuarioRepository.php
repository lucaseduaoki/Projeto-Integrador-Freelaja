<?php

namespace app\repositories;

use app\database\ConnectionFactory;
use app\models\Habilidade;
use app\models\Usuario;
use PDO;

class UsuarioRepository
{
    private PDO $conn;

    /**
     * Consulta base: o tipo da conta vem das tabelas da especialização
     * (trabalhador, contratante, administrador).
     */
    private const SELECT_USUARIO = "SELECT u.*,
            (a.id_usuario IS NOT NULL) AS is_admin,
            (t.id_usuario IS NOT NULL) AS is_trabalhador,
            (c.id_usuario IS NOT NULL) AS is_contratante
        FROM usuario u
        LEFT JOIN administrador a ON a.id_usuario = u.id_usuario
        LEFT JOIN trabalhador t ON t.id_usuario = u.id_usuario
        LEFT JOIN contratante c ON c.id_usuario = u.id_usuario";

    public function __construct()
    {
        $this->conn = ConnectionFactory::getConnection();
    }

    /**
     * Buscar usuário por ID
     */
    public function buscarPorId(int $id): ?Usuario
    {
        $sql = self::SELECT_USUARIO . " WHERE u.id_usuario = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $resultado = $stmt->fetch();
        return $resultado ? Usuario::arrayParaObjeto($resultado) : null;
    }

    /**
     * Buscar vários usuários de uma vez (evita N+1 ao listar itens que referenciam usuários).
     * Retorna indexado por id_usuario.
     */
    public function buscarPorIds(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));

        if (empty($ids)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = self::SELECT_USUARIO . " WHERE u.id_usuario IN ($placeholders)";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($ids);

        $resultado = [];
        while ($row = $stmt->fetch()) {
            $resultado[(int)$row['id_usuario']] = Usuario::arrayParaObjeto($row);
        }

        return $resultado;
    }

    /**
     * Buscar usuário por email
     */
    public function buscarPorEmail(string $email): ?Usuario
    {
        $sql = self::SELECT_USUARIO . " WHERE u.email = :email";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':email', $email, PDO::PARAM_STR);
        $stmt->execute();

        $resultado = $stmt->fetch();
        return $resultado ? Usuario::arrayParaObjeto($resultado) : null;
    }

    /**
     * Buscar usuário ativo por email
     */
    public function buscarAtivoPorEmail(string $email): ?Usuario
    {
        $sql = self::SELECT_USUARIO . " WHERE u.email = :email AND u.ativo = 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':email', $email, PDO::PARAM_STR);
        $stmt->execute();

        $resultado = $stmt->fetch();
        return $resultado ? Usuario::arrayParaObjeto($resultado) : null;
    }

    /**
     * Listar todos os usuários
     */
    public function listar(): array
    {
        $sql = self::SELECT_USUARIO . " ORDER BY u.data_cadastro DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();

        $resultados = $stmt->fetchAll();
        return array_map(fn($row) => Usuario::arrayParaObjeto($row), $resultados);
    }

    /**
     * Listar usuários ativos por tipo
     */
    public function listarPorTipo(string $tipo): array
    {
        // apelido da tabela do subtipo escolhido de uma lista fixa (nunca interpolar entrada do usuário)
        $alias = match ($tipo) {
            'ADMIN' => 'a',
            'TRABALHADOR' => 't',
            'CONTRATANTE' => 'c',
            default => throw new \InvalidArgumentException('Tipo de usuário inválido.'),
        };

        $sql = self::SELECT_USUARIO . " WHERE {$alias}.id_usuario IS NOT NULL AND u.ativo = 1 ORDER BY u.data_cadastro DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();

        $resultados = $stmt->fetchAll();
        return array_map(fn($row) => Usuario::arrayParaObjeto($row), $resultados);
    }

    /**
     * Criar usuário: grava em usuario e na tabela do seu tipo (especialização), na mesma transação.
     */
    public function criar(Usuario $usuario): int
    {
        $sql = "INSERT INTO usuario (nome, email, senha, telefone, bairro, tipo_pessoa, foto_perfil, descricao, documento, ativo) 
                VALUES (:nome, :email, :senha, :telefone, :bairro, :tipo_pessoa, :foto_perfil, :descricao, :documento, :ativo)";

        $this->conn->beginTransaction();
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':nome', $usuario->getNome(), PDO::PARAM_STR);
            $stmt->bindValue(':email', $usuario->getEmail(), PDO::PARAM_STR);
            $stmt->bindValue(':senha', $usuario->getSenha(), PDO::PARAM_STR);
            $stmt->bindValue(':telefone', $usuario->getTelefone(), PDO::PARAM_STR);
            $stmt->bindValue(':bairro', $usuario->getBairro(), PDO::PARAM_STR);
            $stmt->bindValue(':tipo_pessoa', $usuario->getTipoPessoa()->value, PDO::PARAM_STR);
            $stmt->bindValue(':foto_perfil', $usuario->getFotoPerfil(), PDO::PARAM_STR);
            $stmt->bindValue(':descricao', $usuario->getDescricao(), PDO::PARAM_STR);
            $stmt->bindValue(':documento', $usuario->getDocumento(), PDO::PARAM_STR);
            $stmt->bindValue(':ativo', $usuario->getAtivo() ? 1 : 0, PDO::PARAM_INT);
            $stmt->execute();

            $id = (int)$this->conn->lastInsertId();

            // tabela do subtipo (nome escolhido de uma lista fixa)
            $tabela = match (true) {
                $usuario->isAdmin() => 'administrador',
                $usuario->isContratante() => 'contratante',
                default => 'trabalhador',
            };
            $stmt = $this->conn->prepare("INSERT INTO {$tabela} (id_usuario) VALUES (:id)");
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            $this->conn->commit();
            return $id;
        } catch (\Throwable $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }

    /**
     * Atualizar usuário
     */
    public function atualizar(Usuario $usuario): bool
    {
        $sql = "UPDATE usuario 
                SET nome = :nome, email = :email, senha = :senha, telefone = :telefone, bairro = :bairro,
                    tipo_pessoa = :tipo_pessoa, foto_perfil = :foto_perfil, 
                    descricao = :descricao, documento = :documento,
                    ativo = :ativo
                WHERE id_usuario = :id";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $usuario->getIdUsuario(), PDO::PARAM_INT);
        $stmt->bindValue(':nome', $usuario->getNome(), PDO::PARAM_STR);
        $stmt->bindValue(':email', $usuario->getEmail(), PDO::PARAM_STR);
        $stmt->bindValue(':senha', $usuario->getSenha(), PDO::PARAM_STR);
        $stmt->bindValue(':telefone', $usuario->getTelefone(), PDO::PARAM_STR);
        $stmt->bindValue(':bairro', $usuario->getBairro(), PDO::PARAM_STR);
        $stmt->bindValue(':tipo_pessoa', $usuario->getTipoPessoa()->value, PDO::PARAM_STR);
        $stmt->bindValue(':foto_perfil', $usuario->getFotoPerfil(), PDO::PARAM_STR);
        $stmt->bindValue(':descricao', $usuario->getDescricao(), PDO::PARAM_STR);
        $stmt->bindValue(':documento', $usuario->getDocumento(), PDO::PARAM_STR);
        $stmt->bindValue(':ativo', $usuario->getAtivo() ? 1 : 0, PDO::PARAM_INT);
        
        return $stmt->execute();
    }

    /**
     * Bloquear usuário (soft delete)
     */
    public function bloquear(int $idUsuario): bool
    {
        $sql = "UPDATE usuario SET ativo = 0 WHERE id_usuario = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $idUsuario, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Desbloquear usuário
     */
    public function desbloquear(int $idUsuario): bool
    {
        $sql = "UPDATE usuario SET ativo = 1 WHERE id_usuario = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $idUsuario, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Atualizar foto de perfil
     */
    public function atualizarFotoPerfil(int $idUsuario, string $caminhoFoto): bool
    {
        $sql = "UPDATE usuario SET foto_perfil = :foto WHERE id_usuario = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $idUsuario, PDO::PARAM_INT);
        $stmt->bindValue(':foto', $caminhoFoto, PDO::PARAM_STR);
        return $stmt->execute();
    }

    /**
     * Atualizar senha
     */
    public function atualizarSenha(int $idUsuario, string $novaSenha): bool
    {
        $sql = "UPDATE usuario SET senha = :senha WHERE id_usuario = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $idUsuario, PDO::PARAM_INT);
        $stmt->bindValue(':senha', $novaSenha, PDO::PARAM_STR);
        return $stmt->execute();
    }

    /**
     * Verificar se email já existe
     */
    public function emailExiste(string $email, ?int $idExcluir = null): bool
    {
        if ($idExcluir !== null) {
            $sql = "SELECT COUNT(*) as count FROM usuario WHERE email = :email AND id_usuario != :id";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':email', $email, PDO::PARAM_STR);
            $stmt->bindValue(':id', $idExcluir, PDO::PARAM_INT);
        } else {
            $sql = "SELECT COUNT(*) as count FROM usuario WHERE email = :email";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':email', $email, PDO::PARAM_STR);
        }
        
        $stmt->execute();
        $resultado = $stmt->fetch();
        return $resultado['count'] > 0;
    }

    /**
     * Adicionar habilidade a um trabalhador
     */
    public function adicionarHabilidade(int $idUsuario, int $idHabilidade): bool
    {
        $sql = "INSERT INTO usuario_habilidade (id_usuario, id_habilidade) VALUES (:id_usuario, :id_habilidade)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
        $stmt->bindValue(':id_habilidade', $idHabilidade, PDO::PARAM_INT);
        
        try {
            return $stmt->execute();
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Remover habilidade de um trabalhador
     */
    public function removerHabilidade(int $idUsuario, int $idHabilidade): bool
    {
        $sql = "DELETE FROM usuario_habilidade WHERE id_usuario = :id_usuario AND id_habilidade = :id_habilidade";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
        $stmt->bindValue(':id_habilidade', $idHabilidade, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Buscar habilidades de um usuário
     */
    public function buscarHabilidades(int $idUsuario): array
    {
        $sql = "SELECT h.* FROM habilidade h 
                INNER JOIN usuario_habilidade uh ON h.id_habilidade = uh.id_habilidade 
                WHERE uh.id_usuario = :id_usuario";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
        $stmt->execute();

        return array_map(
            fn(array $linha) => Habilidade::arrayParaObjeto($linha),
            $stmt->fetchAll()
        );
    }

    /**
     * Listar todas as habilidades cadastradas
     */
    public function listarHabilidades(): array
    {
        $stmt = $this->conn->query("SELECT * FROM habilidade ORDER BY nome");

        return array_map(
            fn(array $linha) => Habilidade::arrayParaObjeto($linha),
            $stmt->fetchAll()
        );
    }

    /**
     * Limpar todas as habilidades de um usuário
     */
    public function limparHabilidades(int $idUsuario): bool
    {
        $sql = "DELETE FROM usuario_habilidade WHERE id_usuario = :id_usuario";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function buscarContratantePorVaga(int $idVaga): ?object
    {
        $sql = self::SELECT_USUARIO . "
                INNER JOIN vaga v ON u.id_usuario = v.id_contratante
                WHERE v.id_vaga = :id_vaga";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id_vaga', $idVaga, PDO::PARAM_INT);
        $stmt->execute();

        $resultado = $stmt->fetch();
        return $resultado ? Usuario::arrayParaObjeto($resultado) : null;
    }
}
