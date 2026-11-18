<?php

namespace app\api\service;


use app\api\service\sourceApi\ApiEighteen;
use app\api\service\sourceApi\ApiEleven;
use app\api\service\sourceApi\ApiFiveteen;
use app\api\service\sourceApi\ApiFourteen;
use app\api\service\sourceApi\ApiNine;
use app\api\service\sourceApi\ApiSeventeen;
use app\api\service\sourceApi\ApiTen;
use app\api\service\sourceApi\ApiThirteen;
use app\api\service\sourceApi\ApiTwelve;
use app\api\service\sourceApi\Api;
use app\api\service\sourceApi\ApiEight;
use app\api\service\sourceApi\ApiFive;
use app\api\service\sourceApi\ApiFour;
use app\api\service\sourceApi\ApiSeven;
use app\api\service\sourceApi\ApiSix;
use app\api\service\sourceApi\ApiSixteen;
use app\api\service\sourceApi\ApiThree;
use app\api\service\sourceApi\ApiTwo;
use Swoole\Coroutine;
use Swoole\Runtime;
use think\Cache;
use think\facade\Db;
use think\Exception;
use think\facade\Queue;
use think\Validate;

/**
 * 轮询获取验证码
 */
class SwoolePollingPhoneCodeService extends BaseService
{

    private $log_class = 'SwoolePollingPhoneCodeService';

    private $begin_time;

    private $end_time;

    private $period_valid;

    private $task_ids;

    private $task_type;

    private $task_type_arr;

    private $period_type;

    private $scripts_num;

    public function __construct($task_type = 2, $task_ids = '', $begin_time = '', $period_type = 0, $num = 1)
    {
        // 周期，6分钟
        $this->period_valid = config('api.SOURCE_TWO')['period_valid'];

        if ($task_type == 1 || $task_type == 10) {
            // 资源方一，运行5分半的数据
            $this->period_valid = 330;
        }

        if ($begin_time) {
            $this->begin_time = $begin_time;
        } else {
            // 运行6分钟内的数据
            $this->begin_time = time() - ($this->period_valid);
        }

        $this->end_time = time();

        $this->task_ids = $task_ids;

        $this->task_type = $task_type;

        $this->task_type_arr = $task_type ? explode(',', $task_type) : [];

        $this->period_type = $period_type;

        // 脚本数量，通过数量来取模
        $this->scripts_num = $num;
    }


    public function exec()
    {
        try {
            this_log("{$this->log_class} begin, task_type：{$this->task_type}, period_type: {$this->period_type}");
            $startTime = $this->microtime_float();

            $is_reload = $this->settle();

            $endTime = $this->microtime_float();
            $sub_time = $endTime - $startTime;
            this_log("{$this->log_class} end, task_type：{$this->task_type}, period_type: {$this->period_type}, execution time：" . $sub_time . " s");

            // 2023.12.19
            // 对于超时脚本特殊记录
            $is_push = false;    // 是否推送消息
            if (in_array(4, $this->task_type_arr)) {
                if ($sub_time > 60) {
                    $is_push = true;
                    this_log("{$this->log_class}, task_type：{$this->task_type}, period_type: {$this->period_type}, execution time：" . $sub_time . " s", 'timeout');
                }
            } else {
                if ($sub_time > 30) {
                    $is_push = true;
                    this_log("{$this->log_class}, task_type：{$this->task_type}, period_type: {$this->period_type}, execution time：" . $sub_time . " s", 'timeout');
                }
            }
            // 如果存在死锁
            if ($is_reload) {
                $is_push = true;
                this_log("{$this->log_class}, task_type：{$this->task_type}, period_type: {$this->period_type}, execution time：" . $sub_time . " s, is_reload: {$is_reload}", 'timeout');
            }

            if ($is_push) {
                // redis里面记录的次数加1
                $redis = redis_inst();
                $crontab_timeout_num_key = redis_kmap('crontab_timeout_num_key', ['[DATE]' => date('Ymd')]);
                $new_num = $redis->incrBy($crontab_timeout_num_key, 1);
                // 查询过期时间
                $ttl = $redis->ttl($crontab_timeout_num_key);
                this_log("{$this->log_class}, task_type：{$this->task_type}, period_type: {$this->period_type}, new_num: {$new_num}, 脚本超时, new_num: {$new_num}, ttl: {$ttl}", 'timeout');
                if ($new_num == 1 || $ttl == -1) {
                    // 两个小时过期
                    $expire_time = 1 * 3600;
                    $redis->expire($crontab_timeout_num_key, $expire_time);
                    this_log("{$this->log_class}, task_type：{$this->task_type}, period_type: {$this->period_type}, new_num: {$new_num}, 设置脚本过期时间：{$ttl}", 'timeout');
                }
                // 重启满2次就生效
                if ($new_num >= 1 && $new_num <= 5) {
                    // 自动脚本重启
                    $command = "sudo php /home/wwwroot/tpSnowflakeSms/think swoole reload";
                    $rs = shell_exec($command);
                    this_log("{$this->log_class}, task_type：{$this->task_type}, period_type: {$this->period_type}, new_num: {$new_num}, 脚本重启结果：{$rs}", 'timeout');
                }
                if ($new_num > 5) {
                    // 自动脚本重启
                    $command = "sudo php /home/wwwroot/tpSnowflakeSms/think swoole reload";
                    $rs = shell_exec($command);
                    this_log("{$this->log_class}, task_type：{$this->task_type}, period_type: {$this->period_type}, new_num: {$new_num}, 脚本重启结果：{$rs}", 'timeout');
                }
            }

        } catch (\Exception $exception) {

            this_log("{$this->log_class} Script execution exception:" . $exception->getMessage());
            this_log("{$this->log_class} Script execution exception File:" . $exception->getFile() . " Line:" . $exception->getLine());
            this_log("{$this->log_class} Script execution exception:" . $exception->getTraceAsString());
        }
    }


