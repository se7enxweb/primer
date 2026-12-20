<?php

/*
 * This file is part of the symfony package.
 * (c) 2004-2006 Fabien Potencier <fabien.potencier@symfony-project.com>
 * 
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

/**
 * Cache class that stores cached content in APC.
 *
 * @package    symfony
 * @subpackage cache
 * @author     Fabien Potencier <fabien.potencier@symfony-project.com>
 * @version    SVN: $Id: sfAPCCache.class.php 21990 2009-09-13 21:09:18Z FabianLange $
 */
class sfAPCCache extends sfCache
{
  /**
   * Whether the APCu functions are used.
   *
   * @var bool
   */
  protected $apcu = false;

  /**
   * Initializes this sfCache instance.
   *
   * Available options:
   *
   * * see sfCache for options available for all drivers
   *
   * @see sfCache
   */
  public function initialize($options = array())
  {
    parent::initialize($options);

    // APCu (PHP 7+) is preferred; the legacy APC functions are used when only they exist
    $this->apcu = function_exists('apcu_store');

    if ((!$this->apcu && !function_exists('apc_store')) || !ini_get('apc.enabled'))
    {
      throw new sfInitializationException('You must have APCu (or APC) installed and enabled to use sfAPCCache class.');
    }
  }

 /**
  * @see sfCache
  */
  public function get($key, $default = null)
  {
    $value = $this->fetch($this->getOption('prefix').$key, $has);
    return $has ? $value : $default;
  }

  /**
   * @see sfCache
   */
  public function has($key)
  {
    $this->fetch($this->getOption('prefix').$key, $has);
    return $has;
  }

  private function fetch($key, &$success)
  {
    $has = null;
    $value = $this->apcu ? apcu_fetch($key, $has) : apc_fetch($key, $has);
    // the second argument was added in APC 3.0.17. If it is still null we fall back to the value returned
    if (null !== $has)
    {
      $success = $has;
    }
    else
    {
      $success = $value !== false;
    }
    return $value;
  }
  
  
  /**
   * @see sfCache
   */
  public function set($key, $data, $lifetime = null)
  {
    $key = $this->getOption('prefix').$key;

    return $this->apcu ? apcu_store($key, $data, $this->getLifetime($lifetime)) : apc_store($key, $data, $this->getLifetime($lifetime));
  }

  /**
   * @see sfCache
   */
  public function remove($key)
  {
    return $this->delete($this->getOption('prefix').$key);
  }

  /**
   * @see sfCache
   */
  public function clean($mode = sfCache::ALL)
  {
    if (sfCache::ALL === $mode)
    {
      return $this->apcu ? apcu_clear_cache() : apc_clear_cache('user');
    }
  }

  /**
   * @see sfCache
   */
  public function getLastModified($key)
  {
    if ($info = $this->getCacheInfo($key))
    {
      return $info['creation_time'] + $info['ttl'] > time() ? $info['mtime'] : 0;
    }

    return 0;
  }

  /**
   * @see sfCache
   */
  public function getTimeout($key)
  {
    if ($info = $this->getCacheInfo($key))
    {
      return $info['creation_time'] + $info['ttl'] > time() ? $info['creation_time'] + $info['ttl'] : 0;
    }

    return 0;
  }

  /**
   * @see sfCache
   */
  public function removePattern($pattern)
  {
    $infos = $this->getAllCacheInfo();
    if (!isset($infos['cache_list']) || !is_array($infos['cache_list']))
    {
      return;
    }

    $regexp = self::patternToRegexp($this->getOption('prefix').$pattern);

    foreach ($infos['cache_list'] as $info)
    {
      if (preg_match($regexp, $info['info']))
      {
        $this->delete($info['info']);
      }
    }
  }

  protected function getCacheInfo($key)
  {
    $infos = $this->getAllCacheInfo();

    if (isset($infos['cache_list']) && is_array($infos['cache_list']))
    {
      foreach ($infos['cache_list'] as $info)
      {
        if ($this->getOption('prefix').$key == $info['info'])
        {
          return $info;
        }
      }
    }

    return null;
  }

  /**
   * Returns the user cache information, entries included.
   *
   * @return array|false
   */
  protected function getAllCacheInfo()
  {
    // apcu_cache_info() takes a "limited" flag where apc_cache_info() took the cache type
    return $this->apcu ? apcu_cache_info(false) : apc_cache_info('user');
  }

  /**
   * Deletes one entry.
   *
   * @param  string $key  The full key, prefix included
   *
   * @return bool
   */
  protected function delete($key)
  {
    return $this->apcu ? apcu_delete($key) : apc_delete($key);
  }
}
