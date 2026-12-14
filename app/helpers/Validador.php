<?php 

namespace app\helpers;

use app\models\TipoPessoa;

class Validador {

    private array $erros = [];

    public function obrigatorio(string $campo, mixed $valor, ?string $mensagem = null) {

        //! = = 
        if (empty($valor) && $valor !== '0') {
            $this->erros[$campo] = $mensagem ?? "O campo {$campo} é obrigatório";
        }

        return $this;

    }

    public function tamanhoMinMax(string $campo, ?string $valor, int $min, int $max, ?string $mensagem = null) {

        if ($valor === null) {
            return $this;
        }

        $tamanho = mb_strlen(trim($valor));
        if ($tamanho < $min || $tamanho > $max) {
            $this->erros[$campo] = $mensagem ?? "O campo {$campo} deve ter entre {$min} e {$max} caracteres";
        }

        return $this;

    }

    public function tamanhoMax(string $campo, ?string $valor, int $max, ?string $mensagem = null) {

        if ($valor === null) {
            return $this;
        }

        $tamanho = mb_strlen(trim($valor));
        if ($tamanho > $max) {
            $this->erros[$campo] = $mensagem ?? "O campo {$campo} deve ter no maximo {$max} caracteres";
        }

        return $this;

    }

    public function dataValida(string $campo, ?string $valor, bool $naoFuturo = false, ?string $mensagem = null) {

        if ($valor === null || $valor === '') {
            return $this;
        }

        $data = \DateTime::createFromFormat('Y-m-d', $valor);
        $erros = \DateTime::getLastErrors();
        $warningCount = is_array($erros) ? $erros['warning_count'] : 0;
        $errorCount = is_array($erros) ? $erros['error_count'] : 0;

        if (!$data || $warningCount > 0 || $errorCount > 0 || $data->format('Y-m-d') !== $valor) {
            $this->erros[$campo] = $mensagem ?? "O campo {$campo} deve ser uma data valida";
            return $this;
        }

        if ($naoFuturo) {
            $hoje = new \DateTime('today');
            if ($data > $hoje) {
                $this->erros[$campo] = $mensagem ?? "O campo {$campo} nao pode ser uma data futura";
            }
        }

        return $this;

    }

    public function emLista(string $campo, ?string $valor, array $lista, ?string $mensagem = null) {

        if ($valor === null || $valor === '') {
            return $this;
        }

        if (!in_array($valor, $lista, true)) {
            $this->erros[$campo] = $mensagem ?? "O campo {$campo} possui um valor invalido";
        }

        return $this;

    }

    public function emailValido(string $campo, ?string $valor, ?string $mensagem = null) {

        if ($valor === null || $valor === '') {
            return $this;
        }

        if (!filter_var($valor, FILTER_VALIDATE_EMAIL)) {
            $this->erros[$campo] = $mensagem ?? "O campo {$campo} deve ser um e-mail valido";
        }

        return $this;

    }

    public function email(string $campo, string $valor, ?string $mensagem = null): self
    {
        return $this->emailValido($campo, $valor, $mensagem);
    }

    public function minimo(string $campo, string $valor, int $min, ?string $mensagem = null): self
    {
        if (mb_strlen(trim($valor)) < $min) {
            $this->erros[$campo] = $mensagem ?? "O campo {$campo} deve ter no mínimo {$min} caracteres";
        }
        return $this;
    }

    public function maximo(string $campo, string $valor, int $max, ?string $mensagem = null): self
    {
        if (mb_strlen(trim($valor)) > $max) {
            $this->erros[$campo] = $mensagem ?? "O campo {$campo} deve ter no máximo {$max} caracteres";
        }
        return $this;
    }

