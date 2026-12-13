<?php

namespace Modules\OverflowAchievement\Providers\Concerns;

use Modules\OverflowAchievement\Services\UserProgressService;

trait RegistersOverflowAchievementMenu
{
    protected function registerMenu(): void
    {
        \Helper::$menu['overflowachievement'] = [
            'overflowachievement.my',
            'overflowachievement.achievements',
            'overflowachievement.leaderboard',
        ];

        \Eventy::addAction('menu.append', function () {
            if (!$this->moduleEnabled() || !\Auth::check()) {
                return;
            }
            echo view('overflowachievement::partials.menu')->render();
        });

        // The account menu remains usable in the redesigned compact navbar.
        \Eventy::addAction('menu_right.user.after_profile', function () {
            if (!$this->moduleEnabled() || !\Auth::check()) {
                return;
            }
            echo view('overflowachievement::partials.account_menu')->render();
        });

        // Keep administration reachable even if the agent-facing module is disabled.
        \Eventy::addAction('menu.manage.append', function () {
            if (\Auth::check() && \Auth::user()->isAdmin()) {
                echo '<li><a href="'.e(route('settings', ['section' => 'achievement'])).'">'
                    .e(__('Achievement')).' — '.e(__('Settings')).'</a></li>';
            }
        });

        \Eventy::addAction('menu.user.name_append', function ($user) {
            try {
                if (!$this->moduleEnabled() || !\Option::get('overflowachievement.ui.show_user_meta', 1)) {
                    return;
                }

                if (!$user || empty($user->id)) {
                    return;
                }

                if (!\Illuminate\Support\Facades\Schema::hasTable('overflowachievement_user_stats')) {
                    return;
                }

                $cached = request()->attributes->get('overflowachievement.nav_progress', []);
                if (!isset($cached[$user->id])) {
                    $progress = app(UserProgressService::class);
                    $stat = $progress->statForUser((int) $user->id, false);
                    $stat = $progress->syncDisplayedLevel($stat, false);
                    $cached[$user->id] = [
                        'stat' => $stat,
                        'snapshot' => $progress->snapshot($stat),
                    ];
                    request()->attributes->set('overflowachievement.nav_progress', $cached);
                }

                $data = $cached[$user->id];
                echo view('overflowachievement::partials.user_meta', [
                    'stat' => $data['stat'],
                    'nextMin' => $data['snapshot']['next_min'],
                    'curMin' => $data['snapshot']['cur_min'],
                    'progress' => $data['snapshot']['progress'],
                ])->render();
            } catch (\Throwable $e) {
                // Never break navbar.
            }
        }, 10, 1);

        \Eventy::addFilter('menu.selected', function ($menu) {
            if (!$this->moduleEnabled()) {
                return $menu;
            }
            $menu['overflowachievement'] = [
                'overflowachievement.my',
                'overflowachievement.achievements',
                'overflowachievement.leaderboard',
            ];
            return $menu;
        });
    }
}
