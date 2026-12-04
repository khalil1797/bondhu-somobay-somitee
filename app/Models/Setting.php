<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'group',
        'key',
        'value',
        'is_encrypted',
        'type',
        'label',
    ];

    protected function casts(): array
    {
        return [
            'is_encrypted' => 'boolean',
        ];
    }

    public function getDecryptedValue(): mixed
    {
        if ($this->value === null || $this->value === '') {
            return null;
        }

        if ($this->is_encrypted) {
            try {
                return Crypt::decryptString($this->value);
            } catch (\Throwable) {
                return $this->value;
            }
        }

        return $this->value;
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        try {
            $setting = static::query()->where('key', $key)->first();
        } catch (\Throwable) {
            return $default;
        }

        if (! $setting) {
            return $default;
        }

        $val = $setting->getDecryptedValue();

        return ($val === null || $val === '') ? $default : $val;
    }

    public static function setValue(string $key, mixed $value, array $attributes = []): self
    {
        $existing = static::query()->where('key', $key)->first();
        $isEncrypted = $attributes['is_encrypted'] ?? ($existing?->is_encrypted ?? false);

        $stored = $value;
        if ($isEncrypted && $value !== null && $value !== '') {
            $stored = Crypt::encryptString((string) $value);
        }

        return static::query()->updateOrCreate(
            ['key' => $key],
            array_merge([
                'group' => $existing?->group ?? 'general',
                'type' => $existing?->type ?? 'string',
                'label' => $existing?->label ?? $key,
                'is_encrypted' => $isEncrypted,
            ], $attributes, ['value' => $stored])
        );
    }
}
