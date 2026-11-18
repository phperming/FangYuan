<?php
namespace app\api\service;

use \Redis;

/**
 * redis
 */
class Xredis
{
    static $map = [];

    static function instance($db = 0)
    {
        $redis = new Redis();
        $conf = config('config.REDIS_DB');
        $redis->connect($conf['host'], $conf['port']);
        $conf['password'] && $redis->auth($conf['password']);
        $db && $redis->select($db);
        return $redis;
    }

    static function get($db = 0)
    {
        if (isset(static::$map[$db])) {
            $redis = static::$map[$db];
            $ping = $redis->ping();
            if (!$ping) {
                $redis = static::instance($db);
                static::$map[$db] = $redis;
            }
        } else {
            $redis = static::instance($db);
            static::$map[$db] = $redis;
        }
        return $redis;
    }
}
