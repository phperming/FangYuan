<?php
namespace api;


use api\service\DbConnect;
use api\service\Xredis;

require_once(dirname(__DIR__) . '/api/service/DbConnect.php');
require_once(dirname(__DIR__) . '/api/service/Xredis.php');


class common
{

    /**
     * 记录日志
     */
    public static function this_log($log, $filename = 'info', $prefix = 'app')
    {
        $path = dirname(__DIR__) . '/log/' . date('Ymd');
        !file_exists($path) && @mkdir($path, 0755, true);
        $datetime = date("Y-m-d H:i:s");
        file_put_contents($path . "/{$prefix}_{$filename}.log", "[{$datetime}] {$log}" . PHP_EOL, FILE_APPEND);
    }


    /**
     * 记录API日志
     * @param $log
     */
    public static function this_api($log)
    {
        self::this_log($log, 'api');
    }


    /**
     * 获取config/config.php里面的配置
     * @return mixed
     */
    public static function getConfig()
    {
        $config = require(dirname(__DIR__) . '/api/config/config.php');
        return $config;
    }


    /**
     * 获取/config/api.php里面的配置
     * @return mixed
     */
    public static function getApiConfig()
    {
        $config = require(dirname(__DIR__) . '/api/config/api.php');
        return $config;
    }


    /**
     * API json数据返回
     * @param array $data
     * @param int $code
     * @param string $msg
     * @return false|string
     */
    public static function returnApiJson($code = 0, $msg = '', $data = [])
    {
        // 如果code不是数字，统一返回1000错误
        if (!is_numeric($code) && !$msg) {
            $msg = $code;
            $code = 1000;
        }
        $openCode = $code;
        if (!$msg) {
            $config = common::getApiConfig();

            // 先通过内部错误码获取外部错误码
            $openCode = $config['ERROR_MAP'][$code] ?? $code;
            // 再获取外部错误码对应的错误
            $msg = $config['ERROR_CODE_OPEN'][$openCode] ?? '';
        }
        if ($code != 0 && empty($data)) {
            //return json_encode(["code" => $code]);
            return json_encode(["code" => $openCode, "msg" => $msg]);
        }
        return json_encode(["code" => $openCode, "msg" => $msg, "data" => $data]);
    }


    /**
     * 获取redis连接池, 连接配置在config/config.php
     *
     * @param int $db 选择的数据库, 默认0
     * @return mixed|\Swoole\Database\RedisPool
     */
    public static function redis_inst($db = 0)
    {
        return Xredis::get($db);
    }


    /**
     * 获取redis的键配置, 集中管理
     *
     * @param string $name 键名
     * @param array $param 键的参数替换
     * @return string
     */
    public static function redis_kmap($name = '', $param = [])
    {
        $key = common::getConfig()['redis_kmap'][$name] ?? null;
        if (!$name || !$key) {
            // 缓存键未配置
            return null;
        }
        return strtr($key, $param);
    }


    /**
     * 获取DB PDO实例, 连接配置在config/config.php
     *
     * @return \Swoole\Database\PDOPool|null
     */
    public static function db_inst()
    {
        return DbConnect::get();
    }


    /**
     * 发送post请求 application/x-www-form-urlencoded
     * @param $url
     * @param $para
     * @return bool|string
     */
    public static function requestCurlPOST($url, $para)
    {
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_HEADER, 0); // 过滤HTTP头
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);// 显示输出结果
        curl_setopt($curl, CURLOPT_POST, true); // post传输数据
        curl_setopt($curl, CURLOPT_TIMEOUT, 30); // 超时时间
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);

        curl_setopt($curl, CURLOPT_HTTPHEADER, ["Content-Type: application/x-www-form-urlencoded"]);

        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($para));     // post传输数据
        curl_setopt($curl, CURLOPT_ENCODING, 'gzip');                  // 返回的内容采用了gzip压缩

        $responseJson = curl_exec($curl);
        //echo curl_error($curl);exit;
        //echo json_encode($responseJson);exit;
        $error = curl_error($curl);
        if ($error) {
            common::this_api("请求报错：" . json_encode($error) . "，当前请求链接：{$url}");
        }
        curl_close($curl);
        return $responseJson;
    }


    /**
     * 根据时间范围查询订单表后缀标识
     * @param $startTime
     * @param $endTime
     */
    public static function getMonthByInterval($startTime, $endTime)
    {
        if ($endTime > time()) {
            $endTime = time();
        }
        $tempDate = $startTime;
        $returnData = [];
        $i = 0;
        while ($tempDate < $endTime) {
            $month = strtotime('first day of +' . $i . ' month', $startTime);
            $tempDate = strtotime(date('Y-m-t 23:59:59', $month)) + 1;
            $mark = date('Ym', $month);
            if ($mark >= '202308') {
                $returnData[] = $mark;
            }
            $i++;
        }

        // 倒序排序
        rsort($returnData);
        return $returnData;
    }


    /**
     * 获取用户真实IP
     * @return array|false|mixed|string
     */
    public static function getIp()
    {
        if (getenv("HTTP_CLIENT_IP") && strcasecmp(getenv("HTTP_CLIENT_IP"), "unknown"))
            $ip = getenv("HTTP_CLIENT_IP");
        elseif (getenv("HTTP_X_FORWARDED_FOR") && strcasecmp(getenv("HTTP_X_FORWARDED_FOR"), "unknown"))
            $ip = getenv("HTTP_X_FORWARDED_FOR");
        elseif (getenv("REMOTE_ADDR") && strcasecmp(getenv("REMOTE_ADDR"), "unknown"))
            $ip = getenv("REMOTE_ADDR");
        else
            $ip = "unknown";
        return ($ip);
    }


    /**
     * 生成订单号
     * @param string $prefix
     * @return string
     */
    public static function getOrderId()
    {
        $order_no = date('YmdHis') . substr(str_replace(',', '', implode(',', array_map('ord', str_split(substr(uniqid(), 7, 13), 1)))), 0, 8) . rand(00000, 99999);
        return $order_no;
    }

}








