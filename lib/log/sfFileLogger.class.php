<?php

/*
 * This file is part of the symfony package.
 * (c) 2004-2006 Fabien Potencier <fabien.potencier@symfony-project.com>
 * 
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

/**
 * sfFileLogger logs messages in a file.
 *
 * @package    symfony
 * @subpackage log
 * @author     Fabien Potencier <fabien.potencier@symfony-project.com>
 * @version    SVN: $Id: sfFileLogger.class.php 10964 2008-08-19 18:33:50Z fabien $
 */
class sfFileLogger extends sfLogger
{
  protected
    $type       = 'symfony',
    $format     = '%time% %type% [%priority%] %message%%EOL%',
    $timeFormat = '%b %d %H:%M:%S',
    $fp         = null;

  /**
   * Initializes this logger.
   *
   * Available options:
   *
   * - file:        The file path or a php wrapper to log messages
   *                You can use any support php wrapper. To write logs to the Apache error log, use php://stderr
   * - format:      The log line format (default to %time% %type% [%priority%] %message%%EOL%)
   * - time_format: The log time strftime format (default to %b %d %H:%M:%S)
   * - dir_mode:    The mode to use when creating a directory (default to 0777)
   * - file_mode:   The mode to use when creating a file (default to 0666)
   *
   * @param  sfEventDispatcher $dispatcher  A sfEventDispatcher instance
   * @param  array             $options     An array of options.
   *
   * @return Boolean      true, if initialization completes successfully, otherwise false.
   */
  public function initialize(sfEventDispatcher $dispatcher, $options = array())
  {
    if (!isset($options['file']))
    {
      throw new sfConfigurationException('You must provide a "file" parameter for this logger.');
    }

    if (isset($options['format']))
    {
      $this->format = $options['format'];
    }

    if (isset($options['time_format']))
    {
      $this->timeFormat = $options['time_format'];
    }

    if (isset($options['type']))
    {
      $this->type = $options['type'];
    }

    $dir = dirname($options['file']);
    if (!is_dir($dir))
    {
      mkdir($dir, isset($options['dir_mode']) ? $options['dir_mode'] : 0777, true);
    }

    $fileExists = file_exists($options['file']);
    if (!is_writable($dir) || ($fileExists && !is_writable($options['file'])))
    {
      throw new sfFileException(sprintf('Unable to open the log file "%s" for writing.', $options['file']));
    }

    $this->fp = fopen($options['file'], 'a');
    if (!$fileExists)
    {
      chmod($options['file'], isset($options['file_mode']) ? $options['file_mode'] : 0666);
    }

    return parent::initialize($dispatcher, $options);
  }

  /**
   * Logs a message.
   *
   * @param string $message   Message
   * @param string $priority  Message priority
   */
  protected function doLog($message, $priority)
  {
    flock($this->fp, LOCK_EX);
    fwrite($this->fp, strtr($this->format, array(
      '%type%'     => $this->type,
      '%message%'  => $message,
      '%time%'     => self::formatTime($this->timeFormat),
      '%priority%' => $this->getPriority($priority),
      '%EOL%'      => PHP_EOL,
    )));
    flock($this->fp, LOCK_UN);
  }

  /**
   * Formats a time with a strftime() style format.
   *
   * strftime() is deprecated as of PHP 8.1. This formats the same
   * conversion specifiers with date(), in the C locale, so existing
   * time_format settings keep working on every PHP version.
   *
   * @param  string  $format     A strftime() style format
   * @param  integer $timestamp  A Unix timestamp (defaults to now)
   *
   * @return string The formatted time
   */
  static public function formatTime($format, $timestamp = null)
  {
    $timestamp = null === $timestamp ? time() : (int) $timestamp;

    return preg_replace_callback('/%([a-zA-Z%])/', function ($match) use ($timestamp)
    {
      switch ($match[1])
      {
        case 'a': return date('D', $timestamp);
        case 'A': return date('l', $timestamp);
        case 'd': return date('d', $timestamp);
        case 'e': return sprintf('%2d', date('j', $timestamp));
        case 'j': return sprintf('%03d', date('z', $timestamp) + 1);
        case 'u': return date('N', $timestamp);
        case 'w': return date('w', $timestamp);
        case 'V': return date('W', $timestamp);
        case 'b':
        case 'h': return date('M', $timestamp);
        case 'B': return date('F', $timestamp);
        case 'm': return date('m', $timestamp);
        case 'y': return date('y', $timestamp);
        case 'Y': return date('Y', $timestamp);
        case 'C': return sprintf('%02d', intdiv((int) date('Y', $timestamp), 100));
        case 'g': return substr(date('o', $timestamp), -2);
        case 'G': return date('o', $timestamp);
        case 'H': return date('H', $timestamp);
        case 'k': return sprintf('%2d', date('G', $timestamp));
        case 'I': return date('h', $timestamp);
        case 'l': return sprintf('%2d', date('g', $timestamp));
        case 'M': return date('i', $timestamp);
        case 'p': return date('A', $timestamp);
        case 'P': return date('a', $timestamp);
        case 'r': return date('h:i:s A', $timestamp);
        case 'R': return date('H:i', $timestamp);
        case 'S': return date('s', $timestamp);
        case 'T':
        case 'X': return date('H:i:s', $timestamp);
        case 'D':
        case 'x': return date('m/d/y', $timestamp);
        case 'F': return date('Y-m-d', $timestamp);
        case 'c': return date('D M ', $timestamp).sprintf('%2d', date('j', $timestamp)).date(' H:i:s Y', $timestamp);
        case 's': return (string) $timestamp;
        case 'z': return date('O', $timestamp);
        case 'Z': return date('T', $timestamp);
        case 'n': return "\n";
        case 't': return "\t";
        case '%': return '%';
      }

      return $match[0];
    }, $format);
  }

  /**
   * Returns the priority string to use in log messages.
   *
   * @param  string $priority The priority constant
   *
   * @return string The priority to use in log messages
   */
  protected function getPriority($priority)
  {
    return sfLogger::getPriorityName($priority);
  }

  /**
   * Executes the shutdown method.
   */
  public function shutdown()
  {
    if (is_resource($this->fp))
    {
      fclose($this->fp);
    }
  }
}
