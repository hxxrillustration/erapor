<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReportTemplate extends Model
{
    protected $fillable = ['name', 'jenjang', 'level', 'sections', 'is_active'];

    protected $casts = ['sections' => 'array', 'is_active' => 'boolean'];

    public const DEFAULT_SECTIONS = [
        'sikap' => true,
        'pengetahuan' => true,
        'keterampilan' => true,
        'ekstrakurikuler' => true,
        'prestasi' => true,
        'ketidakhadiran' => true,
        'catatan' => true,
        'tanggapan' => true,
        'pengesahan' => true,
    ];

    public function sectionsOr(): array
    {
        return array_merge(self::DEFAULT_SECTIONS, $this->sections ?? []);
    }

    public static function forLevel(int $level, string $jenjang): ?self
    {
        return static::where('is_active', true)
            ->where('level', $level)
            ->first()
            ?? static::where('is_active', true)
                ->whereNull('level')->whereIn('jenjang', [$jenjang, 'ALL'])->first()
            ?? static::where('is_active', true)->where('jenjang', 'ALL')->first()
            ?? static::first();
    }
}
