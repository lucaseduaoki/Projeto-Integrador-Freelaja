<?php

namespace app\models;

/** Ação tomada na moderação da denúncia (RN 13). */
enum AcaoModeracao: string
{
    case NENHUMA = 'NENHUMA';
    case BLOQUEIO = 'BLOQUEIO';
    case VAGA_REMOVIDA = 'VAGA_REMOVIDA';
}
