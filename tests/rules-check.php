<?php
/**
 * Runnable check for the switch decisions: php tests/rules-check.php (exit 1 on a failure).
 *
 * existing-checked: plogins-plugins/seekvane/tests/matcher-check.php - same plain assert style, no vendor/ needed.
 *
 * @package Sunsetvane
 */

declare(strict_types=1);

define('ABSPATH', __DIR__ . '/');
require dirname(__DIR__) . '/src/Rules.php';

use Sunsetvane\Rules;

$failed = 0;
$check  = static function (string $name, mixed $got, mixed $want) use (&$failed): void {
    $ok      = $got === $want;
    $failed += $ok ? 0 : 1;
    printf("%s  %s %s\n", $ok ? 'PASS' : 'FAIL', $name, $ok ? '' : var_export($got, true));
};

// Purchasable: discontinued always wins, otherwise WooCommerce's answer stays.
$check('discontinued not purchasable', Rules::purchasable(true, true), false);
$check('active keeps true', Rules::purchasable(true, false), true);
$check('active keeps false', Rules::purchasable(false, false), false);

// Visibility: switch on hides and remembers, switch off restores.
$check('on from visible', Rules::onSave(false, true, 'visible', ''), ['visibility' => 'hidden', 'prior' => 'visible']);
$check('on from search-only', Rules::onSave(false, true, 'search', ''), ['visibility' => 'hidden', 'prior' => 'search']);
$check('second save keeps first prior', Rules::onSave(true, true, 'hidden', 'catalog'), ['visibility' => 'hidden', 'prior' => 'catalog']);
$check('off restores prior', Rules::onSave(true, false, 'hidden', 'catalog'), ['visibility' => 'catalog', 'prior' => '']);
$check('off without prior shows it', Rules::onSave(true, false, 'hidden', ''), ['visibility' => 'visible', 'prior' => '']);
$check('off on a product hidden by hand stays hidden', Rules::onSave(true, false, 'hidden', 'hidden'), ['visibility' => 'hidden', 'prior' => '']);
$check('never on leaves visibility alone', Rules::onSave(false, false, 'catalog', ''), ['visibility' => 'catalog', 'prior' => '']);
$check('unknown visibility falls back', Rules::onSave(false, true, 'bogus', ''), ['visibility' => 'hidden', 'prior' => 'visible']);

// Replacement id.
$check('replacement id', Rules::replacementId('42', 7), 42);
$check('replacement is itself', Rules::replacementId(7, 7), 0);
$check('replacement empty', Rules::replacementId('', 7), 0);
$check('replacement junk', Rules::replacementId('abc', 7), 0);

echo $failed === 0 ? "OK\n" : "$failed FAILED\n";
exit($failed === 0 ? 0 : 1);
