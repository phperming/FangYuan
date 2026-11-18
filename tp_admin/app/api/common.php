<?php

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use think\facade\Db;



/**
 * 获取redis实例, 连接配置在extra/config.php
 *
 * @param int $db 选择的数据库, 默认0
 */
function redis_inst($db = 0)
{
    return \app\api\service\Xredis::get($db);
}



/**
 * 获取redis的键配置, 集中管理
 *
 * @param string $name  键名
 * @param array  $param 键的参数替换
 */
function redis_kmap($name = '', $param = [])
{
    $key = config('config.redis_kmap')[$name] ?? null;
    if (!$name || !$key) {
        // 缓存键未配置
        return abort(json(['result' => -1, 'tips' => 'redis key error', 'data' => []]));
    }
    return strtr($key, $param);
}



/**
 * 获取redis的键配置, 集中管理
 *
 * @param string $name  键名
 * @param array  $param 键的参数替换
 */
function redis_kmap_swoole($name = '', $param = [])
{
    $config = require(dirname(dirname(__DIR__)) . '/config/config.php');

    $key = $config['redis_kmap'][$name] ?? null;
    if (!$name || !$key) {
        // 缓存键未配置
        return '';
    }
    return strtr($key, $param);
}


/*
 *  php访问url路径，get请求
 */
function requestCurlGetNoReturn($url, $headers = null)
{
    // 初始化
    $curl = curl_init();
    // 设置url路径
    curl_setopt($curl, CURLOPT_URL, $url);
    // 将 curl_exec()获取的信息以文件流的形式返回，而不是直接输出。
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    // 在启用 CURLOPT_RETURNTRANSFER 时候将获取数据返回
    curl_setopt($curl, CURLOPT_BINARYTRANSFER, true);
    // 超时时间
    curl_setopt($curl, CURLOPT_TIMEOUT, 15);
    if ($headers) {
        // 添加头信息
        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
    }
    // CURLINFO_HEADER_OUT选项可以拿到请求头信息
    curl_setopt($curl, CURLINFO_HEADER_OUT, true);
    // 不验证SSL
    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, FALSE);
    curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, FALSE);
    curl_setopt($curl, CURLOPT_FOLLOWLOCATION, true); // 允许cURL跟随重定向
    curl_setopt($curl, CURLOPT_MAXREDIRS, 10); // 最大重定向次数，例如设置为10次
    // 执行
    $responseJson = curl_exec($curl);

    $error = curl_error($curl);
    if ($error) {
        this_log("请求报错：" . json_encode($error) . "，当前请求链接：{$url}", 'api');
    }
    // 关闭连接
    curl_close($curl);
    // 返回数据
    return $responseJson;
}



/**
 * 发送http请求
 * @param $url
 * @param $para
 * @param null $headers
 * @return bool|string
 */
function requestCurlPOSTRaw($url, $para, $headers = null)
{
    $curl = curl_init();
    curl_setopt($curl, CURLOPT_URL, $url);
    curl_setopt($curl, CURLOPT_HEADER, 0); // 过滤HTTP头
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);// 显示输出结果
    curl_setopt($curl, CURLOPT_POST, true); // post传输数据
    curl_setopt($curl, CURLOPT_TIMEOUT, 30); // 超时时间
    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
    curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
    if ($headers != null) {
        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
    }
    curl_setopt($curl, CURLOPT_POSTFIELDS, $para);// post传输数据
    curl_setopt($curl, CURLOPT_ENCODING, 'gzip');   // 返回的内容采用了gzip压缩

//    curl_setopt($curl, CURLOPT_HTTPPROXYTUNNEL, 1);    // true 会通过指定的 HTTP 代理来传输
//    curl_setopt($curl, CURLOPT_PROXYAUTH, CURLAUTH_BASIC);    // HTTP 代理连接的验证方式
//    curl_setopt($curl, CURLOPT_PROXY, "35.154.218.121");      // 代理IP
//    curl_setopt($curl, CURLOPT_PROXYPORT, "6011");             // 代理端口

    $responseJson = curl_exec($curl);
