<?php
namespace api\service;

use api\common;
use Redis;
use Swoole\Database\RedisConfig;
use Swoole\Database\RedisPool;

require_once(dirname(__DIR__) . '/common.php');

/**
 * redis连接池，创建连接池使用单例
 */
class Xredis
{
    static $map = [];

    static function instance($db = 0)
    {
        $conf = common::getConfig()['REDIS_DB'];

        // 连接池
        $redisPool = new RedisPool((new RedisConfig)
            ->withHost($conf['host'])
            ->withPort($conf['port'])
            ->withAuth($conf['password'])
            ->withDbIndex($db)
            ->withTimeout(1), $conf['pool_size']
        );

        return $redisPool;
    }


    static function get($db = 0)
    {
        if (isset(static::$map[$db])) {
            $redisPool = static::$map[$db];
        } else {
            $redisPool = static::instance($db);
            static::$map[$db] = $redisPool;
        }
        return $redisPool;
    }

}
