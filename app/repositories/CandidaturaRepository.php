<?php

namespace app\repositories;

use app\database\ConnectionFactory;
use app\models\Candidatura;
use app\models\StatusCandidatura;
use PDO;

class CandidaturaRepository
{
    private PDO $conn;

    public function __construct()
    {
        $this->conn = ConnectionFactory::getConnection();
    }

    public function buscarPorId(int $id): ?Candidatura
    {
        $sql = "SELECT * FROM candidatura WHERE id_candidatura = :id";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

        return $resultado ? Candidatura::arrayParaObjeto($resultado) : null;
    }

    public function buscarPorVagaETrabalhador(int $idVaga, int $idTrabalhador): ?Candidatura
    {
        $sql = "SELECT *
                FROM candidatura
                WHERE id_vaga = :vaga
                AND id_trabalhador = :trabalhador";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':vaga', $idVaga, PDO::PARAM_INT);
        $stmt->bindValue(':trabalhador', $idTrabalhador, PDO::PARAM_INT);
        $stmt->execute();

        $resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($resultado)) {
            return Candidatura::arrayParaObjeto($resultado[0]);
        }

        return null;
    }

    public function listarContatosAceitos(int $idVaga): array
    {
        $sql = "
            SELECT
                u.nome,
                u.email,
                u.telefone
            FROM candidatura i
            INNER JOIN usuario u
                ON u.id_usuario = i.id_trabalhador
            WHERE i.id_vaga = :vaga
              AND i.status = '" . StatusCandidatura::ACEITO->value . "'
            ORDER BY u.nome
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':vaga', $idVaga, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * O trabalhador se candidatou a alguma vaga deste contratante?
     */
    public function existeCandidaturaEmVagaDoContratante(int $idTrabalhador, int $idContratante): bool
    {
        $sql = "SELECT COUNT(*)
                FROM candidatura c
                INNER JOIN vaga v ON v.id_vaga = c.id_vaga
                WHERE c.id_trabalhador = :trabalhador
                  AND v.id_contratante = :contratante";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':trabalhador', $idTrabalhador, PDO::PARAM_INT);
        $stmt->bindValue(':contratante', $idContratante, PDO::PARAM_INT);
        $stmt->execute();

        return (int)$stmt->fetchColumn() > 0;
    }

    public function criar(Candidatura $candidatura): int
    {
        $sql = "INSERT INTO candidatura (id_vaga, id_trabalhador, status, data_candidatura)
                VALUES (:vaga, :trabalhador, :status, :data)";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':vaga', $candidatura->getIdVaga(), PDO::PARAM_INT);
        $stmt->bindValue(':trabalhador', $candidatura->getIdTrabalhador(), PDO::PARAM_INT);
        $stmt->bindValue(':status', $candidatura->getStatus()->value, PDO::PARAM_STR);
        $stmt->bindValue(':data', $candidatura->getDataCandidatura(), PDO::PARAM_STR);
        $stmt->execute();

        $id = (int)$this->conn->lastInsertId();

        return $id;
    }

    public function listarPorVaga(int $idVaga): array
    {
        $sql = "SELECT *
                FROM candidatura
                WHERE id_vaga = :vaga
                ORDER BY data_candidatura ASC";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':vaga', $idVaga, PDO::PARAM_INT);
        $stmt->execute();

        $dados = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(
            fn($row) => Candidatura::arrayParaObjeto($row),
            $dados
        );
    }

    public function contarAceitos(int $idVaga): int
    {
        $sql = "SELECT COUNT(*) AS total
                FROM candidatura
                WHERE id_vaga = :vaga
                AND status = '" . StatusCandidatura::ACEITO->value . "'";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':vaga', $idVaga, PDO::PARAM_INT);
        $stmt->execute();

        return (int)$stmt->fetchColumn();
    }

    public function aceitar(int $idInteresse): bool
    {
        $sql = "UPDATE candidatura
                SET status = '" . StatusCandidatura::ACEITO->value . "'
                WHERE id_candidatura = :id";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $idInteresse, PDO::PARAM_INT);

        return $stmt->execute();
    }

    public function remover(int $idInteresse): bool
    {
        $sql = "DELETE
                FROM candidatura
                WHERE id_candidatura = :id";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $idInteresse, PDO::PARAM_INT);

        return $stmt->execute();
    }

    public function listarPorTrabalhador(int $idTrabalhador): array
    {
        $sql = "SELECT *
                FROM candidatura
                WHERE id_trabalhador = :trabalhador
                ORDER BY data_candidatura DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':trabalhador', $idTrabalhador, PDO::PARAM_INT);
        $stmt->execute();

        $dados = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(
            fn($row) => Candidatura::arrayParaObjeto($row),
            $dados
        );
    }
}