<?php

// app/Support/MoreMenu.php

namespace App\Support;

use App\Models\User;

/**
 * The "More" sheet and page on phones: everything not in the bottom bar (App\Support\Navigation),
 * plus the account links that only live here.
 */
final class MoreMenu
{
    /**
     * @return array<string, list<array{label: string, url: string, icon: string}>> group title => links
     */
    public static function for(User $user): array
    {
        $groups = Navigation::secondary($user);
        $account = __('nav.groups.account');

        $groups[$account] = array_merge($groups[$account] ?? [], [
            ['label' => __('reminders.settings.title'), 'url' => route('reminders.settings'), 'icon' => 'reminders'],
            ['label' => __('nav.password'), 'url' => route('password.change'), 'icon' => 'lock'],
            ['label' => __('nav.terms'), 'url' => route('legal.terms'), 'icon' => 'document'],
            ['label' => __('nav.privacy'), 'url' => route('legal.privacy'), 'icon' => 'shield'],
        ]);

        return $groups;
    }
}
