<?php

namespace api\controller;


use api\common;
use api\service\Db;
use Swoole\Http\Request;
use Swoole\Http\Response;
use Swoole\Database\RedisPool;
use Swoole\Database\PDOPool;
use Swoole\Table;

require_once(dirname(__DIR__) . '/common.php');
require_once(dirname(__DIR__) . '/service/Db.php');


/**
 * 对外API基类
 */
class OpenApiBase
{

    // 接收请求
    public $request;

    // 请求响应
    public $response;

    // post 参数
    public $post;

    // redis连接池
    public $redisPool;

    // DB连接池
    public $dbPool;

    // 共享内存表table，用来统计用户请求等信息
    public $table;

    // 共享内存表table，用户存储渠道、产品、用户等信息
    public $channelTable;

    // 是否触发用户快没钱机制
    public $is_mark;


    public function __construct(Request $request, Response $response, RedisPool $redisPool, PDOPool $dbPool, Table $table, Table $channelTable)
    {
        // 参数初始化赋值
        $this->request = $request;
        $this->response = $response;

        $this->post = $request->post;

        // 如果post没有数据
        if (!isset($this->post['uid'])) {
            $rawContent = $this->request->rawContent();
            $rawContent = $rawContent ? json_decode($rawContent, true) : [];
            if ($rawContent) {
                $this->post = $rawContent;
            }
        }

        $this->redisPool = $redisPool;
        $this->dbPool = $dbPool;
        $this->table = $table;
        $this->channelTable = $channelTable;
    }


    /**
     * 用户鉴权校验
     * @param $uid
     * @param $token
     */
    public function userAuth()
    {
        $uid = $this->post['clientId'] ?? '';
        $token = $this->post['apiKey'] ?? '';

	if (!$token || strlen($token) > 32) {
            return 1002;       // token错误
        }

        if (!$uid || !is_numeric($uid) || strlen($uid) > 5) {
            return 1003;       // 用户uid错误
        }
        // 判断token是否有效
        // 先查询redis
        //$redis = common::redis_inst();

        $user_key = common::redis_kmap('user_key', ['[USER_ID]' => $uid]);

        // 2024.12.17 优化，先从内存表中取数据
        $user = null;
        $tableData = $this->channelTable->get($user_key);
        if ($tableData) {
            // 还需要判断时间，2分钟失效
            $table_time = $tableData['time'] ?? 0;
            if (($table_time + 120) > time()) {
                $user = $tableData['value'] ?? '';
                $user = $user ? json_decode($user, true) : null;
            }
        }

        if (!$user) {
            // 连接池获取一个redis实例
            $redis = $this->redisPool->get();

            $user = $redis->get($user_key);
            $user = $user ? json_decode($user, true) : null;

            if (!$user) {

                // 连接池获取一个DB实例
                $pdo = $this->dbPool->get();

                $sql = <<<EOF
                        SELECT
                            a.id AS user_id,
                            a.username,
                            a.status,
                            a.is_integral_mark,
                            a.is_mark,
                            b.api_token 
                        FROM
                            user AS a
                            LEFT JOIN user_secret AS b ON a.id = b.user_id 
                        WHERE
                            a.id = {$uid};
EOF;
                $user = Db::find($pdo, $sql);

                // DB实例返还连接池
                $this->dbPool->put($pdo);

                if ($user) {
                    // 反写redis
                    $json_data = $user ? json_encode($user) : null;
                    $redis->set($user_key, $json_data);
                }
            }

            // redis实例返还连接池
            $this->redisPool->put($redis);

            // 写入table
            if ($user) {
                $this->channelTable->set($user_key, ['value' => json_encode($user), 'time' => time()]);
            }
        }

        if (!$user) {
            return 1005;      // 用户不存在
        }

        if ($user['api_token'] != $token) {
            return 1002;      // token错误
        }

        if ($user['status'] != 1) {
            return 1004;      // 用户不可用
        }

        $is_integral_mark = $user['is_integral_mark'] ?? 0;
        if ($is_integral_mark == 1) {
            return 1014;      // 用户余额不足
        }

        $is_mark = $user['is_mark'] ?? 0;
        $this->is_mark = $is_mark;

        return 0;
    }


}




