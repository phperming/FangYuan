<?php

use Swoole\Database\RedisPool;
use Swoole\Http\Server;
use Swoole\Runtime;
use api\controller\SmsApi;


// 要手动引入文件，这里引入公用的文件
require_once(dirname(__FILE__) . '/PidManager.php');
require_once(dirname(__FILE__) . '/api/common.php');
require_once(dirname(__FILE__) . '/api/controller/SmsApi.php');


/**
 * swoole HTTP 入口执行文件
 * Class httpServer
 */
class httpServer
{


    /**
     * swoole启动命令
     */
    public function start()
    {
	    ini_set('memory_limit', '512M');
        $http = new Swoole\Http\Server('0.0.0.0', 8818);

        $daemonize = true;
        // 配置文件
        $http->set([
            'daemonize' => $daemonize,      // 守护进程
            'reactor_num' => swoole_cpu_num() * 2,
            'worker_num' => swoole_cpu_num() * 4,
            'task_worker_num' => swoole_cpu_num() * 4,             // task任务进程数
            'task_enable_coroutine' => true,    // task任务内也能使用协程
            'max_request' => 8000,
            'backlog' => 65535,
	    'max_coroutine' => 30000,
//	    'worker_max_memory' => 512 * 1024 * 1024,
        ]);

        // 一键开启协程
        Runtime::enableCoroutine();

        // 设置当前工作进程最大协程数量
        Swoole\Coroutine::set([
            'max_coroutine' => 10000,
        ]);

        // 创建redis连接池
        $redisPool = \api\common::redis_inst();

        // 创建DB连接池
        $dbPool = \api\common::db_inst();

        // 初始化 Swoole Table，65536表示存储最大行数，这个不会动态的调整，需要提前算好来
        $table = new \Swoole\Table(131072);
        $table->column('increment', \Swoole\Table::TYPE_INT, 4);
        $table->create();

        // 产品、渠道table
        $channelTable = new \Swoole\Table(8192);
        $channelTable->column('value', \Swoole\Table::TYPE_STRING, 1024);
        $channelTable->column('time', \Swoole\Table::TYPE_INT, 11);
        $channelTable->create();

        // 服务器启动时执行一次
        $http->on('Start', function (Server $server) use ($daemonize) {

            // 查询当前主服务进程的PID
            $mid = $server->master_pid;
            // 没开守护进程不要写pid文件，会导致命令行不能退出
            if ($daemonize) {
                // 写入文件，会覆盖
                file_put_contents(dirname(__FILE__) . "/swoole.pid", $mid);
            }

            echo PHP_EOL . 'Master Server Start, master_id: ' . $mid . PHP_EOL;
        });


        // 每个Worker进程启动或重启时都会执行
        // 如果想使用 Reload 机制实现代码重载入，必须在 onWorkerStart 中 require 你的业务文件，而不是在文件头部。
        // 在 onWorkerStart 调用之前已包含的文件，不会重新载入代码。
        // 可以将公用的、不易变的 php 文件放置到 onWorkerStart 之前。
        // 这样虽然不能重载入代码，但所有 Worker 是共享的，不需要额外的内存来保存这些数据。
        // onWorkerStart 之后的代码每个进程都需要在内存中保存一份
        $http->on('WorkerStart', function (Server $server, $worker_id) {

            // 设置时区
            date_default_timezone_set('Asia/Shanghai');

            echo PHP_EOL . 'Worker Server Start, worker_id: ' . $worker_id . PHP_EOL;
            // TODO 先执行opcache_reset 再 require_once 要使用的文件

            opcache_reset();

            // 平滑重启只对 onWorkerStart 或 onReceive 等在 Worker 进程中 include/require 的 PHP 文件有效。
            // -Server 启动前就已经 include/require 的 PHP 文件，不能通过平滑重启重新加载。
            // 这里引入每个worker进程需要使用到的文件，reload 代码才能生效
            // 递归引用API目录下所有文件
            $this->recursionRequireFile(dirname(__FILE__) . '/api');
        });


        // 监听请求
        $http->on('Request', function (\Swoole\Http\Request $request, \Swoole\Http\Response $response) use ($dbPool, $redisPool, $table, $http, $channelTable) {

            try {
                // 注册在关闭时执行的函数，异常捕获
                register_shutdown_function(function () use ($request) {

                    $error = error_get_last();
                    switch ($error['type'] ?? null) {
                        case E_ERROR :
                        case E_PARSE :
                        case E_CORE_ERROR :
                        case E_COMPILE_ERROR :
                            $message = $error['message'] . PHP_EOL;
                            if ($request) {
                                $message .= '[REQUEST_URI] ' . $request->server['request_uri'] ?? '' . PHP_EOL;
                                $message .= '[REQUEST]' . json_encode($request);
                            }
                            // log or send:
                            // error_log($message);
                            $this->log("handleFatal error: {$message}");
                            break;
                    }
		});


		$ip = $request->server['remote_addr'] ?? '';
		$uid = $request->post['clientId'] ?? 0;
		$req_json = json_encode($request->post);

               // if (in_array($ip , ['34.142.212.74','47.238.109.222','47.238.111.188'])) {
	       //		$this->log("ip:{$ip},userId:{$uid},requestData:{$req_json}",'userIp');   
	      //		$response->end(['code' => -1,'msg' => 'request too height,Please contact customer service']);
               //     return;
		// }
		//

		if ($request->server['request_uri'] == '/stats_check') {
			$start = microtime(true);

                    $stats = [
                        'connections' => $http->stats(),
                        'workers' => [],
                        'time_cost' => 0
                    ];

                    // 获取每个worker的负载情况
                    foreach ($http->workers as $workerId => $worker) {
                        $stats['workers'][$workerId] = [
                            'dispatch_count' => $worker->dispatch_count,
                            'request_count' => $worker->request_count,
                            'coroutine_num' => $worker->coroutine_num,
                            'queue_num' => $worker->queue_num,
                            'last_error' => $worker->getLastError()
                        ];
                    }

                    $stats['time_cost'] = round((microtime(true) - $start)*1000, 2).'ms';
                    $response->end(json_encode($stats));		
		}

                // 使用 Chrome 浏览器访问服务器，会产生额外的一次请求，/favicon.ico
                if ($request->server['path_info'] == '/favicon.ico' || $request->server['request_uri'] == '/favicon.ico') {
                    $response->end();
                    return;
                }

                // 获取路由 如：api/sms_api/order
                $uri = trim($request->server['request_uri'], '/');
                list($module, $controller, $action) = explode('/', $uri);

                // module 首字母小写
                $module = lcfirst($module);

                // controller 首字母大写驼峰式命名
                $controller = $this->parseName($controller);

                // action 首字母小写驼峰式命名
		$action = $this->parseName($action, false);
		
		
		// TODO 可以根据路由来判断是否走协程逻辑
                if ($controller == 'OpenApi') {
                    // 启用协程 Swoole\Coroutine::create
                    go(function () use ($request, $response, $module, $controller, $action, $redisPool, $dbPool, $table, $channelTable) {

                        try {
                            // 根据 $controller, $action 映射到不同的控制器类和方法。
                            // 这里只能写死控制器，要不然报错
                            $result = (new SmsApi($request, $response, $redisPool, $dbPool, $table, $channelTable))->$action();
                            if (!is_string($result)) {
                                $result = json_encode($result);
                            }
                            $response->end($result);
                        } catch (\Exception $exception) {
                            // 记录异常信息
                            $this->log("SmsApi Request Exception: " . $exception->getMessage());

                            // 根据情况决定是否需要结束响应，以尝试关闭连接
                            $response->end('');
                        } catch (\Throwable $throwable) {
                            // 记录异常信息
                            $this->log("SmsApi Request Throwable: " . $throwable->getMessage());

                            // 根据情况决定是否需要结束响应，以尝试关闭连接
                            $response->end('');
                        }
                    });
                } elseif ($controller == 'Task') {
                    // 同步数据逻辑，异步执行，不影响主流程
                    $http->task(true);
                    $response->end('ok');
                } else {
                    $response->end('error'.$controller);
                }

            } catch (\Exception $e) {
                // 记录异常信息
                $this->log("Request Exception: " . $e->getMessage());

                // 根据情况决定是否需要结束响应，以尝试关闭连接
                $response->end('');
            } catch (\Throwable $t) {
                // 记录异常信息
                $this->log("Request Throwable: " . $t->getMessage());

                // 根据情况决定是否需要结束响应，以尝试关闭连接
                $response->end('');
            }

        });


        // 当 Worker/Task 进程发生异常后会在 Manager 进程内回调此函数。
        $http->on('WorkerError', function (Server $server, int $worker_id, int $worker_pid, int $exit_code, int $signal) {
            $this->log("WorkerError log: worker_id: {$worker_id}, worker_pid: {$worker_pid}, exit_code: {$exit_code}, signal: {$signal}, server: " . json_encode($server));
            echo PHP_EOL . "Swoole Worker Error" . PHP_EOL;
        });


        // 处理 Task 任务逻辑
        $http->on('Task', function (Swoole\Server $server, Swoole\Server\Task $task) use ($table, $redisPool) {
            $this->log("OnTask执行, task_id: {$task->id}", 'count');
            $this->clearTable($table, $redisPool);
            $task->finish(true); //完成任务，结束并返回数据
        });

        // 处理 Task 任务的结果
        $http->on('Finish', function (Server $server, $task_id, $data) {
            $this->log("Task OnFinish 执行完成, task_id: {$task_id}", 'count');
        });

        // 在服务器关闭前同步数据
        $http->on('Shutdown', function (Server $server) use ($table, $redisPool) {
            $this->log("OnShutdown执行...", 'count');
            $this->clearTable($table, $redisPool);
            $this->log("OnShutdown执行完成", 'count');
        });

        echo PHP_EOL . "Swoole HTTP Server Start" . PHP_EOL;

        $http->start();
    }


