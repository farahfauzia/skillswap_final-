<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Rating;
use App\Models\Group;
use App\Models\Report;

#[Fillable(['name', 'email', 'password', 'role', 'status'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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
        ];
    }

    public function skills()
    {
        return $this->belongsToMany(Skill::class, 'user_skills', 'id_user', 'id_skill')
            ->withPivot('tipe')
            ->withTimestamps();
    }

    /**
     * Groups that the user belongs to.
     */
    public function groups()
    {
        return $this->belongsToMany(Group::class, 'group_user')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * Ratings the user has given.
     */
    public function ratingsGiven(): HasMany
    {
        return $this->hasMany(Rating::class, 'rater_id');
    }

    /**
     * Ratings the user has received.
     */
    public function ratingsReceived(): HasMany
    {
        return $this->hasMany(Rating::class, 'ratee_id');
    }


    public function sentRequests()
    {
        return $this->hasMany(RequestSession::class, 'id_pengirim');
    }

    public function receivedRequests()
    {
        return $this->hasMany(RequestSession::class, 'id_penerima');
    }

    public function sentChats()
    {
        return $this->hasMany(Chat::class, 'id_pengirim');
    }

    public function receivedChats()
    {
        return $this->hasMany(Chat::class, 'id_penerima');
    }

    public function reports()
    {
        return $this->hasMany(Report::class, 'user_id');
    }

    public function assignedReports()
    {
        return $this->hasMany(Report::class, 'admin_id');
    }

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [];
    }
}
