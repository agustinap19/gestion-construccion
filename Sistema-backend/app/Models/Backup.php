<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Backup extends Model
{
    protected $table = 'backups';

    protected $fillable = [
        'estado', 'error', 'sha256', 'semana_programada', 'iniciado_at', 'finalizado_at',
        'nombre_archivo',
        'ruta',
        'tamanio_bytes',
        'tipo',
        'generado_por_id',
    ];

    protected $casts = [
        'tamanio_bytes' => 'integer',
        'iniciado_at' => 'datetime', 'finalizado_at' => 'datetime',
    ];

    // ── Relaciones ─────────────────────────────────────────────────────────

    public function generadoPor()
    {
        return $this->belongsTo(User::class, 'generado_por_id');
    }

    // ── Accessors ──────────────────────────────────────────────────────────

    public function getTamanioFormateadoAttribute(): string
    {
        $bytes = $this->tamanio_bytes;
        if ($bytes >= 1_073_741_824) {
            return round($bytes / 1_073_741_824, 2) . ' GB';
        }
        if ($bytes >= 1_048_576) {
            return round($bytes / 1_048_576, 2) . ' MB';
        }
        if ($bytes >= 1_024) {
            return round($bytes / 1_024, 2) . ' KB';
        }
        return $bytes . ' B';
    }

    public function getExisteAttribute(): bool
    {
        try { return is_file(app(\App\Services\BackupService::class)->ruta($this)); }
        catch (\RuntimeException $e) { return false; }
    }
}
