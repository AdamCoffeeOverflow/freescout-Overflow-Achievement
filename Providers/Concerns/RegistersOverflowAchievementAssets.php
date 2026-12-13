<?php

namespace Modules\OverflowAchievement\Providers\Concerns;

trait RegistersOverflowAchievementAssets
{
    protected function registerAssets(): void
    {
        // Use versioned URLs rather than stale Minify bundles after module updates.
        \Eventy::addAction('layout.head', function () {
            if ($this->shouldLoadFrontendAssets()) {
                echo '<link rel="stylesheet" href="'.e($this->frontendAssetUrl('css/module.css')).'">';
            }
        }, 20);
        \Eventy::addAction('layout.body_bottom', function () {
            if ($this->shouldLoadFrontendAssets()) {
                echo '<script defer src="'.e($this->frontendAssetUrl('js/module.js')).'"></script>';
            }
        }, 20);
    }

    protected function frontendAssetUrl(string $path): string
    {
        return asset(rtrim(\Module::getPublicPath(OVERFLOWACHIEVEMENT_MODULE), '/').'/'.$path).'?v=2.0.17';
    }

    protected function shouldLoadFrontendAssets(): bool
    {
        // The login/password pages also pass through the global FreeScout asset filters.
        // Do not load this module's runtime there: module.js calls authenticated JSON
        // endpoints such as /modules/overflowachievement/bootstrap and would produce a
        // harmless but noisy 401 in the browser console for guests.
        if (!$this->requestHasAuthenticatedUser()) {
            return false;
        }

        $enabled = $this->moduleEnabled();
        $path = '/' . ltrim(request()->path() ?? '', '/');
        $isSettings = request()->route('section') === 'achievement'
            || $path === '/app-settings/achievement';
        $isModuleArea = strpos($path, '/overflowachievement') !== false;

        return $enabled || $isSettings || $isModuleArea;
    }

    protected function requestHasAuthenticatedUser(): bool
    {
        try {
            return \Auth::check();
        } catch (\Throwable $e) {
            return false;
        }
    }
}
