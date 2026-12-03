<?php

namespace App\Models;

/**
 * Compatibilidad con código anterior que autenticaba sucursales.
 * La tabla del ERP ahora se llama "branches".
 */
class CompanyBranch extends Branch
{
    protected $table = 'branches';
}