    /**
     * 定义一个函数来清空 Swoole\Table
     * @param \Swoole\Table $table
     * @param $snapshotKeys
     */
    public function clearTable(\Swoole\Table $table, RedisPool $redisPool)
    {
        try {

            // 启用协程
            go(function () use ($table, $redisPool) {

                $begin_time = time();

                $this->log("执行clearTable任务", 'count');

                // 当前小时
                $now_hour = date('YmdH', time());
                // 需要删除的键，table里面的键不能一直积累，如果是前一天的数据需要清理，del不能在table循环时调用
                $delKey = [];
                // 总计这次同步了多少个键
                $keyCount = 0;
                // 这次需要同步的数据  key => count
                $syncData = [];
                // 按产品、渠道每小时分类，这次需要同步的数据  key => count
                $hourSyncData = [];
                foreach ($table as $k => $v) {

                    $keyCount++;
                    $redis_key = $k;
                    $count = $v['increment'];

                    // 格式：sms:user_request_num:20241202:10004:2:34:TH
                    $redis_key_arr = explode(':', $redis_key);
                    $day = $redis_key_arr[2] ?? 0;
                    $now_day = date('Ymd', time());
                    if ($day != $now_day) {
                        $delKey[] = $redis_key;
                    }

                    if ($count > 0) {
                        $syncData[$redis_key] = $count;

                        // 分类，按产品、渠道每小时分类：sms:hour_request_num:[PERIOD]:[PRODUCT_ID]:[CHANNEL_ID]
                        // sms:hour_request_error_num:[PERIOD]:[PRODUCT_ID]:[CHANNEL_ID]
                        if (count($redis_key_arr) == 7) {
                            if ($redis_key_arr[1] == 'user_request_num') {
                                $hour_key = "sms:hour_request_num:{$now_hour}:{$redis_key_arr[4]}:{$redis_key_arr[5]}";
                            } else {
                                $hour_key = "sms:hour_request_error_num:{$now_hour}:{$redis_key_arr[4]}:{$redis_key_arr[5]}";
                            }

                            // 存在则累加
                            if (isset($hourSyncData[$hour_key])) {
                                $hourSyncData[$hour_key] = $hourSyncData[$hour_key] + $count;
                            } else {
                                $hourSyncData[$hour_key] = $count;
                            }
                        }
                    }
                }

                $hourKeyCount = count($hourSyncData);
                $this->log("执行clearTable任务, 检测到当前需要同步 {$keyCount} 条数据, 小时数据需要同步 {$hourKeyCount} 条数据, 同步中...", 'count');

                // 先减去table数据，防止下一个task任务重复执行
                foreach ($syncData as $k1 => $count1) {
                    // 因为是需要递增，这里需要减去原先的数据
                    $table->decr($k1, 'increment', $count1);
                }

                $this->log("执行clearTable任务, count: {$keyCount}, table数据已减去对应的值, redis同步中...", 'count');

                // 循环删除键
                if ($delKey) {
                    // 总的要删除的键数量
                    $delKeyCount = count($delKey);
                    // 统计删除成功的键
                    $delKeySuccCount = 0;
                    foreach ($delKey as $k2) {
                        $rs = $table->del($k2);
                        if ($rs) {
                            $delKeySuccCount++;
                        }
                    }

                    $this->log("执行clearTable任务, del table key, count: {$delKeyCount}, succ_count: {$delKeySuccCount}", 'count');
                }

                // 同步redis数据
                // 连接池获取一个redis实例
                $redis = $redisPool->get();

                // 优化：批量执行，管道命令
                $batchSize = 1000;
                foreach (array_chunk($syncData, $batchSize, true) as $batch) {

                    // 开启管道
                    $pipe = $redis->multi(Redis::PIPELINE);

                    foreach ($batch as $k2 => $count2) {
                        $pipe->incrBy($k2, $count2);
                    }
                    // 获取并处理结果 是一个数组，返回递增后的值 如 [3,5]
                    $results = $pipe->exec();

                    // 管道2
                    $pipe2 = null;
                    $i = 0;
                    $c = 0;
                    foreach ($batch as $k3 => $count3) {
                        $new_count = $results[$i] ?? 0;
                        if ($new_count == $count3) {  // 如果是第一次添加
                            $expire_time = 48 * 3600;  // 设置过期时间为48小时
                            if (!$pipe2) {
                                $pipe2 = $redis->multi(Redis::PIPELINE);
                            }
                            $pipe2->expire($k3, $expire_time);
                            $c++;
                        }
                        $i++;
                    }
                    if ($pipe2) {
                        $results2 = $pipe2->exec();
                        if ($results2) {
                            $this->log("执行clearTable任务, 批量 sync redis, 设置过超时时间 {$c} 个", 'count');
                        }
                    }

                    $this->log("执行clearTable任务, 批量 sync redis, count: {$batchSize}", 'count');
                }

                // 每小时请求量数据同步
                foreach (array_chunk($hourSyncData, $batchSize, true) as $hourBatch) {

                    // 开启管道
                    $pipe3 = $redis->multi(Redis::PIPELINE);

                    foreach ($hourBatch as $k4 => $count4) {
                        $pipe3->incrBy($k4, $count4);
                    }
                    // 获取并处理结果 是一个数组，返回递增后的值 如 [3,5]
                    $results3 = $pipe3->exec();

                    // 管道2
                    $pipe4 = null;
                    $hi = 0;
                    $hc = 0;
                    foreach ($hourBatch as $k5 => $count5) {
                        $hnew_count = $results3[$hi] ?? 0;
                        if ($hnew_count == $count5) {  // 如果是第一次添加
                            $expire_time = 48 * 3600;  // 设置过期时间为48小时
                            if (!$pipe4) {
                                $pipe4 = $redis->multi(Redis::PIPELINE);
                            }
                            $pipe4->expire($k5, $expire_time);
                            $hc++;
                        }
                        $hi++;
                    }
                    if ($pipe4) {
                        $results4 = $pipe4->exec();
                        if ($results4) {
                            $this->log("执行clearTable任务, 批量每小时 sync redis, 设置过超时时间 {$hc} 个", 'count');
                        }
                    }

                    $this->log("执行clearTable任务, 批量每小时 sync redis, count: {$batchSize}", 'count');
                }

                // redis实例返还连接池
                $redisPool->put($redis);

                $this->log("执行clearTable任务, sync redis, count: {$keyCount}", 'count');

                $end_time = time();
                $sub_time = $end_time - $begin_time;

                $this->log("执行clearTable任务, 已完成, 花费时间: {$sub_time}s", 'count');

            });

        } catch (\Exception $exception) {
            // 记录异常信息
            $this->log("执行clearTable任务报错 Exception: " . $exception->getMessage(), 'count');
        } catch (\Throwable $throwable) {
            // 记录异常信息
            $this->log("执行clearTable任务报错 Throwable: " . $throwable->getMessage(), 'count');
        }
    }