    /**
     * 处理逻辑
     */
    public function settle()
    {

        // 是否满足重启swoole的条件
        $is_reload = 0;

        //echo date('Y-m-d H:i:s', $this->begin_time) . PHP_EOL;
        //echo date('Y-m-d H:i:s', $this->end_time) . PHP_EOL;exit;
        this_log("{$this->log_class} 轮询获取验证码，task_type：{$this->task_type}, period_type: {$this->period_type}, 开始时间：" . date('Y-m-d H:i:s', $this->begin_time) . ", 结束时间：" . date('Y-m-d H:i:s', $this->end_time));
        // 获取表标识
        $order_mark_arr = getMonthByInterval($this->begin_time, $this->end_time);

        // 循环查询满足条件的数据
        $dbdata = [];
        foreach ($order_mark_arr as $mark) {

            $table_name = 'order_' . $mark;

            $query = Db::table($table_name)
                ->where('status', 0)
                ->where('create_time', '>=', $this->begin_time)
                ->where('create_time', '<=', $this->end_time);

            // 查询指定资源方数据
            if ($this->task_type) {
                // 兼容多个
                $query = $query->where('source_type', 'in', $this->task_type_arr);
            }

            // 如果传了指定订单ID
            if ($this->task_ids) {
                $search_task_ids = explode(',', $this->task_ids);
                $query = $query->where('task_id', 'in', $search_task_ids);
            }
            $temp_data = $query->select()->toArray();

            $dbdata = array_merge($dbdata, $temp_data);
        }

        if (!$dbdata) {
            this_log("{$this->log_class}, task_type：{$this->task_type}, period_type: {$this->period_type}, 未找到满足条件的数据，退出");
            return 0;
        }

        if ($this->scripts_num > 1) {
            $data = [];
            $user_ids = [];
            foreach ($dbdata as $item) {
                $user_id = (int)$item['user_id'];
                // 取模
                $mod = $user_id % $this->scripts_num;

                if ($mod == $this->period_type) {
                    $data[] = $item;

                    if (!in_array($user_id, $user_ids)) {
                        $user_ids[] = $user_id;
                    }
                }
            }
            if (!$data) {
                this_log("{$this->log_class}, task_type：{$this->task_type}, period_type: {$this->period_type}, 当前区间用户未找到满足条件的数据，退出");
                return 0;
            }
        } else {
            $data = $dbdata;
            $user_ids = [];
        }

        $count = count($data);

        // 查询渠道秘钥等信息
        $channel_config = $this->getRedisChannelConfig();

        $productMap = [];
        if (in_array($this->task_type, [3,14,16])) {

            // 查询产品映射关系
            $productMap = Db::table('products')
                ->column('*', 'product_id');

        }

        this_log("{$this->log_class} 轮询获取验证码，task_type：{$this->task_type}, period_type: {$this->period_type}, 找到订单数：" . count($data) . ", 开始时间：" . date('Y-m-d H:i:s', $this->begin_time) . ", 结束时间：" . date('Y-m-d H:i:s', $this->end_time) . ", user_ids: " . implode(',', $user_ids));
        if (Coroutine::getCid() > 0) {
            $chan = new Coroutine\Channel($count);
            foreach ($data as $order) {
                $source_type = $order['source_type'];
                if ($source_type == 3) {
                    $source_type = $order['source_type'];
                    if (in_array($source_type ,[3,14,16])) {
                        $key_d = "p".$source_type;
                        // 获取对应的产品ID
                        $productInfo = $productMap[$order['product_id']] ?? [];
                        $act = $productInfo[$key_d] ?? '';

                        $order['act'] = $act;
                    }
                }


                // 使用协程方式
                Coroutine::create(function () use ($order, $channel_config, $chan) {

                    // 订单处理
//                    this_log("{$this->log_class} 协程处理订单，task_type：{$this->task_type}, period_type: {$this->period_type}");

                    $this->settleOrder($order, $channel_config, $chan);

                });
            }
//            this_log("协程执行完成");
            // 使用Coroutine\Channel方式，挂起等待，来一个处理一个
            for ($i = 1; $i <= $count; $i++) {
                $item = $chan->pop();
//                this_log("订单处理".json_encode($item));
                $handleOrder = $item['order'];
                $handleApiParam = $item['api_param'];

                if (!$handleOrder || !$handleApiParam) {
                    continue;
                }

                $task_id = $handleOrder['task_id'];
                //$source_task_id = $handleOrder['source_task_id'];
                $source_type = $handleOrder['source_type'];

                // 注意：里面涉及到的数据库ORM操作等，在协程立会报错，这里放到协程外面处理
                $rs = $this->handleOrder($handleOrder, $handleApiParam, true, true);
                if ($rs === true) {
                    this_log("已完成ok，task_id: {$task_id}, source_type：{$source_type}, period_type: {$this->period_type}");
                } else {
                    this_log("已完成fail, task_id: {$task_id}, source_type：{$source_type}, period_type: {$this->period_type}, 详细报错信息可以查询 app_api.log 文件");

                    if (strpos($rs, "1205 Lock wait timeout exceeded") !== false) {
                        // 数据库出现死锁
                        $is_reload = 1;

                        this_log("{$this->log_class}, task_id: {$task_id}, source_type：{$source_type}, task_type：{$this->task_type}, period_type: {$this->period_type}, 检测到死锁, $rs", 'timeout');
                    }
                }
            }
        } else {
            Coroutine\run(function () use ($data, $channel_config, $count) {
                $chan = new Coroutine\Channel($count);
                foreach ($data as $order) {

                    $source_type = $order['source_type'];
                    if ($source_type == 3) {
                        // 获取对应的产品ID
                        $productInfo = $productMap[$order['product_id']] ?? [];
                        $act = $productInfo['p3'] ?? '';

                        $order['act'] = $act;
                    }


                    // 使用协程方式
                    Coroutine::create(function () use ($order, $channel_config, $chan) {

                        // 订单处理
                        this_log("{$this->log_class} 轮询获取验证码，task_type：{$this->task_type}, period_type: {$this->period_type}, 订单：" . json_encode($order));

                        $this->settleOrder($order, $channel_config, $chan);

                    });
                }

                // 使用Coroutine\Channel方式，挂起等待，来一个处理一个
                for ($i = 1; $i <= $count; $i++) {
                    $item = $chan->pop();
                    $handleOrder = $item['order'];
                    $handleApiParam = $item['api_param'];

                    if (!$handleOrder || !$handleApiParam) {
                        continue;
                    }

                    $task_id = $handleOrder['task_id'];
                    //$source_task_id = $handleOrder['source_task_id'];
                    $source_type = $handleOrder['source_type'];

                    // 注意：里面涉及到的数据库ORM操作等，在协程立会报错，这里放到协程外面处理
                    $rs = $this->handleOrder($handleOrder, $handleApiParam, true, true);
                    if ($rs === true) {
                        this_log("已完成ok，task_id: {$task_id}, source_type：{$source_type}, period_type: {$this->period_type}");
                    } else {
                        this_log("已完成fail, task_id: {$task_id}, source_type：{$source_type}, period_type: {$this->period_type}, 详细报错信息可以查询 app_api.log 文件");

                        if (strpos($rs, "1205 Lock wait timeout exceeded") !== false) {
                            // 数据库出现死锁
                            $is_reload = 1;

                            this_log("{$this->log_class}, task_id: {$task_id}, source_type：{$source_type}, task_type：{$this->task_type}, period_type: {$this->period_type}, 检测到死锁, $rs", 'timeout');
                        }
                    }
                }
            });
        }
        return $is_reload;
    }


