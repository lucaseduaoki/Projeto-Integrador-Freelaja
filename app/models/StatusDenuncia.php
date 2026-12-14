<?php

namespace app\models;

/** Situação da denúncia (RN 13: analisada pelo administrador). */
enum StatusDenuncia: string
{
    case PENDENTE = 'PENDENTE';
    case ANALISADA = 'ANALISADA';
}