//    var_dump(curl_error($curl));             // 如果执行curl过程中出现异常，可打开此开关，以便查看异常内容
//    echo json_encode(curl_getinfo($curl));   // 打印请求的信息
//    exit;
    curl_close($curl);
//    echo "请求返回原始数据------" . $responseJson . PHP_EOL;exit;
    return $responseJson;
}


/**
 * 发送post请求 application/x-www-form-urlencoded
 * @param $url
 * @param $para
 * @return bool|string
 */
function requestCurlPOST($url, $para)
{
    $curl = curl_init();
    curl_setopt($curl, CURLOPT_URL, $url);
    curl_setopt($curl, CURLOPT_HEADER, 0); // 过滤HTTP头
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);// 显示输出结果
    curl_setopt($curl, CURLOPT_POST, true); // post传输数据
    curl_setopt($curl, CURLOPT_TIMEOUT, 5); // 超时时间
    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
    curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);

    curl_setopt($curl, CURLOPT_HTTPHEADER, ["Content-Type: application/x-www-form-urlencoded"]);

    if ($para) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($para));     // post传输数据
    }
    curl_setopt($curl, CURLOPT_ENCODING, 'gzip');                  // 返回的内容采用了gzip压缩

    $responseJson = curl_exec($curl);
    //echo curl_error($curl);exit;
    //echo json_encode($responseJson);exit;
    $error = curl_error($curl);
    if ($error) {
        this_log("请求报错：" . json_encode($error) . "，当前请求链接：{$url}", 'api');
    }
    curl_close($curl);
    return $responseJson;
}



/**
 * php访问url路径，get请求
 * @param $url
 * @return bool|string
 */
function requestCurlGet($url)
{
    // 初始化
    $curl = curl_init();
    // 设置url路径
    curl_setopt($curl, CURLOPT_URL, $url);
    // 将 curl_exec()获取的信息以文件流的形式返回，而不是直接输出。
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    // 在启用 CURLOPT_RETURNTRANSFER 时候将获取数据返回
    curl_setopt($curl, CURLOPT_BINARYTRANSFER, true);
    // 超时时间
    curl_setopt($curl, CURLOPT_TIMEOUT, 5);
    // CURLINFO_HEADER_OUT选项可以拿到请求头信息
    curl_setopt($curl, CURLINFO_HEADER_OUT, true);
    // 不验证SSL
    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, FALSE);
    curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, FALSE);
    // 返回的内容采用了gzip压缩
    curl_setopt($curl, CURLOPT_ENCODING, 'gzip');

    $responseJson = curl_exec($curl);
    //echo curl_error($curl);exit;
    //echo json_encode($responseJson);exit;
    $error = curl_error($curl);
    if ($error) {
        this_log("请求报错：" . json_encode($error) . "，当前请求链接：{$url}", 'api');
    }
    curl_close($curl);
    return $responseJson;
}





/**
 * 记录日志
 */
function this_log($log, $filename = 'info', $prefix = 'app')
{
    $path = ROOT_PATH . 'log/' . date('Ymd');
    !file_exists($path) && @mkdir($path, 0755, true);
    $datetime = date("Y-m-d H:i:s");
    file_put_contents($path . "/{$prefix}_{$filename}.log", "[{$datetime}] {$log}" . PHP_EOL, FILE_APPEND);
}


/**
 * json数据返回
 * @param array $data
 * @param int $code
 * @param string $msg
 * @return \think\response\Json
 */
function returnJson($code = 0, $msg = 'success', $data = [])
{
    return json(["result" => $code, "tips" => $msg, "data" => $data]);
}


/**
 * API json数据返回
 * @param array $data
 * @param int $code
 * @param string $msg
 * @return \think\response\Json
 */
function returnApiJson($code = 0, $msg = '', $data = [])
{
    if (!$msg) {
        $msg = config('api.ERROR_CODE')[$code] ?? $code;
    }
    return json(["code" => $code, "msg" => $msg, "data" => $data]);
}



/**
 * 生成token
 * @param $data
 * @return mixed
 */
