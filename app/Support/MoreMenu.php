<?php

// app/Support/MoreMenu.php

namespace App\Support;

use App\Models\SchoolClaim;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * The "More" sheet and page on phones: the sidebar's sections minus the bottom bar (App\Support\Navigation),
 * then an Account section with Settings and the links that live in the profile menu on larger screens.
 *
 * @phpstan-type Link array{label: string, url: string, icon: string, active?: list<string>, count?: int}
 */
final class MoreMenu
{
    /**
     * @return list<array{key: string, title: string|null, items: list<Link>}>
     */
    public static function for(User $user): array
    {
        $sections = Navigation::secondary($user);
        $school = $user->school;

        $sections[] = [
            'key' => 'account',
            'title' => __('nav.groups.account'),
            'items' => array_values(array_filter([
                Navigation::settings(),
                $user->isSuperAdmin() ? null : ['label' => __('reminders.settings.title'), 'url' => route('reminders.settings'), 'icon' => 'reminders'],
                $school !== null && Gate::forUser($user)->allows('create', [SchoolClaim::class, $school]) ? ['label' => __('nav.claim'), 'url' => route('school.claim'), 'icon' => 'claims'] : null,
                $school?->is_personal ? ['label' => __('nav.join_school'), 'url' => route('school.join'), 'icon' => 'school'] : null,
                ['label' => __('nav.password'), 'url' => route('password.change'), 'icon' => 'lock'],
                ['label' => __('nav.terms'), 'url' => route('legal.terms'), 'icon' => 'document'],
                ['label' => __('nav.privacy'), 'url' => route('legal.privacy'), 'icon' => 'shield'],
            ])),
        ];

        return $sections;
    }
}
