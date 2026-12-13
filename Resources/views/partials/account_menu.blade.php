<li><a href="{{ route('overflowachievement.my') }}"><i class="glyphicon glyphicon-certificate" aria-hidden="true"></i> {{ __('My Progress') }}</a></li>
<li><a href="{{ route('overflowachievement.achievements') }}">{{ __('Trophies') }}</a></li>
@if (\Option::get('overflowachievement.show_leaderboard', 1))
    <li><a href="{{ route('overflowachievement.leaderboard') }}">{{ __('Leaderboard') }}</a></li>
@endif