function getToken($data)
{
    $key = config("config.JWT_KEY");
    $time = time();
    $token = [
        "iss" => "",       // 签发者 可以为空
        "aud" => "",       // 面象的用户，可以为空
        "iat" => $time,    // 签发时间
        "exp" => $data['expire_time'], // token 过期时间，6小时
        "data" => $data        // 记录的userid的信息，这里是自已添加上去的，如果有其它信息，可以再添加数组的键值对
    ];
    $jwt = Firebase\JWT\JWT::encode($token, $key, 'HS256');
    return $jwt;
}


/**
 * token签名校验
 * @param $token
 * @return mixed
 */
function checkToken($token)
{
    $key = config("config.JWT_KEY");
    $res['status'] = false;
    try {
        JWT::$leeway = 60;      // 当前时间减去60，把时间留点余地
        $decodeToken = JWT::decode($token, new Key($key, 'HS256'));    // HS256方式，这里要和签发的时候对应
        $arrayToken = (array)$decodeToken;
        $res['status'] = true;
        $res['data'] = (array)$arrayToken['data'];

    } catch (\Firebase\JWT\SignatureInvalidException $e) {  // 签名不正确
        $res['info'] = "token sign error";
    } catch (\Firebase\JWT\BeforeValidException $e) {    // 签名在某个时间点之后才能用
        $res['info'] = "token failure";
    } catch (\Firebase\JWT\ExpiredException $e) {    // token过期
        $res['info'] = "token expire";
    } catch (\Exception $e) { //其他错误
        $res['info'] = "token error";
    }

    return $res;
}


/**
 * 生成sign
 *
 * 规则：1：校验appKey
 *       2：校验有效期
 *       3：校验sign
 *
 * sign 生成逻辑：
 *      将请求参数中的 appKey、t、拼接 security 参数。
        假定: appKey=test security=afgaafd（这两项参数由平台提供）
        appKey=testt=45871157815afgaafd
 *      sign = Md5(appKey=testt=45871157815afgaafd)
 *      最后统一小写处理
 */
function getSign($data)
{
    $interface_config = config("config.INTERFACE_CONFIG");

    $appKey = 'j7MzOjuOUGiHQfSL';
    $security = 'dA2lPKvbdWQ3qk7VwaFbLK8q0453pBRTqzq5TEi4HuHaiXDSlwoMOdjxFdYDfYh4';

    $time = $data['t'];
echo "appKey={$appKey}t={$time}{$security}" . PHP_EOL;
    $sign = strtolower(md5("appKey={$appKey}t={$time}{$security}"));
echo $sign;exit;
    return $sign;
}


/**
 * sign校验
 *
 *   规则：1：校验appKey
 *       2：校验有效期
 *       3：校验sign
 *
 * sign 生成逻辑：
 *      将请求参数中的 appKey、t、拼接 security 参数。
        假定: appKey=test security=afgaafd（这两项参数由平台提供）
        appKey=testt=45871157815afgaafd
 *      sign = Md5(appKey=testt=45871157815afgaafd)
 *      最后统一小写处理
 */
function checkSign($data)
{
    $appKey = $data['appKey'];
    $t = $data['t'];
    $sign = $data['sign'];

    $interface_config = config("config.INTERFACE_CONFIG");

    $appKeyConfig = $interface_config['appKeyConfig'];
    $validity = $interface_config['validity'];

    // 1、校验appKey
    if (!isset($appKeyConfig[$appKey])) {
        abort(json(["result" => -1, "tips" => "appKey error", "data" => []]));
    }
    // 2、校验有效期
    if ($validity) {
        if (abs(time() - $t) > $validity) {
            abort(json(["result" => -1, "tips" => "sign expire", "data" => []]));
        }
    }
    // 3、校验sign
    $new_sign = strtolower(md5("appKey={$appKey}t={$t}{$appKeyConfig[$appKey]}"));
    if ($sign != $new_sign) {
        abort(json(["result" => -1, "tips" => "sign failed", "data" => []]));
    }

    return true;
}



/**
 * 查询文件总行数
 * @param string $fileUrl    文件路径
 */
