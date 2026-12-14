<?php
use app\models\StatusCandidatura;
use app\models\StatusVaga;
$tituloPagina = 'Candidatos da Vaga';

$vaga = $vaga ?? null;
$interessados = $interessados ?? [];

// Aceitar e registrar não comparecimento são do dono da vaga; o admin só consulta
$ehDono = isset($usuario, $vaga) && $usuario->getIdUsuario() === $vaga->getIdContratante();

// RN 10: com o limite de trabalhadores atingido, não há mais o que aceitar
$vagaCheia = $vaga && ($vaga->getTotalAceitos() ?? 0) >= ($vaga->getTrabalhadoresLimite() ?? 0);

$tituloVaga = $vaga && method_exists($vaga, 'getTitulo')
    ? $vaga->getTitulo()
    : 'Vaga selecionada';

$voltarUrl = $vaga
    ? URL_BASE . '/vagas/visualizar?id=' . $vaga->getIdVaga()
    : URL_BASE . '/vagas';

include __DIR__ . '/../shared/header.php';
include __DIR__ . '/../shared/navbar.php';
?>

<main class="flex-1">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        <div class="mb-8">

            <a href="<?= htmlspecialchars($voltarUrl) ?>"
               class="text-blue-600 hover:text-blue-700 font-medium text-sm mb-4 inline-block">
                ← Voltar para vaga
            </a>

            <div class="flex justify-between items-center">

                <div>
                    <h1 class="text-3xl font-bold text-gray-900">
                        Interessados na vaga:
                    </h1>

                    <p class="text-xl text-gray-700 mt-1">
                        <?= htmlspecialchars($tituloVaga) ?>
                    </p>
                </div>

                <div class="flex gap-4 items-center">
                    <div class="flex flex-col gap-1">
                        <span class="text-sm font-medium text-gray-700">
                            Trabalhadores aceitos: <?= $vaga->getTotalAceitos() ?? 0 ?> / <?= $vaga->getTrabalhadoresLimite() ?? 0 ?>
                        </span>
                        <div class="bg-gray-200 rounded-full h-2 w-48">
                            <div
                                class="bg-green-600 h-2 rounded-full"
                                style="width: <?php
                                    $aceitos = $vaga->getTotalAceitos() ?? 0;
                                    $limite = $vaga->getTrabalhadoresLimite() ?? 1;
                                    echo min(100, ($aceitos / $limite) * 100);
                                ?>%">
                            </div>
                        </div>
                    </div>

                    <?php if($ehDono): ?>
                        <?php $aceitos = $vaga->getTotalAceitos() ?? 0; $limite = $vaga->getTrabalhadoresLimite() ?? 0; ?>
                        <?php if($vaga->getStatus() === StatusVaga::ENCERRADA): ?>
                            <button disabled class="px-4 py-2 bg-gray-300 text-gray-500 rounded cursor-not-allowed text-sm">
                                Vaga encerrada
                            </button>
                        <?php else: ?>
                            <form method="POST" action="<?= URL_BASE ?>/vagas/encerrar" style="display: inline;">
                                <input type="hidden" name="id" value="<?= $vaga->getIdVaga() ?>">
                                <button type="submit" class="px-4 py-2 <?php if($aceitos < $limite): ?>bg-gray-300 text-gray-500 cursor-not-allowed<?php else: ?>bg-black text-white hover:bg-gray-800<?php endif; ?> rounded text-sm" <?php if($aceitos < $limite): ?>disabled<?php endif; ?>>
                                    Encerrar vaga
                                </button>
                            </form>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

            </div>

        </div>


        <?php if(empty($interessados)): ?>

            <div class="text-center py-16 bg-white rounded-md border border-gray-100">

                <p class="text-gray-500 text-lg">
                    Nenhum trabalhador demonstrou interesse ainda.
                </p>

            </div>


        <?php else: ?>


            <div class="bg-white rounded-md border border-gray-100 overflow-hidden">

                <table class="w-full">

                    <thead class="bg-gray-50 border-b">

                        <tr>

                            <th class="px-6 py-3 text-left">
                                Trabalhador
                            </th>

                            <th class="px-6 py-3 text-left">
                                Contato
                            </th>

                            <th class="px-6 py-3 text-left">
                                Data
                            </th>

                            <th class="px-6 py-3 text-left">
                                Status
                            </th>

                            <th class="px-6 py-3 text-left">
                                Ações
                            </th>

                        </tr>

                    </thead>


                    <tbody class="divide-y">


                    <?php foreach($interessados as $interesse): ?>


                        <?php

                        $status = $interesse->getStatus();
                        $trabalhador = ($trabalhadores ?? [])[$interesse->getIdTrabalhador()] ?? null;

                        $statusClass = match($status){

                            StatusCandidatura::ACEITO
                                => 'bg-green-100 text-green-800',

                            default
                                => 'bg-yellow-100 text-yellow-800'
                        };

                        // Vaga cheia: quem ficou pendente é exibido como "Negado" e sem contato
                        $negado = $status === StatusCandidatura::PENDENTE && $vagaCheia;

                        if ($negado) {
                            $statusClass = 'bg-red-100 text-red-800';
                        }

                        ?>


                        <tr>


                            <td class="px-6 py-4">

                                <div class="flex items-center gap-3">


                                    <div class="w-10 h-10 rounded-full bg-blue-600 text-white flex items-center justify-center font-bold">

                                        <?= htmlspecialchars(strtoupper(mb_substr($trabalhador?->getNome() ?? '?', 0, 1)), ENT_QUOTES, 'UTF-8') ?>

                                    </div>


                                    <div>

                                        <p class="font-semibold text-gray-900">

                                            <?= htmlspecialchars($trabalhador?->getNome() ?? 'Trabalhador #' . $interesse->getIdTrabalhador(), ENT_QUOTES, 'UTF-8') ?>

                                        </p>


                                        <a
                                            href="<?= URL_BASE ?>/candidatura/candidato?id=<?= $interesse->getIdCandidatura() ?>"
                                            class="text-sm text-blue-600 hover:text-blue-800">

                                            Ver perfil

                                        </a>

                                    </div>


                                </div>


                            </td>

                            <td class="px-6 py-4 text-gray-600">
                                <?php
                                // WhatsApp (wa.me): só dígitos, com o código do Brasil (55) na frente
                                $telefone = preg_replace('/\D/', '', (string)($trabalhador?->getTelefone() ?? ''));
                                if (strlen($telefone) === 10 || strlen($telefone) === 11) {
                                    $telefone = '55' . $telefone;
                                }
                                $telefoneValido = strlen($telefone) >= 12 && strlen($telefone) <= 13;

                                $nomeTrabalhador = $trabalhador?->getNome() ?? 'tudo bem';
                                $mensagemWpp = $status === StatusCandidatura::ACEITO
                                    ? "Olá, {$nomeTrabalhador}! Sua candidatura para a vaga \"{$tituloVaga}\" no FreelaJá foi aceita. Podemos combinar os detalhes?"
                                    : "Olá, {$nomeTrabalhador}! Vi sua candidatura para a vaga \"{$tituloVaga}\" no FreelaJá e gostaria de conversar com você.";
                                ?>
                                <?php if ($negado): ?>
                                    <span class="text-sm text-gray-400">—</span>
                                <?php elseif ($telefoneValido): ?>
                                    <a
                                        href="https://wa.me/<?= $telefone ?>?text=<?= rawurlencode($mensagemWpp) ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1 text-green-600 hover:text-green-800 font-medium text-sm">
                                        Chamar no WhatsApp
                                    </a>
                                <?php else: ?>
                                    <span class="text-sm text-gray-400">Sem contato</span>
                                <?php endif; ?>
                            </td>

                            <td class="px-6 py-4 text-gray-600">

                                <?= date(
                                    'd/m/Y H:i',
                                    strtotime($interesse->getDataCandidatura())
                                ) ?>


                            </td>



                            <td class="px-6 py-4">


                                <span class="px-2 py-1 rounded-full text-xs font-semibold <?= $statusClass ?>">

                                    <?= $negado ? 'Negado' : ucfirst(strtolower($status->value)) ?>

                                </span>


                            </td>



                            <td class="px-6 py-4">


                                <?php if($ehDono && $status === StatusCandidatura::PENDENTE && !$vagaCheia): ?>


                                    <form method="POST" action="<?= URL_BASE ?>/candidatura/aceitar">

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= $interesse->getIdCandidatura() ?>"
                                        >


                                        <button
                                            class="text-green-600 hover:text-green-800 font-medium">

                                            Aceitar

                                        </button>


                                    </form>


                                <?php endif; ?>

                                <?php if($ehDono && $status === StatusCandidatura::ACEITO): ?>

                                    <a
                                        href="<?= URL_BASE ?>/denuncia/nao-comparecimento?id=<?= $interesse->getIdCandidatura() ?>"
                                        class="text-red-600 hover:text-red-800 font-medium text-sm">

                                        Registrar não comparecimento

                                    </a>

                                <?php endif; ?>

                                <?php if($ehDono): ?>

                                    <a
                                        href="<?= URL_BASE ?>/denuncia/criar?id=<?= $interesse->getIdTrabalhador() ?>"
                                        class="block mt-1 text-red-600 hover:text-red-800 font-medium text-sm">

                                        Denunciar

                                    </a>

                                <?php endif; ?>


                            </td>



                        </tr>


                    <?php endforeach; ?>


                    </tbody>


                </table>


            </div>


        <?php endif; ?>


    </div>
</main>


<?php include __DIR__ . '/../shared/footer.php'; ?>