    /**
     * Documento coerente com o tipo de pessoa: CPF para PF, CNPJ para PJ.
     */
    public function documentoPorTipoPessoa(string $campo, ?string $valor, string $tipoPessoa): self
    {
        if ($valor === null || $valor === '') {
            return $this;
        }

        return $tipoPessoa === TipoPessoa::PJ->value
            ? $this->cnpj($campo, $valor, 'CNPJ inválido. Empresas devem informar um CNPJ válido (14 dígitos).')
            : $this->cpf($campo, $valor, 'CPF inválido. Pessoas físicas devem informar um CPF válido (11 dígitos).');
    }

    /**
     * Papéis escolhidos no cadastro. Mapeamento estrito e único: CNPJ (PJ) só pode ser
     * contratante; CPF (PF) só pode ser trabalhador. Não há acúmulo nem exceção.
     */
    public function papeis(string $campo, array $papeis, string $tipoPessoa): self
    {
        $validos = ['TRABALHADOR', 'CONTRATANTE'];

        if (empty($papeis)) {
            $this->erros[$campo] = 'Selecione ao menos um papel: trabalhador ou contratante.';
        } elseif (array_diff($papeis, $validos)) {
            $this->erros[$campo] = 'Papel inválido.';
        } elseif ($tipoPessoa === TipoPessoa::PJ->value && $papeis !== ['CONTRATANTE']) {
            $this->erros[$campo] = 'Empresas (CNPJ) só podem atuar como contratante.';
        } elseif ($tipoPessoa === TipoPessoa::PF->value && $papeis !== ['TRABALHADOR']) {
            $this->erros[$campo] = 'Pessoas físicas (CPF) só podem atuar como trabalhador.';
        }

        return $this;
    }

    /**
     * Registra um erro de regra de negócio já decidida pelo chamador.
     */
    public function erro(string $campo, string $mensagem): self
    {
        $this->erros[$campo] = $mensagem;
        return $this;
    }

    /**
     * Telefone brasileiro com DDD: 10 (fixo) ou 11 (celular) dígitos.
     */
    public function telefone(string $campo, ?string $valor, ?string $mensagem = null): self
    {
        if ($valor === null || $valor === '') {
            return $this;
        }

        $digitos = preg_replace('/\D/', '', $valor);

        if (!preg_match('/^\d{10,11}$/', $digitos)) {
            $this->erros[$campo] = $mensagem ?? 'Telefone inválido. Informe DDD e número, ex.: (46) 99999-0000.';
        }

        return $this;
    }

    /**
     * Data (aaaa-mm-dd) obrigatoriamente posterior a hoje (de amanhã em diante). $permitida é uma data
     * que continua aceita mesmo sem cumprir isso (ex.: a data já gravada numa vaga em edição, para não
     * travar a edição de outros campos).
     * Deve ser chamada depois de dataValida: valor em formato inválido é ignorado aqui.
     */
    public function dataNaoAnterior(string $campo, ?string $valor, ?string $mensagem = null, ?string $permitida = null): self
    {
        if ($valor === null || $valor === '' || isset($this->erros[$campo])) {
            return $this;
        }

        if ($valor === $permitida) {
            return $this;
        }

        if ($valor <= date('Y-m-d')) {
            $this->erros[$campo] = $mensagem ?? "O campo {$campo} deve ser uma data a partir de amanhã";
        }

        return $this;
    }

