<?php

namespace app\repositories;

use app\database\ConnectionFactory;
use app\models\StatusCandidatura;
use app\models\StatusVaga;
use app\models\Vaga;
use app\models\VisibilidadeVaga;
use PDO;

class VagaRepository
{
    private PDO $conn;

    public function __construct()
    {
        $this->conn = ConnectionFactory::getConnection();
    }

    /**
     * Converte um registro do banco em objeto Vaga.
     */
    private function mapear(array $row): Vaga
    {
return new Vaga(
            (int)$row['id_vaga'],
            (int)$row['id_contratante'],
            (int)$row['id_categoria'],
            $row['titulo'],
            $row['descricao'],
            $row['localizacao'],
            $row['remuneracao'] !== null ? (float)$row['remuneracao'] : null,
            $row['data_limite'],
            $row['trabalhadores_limite'] !== null ? (int)$row['trabalhadores_limite'] : null,
            StatusVaga::from($row['status']),
            isset($row['total_aceitos']) ? (int)$row['total_aceitos'] : 0,
            isset($row['horario']) ? substr($row['horario'], 0, 5) : null,
            $row['duracao'] ?? null,
            $row['observacoes'] ?? null,
            $row['data_servico'] ?? null,
            VisibilidadeVaga::from($row['visibilidade'] ?? VisibilidadeVaga::VISIVEL->value),
            $row['bairro'] ?? null,
            $row['data_publicacao'] ?? null,
            (bool)($row['is_user_active'] ?? true),
            $row['excluida_em'] ?? null
        );
    }

    public function buscarPorId(int $id): ?Vaga
    {
        $sql = "
            SELECT
                v.*,
                COUNT(i.id_candidatura) AS total_aceitos
            FROM vaga v
            LEFT JOIN candidatura i
                ON i.id_vaga = v.id_vaga
            AND i.status = '" . StatusCandidatura::ACEITO->value . "'
            WHERE v.id_vaga = :id
              AND v.excluida_em IS NULL
            GROUP BY v.id_vaga
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->mapear($row) : null;
    }