function getFileLineNum($fileUrl)
{
    $fileUrl = ROOT_PATH . 'public' . $fileUrl;
    $lines = 0;
    $fhandler = fopen($fileUrl, "r");

    if ($fhandler) {
        while (!feof($fhandler)) {
            if (trim(fgets($fhandler))) {
                $lines++;
            }
        }
        fclose($fhandler);
    }

    return $lines;
}


/**
 * 获取文件内容（不能直接用于大文件，内存溢出）
 * @param $fileUrl
 * @return array
 */
function getFileData($fileUrl)
{
    $data = [];

    $fileUrl = root_path('public') . $fileUrl;
    $fhandler = fopen($fileUrl, "r");

    if ($fhandler) {
        while (!feof($fhandler)) {
            $lineData = trim(fgets($fhandler));
            if ($lineData) {
                $data[] = $lineData;
            }
        }
        fclose($fhandler);
    }

    return $data;
}



/**
 * 文件拆分（手动拆分逻辑）
 * 命名规则：拆分后总文件：原始文件_1(编号)_时间
 * 可用数据文件：原始文件_usable_1(编号)_时间
 * 不可用数据文件：原始文件_disable_1(编号)_时间
 * @param string $fileUrl           原始文件路径
 * @param int $averageNum           拆分的每个文件的号码数量
 * @param int $order_num            拆分的文件数量
 * @param int $mobile_prefix        手机号匹配前缀
 */
function splitFile($fileUrl, $averageNum, $order_num, $mobile_prefix)
{
    // 记录新的文件信息，包含各文件路径，每个文件的号码数量，可用号码数量，不可用号码数量等
    $new_file_data = [];
    $new_file_data['total_phone_num'] = 0;          // 总的号码数量
    $new_file_data['total_usable_phone_num'] = 0;   // 总的可用号码数量
    $new_file_data['total_disable_phone_num'] = 0;  // 总的不可用号码数量

    // 获取文件后缀名
    $fileName = substr($fileUrl, 0, strpos($fileUrl, '.'));
    $suffixName = substr($fileUrl, strpos($fileUrl, '.'));

    // 文件前缀拼接
    $prefixName = ROOT_PATH . 'public';

    $fullFileUrl = $prefixName . $fileUrl;
    $lines = 0;     // 行数
    $file_num = 1;  // 文件数
    $fhandler = fopen($fullFileUrl, "r");

    // 为防止重复请求，文件名加个时间戳
    $time = time();

    // 定义文件名称路径、写入数据字段
    $phone_file_url = '';
    $usable_file_url = '';
    $disable_file_url = '';
    $total_str = '';
    $usable_str = '';
    $disable_str = '';

    if ($fhandler) {
        while (!feof($fhandler)) {
            $lineData = trim(fgets($fhandler));
            if ($lineData) {
                // 可能存在隐藏字符以及其它字符，所以直接提取数字
                $filterPhone = preg_replace('/[^0-9]+/', '', $lineData);

                $lines++;
                if ($file_num < $order_num && $lines > $averageNum) {
                    // 如果不是最后一个文件，那么满足平均数量就要拆分，换下一个文件存储
                    // 把上一个文件的数据写入，并且置空
                    $total_str && writeFile($phone_file_url, $total_str);
                    $total_str = '';

                    $usable_str && writeFile($usable_file_url, $usable_str);
                    $usable_str = '';

                    $disable_str && writeFile($disable_file_url, $disable_str);
                    $disable_str = '';

                    // 文件标识+1
                    $file_num++;
                    $lines = 1;
                }

                // 判断数据是否符合条件，分别写入文件
                $usable_file_url = $fileName . '_usable_' . $file_num . '_' . $time . $suffixName;
                $disable_file_url = $fileName . '_disable_' . $file_num . '_' . $time . $suffixName;

                // 如果总的只有一个文件，则不用重新写入，直接使用源文件就好
                if ($order_num == 1) {
                    // 使用源文件
                    $phone_file_url = $fileUrl;
                } else {
                    // 写入新文件（汇总）
                    $phone_file_url = $fileName . '_' . $file_num . '_' . $time . $suffixName;
                    $total_str .= $lineData . PHP_EOL;
                    //writeFile($phone_file_url, $lineData);
                }
                if (!isset($new_file_data['phone_file_url' . $file_num])) {
                    $new_file_data['phone_file_url' . $file_num] = $phone_file_url;
                }
                $new_file_data['total_phone_num']++;
                // 单个文件号码数量
                fileInfoSync($new_file_data, 'total_phone_num' . $file_num);

                // 号码规则判断
                if (checkPhone($filterPhone, $mobile_prefix)) {
                    // 匹配成功
                    if (!isset($new_file_data['usable_file_url' . $file_num])) {
                        $new_file_data['usable_file_url' . $file_num] = $usable_file_url;
                    }
                    // 可用数量
                    $new_file_data['total_usable_phone_num']++;
                    fileInfoSync($new_file_data, 'total_usable_phone_num' . $file_num);
                    // 可用号码写过滤后的手机号
                    //writeFile($usable_file_url, $filterPhone);
                    $usable_str .= $filterPhone . PHP_EOL;

                } else {
                    // 匹配失败
                    if (!isset($new_file_data['disable_file_url' . $file_num])) {
                        $new_file_data['disable_file_url' . $file_num] = $disable_file_url;
                    }
                    // 不可用数量
                    $new_file_data['total_disable_phone_num']++;
                    fileInfoSync($new_file_data, 'total_disable_phone_num' . $file_num);
                    // 不可用号码写过滤前的手机号
                    //writeFile($disable_file_url, $lineData);
                    $disable_str .= $lineData . PHP_EOL;

                }
            }
        }
        // 最后一个文件写入
        $total_str && writeFile($phone_file_url, $total_str);

        $usable_str && writeFile($usable_file_url, $usable_str);

        $disable_str && writeFile($disable_file_url, $disable_str);

        fclose($fhandler);
    }

    return $new_file_data;
}


