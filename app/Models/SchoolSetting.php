<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolSetting extends Model
{
    protected $fillable = [
        'name', 'address', 'phone', 'email', 'logo_path',
        'headmaster_name', 'headmaster_nip', 'city', 'kkm',
        'headmaster_name_sd', 'headmaster_name_smp', 'headmaster_nip_sd', 'headmaster_nip_smp',
        'predikat_rules', 'ranking_enabled',
    ];

    protected $casts = [
        'predikat_rules' => 'array',
        'ranking_enabled' => 'boolean',
    ];

    public static function current(): self
    {
        return static::first() ?? static::create([
            'name' => 'SMP PASUNDAN MEDAN',
            'address' => 'Jl. Pasundan No.98 Medan',
            'city' => 'Medan',
            'kkm' => 70,
            'predikat_rules' => [
                ['min' => 90, 'label' => 'A'],
                ['min' => 80, 'label' => 'B'],
                ['min' => 70, 'label' => 'C'],
                ['min' => 0, 'label' => 'D'],
            ],
            'ranking_enabled' => true,
        ]);
    }

    /** Nama kepala sekolah sesuai jenjang kelas (SD atau SMP). */
    public function headmasterFor(?string $jenjang): ?string
    {
        $name = strtoupper((string) $jenjang) === 'SD'
            ? $this->headmaster_name_sd
            : $this->headmaster_name_smp;

        return $name ?: $this->headmaster_name;
    }

    /** NIP kepala sekolah sesuai jenjang kelas (SD atau SMP). */
    public function headmasterNipFor(?string $jenjang): ?string
    {
        $nip = strtoupper((string) $jenjang) === 'SD'
            ? $this->headmaster_nip_sd
            : $this->headmaster_nip_smp;

        return $nip ?: $this->headmaster_nip;
    }

    /** Urutkan aturan predikat dari batas tertinggi. */
    public function rules(): array
    {
        $rules = $this->predikat_rules ?: [['min' => 90, 'label' => 'A'], ['min' => 80, 'label' => 'B'], ['min' => 70, 'label' => 'C'], ['min' => 0, 'label' => 'D']];
        usort($rules, fn ($a, $b) => $b['min'] <=> $a['min']);

        return $rules;
    }

    public function predikatFor(?float $score): ?string
    {
        if ($score === null) {
            return null;
        }
        foreach ($this->rules() as $rule) {
            if ($score >= (float) $rule['min']) {
                return $rule['label'];
            }
        }

        return null;
    }
}