    /**
     * swoole停止命令
     * @param PidManager $manager
     */
    public function stop(PidManager $manager)
    {
        if (!$manager->isRunning()) {
            echo PHP_EOL . 'no swoole http server process running.' . PHP_EOL;
            return;
        }

        echo PHP_EOL . 'Stopping swoole http server...' . PHP_EOL;

        $isRunning = $manager->killProcess(SIGTERM, 15);

        if ($isRunning) {
            echo PHP_EOL . 'Unable to stop the swoole_http_server process.' . PHP_EOL;
            return;
        }

        echo PHP_EOL . "> success" . PHP_EOL;
    }


    /**
     * swoole平滑重启命令
     * @param PidManager $manager
     */
    public function reload(PidManager $manager)
    {
        if (!$manager->isRunning()) {
            echo PHP_EOL . 'no swoole http server process running.' . PHP_EOL;
            return;
        }

        echo PHP_EOL . 'Reloading swoole http server...' . PHP_EOL;

        if (!$manager->killProcess(SIGUSR1)) {
            echo PHP_EOL . '> failure' . PHP_EOL;

            return;
        }

        echo PHP_EOL . '> success' . PHP_EOL;
    }


    /**
     * swoole 重启命令
     * @param httpServer $httpServer
     * @param PidManager $manager
     */
    public function restart(httpServer $httpServer, PidManager $manager)
    {
        if ($manager->isRunning()) {
            $this->stop($manager);
        }

        $httpServer->start();
    }


