<?php
namespace Models;

use Database\Model;

class Especialidad extends Model
{
    protected string $table = 'especialidades';
    protected string $primaryKey = 'id';

    protected array $fillable = array (
  0 => 'nombre',
  1 => 'descripcion',
);
}