    /**
     * 单个订单处理逻辑
     * @param $order
     */
    public function settleOrder($order, $channel_config, $chan)
    {
        try {
            $task_id = $order['task_id'];
            $source_task_id = $order['source_task_id'];
            $status = $order['status'];
            $source_type = $order['source_type'];
            $channel_id = $order['channel_id'];
            $phone = $order['phone'];
	    $country_code = $order['country_code'];
	    $product_id = $order['product_id'];
            $imsi = $order['imsi'] ?? '';

            if ($status != 0) {
                $chan->push([
                    'order' => '',
                    'api_param' => '',
                ]);
                return true;
            }

            $apiResult = [];
            // 调用API code接口
            $apiChannel = [
                'channel' => $channel_config[$channel_id]['channel'] ?? '',
                'secretkey' => $channel_config[$channel_id]['secretkey'] ?? '',
                'curl_ip' => $channel_config[$channel_id]['curl_ip'] ?? '',
            ];

            if ($source_type == 1) {      // 资源方一
                $apiParam = [
                    'taskid' => $source_task_id,
                ];
                $api = new Api();
                $apiResult = $api->code($apiParam, $apiChannel);
                $code = $apiResult['code'] ?? -1;
                $vcode = $apiResult['vcode'] ?? '';

            } elseif ($source_type == 2) {    // 资源方二
                $apiParam = [
                    'orderId' => $source_task_id,
                ];
                $apiTwo = new ApiTwo();
                $apiResult = $apiTwo->smsInfo($apiParam, $apiChannel);
                $code = $apiResult['code'] ?? -1;
                $vcode = $apiResult['data']['code'] ?? '';
                if ($code == 1001) {    // 成功
                    $code = 0;
                }

            } elseif ($source_type == 3) {      // 资源方三

                $apiParam = [
                    'taskIds' => [
                        [
                            'taskId' => $source_task_id,
                        ]
                    ]
                ];
                $apiThree = new ApiThree();
                $apiResult = $apiThree->code($apiParam, $apiChannel);
                $code = $apiResult['status'] ?? -1;
                $vcode = $apiResult['codes'][0]['code'] ?? '';
                $imsi= $apiResult['codes'][0]['imsi'] ?? '';

                if ($vcode) {
                    // 提取数字
                    $vcode = $this->matchCode($product_id, $vcode);
                }

            } elseif ($source_type == 4) {      // 资源方四

                $apiParam = [
                    'taskIds' => [
                        [
                            'taskId' => $source_task_id,
                        ]
                    ]
                ];
                $apiFour = new ApiFour();
                $apiResult = $apiFour->code($apiParam, $apiChannel);
                $code = $apiResult['status'] ?? -1;
                $vcode = $apiResult['codes'][0]['code'] ?? '';
                $imsi= $apiResult['codes'][0]['imsi'] ?? '';

                if ($vcode) {
                    // 提取数字
                    $vcode = $this->matchCode($product_id, $vcode);
                }

            } elseif ($source_type == 5) {      // 资源方五

                $apiParam = [
                    'orderNo' => $source_task_id,
                ];
                $apiFive = new ApiFive();
                $apiResult = $apiFive->getCode($apiParam, $apiChannel);
                $code = $apiResult['status'] ?? -1;
                $vcode = $apiResult['code'] ?? '';

                if ($code == 200) {     // 成功
                    $code = 0;
                } else {
                    $code = -1;
                }

            } elseif ($source_type == 6) {      // 资源方六

                $apiParam = [
                    'orderId' => $source_task_id,
                ];
                $apiSix = new ApiSix();
                $apiResult = $apiSix->getStatus($apiParam, $apiChannel);
                $result = explode(":",$apiResult);

                if (isset($result[0]) && $result[0] == 'STATUS_OK') {     // 成功
                    $code = 0;
                    $vcode = $result[1];
                } else {
                    $code = -1;
                    $vcode = '';
                }

            }  elseif ($source_type == 7) {       // 资源方七

                $apiParam = [
                    'orderId' => $source_task_id,
                ];
                $apiSix = new ApiSeven();
                $apiResult = $apiSix->getStatus($apiParam, $apiChannel);
                $result = explode(":",$apiResult);

                if (isset($result[0]) && $result[0] == 'STATUS_OK') {     // 成功
                    $code = 0;
                    $vcode = $result[1];
                } else {
                    $code = -1;
                    $vcode = '';
                }

            } elseif ($source_type == 8) {      // 资源方八

                $apiParam = [
                    'orderNo' => $source_task_id,
                ];
                $apiFive = new ApiEight();
                $apiResult = $apiFive->getCode($apiParam, $apiChannel);
                $code = $apiResult['status'] ?? -1;
                $vcode = $apiResult['code'] ?? '';

                if ($code == 200) {     // 成功
                    $code = 0;
                } else {
                    $code = -1;
                }

            }  elseif ($source_type == 9) {       // 资源方八

                $apiParam = [
                    'c' => $source_task_id,
                ];
                $apiNine = new ApiNine();
                $apiResult = $apiNine->code($apiParam, $apiChannel);
                $code = $apiResult['a'] ?? -1;
                $vcode = $apiResult['d'] ?? '';

                if ($code == 100) {     // 成功
                    $code = 0;
                } else {
                    $code = -1;
                }

            } elseif ($source_type == 10) {       // 资源方八

                $apiParam = [
                    'o' => $source_task_id,
                ];
                $apiTen = new ApiTen();
                $apiResult = $apiTen->code($apiParam, $apiChannel);
                $code = $apiResult['a'] ?? -1;
                $vcode = $apiResult['d'] ?? '';

                if ($code == 0) {     // 成功
                    $code = 0;
                } else {
                    $code = -1;
                }

            } elseif ($source_type == 11) {       // 资源方八

                $apiParam = [
                    'taskIds' => [
                        [
                            'taskId' => $source_task_id,
                        ]
		    ],
		    'abbr' => $country_code
                ];
                $apiEleven = new ApiEleven();
                $apiResult = $apiEleven->code($apiParam, $apiChannel);
                $code = $apiResult['status'] ?? -1;
                $vcode = $apiResult['codes'][0]['code'] ?? '';
                $imsi = $apiResult['codes'][0]['imsi'] ?? '';

                if ($vcode) {
                    // 提取数字
                    $vcode = $this->matchCode($product_id, $vcode);
                }

            } elseif ($source_type == 12) {       // 资源方八

                $apiParam = [
                    'task_id' => $source_task_id,
                ];
                $apiTwelve = new ApiTwelve();
                $apiResult = $apiTwelve->code($apiParam, $apiChannel);
                $code = $apiResult['Code'] ?? -1;
                $vcode = $apiResult['Data']['phone_code'] ?? '';

                if ($code == 0) {     // 成功
                    $code = 0;
                } else {
                    $code = -1;
                }


            } elseif ($source_type == 13) {       // 资源方八

                $apiParam = [
                    'orderId' => $source_task_id,
                ];
                $apiThirteen = new ApiThirteen();
                $apiResult = $apiThirteen->code($apiParam, $apiChannel);
                $code = $apiResult['success'] ?? false;
                $vcode = $apiResult['data']['code'] ?? '';

                if ($code === true) {     // 成功
                    $code = 0;
                } else {
                    $code = -1;
                }

            } elseif ($source_type == 14) {       // 资源方八
                $act = $order['act'] ?? '';
                $apiParam = [
                    'act' => $act,
                    'num' => $phone,
                ];
                $apiFourteen = new ApiFourteen();
                $apiResult = $apiFourteen->code($apiParam, $apiChannel);
                $code = $apiResult['code'] ?? -1;
                $vcode = $apiResult['data']['rcode'] ?? '';


                if ($code == 1) {     // 成功
                    $code = 0;
                } else {
                    $code = -1;
                }

            }elseif ($source_type == 15) {       // 资源方八

                $apiParam = [
                    'o' => $source_task_id,
                ];
                $apiFiveteen = new ApiFiveteen();
                $apiResult = $apiFiveteen->code($apiParam, $apiChannel);
                $code = $apiResult['a'] ?? -1;
                $vcode = $apiResult['d'] ?? '';

                if ($code == 0) {     // 成功
                    $code = 0;
                } else {
                    $code = -1;
                }

            } elseif ($source_type == 16) {       // 资源方八

                $act = $order['act'] ?? '';
                $apiParam = [
                    'pid' => $act,
                    'pn' => $phone
                ];
                $apiNine = new ApiSixteen();
                $apiResult = $apiNine->getCode($apiParam, $apiChannel);

                $code = $apiResult['code'] ?? -1;
                $vcode = $apiResult['data'] ?? '';

                if ($code == 200) {     // 成功
                    $code = 0;
                } else {
                    $code = -1;
                }

            }elseif ($source_type == 17) {       // 资源方十三

                $apiParam = [
                    'phone' => $phone,
                ];
                $apiSeventeen = new ApiSeventeen();
                $apiResult = $apiSeventeen->code($apiParam, $apiChannel);
                $code = $apiResult['code'] ?? -1;
                $vcode = $apiResult['data'] ?? '';

                if ($code == 200) {     // 成功
                    $code = 0;
                } else {
                    $code = -1;
                }

                if ($vcode) {
                    // 提取数字
                    $vcode = $this->matchCode($product_id, $vcode);
                }

            }  else if ($source_type == 18) {

                $apiParam = [
                    'orderNo' => $source_task_id,
                ];
                $apiSeventeen = new ApiEighteen();
                $apiResult = $apiSeventeen->getCode($apiParam, $apiChannel);
                $code = $apiResult['a'] ?? -1;
                $vcode = $apiResult['c'] ?? '';

                if ($code == 1001 || $code == 1011 ) {     // 成功
                    $code = 0;
                } else {
                    $code = -1;
                }

            }

            if ($code == 0 && $vcode) {
                // 成功获取验证码
                // 订单处理逻辑
                $api_param = [
                    'taskstatus' => 1,     // 已完成
                    'vcode' => $vcode,
                    'imsi' => $imsi,
                ];
                $jobData = [
                    'order' => $order,
                    'api_param' => $api_param,
                ];
                $chan->push($jobData);

                this_log("get_code，source_type: {$source_type}, task_id: {$task_id}, code: {$code}, vcode: {$vcode}","redis");

//
//                $jobHandlerClassName = 'app\job\CodeJob';
//                $jobQueueName = "phoneCodeQueue";

//                $isPushed = Queue::push($jobHandlerClassName, $jobData,$jobQueueName);
//                if ($isPushed !== false) {
//                    this_log("task_id:{$task_id},加入队列成功");
//                } else {
//                    this_log("task_id:{$task_id},加入队列失败");
//                }
            } else {
                $chan->push([
                    'order' => '',
                    'api_param' => '',
                ]);
            }

        } catch (\Exception $e) {

            this_log("get_code，source_type: {$source_type}, task_id: {$task_id} 报错1: " . $e->getMessage().",行数:".json_encode($e->getTrace()));

            $chan->push([
                'order' => '',
                'api_param' => '',
            ]);
        } catch (\Throwable $throwable) {

            this_log("get_code，source_type: {$source_type}, task_id: {$task_id} 报错2: " . $throwable->getMessage());

            $chan->push([
                'order' => '',
                'api_param' => '',
            ]);
        }
    }


}




