<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Str;

/**
 * Identifiant public non devinable (UUID v4) utilisé dans les URL à la place
 * de l'ID séquentiel, qui permettait de parcourir les fiches une par une.
 * La clé primaire `id` reste inchangée pour les relations internes.
 */
trait HasPublicUuid
{
    use HasUuids;

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /** UUID v4 : entièrement aléatoire, contrairement au v7 basé sur l'heure. */
    public function newUniqueId(): string
    {
        return (string) Str::uuid();
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