/**
 * 写入文件并换行
 */
function writeFile($fileUrl, $data)
{
    $prefixName = root_path('public');
    file_put_contents($prefixName . $fileUrl, $data . PHP_EOL, FILE_APPEND);
}


/**
 * 手机号匹配规则：
 * 1、检测手机前缀是否符合国家要求
 * 2、检测到如果开头是+号和00也满足
 * @param $phone
 * @param $mobile_prefix
 * @return false|int
 */
function checkPhone($phone, $mobile_prefix)
{
    if (!$phone) {
        return false;
    }
    $preg = "/^($mobile_prefix|\+{$mobile_prefix}|00{$mobile_prefix})[0-9]+$/";
    $result = preg_match($preg, $phone, $matches);
    return $result;
}


/**
 * 文件数据统计
 */
function fileInfoSync(&$new_file_data, $field_name)
{
    if (isset($new_file_data[$field_name])) {
        $new_file_data[$field_name]++;
    } else {
        $new_file_data[$field_name] = 1;
    }
    return true;
}



/**
 * 文件拆分（自动拆分逻辑）
 * 命名规则：
 * 原始文件_auto1(编号)_时间
 *
 * @param string $fileUrl           原始文件路径
 * @param int $oneOrderNum          拆分的每个文件的号码数量
 * @param int $orderCount           拆分的文件数量
 */
