<?php

namespace app\controllers;

use app\core\Controller;
use app\models\TipoPessoa;
use app\services\AutenticacaoService;
use app\services\UsuarioService;
use app\helpers\Validador;
use app\models\Usuario;

class AutenticacaoController extends Controller
{
    private ?AutenticacaoService $autenticacaoService = null;
    private ?UsuarioService $usuarioService = null;

    public function __construct()
    {
    }

    private function autenticacaoService(): AutenticacaoService
    {
        if ($this->autenticacaoService === null) {
            $this->autenticacaoService = new AutenticacaoService();
        }

        return $this->autenticacaoService;
    }

    private function usuarioService(): UsuarioService
    {
        if ($this->usuarioService === null) {
            $this->usuarioService = new UsuarioService();
        }

        return $this->usuarioService;
    }

    /**
     * Exibir página de login
     */
    public function exibirLogin(): void
    {
        // Já logado? Não faz sentido mostrar o login de novo
        if (isset($_SESSION['usuario_logado']) && $_SESSION['usuario_logado'] instanceof Usuario) {
            $this->redirect(URL_BASE . '/vagas');
            return;
        }
        $erros = [];

        if (($_GET['motivo'] ?? '') === 'conta_inativa') {
            $erros['geral'] = 'Sua conta está desativada ou foi bloqueada. Entre em contato com o suporte.';
        }

        $this->view('autenticacao/login', [
            'erros' => $erros,
        ]);
    }

    /**
     * Processar login
     */
    public function logar(): void
    {
        error_log('[LOGIN] Iniciando processamento');
        error_log('[LOGIN] Method=' . ($_SERVER['REQUEST_METHOD'] ?? 'UNKNOWN') . ' URI=' . ($_SERVER['REQUEST_URI'] ?? 'UNKNOWN'));


        // Sanitizar entrada
        $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
        $senha = $_POST['senha'] ?? '';

        error_log('[LOGIN] Email recebido=' . ($email ?? 'NULL'));
        error_log('[LOGIN] Tamanho da senha=' . strlen($senha));

        // Validar
        $validador = new Validador();
        $validador->obrigatorio('email', $email)
                  ->email('email', $email)
                  ->obrigatorio('senha', $senha);

        if ($validador->temErros()) {
            error_log('[LOGIN] Erros de validação=' . json_encode($validador->getErros(), JSON_UNESCAPED_UNICODE));
            $this->view('autenticacao/login', [
                'erros' => $validador->getErros(),
            ]);
            return;
        }

        try {
            error_log('[LOGIN] Chamando AutenticacaoService::logar');
            $usuario = $this->autenticacaoService()->logar($email, $senha);
            error_log('[LOGIN] Login realizado com sucesso para usuario=' . $usuario->getEmail());
            
            // Redirecionar para dashboard ou página inicial
            $this->redirect(URL_BASE . '/vagas');
        } catch (\Exception $e) {
            error_log('[LOGIN] Falha no login: ' . $e->getMessage());
            $this->view('autenticacao/login', [
                'erros' => ['geral' => $this->mensagemAmigavel($e, 'Não foi possível concluir agora. Tente novamente em instantes.')],
            ]);
        }
    }

    /**
     * Exibir página de cadastro
     */
    public function exibirCadastro(): void
    {
        if (isset($_SESSION['usuario_logado']) && $_SESSION['usuario_logado'] instanceof Usuario) {
            $this->redirect(URL_BASE . '/vagas');
            return;
        }

        $this->view('autenticacao/cadastro', [
        ]);
    }