    /**
     * Valor monetário: dígitos com até 2 casas decimais (ponto), maior que zero e dentro de
     * DECIMAL(10,2). Recusa notação científica (1e3), hexadecimal, sinais e separador de milhar,
     * que o cast (float) aceitaria ou converteria em silêncio.
     * Espera o valor já sem espaços e com o ponto como separador decimal.
     */
    public function monetario(string $campo, ?string $valor, ?string $mensagem = null): self
    {
        if ($valor === null || $valor === '') {
            return $this;
        }

        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $valor)) {
            $this->erros[$campo] = $mensagem ?? 'Informe um valor numérico válido, ex.: 150 ou 150,50.';
        } elseif ((float)$valor <= 0) {
            $this->erros[$campo] = 'A remuneração deve ser maior que zero.';
        }

        return $this;
    }

    public function horaValida(string $campo, ?string $valor, ?string $mensagem = null): self
    {
        if ($valor === null || $valor === '') {
            return $this;
        }

        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $valor)) {
            $this->erros[$campo] = $mensagem ?? "O campo {$campo} deve estar no formato hh:mm";
        }

        return $this;
    }

    public function numerico(string $campo, mixed $valor, ?string $mensagem = null): self
    {
        if ($valor === null || $valor === '') {
            return $this;
        }

        if (!is_numeric($valor)) {
            $this->erros[$campo] = $mensagem ?? "O campo {$campo} deve ser numérico";
        }
        return $this;
    }
    
    public function cpf(string $campo, string $valor, ?string $mensagem = null): self
    {
        if ($valor === null || $valor === '') {
            return $this;
        }

        // Remove caracteres não numéricos
        $cpf = preg_replace('/\D/', '', $valor);

        // Valida tamanho
        if (strlen($cpf) !== 11) {
            $this->erros[$campo] = $mensagem ?? "CPF inválido";
            return $this;
        }

        // Valida sequências repetidas
        if (preg_match('/^(\d)\1{10}$/', $cpf)) {
            $this->erros[$campo] = $mensagem ?? "CPF inválido";
            return $this;
        }

        // Calcula primeiro dígito verificador
        $soma = 0;
        for ($i = 0; $i < 9; $i++) {
            $soma += (int)$cpf[$i] * (10 - $i);
        }
        $resto = $soma % 11;
        $digito1 = $resto < 2 ? 0 : 11 - $resto;

        // Calcula segundo dígito verificador
        $soma = 0;
        for ($i = 0; $i < 10; $i++) {
            $soma += (int)$cpf[$i] * (11 - $i);
        }
        $resto = $soma % 11;
        $digito2 = $resto < 2 ? 0 : 11 - $resto;

        // Valida dígitos verificadores
        if ((int)$cpf[9] !== $digito1 || (int)$cpf[10] !== $digito2) {
            $this->erros[$campo] = $mensagem ?? "CPF inválido";
            return $this;
        }

        return $this;
    }

    public function cnpj(string $campo, string $valor, ?string $mensagem = null): self
    {
        if ($valor === null || $valor === '') {
            return $this;
        }

        // Remove caracteres não numéricos
        $cnpj = preg_replace('/\D/', '', $valor);

        // Valida tamanho
        if (strlen($cnpj) !== 14) {
            $this->erros[$campo] = $mensagem ?? "CNPJ inválido";
            return $this;
        }

        // Valida sequências repetidas
        if (preg_match('/^(\d)\1{13}$/', $cnpj)) {
            $this->erros[$campo] = $mensagem ?? "CNPJ inválido";
            return $this;
        }

        // Calcula primeiro dígito verificador
        $soma = 0;
        $multiplicador = 5;
        for ($i = 0; $i < 12; $i++) {
            $soma += (int)$cnpj[$i] * $multiplicador;
            $multiplicador = $multiplicador === 2 ? 9 : $multiplicador - 1;
        }
        $resto = $soma % 11;
        $digito1 = $resto < 2 ? 0 : 11 - $resto;

        // Calcula segundo dígito verificador
        $soma = 0;
        $multiplicador = 6;
        for ($i = 0; $i < 13; $i++) {
            $soma += (int)$cnpj[$i] * $multiplicador;
            $multiplicador = $multiplicador === 2 ? 9 : $multiplicador - 1;
        }
        $resto = $soma % 11;
        $digito2 = $resto < 2 ? 0 : 11 - $resto;

        // Valida dígitos verificadores
        if ((int)$cnpj[12] !== $digito1 || (int)$cnpj[13] !== $digito2) {
            $this->erros[$campo] = $mensagem ?? "CNPJ inválido";
            return $this;
        }

        return $this;
    }

    public function temErros() : bool {

        return !empty($this->erros);

    }

    public function getErros(){
        return $this->erros;
    }

}