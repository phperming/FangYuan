<?php
namespace api\service;

use api\common;
use Swoole\Database\PDOConfig;
use Swoole\Database\PDOPool;

require_once(dirname(__DIR__) . '/common.php');


/**
 * Db 简单复用
 */
class DbConnect
{

    static $map = null;


    static function instance()
    {
        $conf = common::getConfig()['DB'];

        $dbPool = new PDOPool((new PDOConfig)
            ->withHost($conf['hostname'])
            ->withPort($conf['hostport'])
            ->withDbName($conf['database'])
            ->withCharset($conf['charset'])
            ->withUsername($conf['username'])
            ->withPassword($conf['password']), $conf['pool_size']
        );

        return $dbPool;
    }


    static function get()
    {
        if (isset(static::$map)) {
            $dbPool = static::$map;
        } else {
            $dbPool = static::instance();
            static::$map = $dbPool;
        }
        return $dbPool;
    }


    //static $map = null;

    //static function instance()
    //{
    //    $conf = common::getConfig()['DB'];
    //    $pdo_dns = "mysql:host={$conf['hostname']};dbname={$conf['database']};charset={$conf['charset']}";
    //    $pdo = new \PDO($pdo_dns, $conf['username'], $conf['password']);
    //    return $pdo;
    //}
    //
    //static function get()
    //{
    //    //if (isset(static::$map)) {
    //    //    $pdo = static::$map;
    //    //} else {
    //    //    $pdo = static::instance();
    //    //    static::$map = $pdo;
    //    //}
    //    $pdo = static::instance();
    //    return $pdo;
    //}
}