function autoSplitFile($fileUrl, $oneOrderNum, $orderCount)
{
    // 记录新的文件信息，包含各文件路径，每个文件的号码数量
    $new_file_data = [];

    // 获取文件后缀名
    $fileName = substr($fileUrl, 0, strpos($fileUrl, '.'));
    $suffixName = substr($fileUrl, strpos($fileUrl, '.'));

    // 文件前缀拼接
    $prefixName = ROOT_PATH . 'public';

    $fileUrl = $prefixName . $fileUrl;
    $lines = 0;     // 行数
    $file_num = 1;  // 文件数
    $fhandler = fopen($fileUrl, "r");

    // 为防止重复请求，文件名加个时间戳
    $time = time();

    // 定义文件名称路径、写入数据字段
    $usable_file_url = '';
    $usable_str = '';

    if ($fhandler) {
        while (!feof($fhandler)) {
            $lineData = trim(fgets($fhandler));
            if ($lineData) {
                $lines++;
                if ($file_num < $orderCount && $lines > $oneOrderNum) {
                    // 如果不是最后一个文件，那么满足平均数量就要拆分，换下一个文件存储
                    // 把上一个文件的数据写入，并且置空
                    $usable_str && writeFile($usable_file_url, $usable_str);
                    $usable_str = '';

                    // 文件标识+1
                    $file_num++;
                    $lines = 1;
                }
                // 写入新文件（汇总）
                $usable_file_url = $fileName . '_auto' . $file_num . '_' . $time . $suffixName;
                if (!isset($new_file_data['usable_file_url' . $file_num])) {
                    $new_file_data['usable_file_url' . $file_num] = $usable_file_url;
                }
                // 单个文件号码数量
                fileInfoSync($new_file_data, 'total_phone_num' . $file_num);
                //writeFile($usable_file_url, $lineData);
                $usable_str .= $lineData . PHP_EOL;
            }
        }

        // 最后一个文件写入
        $usable_str && writeFile($usable_file_url, $usable_str);

        fclose($fhandler);
    }

    return $new_file_data;
}



/**
 * 生成随机字符串，数字，大小写字母随机组合
 *
 * @param int $length  长度
 * @param int $type    类型，1 纯数字，2 纯小写字母，3 纯大写字母，4 数字和小写字母，5 数字和大写字母，6 大小写字母，7 数字和大小写字母
 */
function rand_str($length = 6, $type = 1)
{
    // 取字符集数组
    $number = range(0, 9);
    $lowerLetter = range('a', 'z');
    $upperLetter = range('A', 'Z');
    // 根据type合并字符集
    if ($type == 1) {
        $charset = $number;
    } elseif ($type == 2) {
        $charset = $lowerLetter;
    } elseif ($type == 3) {
        $charset = $upperLetter;
    } elseif ($type == 4) {
        $charset = array_merge($number, $lowerLetter);
    } elseif ($type == 5) {
        $charset = array_merge($number, $upperLetter);
    } elseif ($type == 6) {
        $charset = array_merge($lowerLetter, $upperLetter);
    } elseif ($type == 7) {
        $charset = array_merge($number, $lowerLetter, $upperLetter);
    } else {
        $charset = $number;
    }
    $str = '';
    // 生成字符串
    for ($i = 0; $i < $length; $i++) {
        $str .= $charset[mt_rand(0, count($charset) - 1)];
        // 验证规则
        if ($type == 4 && strlen($str) >= 2) {
            if (!preg_match('/\d+/', $str) || !preg_match('/[a-z]+/', $str)) {
                $str = substr($str, 0, -1);
                $i = $i - 1;
            }
        }
        if ($type == 5 && strlen($str) >= 2) {
            if (!preg_match('/\d+/', $str) || !preg_match('/[A-Z]+/', $str)) {
                $str = substr($str, 0, -1);
                $i = $i - 1;
            }
        }
        if ($type == 6 && strlen($str) >= 2) {
            if (!preg_match('/[a-z]+/', $str) || !preg_match('/[A-Z]+/', $str)) {
                $str = substr($str, 0, -1);
                $i = $i - 1;
            }
        }
        if ($type == 7 && strlen($str) >= 3) {
            if (!preg_match('/\d+/', $str) || !preg_match('/[a-z]+/', $str) || !preg_match('/[A-Z]+/', $str)) {
                $str = substr($str, 0, -2);
                $i = $i - 2;
            }
        }
    }
    return $str;
}



/**
 * 查询指定时间范围内的所有日期，月份，季度，年份
 *
 * @param string $startDate   指定开始时间，Y-m-d格式
 * @param string $endDate     指定结束时间，Y-m-d格式
 * @return array
 */
