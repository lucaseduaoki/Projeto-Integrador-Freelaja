<?php

namespace app\models;

/** Tipo de pessoa: PF (CPF, trabalhador) ou PJ (CNPJ, contratante) (RN 01). */
enum TipoPessoa: string
{
    case PF = 'PF';
    case PJ = 'PJ';
}