    /**
     * Processar cadastro
     */
    public function cadastrar(): void
    {

        // Sanitizar entrada
        $nome = htmlspecialchars(trim($_POST['nome'] ?? ''), ENT_QUOTES, 'UTF-8');
        $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
        $senha = $_POST['senha'] ?? '';
        $confirmaSenha = $_POST['confirma_senha'] ?? '';
        $tipoPessoa = trim($_POST['tipo_pessoa'] ?? '');
        // Papel é definido pelo tipo de pessoa, sem escolha livre: CNPJ (PJ) é sempre
        // contratante, CPF (PF) é sempre trabalhador.
        $papeis = $tipoPessoa === TipoPessoa::PJ->value ? ['CONTRATANTE'] : ['TRABALHADOR'];
        $documento = htmlspecialchars(trim($_POST['documento'] ?? ''), ENT_QUOTES, 'UTF-8');
        $telefone = htmlspecialchars(trim($_POST['telefone'] ?? ''), ENT_QUOTES, 'UTF-8');
        $bairro = htmlspecialchars(trim($_POST['bairro'] ?? ''), ENT_QUOTES, 'UTF-8');

        // Validar
        $validador = new Validador();
        $validador->obrigatorio('nome', $nome)
                  ->minimo('nome', $nome, 3)
                  ->obrigatorio('email', $email)
                  ->email('email', $email)
                  ->obrigatorio('senha', $senha)
                  ->minimo('senha', $senha, 8)
                  ->obrigatorio('confirma_senha', $confirmaSenha)
                  ->obrigatorio('tipo_pessoa', $tipoPessoa, 'Informe se você é pessoa física ou empresa.')
                  ->emLista('tipo_pessoa', $tipoPessoa, array_column(TipoPessoa::cases(), 'value'), 'Tipo de pessoa inválido.');

        // RN 03 – Dados obrigatórios de perfil: telefone, localização (bairro) e documento
        $validador->obrigatorio('telefone', $telefone, 'Informe o telefone.')
                  ->telefone('telefone', $telefone)
                  ->obrigatorio('bairro', $bairro, 'Informe o bairro.')
                  ->obrigatorio('documento', $documento, $tipoPessoa === TipoPessoa::PJ->value ? 'Informe o CNPJ da empresa.' : 'Informe o CPF.');

        if ($bairro !== '') {
            $validador->tamanhoMinMax('bairro', $bairro, 2, 100, 'O bairro deve ter de 2 a 100 caracteres.');
        }

        // Documento coerente com o tipo de pessoa (CPF para PF, CNPJ para PJ)
        $validador->papeis('papeis', $papeis, $tipoPessoa);
        $validador->documentoPorTipoPessoa('documento', $documento, $tipoPessoa);
        $documento = preg_replace('/\D/', '', $documento);

        if ($validador->temErros()) {
            $this->view('autenticacao/cadastro', [
                'erros' => $validador->getErros(),
                'nome' => $nome,
                'email' => $email,
                'papeis' => $papeis,
                'tipo_pessoa' => $tipoPessoa
            ]);
            return;
        }

        try {
            // Registrar novo usuário
            $usuario = $this->usuarioService()->registrar(
                $nome,
                $email,
                $senha,
                in_array('TRABALHADOR', $papeis, true),
                in_array('CONTRATANTE', $papeis, true),
                $telefone ?: null,
                $documento ?: null,
                TipoPessoa::from($tipoPessoa),
                $bairro
            );

            // Logar automaticamente após cadastro
            $this->autenticacaoService()->logar($email, $senha);

            // Redirecionar para completar perfil
            $this->redirect(URL_BASE . '/perfil');
        } catch (\Exception $e) {
            $this->view('autenticacao/cadastro', [
                'erros' => ['geral' => $this->mensagemAmigavel($e, 'Não foi possível concluir agora. Tente novamente em instantes.')],
                'nome' => $nome,
                'email' => $email,
                'papeis' => $papeis,
                'tipo_pessoa' => $tipoPessoa
            ]);
        }
    }

    /**
     * Fazer logout
     */
    public function logout(): void
    {
        $this->autenticacaoService()?->logout();
        $this->redirect(URL_BASE . '/login');
    }
}
