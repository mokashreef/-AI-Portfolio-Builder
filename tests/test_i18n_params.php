<?php
/** Standalone checks: php tests/test_i18n_params.php */
require_once __DIR__ . '/../app/Core/I18n.php';

use App\Core\I18n;

$_GET['lang'] = 'en';
I18n::init();

$failures = 0;
function check($label, $actual, $expected) {
    global $failures;
    if ($actual !== $expected) {
        $failures++;
        echo "FAIL {$label}: expected " . var_export($expected, true)
            . ", got " . var_export($actual, true) . "\n";
    } else {
        echo "ok   {$label}\n";
    }
}

// A shorter placeholder must not corrupt a longer one sharing its prefix,
// regardless of the order params are passed in.
check('prefix placeholder does not corrupt longer one',
    I18n::t('missing.key', ['name' => 'Sara', 'name_full' => 'Sara Ali'], 'Hello :name_full (:name)'),
    'Hello Sara Ali (Sara)');
check('longer placeholder first still works',
    I18n::t('missing.key', ['name_full' => 'Sara Ali', 'name' => 'Sara'], 'Hello :name_full (:name)'),
    'Hello Sara Ali (Sara)');

// Substituted values are literal: a value containing another placeholder
// must not be substituted again.
check('value containing a placeholder stays literal',
    I18n::t('missing.key', ['a' => ':b', 'b' => 'X'], 'Value: :a'),
    'Value: :b');

// Ordinary substitution and unknown placeholders are unchanged.
check('plain substitution',
    I18n::t('missing.key', ['count' => 3], ':count items'),
    '3 items');
check('unknown placeholder left as-is',
    I18n::t('missing.key', ['count' => 3], ':count of :total'),
    '3 of :total');
check('no params returns the string',
    I18n::t('missing.key', [], 'Hello :name'),
    'Hello :name');

// The exported browser helper uses the same single-pass substitution.
$script = I18n::exportScript();
check('exportScript uses single-pass replacement',
    str_contains($script, 'Object.keys(params).sort') && !str_contains($script, "new RegExp(':' + k"),
    true);

exit($failures === 0 ? 0 : 1);