function getDateByInterval($startDate, $endDate)
{
    if (date('Y-m-d', strtotime($startDate)) != $startDate || date('Y-m-d', strtotime($endDate)) != $endDate) {
        return [];
    }

    $tempDate = $startDate;
    $returnData = [];
    $i = 0;
    while (strtotime($tempDate) < strtotime($endDate)) {
        $tempDate = date('Y-m-d', strtotime('+' . $i . ' day', strtotime($startDate)));
        $returnData[] = $tempDate;
        $i++;
    }

    return $returnData;
}



/**
 * 查询指定时间范围内的所有日期，月份，季度，年份
 *
 * @param string $startDate   指定开始时间，Ymd格式
 * @param string $endDate     指定结束时间，Ymd格式
 * @return array
 */
function getDateYmdByInterval($startDate, $endDate)
{
    if (date('Ymd', strtotime($startDate)) != $startDate || date('Ymd', strtotime($endDate)) != $endDate) {
        return [];
    }

    $tempDate = $startDate;
    $returnData = [];
    $i = 0;
    while (strtotime($tempDate) < strtotime($endDate)) {
        $tempDate = date('Ymd', strtotime('+' . $i . ' day', strtotime($startDate)));
        $returnData[] = $tempDate;
        $i++;
    }

    return $returnData;
}


/**
 * 根据时间范围查询订单表后缀标识
 * @param $startTime
 * @param $endTime
 */
function getMonthByInterval($startTime, $endTime)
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
 * 判断一个数据是否是json字符串
 * @param $str
 * @return bool
 */
function is_json($str)
{
    if (is_null(json_decode($str, true))) {
        return false;
    } else {
        return true;
    }
}


/**
 * curl下载远程文件
 * @param string $file_url 文件路径
 * @param string $save_to 保存路径
 */
function downloadFile($file_url, $save_to)
{
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // 信任任何证书
    curl_setopt($ch, CURLOPT_URL, $file_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
    $file_content = curl_exec($ch);
    curl_close($ch);
    $downloaded_file = fopen($save_to, 'w');
    @fwrite($downloaded_file, $file_content);
    @fclose($downloaded_file);
    unset($downloaded_file);
}


/**
 * 截取.后面的字符
 * @param $str
 * @return bool|string
 */
function subStrToPoint($str)
{
    if (strrpos($str, ".") !== false) {
        return substr($str, 0, strrpos($str, "."));
    }
    return $str;
}


/**
 * 根据手机号来匹配国家
 * @param $phone
 */
function getCountryByPhone($phone, $countryMap)
{
    $country_code = '';
    // 匹配方式，从手机号前四位开始，匹配不上则前三位，一直到匹配前一位
    for ($i = 4; $i >= 1; $i--) {

        $prefix = substr($phone, 0, $i);
        if (isset($countryMap[$prefix])) {
            $country_code = $countryMap[$prefix];
            break;
        }

    }

    return $country_code;
}



/**
 * 生成文件名
 * @param string $extension     指定文件后缀
 * @param string $originalName  指定文件名称，不带后缀
 * @return string
 */
function uniqueFileName($extension = '', $originalName = '')
{
    if ($originalName) {
        // 去掉后缀标识
        $originalName = subStrToPoint($originalName);
    }
    $unique_mark = md5(uniqid(md5(microtime(true)), true));
    // 如果存在指定文件名
    if ($originalName) {
        $folder = "/storage/" . date('Ymd') . "/{$unique_mark}";
    } else {
        $folder = "/storage/" . date('Ymd');
    }
    $path = root_path('public') . $folder;
    !file_exists($path) && @mkdir($path, 0755, true);

    if ($originalName) {
        $directory = $folder . '/' . $originalName;
    } else {
        $directory = $folder . '/' . md5(uniqid(md5(microtime(true)), true));
    }
    if ($extension) {
        return $directory . '.' . $extension;
    } else {
        return $directory;
    }
}


/**
 * 获取一天的小时数
 * @return array
 */
function getHoursOfDay()
{
    $hours = [];
    for ($hour = 0; $hour <= 23; $hour++) {
        // 使用 sprintf 函数确保每个小时都是两位数格式
        $hours[] = sprintf("%02d", $hour);
    }
    return $hours;
}