    /**
     * Buscar várias vagas de uma vez (evita N+1 ao listar itens que referenciam vagas).
     * Retorna indexado por id_vaga.
     */
    public function buscarPorIds(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));

        if (empty($ids)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = "
            SELECT v.*, COUNT(i.id_candidatura) AS total_aceitos
            FROM vaga v
            LEFT JOIN candidatura i
                ON i.id_vaga = v.id_vaga
                AND i.status = '" . StatusCandidatura::ACEITO->value . "'
            WHERE v.id_vaga IN ($placeholders)
              AND v.excluida_em IS NULL
            GROUP BY v.id_vaga
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($ids);

        $resultado = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $resultado[(int)$row['id_vaga']] = $this->mapear($row);
        }

        return $resultado;
    }

    /**
     * RN 06: lista só vagas ativas, visíveis, não excluídas, dentro do prazo e com aceitos < limite.
     */
    public function listar(int $limit = 50, int $offset = 0): array
    {
        $sql = "
            SELECT v.*, COUNT(i.id_candidatura) AS total_aceitos
            FROM vaga v
            LEFT JOIN candidatura i
                ON i.id_vaga = v.id_vaga
                AND i.status = '" . StatusCandidatura::ACEITO->value . "'
            WHERE v.status = '" . StatusVaga::ATIVA->value . "'
              AND v.is_user_active = 1
              AND v.visibilidade = '" . VisibilidadeVaga::VISIVEL->value . "'
              AND v.excluida_em IS NULL
              AND (v.data_limite IS NULL OR v.data_limite >= CURDATE())
            GROUP BY v.id_vaga
            HAVING v.trabalhadores_limite > COUNT(i.id_candidatura)
            ORDER BY v.data_publicacao DESC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $resultado = [];

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $resultado[] = $this->mapear($row);
        }

        return $resultado;
    }

    public function listarPorContratante(int $idContratante): array
    {
        $sql = "
            SELECT
                v.*,
                COUNT(i.id_candidatura) AS total_aceitos
            FROM vaga v
            LEFT JOIN candidatura i
                ON i.id_vaga = v.id_vaga
               AND i.status = '" . StatusCandidatura::ACEITO->value . "'
            WHERE v.id_contratante = :id
              AND v.excluida_em IS NULL
            GROUP BY v.id_vaga
            ORDER BY v.data_publicacao DESC
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $idContratante, PDO::PARAM_INT);
        $stmt->execute();

        $resultado = [];

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $resultado[] = $this->mapear($row);
        }

        return $resultado;
    }

    /**
     * RN 06: Mostra só vagas ativas, visíveis, não excluídas, dentro do prazo e com aceitos < limite.
     */
    public function buscar(array $filtros = []): array
    {
        $sql = "
            SELECT v.*, COUNT(i.id_candidatura) AS total_aceitos
            FROM vaga v
            LEFT JOIN candidatura i ON i.id_vaga = v.id_vaga AND i.status = '" . StatusCandidatura::ACEITO->value . "'
            WHERE v.status = '" . StatusVaga::ATIVA->value . "'
              AND v.is_user_active = 1
              AND v.visibilidade = '" . VisibilidadeVaga::VISIVEL->value . "'
              AND v.excluida_em IS NULL
              AND (v.data_limite IS NULL OR v.data_limite >= CURDATE())
        ";

        $params = [];

        if (($filtros['titulo'] ?? '') !== '') {
            $sql .= " AND (titulo LIKE :titulo OR descricao LIKE :titulo)";
            $params['titulo'] = "%{$filtros['titulo']}%";
        }

        if (($filtros['localizacao'] ?? '') !== '') {
            $sql .= " AND localizacao LIKE :localizacao";
            $params['localizacao'] = "%{$filtros['localizacao']}%";
        }

        if (($filtros['data_from'] ?? '') !== '') {
            $sql .= " AND data_servico >= :data_from";
            $params['data_from'] = $filtros['data_from'];
        }

        if (isset($filtros['remuneracao_min'])) {
            $sql .= " AND remuneracao >= :remuneracao_min";
            $params['remuneracao_min'] = $filtros['remuneracao_min'];
        }

        if (($filtros['categoria'] ?? '') !== '') {
            $sql .= " AND v.id_categoria = :categoria";
            $params['categoria'] = $filtros['categoria'];
        }

        $ordem = match ($filtros['ordenar'] ?? 'recentes') {
            'maior_salario' => 'v.remuneracao DESC',
            'menor_salario' => 'v.remuneracao ASC',
            default => 'v.data_publicacao DESC'
        };

        $sql .= " GROUP BY v.id_vaga HAVING v.trabalhadores_limite > COUNT(i.id_candidatura) ORDER BY {$ordem}";

        $stmt = $this->conn->prepare($sql);

        foreach ($params as $nome => $valor) {
            $stmt->bindValue(":$nome", $valor);
        }

        $stmt->execute();

        $resultado = [];

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $resultado[] = $this->mapear($row);
        }

        return $resultado;
    }

    public function criar(Vaga $vaga): int
    {
        $sql = "
            INSERT INTO vaga
            (
                id_contratante,
                id_categoria,
                titulo,
                descricao,
                localizacao,
                bairro,
                remuneracao,
                data_limite,
                data_servico,
                horario,
                duracao,
                observacoes,
                trabalhadores_limite,
                status
            )
            VALUES
            (
                :id_contratante,
                :id_categoria,
                :titulo,
                :descricao,
                :localizacao,
                :bairro,
                :remuneracao,
                :data_limite,
                :data_servico,
                :horario,
                :duracao,
                :observacoes,
                :trabalhadores_limite,
                :status
            )
        ";

        $stmt = $this->conn->prepare($sql);

        $stmt->bindValue(':id_contratante', $vaga->getIdContratante(), PDO::PARAM_INT);
        $stmt->bindValue(':id_categoria', $vaga->getIdCategoria(), PDO::PARAM_INT);
        $stmt->bindValue(':titulo', $vaga->getTitulo());
        $stmt->bindValue(':descricao', $vaga->getDescricao());
        $stmt->bindValue(':localizacao', $vaga->getLocalizacao());
        $stmt->bindValue(':bairro', $vaga->getBairro());
        $stmt->bindValue(':remuneracao', $vaga->getRemuneracao());
        $stmt->bindValue(':data_limite', $vaga->getDataLimite());
        $stmt->bindValue(':data_servico', $vaga->getDataServico());
        $stmt->bindValue(':horario', $vaga->getHorario());
        $stmt->bindValue(':duracao', $vaga->getDuracao());
        $stmt->bindValue(':observacoes', $vaga->getObservacoes());
        $stmt->bindValue(':trabalhadores_limite', $vaga->getTrabalhadoresLimite(), PDO::PARAM_INT);
        $stmt->bindValue(':status', $vaga->getStatus()->value);

        $stmt->execute();

        return (int)$this->conn->lastInsertId();
    }

    public function atualizar(Vaga $vaga): bool
    {
        $sql = "
            UPDATE vaga
            SET
                id_categoria = :id_categoria,
                titulo = :titulo,
                descricao = :descricao,
                localizacao = :localizacao,
                bairro = :bairro,
                remuneracao = :remuneracao,
                data_limite = :data_limite,
                data_servico = :data_servico,
                horario = :horario,
                duracao = :duracao,
                observacoes = :observacoes,
                trabalhadores_limite = :trabalhadores_limite
            WHERE id_vaga = :id
        ";

        $stmt = $this->conn->prepare($sql);

        $stmt->bindValue(':id', $vaga->getIdVaga(), PDO::PARAM_INT);
        $stmt->bindValue(':id_categoria', $vaga->getIdCategoria(), PDO::PARAM_INT);
        $stmt->bindValue(':titulo', $vaga->getTitulo());
        $stmt->bindValue(':descricao', $vaga->getDescricao());
        $stmt->bindValue(':localizacao', $vaga->getLocalizacao());
        $stmt->bindValue(':bairro', $vaga->getBairro());
        $stmt->bindValue(':remuneracao', $vaga->getRemuneracao());
        $stmt->bindValue(':data_limite', $vaga->getDataLimite());
        $stmt->bindValue(':data_servico', $vaga->getDataServico());
        $stmt->bindValue(':horario', $vaga->getHorario());
        $stmt->bindValue(':duracao', $vaga->getDuracao());
        $stmt->bindValue(':observacoes', $vaga->getObservacoes());
        $stmt->bindValue(':trabalhadores_limite', $vaga->getTrabalhadoresLimite(), PDO::PARAM_INT);

        return $stmt->execute();
    }

    /**
     * Exclusão lógica (RN 19 – Remoção de anúncio): a vaga some das telas, mas o registro e as candidaturas
     * ficam preservados no banco.
     */
    public function deletar(int $idVaga): bool
    {
        $stmt = $this->conn->prepare(
            "UPDATE vaga SET excluida_em = NOW() WHERE id_vaga = :id AND excluida_em IS NULL"
        );

        $stmt->bindValue(':id', $idVaga, PDO::PARAM_INT);

        return $stmt->execute();
    }

    /**
     * Aplica a decisão da moderação sobre o anúncio (VISIVEL ou REMOVIDA).
     */
    public function mudarVisibilidade(int $idVaga, VisibilidadeVaga $visibilidade): bool
    {
        $stmt = $this->conn->prepare(
            "UPDATE vaga SET visibilidade = :visibilidade WHERE id_vaga = :id"
        );

        $stmt->bindValue(':id', $idVaga, PDO::PARAM_INT);
        $stmt->bindValue(':visibilidade', $visibilidade->value);

        return $stmt->execute();
    }

    /**
     * A vaga já recebeu alguma candidatura (pendente ou aceita)?
     */
    public function possuiCandidaturas(int $idVaga): bool
    {
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*) FROM candidatura WHERE id_vaga = :id"
        );

        $stmt->bindValue(':id', $idVaga, PDO::PARAM_INT);
        $stmt->execute();

        return (int)$stmt->fetchColumn() > 0;
    }

    public function mudarStatus(int $idVaga, StatusVaga $status): bool
    {
        $stmt = $this->conn->prepare(
            "UPDATE vaga SET status = :status WHERE id_vaga = :id"
        );

        $stmt->bindValue(':id', $idVaga, PDO::PARAM_INT);
        $stmt->bindValue(':status', $status->value);

        return $stmt->execute();
    }


}