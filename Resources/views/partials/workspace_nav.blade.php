<nav class="oa-workspace-nav" aria-label="{{ __('Achievement') }}">
    @foreach (['overflowachievement.my' => __('My Progress'), 'overflowachievement.achievements' => __('Trophies'), 'overflowachievement.leaderboard' => __('Leaderboard')] as $oa_route => $oa_title)
        @if ($oa_route !== 'overflowachievement.leaderboard' || \Option::get('overflowachievement.show_leaderboard', 1))
            <a href="{{ route($oa_route) }}" @if (Route::currentRouteName() === $oa_route) class="active" aria-current="page" @endif>{{ $oa_title }}</a>
        @endif
    @endforeach
    @if (Auth::user()->isAdmin())
        <a class="oa-workspace-settings" href="{{ route('settings', ['section' => 'achievement']) }}"><i class="glyphicon glyphicon-cog" aria-hidden="true"></i> {{ __('Settings') }}</a>
    @endif
</nav>
