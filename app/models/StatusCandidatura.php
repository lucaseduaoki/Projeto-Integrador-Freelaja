<?php

namespace app\models;

/** Situação da candidatura (RN 10: aceita pelo contratante). */
enum StatusCandidatura: string
{
    case PENDENTE = 'PENDENTE';
    case ACEITO = 'ACEITO';
}
