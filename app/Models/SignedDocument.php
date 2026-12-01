<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SignedDocument extends Model
{
    use HasFactory;

    public const CONFIRMATION_METHODS = [
        'authenticated_checkbox' => 'Отметка в кабинете',
        'password_and_checkbox' => 'Пароль и отметка согласия',
    ];

    protected $fillable = ['user_id', 'document_template_id', 'child_id', 'contract_id', 'subject_key', 'kind', 'title', 'version', 'snapshot', 'checksum', 'confirmation_method', 'ip_address', 'signed_at', 'expires_at'];

    protected function casts(): array
    {
        return ['snapshot' => 'encrypted:array', 'signed_at' => 'datetime', 'expires_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    #[Scope]
    protected function activeAt(Builder $query, CarbonInterface $date): Builder
    {
        return $query->whereNull('revoked_at')
            ->where(fn (Builder $expires) => $expires->whereNull('expires_at')->orWhere('expires_at', '>', $date));
    }

    public function athleteName(): string
    {
        return $this->snapshotName('athlete', $this->child ?? $this->user);
    }

    public function signerName(): string
    {
        return $this->snapshotName('signer', $this->user);
    }

    private function snapshotName(string $key, Child|User $fallback): string
    {
        $person = $this->snapshot[$key] ?? $fallback->only(['lastname', 'firstname', 'patronymic']);

        return implode(' ', array_filter([$person['lastname'] ?? null, $person['firstname'] ?? null, $person['patronymic'] ?? null]));
    }

    public function confirmationMethodLabel(): string
    {
        return self::CONFIRMATION_METHODS[$this->confirmation_method] ?? 'Способ не указан';
    }

    public function statusKey(): string
    {
        if ($this->revoked_at) {
            return 'revoked';
        }

        return $this->expires_at?->lte(now()) ? 'expired' : 'active';
    }

    public function statusLabel(): string
    {
        return match ($this->statusKey()) {
            'revoked' => $this->kind === 'consent' ? 'Отозвано' : 'Прекращён',
            'expired' => 'Истёк',
            default => 'Действует',
        };
    }
}
