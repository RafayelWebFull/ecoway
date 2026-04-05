<?php

namespace App\Models;

use App\Enums\Rank\RanksEnum;
use App\Enums\UserActivityEnum;
use App\Enums\WalletTypeEnum;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use App\Traits\DateFormatter;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

final class User extends Authenticatable
{
    use DateFormatter, HasApiTokens, HasFactory, HasRoles, Notifiable, SoftDeletes;

    protected string $guard_name = 'api';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'ssid',
        'parent_ssid',
        'registered_by',
        'point',
        'phone_number',
        'name',
        'email',
        'password',
        'finance_password',
        'rank_id',
        'source',
        'is_priority',
        'is_blocked',
        'is_blocked_for_priority',
        'retired',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'finance_password',
        'remember_token',
    ];

    public const RETIRED_STATUSES = [
        'active' => 0,
        'ready_to_retire' => 1,
        'retired' => 2,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'finance_password' => 'hashed',
        ];
    }

    public function settings(): HasOne
    {
        return $this->hasOne(UserSettings::class);
    }

    public function rank(): HasOne
    {
        return $this->hasOne(Rank::class, 'id', 'rank_id');
    }

    public function userReferral(): HasOne
    {
        return $this->hasOne(UserReferral::class);
    }

    /**
     * Find the user instance for the given username.
     * Used by Laravel Passport
     */
    public function findForPassport(string $identifier): ?User
    {
        return $this->where('email', $identifier)->orWhere('ssid', $identifier)->first();
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function sendEmailNotification($registrationUserData): void
    {
        $this->notify(new VerifyEmailNotification($registrationUserData));
    }

    public function histories(): HasMany
    {
        return $this->hasMany(History::class, 'user_id', 'id');
    }

    public function wallet(): HasMany
    {
        return $this->hasMany(Wallet::class, 'user_id', 'id');
    }

    public function generalWallet(): HasOne
    {
        return $this->hasOne(Wallet::class, 'user_id', 'id')
            ->where('type', WalletTypeEnum::GENERAL->value);
    }

    public function bonusWallet(): HasOne
    {
        return $this->hasOne(Wallet::class, 'user_id', 'id')
            ->where('type', WalletTypeEnum::BONUS->value);
    }

    public function travelWallet(): HasOne
    {
        return $this->hasOne(Wallet::class, 'user_id', 'id')
            ->where('type', WalletTypeEnum::TRAVEL->value);
    }

    public function parent(): HasOne
    {
        return $this->hasOne(User::class, 'ssid', 'parent_ssid');
    }

    public function registeredBy(): HasOne
    {
        return $this->hasOne(User::class, 'ssid', 'registered_by');
    }

    public function qualification(): HasOne
    {
        return $this->hasOne(UserQualification::class, 'user_id', 'id');
    }

    public function priorityContactRequest(): HasMany
    {
        return $this->hasMany(UpdatePriorityContactRequest::class, 'user_id', 'id');
    }

    public function files(): MorphMany
    {
        return $this->morphMany(File::class, 'fileable');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'user_id', 'id');
    }

    public function transferredUsers(): HasMany
    {
        return $this->hasMany(TransferredUser::class, 'user_id', 'id');
    }

    public function referralCode(): HasMany
    {
        return $this->hasMany(UserReferral::class, 'user_id', 'id');
    }

    public function priorityContact(): HasOne
    {
        return $this->hasOne(PriorityUserContact::class, 'user_id', 'id');
    }

    public function getRole(): ?int
    {
        return $this->roles()->value('id') ?? 0;
    }

    public function getLevel(): ?int
    {
        return count(explode('.', $this->qualification->attributes['pos'])) ?? 0;
    }

    public function getActivity(): ?int
    {
        return $this->attributes['retired'] ? UserActivityEnum::READY_TO_RETIRE->value :
            ($this->attributes['point'] >= config('ecoway-conf.success_point') ?
                UserActivityEnum::ACTIVE->value : UserActivityEnum::INACTIVE->value);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(UserComment::class, 'user_id', 'id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'user_id', 'id');
    }

    public function cart(): HasMany
    {
        return $this->hasMany(Cart::class, 'user_id', 'id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'user_id', 'id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(UserDetails::class);
    }

    public function firstActivationHistory(): HasOne
    {
        return $this->hasOne(UserFirstActivationHistory::class, 'user_id', 'id');
    }

    public function bestRankActivity(): HasMany
    {
        return $this->hasMany(UserBestRankHistory::class, 'user_id');
    }

    public function createdAt(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->formatDate($value),
        );
    }

    //FOR OLD BONUSES COMMAND

    public function child(): HasMany
    {
        return $this->hasMany(self::class, 'parent_ssid', 'ssid');
    }

    public function singleHistory(): HasOne
    {
        return $this->hasOne(History::class)->orderBy('id', 'desc')->with('ranks');
    }

    public function getPGV(&$total = 0)
    {
        $total += $this->points;

        /** @var self $teamUser */
        foreach ($this->childActive as $teamUser) {
            if ($teamUser->ranks_id >= RanksEnum::DIRECTOR_ID->value) {
                continue;
            }

            $teamUser->getPGV($total);
        }

        return $total;
    }

    public function getSafePGV()
    {
        return $this->pgv ?? $this->qualification->pgv;
    }

    public function getTGV(&$total = 0)
    {
        $total += $this->points;

        foreach ($this->childActive as $teamUser) {
            $teamUser->getTGV($total);
        }

        return $total;
    }

    public function getSafeTGV()
    {
        return $this->tgv ?? $this->qualification->tgv;
    }

    public function childActive()
    {
        return $this->hasMany(self::class, 'parent_ssid', 'ssid')
            ->where('retired', '<', self::RETIRED_STATUSES['retired']);
    }

    public function childrenTeam()
    {
        return $this->hasMany(self::class, 'parent_ssid', 'ssid')
            ->with('childrenTeam')
            ->with('history')
            ->with('singleHistory')
            ->with('wallet');
    }

    public function history()
    {
        return $this->hasMany(History::class)->orderBy('id', 'desc')->take(3)->with('ranks');
    }

    public function getFullTeamFromDB(): \Illuminate\Support\Collection
    {
        $teamIds = optional($this->qualification)->getTeamIds() ?? [];

        if (empty($teamIds)) {
            return collect();
        }

        $result = collect();

        foreach (array_chunk($teamIds, 1000) as $chunk) {
            $result = $result->merge(
                self::with('qualification')->whereIn('id', $chunk)->get()
            );
        }

        return $result;
    }
    public function promotionApplications(): HasMany
    {
        return $this->hasMany(PromotionApplication::class);
    }

    public function promotions(): BelongsToMany
    {
        return $this->belongsToMany(Promotion::class, 'promotion_applications')
            ->withPivot(['id', 'promotion_action_id', 'order_id', 'applied_at', 'result', 'discount_value', 'details', 'reason'])
            ->withTimestamps();
    }
}
