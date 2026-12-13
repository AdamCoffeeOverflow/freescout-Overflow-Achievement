<?php
// Dependency-free regression tests for the pure module services.
// Run with php tests/regression.php. FreeScout/database integration is separate.
$configuration = [
    'overflowachievement.levels' => require __DIR__.'/../Config/levels.php',
    'overflowachievement.levels_dynamic.enabled' => false,
];
function config($key, $default = null) {
    global $configuration;
    return array_key_exists($key, $configuration) ? $configuration[$key] : $default;
}

require __DIR__.'/../Services/LevelService.php';
require __DIR__.'/../Support/LocaleCatalog.php';
require __DIR__.'/../Support/TriggerCatalog.php';
require __DIR__.'/../Support/QuoteCatalog.php';

use Modules\OverflowAchievement\Services\LevelService;
use Modules\OverflowAchievement\Support\LocaleCatalog;
use Modules\OverflowAchievement\Support\TriggerCatalog;
use Modules\OverflowAchievement\Support\QuoteCatalog;

$checks = 0;
function same($expected, $actual, $label) {
    global $checks;
    $checks++;
    if ($expected !== $actual) {
        fwrite(STDERR, $label.': expected '.var_export($expected, true).', got '.var_export($actual, true).PHP_EOL);
        exit(1);
    }
}

$levels = new LevelService();
$curve = $configuration['overflowachievement.levels'];
same(1, $levels->levelForXp(-20), 'negative XP');
foreach ($curve as $level => $xp) {
    same($xp, $levels->levelMinXp($level), 'shipped threshold '.$level);
    same($level, $levels->levelForXp($xp), 'exact threshold '.$level);
    if ($level > 1) {
        same($level - 1, $levels->levelForXp($xp - 1), 'just before level '.$level);
    }
}
$lastLevel = count($curve);
$minimum = $curve[$lastLevel];
$gap = max(100, $minimum - $curve[$lastLevel - 1]);
$growth = max(100, $gap - max(100, $curve[$lastLevel - 1] - $curve[$lastLevel - 2]));
for ($level = $lastLevel + 1; $level <= 10001; $level++) {
    $gap += $growth;
    $minimum += $gap;
    same($minimum, $levels->levelMinXp($level), 'legacy extrapolation '.$level);
    if ($level % 97 === 0 || $level === 10001) {
        same($level, $levels->levelForXp($minimum), 'inverse threshold '.$level);
        same($level - 1, $levels->levelForXp($minimum - 1), 'inverse boundary '.$level);
    }
}
same(10001, $levels->levelForXp(PHP_INT_MAX), 'legacy upper level cap');
$configuration['overflowachievement.levels'] = [1 => 99, 3 => 250, 5 => 700, 6 => 600];
same(0, $levels->levelMinXp(1), 'level one starts at zero');
same(125, $levels->levelMinXp(2), 'sparse curve interpolation');
same(475, $levels->levelMinXp(4), 'second sparse gap');
same(700, $levels->levelMinXp(6), 'descending custom threshold repaired');
same(4, $levels->levelForXp(699), 'sparse inverse');
same('fr', LocaleCatalog::normalize('fr-CA'), 'French Canadian alias');
same('pt_BR', LocaleCatalog::normalize('pt-PT'), 'Portuguese alias');
same('de', LocaleCatalog::normalize('de_CH'), 'German alias');
same('en', LocaleCatalog::normalize('en_US'), 'English alias');
same('en', array_slice(LocaleCatalog::translationCandidates('ja-JP'), -1)[0], 'fallback locale');

$definitions = TriggerCatalog::definitions();
$fields = TriggerCatalog::statFields();
foreach ($definitions as $trigger => $definition) {
    same(true, isset($fields[$trigger]), 'trigger has stat field '.$trigger);
    same(true, in_array($definition['scope'], ['lifetime','daily','per_conversation'], true), 'trigger scope '.$trigger);
}
foreach (TriggerCatalog::aliases() as $alias => $canonical) {
    same($canonical, TriggerCatalog::normalizeTrigger($alias), 'legacy trigger alias '.$alias);
    same(true, isset($definitions[$canonical]), 'alias destination '.$canonical);
}

$quotes = QuoteCatalog::library();
same(true, count($quotes) > 100, 'quote library present');
$ids = [];
foreach ($quotes as $quote) {
    same(true, !empty($quote['id']) && !empty($quote['text']), 'quote has ID and text');
    same(false, isset($ids[$quote['id']]), 'unique quote ID '.$quote['id']);
    $ids[$quote['id']] = true;
}

echo 'Passed '.$checks.' regression assertions.'.PHP_EOL;
