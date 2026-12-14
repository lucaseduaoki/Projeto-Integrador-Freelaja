<?php

namespace app\models;

/** Visibilidade da vaga (RN 19: removida pela moderação). */
enum VisibilidadeVaga: string
{
    case VISIVEL = 'VISIVEL';
    case REMOVIDA = 'REMOVIDA';
}