    /**
     * 名称格式转换
     * @param $name
     * @param bool $ucfirst 是否首字母大写
     * @return string
     */
    public function parseName($name, $ucfirst = true)
    {
        $nameArr = explode('_', $name);
        $nameNew = [];
        foreach ($nameArr as $item) {
            if ($ucfirst) {
                array_push($nameNew, ucfirst($item));
            } else {
                array_push($nameNew, lcfirst($item));
            }
        }
        $name = implode('', $nameNew);

        return $name;
    }


    /**
     * 递归require文件
     * @param $path
     */
    public function recursionRequireFile($path)
    {
        $dh = opendir($path);   // 打开目录
        while (($d = readdir($dh)) != false) {
            // 逐个文件读取，添加!=false条件，是为避免有文件或目录的名称为0
            if ($d == '.' || $d == '..') {  // 判断是否为.或..，默认都会有
                continue;
            }

            $filePath = $path . '/' . $d;
            if (is_dir($filePath)) {   // 如果为目录
                $this->recursionRequireFile($filePath);    // 继续读取该目录下的目录或文件
            } else {
                // 如果是文件，则require
                //echo 'require ' . $filePath . PHP_EOL;
                require_once($filePath);
            }
        }
    }


    /**
     * 记录日志
     */
    public function log($log, $filename = 'error', $prefix = 'app')
    {
        $path = dirname(__FILE__) . '/log/' . date('Ym');
        !file_exists($path) && @mkdir($path, 0755, true);
        $datetime = date("Y-m-d H:i:s");
        file_put_contents($path . "/{$prefix}_{$filename}.log", "[{$datetime}] {$log}" . PHP_EOL, FILE_APPEND);

        echo "[{$datetime}] {$log}" . PHP_EOL;
    }


}

// 设置时区
date_default_timezone_set('Asia/Shanghai');

// 通过命令行参数传递要执行的命令 start|stop|reload|restart
global $argv;

$command = $argv[1] ?? 'start';

if(!in_array($command, ['start', 'stop', 'reload', 'restart'])) {
    echo PHP_EOL . "command not found..." . PHP_EOL;
}

$manager = new PidManager(dirname(__FILE__) . "/swoole.pid");

$http_server = new httpServer();

if($command == 'start'){

    $http_server->start();

}elseif ($command == 'stop'){

    $http_server->stop($manager);

}elseif ($command == 'reload') {

    $http_server->reload($manager);

}elseif ($command == 'restart') {

    $http_server->restart($http_server, $manager);

}



