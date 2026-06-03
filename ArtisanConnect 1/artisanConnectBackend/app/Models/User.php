<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'phone',
        'ville', 'quartier', 'latitude', 'longitude', 'avatar',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'latitude' => 'decimal:8',
            'longitude' => 'decimal:8',
        ];
    }

    // ── Relations de profil ──

    public function client()
    {
        return $this->hasOne(Client::class);
    }

    public function artisan()
    {
        return $this->hasOne(Artisan::class);
    }

    public function admin()
    {
        return $this->hasOne(Admin::class);
    }

    // ── Helpers de rôle ──

    public function isClient(): bool
    {
        return $this->client()->exists();
    }

    public function isArtisan(): bool
    {
        return $this->artisan()->exists();
    }

    public function isAdmin(): bool
    {
        return $this->admin()->exists();
    }

    /**
     * Retourne les rôles disponibles pour cet utilisateur
     */
    public function getRoles(): array
    {
        $roles = [];
        if ($this->isClient()) $roles[] = 'client';
        if ($this->isArtisan()) $roles[] = 'artisan';
        if ($this->isAdmin()) $roles[] = 'admin';
        return $roles;
    }

    // ── Relations métier ──

    public function soldes()
    {
        return $this->hasMany(Solde::class);
    }

    public function messagesEnvoyes()
    {
        return $this->hasMany(Message::class, 'expediteur_id');
    }

    public function messagesRecus()
    {
        return $this->hasMany(Message::class, 'destinataire_id');
    }

    public function notificationsInternes()
    {
        return $this->hasMany(Notification::class);
    }

    public function reservationsAsClient()
    {
        return $this->hasMany(Reservation::class, 'client_id');
    }

    public function reservationsAsArtisan()
    {
        return $this->hasMany(Reservation::class, 'artisan_id');
    }

    public function retraits()
    {
        return $this->hasMany(Retrait::class);
    }

    public function services()
    {
        return $this->hasManyThrough(ArtisanService::class, Artisan::class, 'user_id', 'artisan_id', 'id', 'id');
    }

    public function medias()
    {
        return $this->hasMany(Media::class);
    }
}
