<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class OrgMember extends Model
{
    protected $fillable = [
        'parent_id',
        'jabatan',
        'nama',
        'tugas',
        'foto_path',
        'urutan',
    ];

    protected $casts = [
        'urutan' => 'integer',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('urutan')->orderBy('id');
    }

    /**
     * Bangun struktur pohon (logic map) dari seluruh baris org_members dengan proteksi siklus.
     */
    public static function pohon(): Collection
    {
        $all = self::orderBy('urutan')->orderBy('id')->get();
        $byParent = $all->groupBy(fn (self $m) => $m->parent_id ?? 0);

        $visited = [];
        $build = function (int $parentId) use (&$build, $byParent, &$visited): Collection {
            return ($byParent->get($parentId) ?? collect())->map(function (self $node) use (&$build, &$visited) {
                if (isset($visited[$node->id])) {
                    $node->setRelation('children', collect());

                    return $node;
                }
                $visited[$node->id] = true;
                $node->setRelation('children', $build($node->id));

                return $node;
            });
        };

        return $build(0);
    }

    /**
     * Cek apakah $calonParentId merupakan dirinya sendiri atau salah satu keturunannya.
     */
    public function adalahKeturunanAtauDiri(?int $calonParentId): bool
    {
        if (! $calonParentId) {
            return false;
        }
        if ($calonParentId === $this->id) {
            return true;
        }

        $semua = self::pluck('parent_id', 'id');
        $curr = $calonParentId;
        $langkah = 0;

        while ($curr && $langkah < 50) {
            if ($curr === $this->id) {
                return true;
            }
            $curr = $semua->get($curr);
            $langkah++;
        }

        return false;
    }
}
