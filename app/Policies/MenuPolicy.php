<?php

namespace App\Policies;

use App\Models\MenuPopuler;
use App\Models\User;

class MenuPolicy
{
    public function manage(User $user, MenuPopuler $menu): bool
    {
        $menu->loadMissing('gerai');

        return $user->isPemilikUmkm()
            && $menu->gerai !== null
            && $menu->gerai->user_id === $user->id;
    }
}
