<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
protected $fillable = [
    'name',
    'jabatan',
    'no_hp',
    'tanggal_lahir',
    'username',
    'password',
    'role',
    'jenis_default',
    'market_id',
    'aktif',
];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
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
            'tanggal_lahir' => 'date',
            'password' => 'hashed',
            'aktif' => 'boolean',
        ];
    }

    public function market()
    {
        return $this->belongsTo(Market::class);
    }

    public function markets()
    {
        return $this->belongsToMany(Market::class, 'market_user')->withTimestamps();
    }

    /**
     * Ambil data izin Mode Bantuan Pasar Lain yang masih aktif pada sesi pengguna ini.
     */
    public function activeEmergencyMarket(): ?array
    {
        if ($this->role !== 'enumerator' || auth()->id() !== $this->id) {
            return null;
        }

        $bantuan = session('bantuan_pasar');
        if (! is_array($bantuan) || empty($bantuan['market_id']) || empty($bantuan['berakhir_pada'])) {
            return null;
        }

        if (time() > (int) $bantuan['berakhir_pada']) {
            session()->forget('bantuan_pasar');

            return null;
        }

        return $bantuan;
    }

    /**
     * Daftar ID pasar yang diizinkan untuk enumerator (gabungan pasar utama + tabel pivot market_user + izin darurat aktif).
     *
     * @return list<int>
     */
    public function allowedMarketIds(): array
    {
        $ids = [];
        if ($this->market_id) {
            $ids[] = (int) $this->market_id;
        }

        if ($this->relationLoaded('markets')) {
            foreach ($this->markets as $m) {
                $ids[] = (int) $m->id;
            }
        } else {
            foreach ($this->markets()->pluck('markets.id') as $mid) {
                $ids[] = (int) $mid;
            }
        }

        $bantuan = $this->activeEmergencyMarket();
        if ($bantuan) {
            $ids[] = (int) $bantuan['market_id'];
        }

        return array_values(array_unique(array_filter($ids)));
    }

    public function hasMarketAccess(int $marketId): bool
    {
        return in_array($marketId, $this->allowedMarketIds(), true);
    }

    /**
     * Jenis pasar ('produsen' / 'konsumen') yang dipegang oleh enumerator.
     *
     * @return list<string>
     */
    public function allowedJenis(): array
    {
        $ids = $this->allowedMarketIds();
        if (empty($ids)) {
            return [];
        }

        return Market::whereIn('id', $ids)
            ->pluck('jenis')
            ->unique()
            ->values()
            ->all();
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }
}
