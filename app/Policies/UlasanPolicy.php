<?php

namespace App\Policies;

use App\Models\UlasanKuliner;
use App\Models\User;

class UlasanPolicy
{
    public function update(User $user, UlasanKuliner $ulasan): bool
    {
        return $ulasan->user_id === $user->id;
    }

    public function delete(User $user, UlasanKuliner $ulasan): bool
    {
        if ($ulasan->user_id === $user->id) {
            return true;
        }

        $ulasan->loadMissing('gerai');

        return $user->isPemilikUmkm()
            && $ulasan->gerai !== null
            && $ulasan->gerai->user_id === $user->id;
    }

    public function reply(User $user, UlasanKuliner $ulasan): bool
    {
        $ulasan->loadMissing('gerai');

        return $user->isPemilikUmkm()
            && $ulasan->gerai !== null
            && $ulasan->gerai->user_id === $user->id;
    }
}
