<?php

namespace App\Policies;

use App\Models\UmkmGerai;
use App\Models\User;

class GeraiPolicy
{
    public function manage(User $user, UmkmGerai $gerai): bool
    {
        return $user->isPemilikUmkm() && $gerai->user_id === $user->id;
    }
}
