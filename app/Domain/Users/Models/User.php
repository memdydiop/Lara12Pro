<?php

namespace App\Domain\Users\Models;

use Carbon\CarbonInterface;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\LogOptions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Auth\Events\Registered;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Support\Facades\Storage;
use Illuminate\Notifications\Notifiable;
use Propaganistas\LaravelPhone\PhoneNumber;
use Spatie\Activitylog\Traits\LogsActivity;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasFactory, HasRoles, Notifiable, TwoFactorAuthenticatable, LogsActivity;

    protected $fillable = [
        'name', 'email', 'password', 'phone', 'username',
        'avatar_url', 'address', 'city', 'country',
        'last_login_at', 'last_login_ip', 'suspended_at', 'email_verified_at',
    ];

    protected $hidden = [
        'password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token',
    ];

    protected $appends = [
        'full_name_with_status',
        'is_verified',
        'primary_role',
        'last_activity',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'last_login_at' => 'datetime',
            'suspended_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    // ========== RELATIONS ==========

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class, 'sent_by');
    }

    // ========== SCOPES ==========

    public function scopeWithoutGhost($query)
    {
        return $query->whereDoesntHave('roles', fn ($q) => $q->where('name', 'ghost'));
    }

    public function scopeActive($query)
    {
        return $query->whereNull('suspended_at');
    }

    public function scopeSuspended($query)
    {
        return $query->whereNotNull('suspended_at');
    }

    public function scopeSearch($query, $search)
    {
        if (empty($search)) return $query;
        
        $term = '%' . str_replace(' ', '%', $search) . '%';
        $operator = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';

        return $query->where(function ($q) use ($term, $operator) {
            $q->where('name', $operator, $term)
                ->orWhere('email', $operator, $term)
                ->orWhere('username', $operator, $term)
                ->orWhere('phone', $operator, $term);
        });
    }

    public function scopeVerified($query)
    {
        return $query->whereNotNull('email_verified_at');
    }

    public function scopeUnverified($query)
    {
        return $query->whereNull('email_verified_at');
    }

    public function scopeRecent($query, $days = 30)
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }

    public function scopeActiveRecently($query, $days = 7)
    {
        return $query->where('last_login_at', '>=', now()->subDays($days));
    }
    
    public function scopeStatus($query, $status)
    {
        return match ($status) {
            'active' => $query->active(),
            'suspended' => $query->suspended(),
            'verified' => $query->verified(),
            'unverified' => $query->unverified(),
            'inactive' => $query->where(function($q) {
                $q->where('last_login_at', '<', now()->subDays(90))
                  ->orWhereNull('last_login_at');
            }),
            default => $query,
        };
    }

    // ========== MUTATORS & LOGIQUE MÉTIER ==========

    /**
     * Mutator automatique pour le téléphone.
     * Applique la normalisation E.164 avant insertion en base.
     * Utilise le pays passé dans le modèle ou 'CI' par défaut.
     */
    protected function phone(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value, array $attributes) => 
                self::normalizePhone($value, $attributes['country'] ?? 'CI')
        );
    }
    

    // ========== ACTIONS D'ÉTAT ==========

    public function suspend(): void
    {
        if (!$this->canBeSuspended()) {
            throw new \LogicException("Action non autorisée sur cet utilisateur.");
        }
        $this->update(['suspended_at' => now()]);
    }

    public function unSuspend(): void
    {
        $this->update(['suspended_at' => null]);
    }

    // ========== SÉCURITÉ & DROITS ==========

    public function canBeModified(): bool
    {
        $authUser = auth()->user();
        if (!$authUser) return false;
        
        if ($authUser->id === $this->id) return false; 
        if ($authUser->hasGhostRole()) return true;
        if ($this->hasGhostRole()) return false; 
        if ($authUser->hasAdminRole()) return !$this->hasRole('admin');
        
        return false;
    }

    public function canBeDeleted(): bool
    {
        $authUser = auth()->user();
        if (!$authUser) return false;

        if ($authUser->id === $this->id) return false;
        if ($this->hasGhostRole()) return false;
        if ($authUser->hasGhostRole()) return true;
        if ($authUser->hasAdminRole()) return !$this->hasRole('admin');

        return false;
    }

    public function canBeSuspended(): bool
    {
        $authUser = auth()->user();
        if (!$authUser) return false;

        if ($authUser->id === $this->id) return false;
        return $this->canBeModified();
    }

    public function hasAdminRole(): bool { return $this->hasRole('admin'); }
    public function hasGhostRole(): bool { return $this->hasRole('ghost'); }

    // ========== UTILITAIRES ==========

    /**
     * Vérifie si l'avatar est une URL personnalisée (uploadée).
     */
    public function hasCustomAvatar(): bool
    {
        return !empty($this->avatar_url);
    }

    /**
     * Retourne l'URL de l'avatar (Storage ou UI Avatars).
     */
    public function avatar(): string
    {
        if ($this->hasCustomAvatar()) {
            return Storage::url($this->avatar_url);
        }
        
        $name = urlencode($this->name);
        return "https://ui-avatars.com/api/?name={$name}&background=405189&color=fff&size=128&bold=true";
    }

    public function initials(): string
    {
        return Str::of($this->name)->explode(' ')->take(2)
            ->map(fn ($w) => Str::upper(Str::substr($w, 0, 1)))->implode('');
    }

    public function getUsername(): string
    {
        return $this->username ?? Str::before($this->email, '@');
    }

    public function isActive(): bool { return is_null($this->suspended_at); }
    public function isSuspended(): bool { return !is_null($this->suspended_at); }

    public function updateLastLogin(string $ipAddress): bool
    {
        return $this->update(['last_login_at' => now(), 'last_login_ip' => $ipAddress]);
    }
    
    #[Computed]
    public function seniority()
    {
        // Exemple de résultat : "1 an, 2 mois et 5 jours"
        return $this->created_at->diffForHumans(now(), [
            'syntax' => CarbonInterface::DIFF_ABSOLUTE, 
            'parts' => 3,
            'join' => true, 
        ]);
    }

    // ========== ACCESSEURS ==========

    public function getFullNameWithStatusAttribute(): string
    {
        return $this->suspended_at ? "{$this->name} (Suspendu)" : $this->name;
    }

    public function getIsVerifiedAttribute(): bool { return !is_null($this->email_verified_at); }
    public function getPrimaryRoleAttribute(): ?string { return $this->roles->first()?->name; }

    public function getLastActivityAttribute(): ?string
    {
        return $this->last_login_at?->diffForHumans() ?? 'Jamais';
    }

    // ========== LOGS ==========

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            // Ajout des champs importants manquants (phone, country, suspended_at)
            ->logOnly(['name', 'email', 'username', 'avatar_url', 'phone', 'country', 'suspended_at'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn(string $eventName) => "Le compte a été {$eventName}");
    }
}