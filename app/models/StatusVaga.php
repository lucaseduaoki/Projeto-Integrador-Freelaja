<?php

namespace app\models;

/** Situação da vaga (RN 05: encerrada pelo contratante ao atingir o limite de aceitos). */
enum StatusVaga: string
{
    case ATIVA = 'ATIVA';
    case ENCERRADA = 'ENCERRADA';
}
