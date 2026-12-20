<?php

/*
 * This file is part of the symfony package.
 * (c) Fabien Potencier <fabien.potencier@symfony-project.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Runs the framework's own unit and functional test suites with the lime harness.
//   php test/bin/prove.php [--verbose] [--color]

require_once(dirname(__FILE__).'/../../lib/vendor/lime/lime.php');
require_once(dirname(__FILE__).'/../../lib/util/sfFinder.class.php');

$h = new lime_harness(array(
  'php_cli'      => getenv('PHP_PATH') ? getenv('PHP_PATH') : PHP_BINARY,
  'force_colors' => isset($argv) && in_array('--color', $argv),
  'verbose'      => isset($argv) && in_array('--verbose', $argv),
));
$h->base_dir = realpath(dirname(__FILE__).'/..');

foreach (array('unit', 'functional') as $dir)
{
  $h->register(sfFinder::type('file')->prune('fixtures')->name('*Test.php')->in($h->base_dir.'/'.$dir));
}

exit($h->run() ? 0 : 1);
