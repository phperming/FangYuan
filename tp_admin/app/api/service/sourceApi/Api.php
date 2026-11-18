<?php

namespace app\api\service\sourceApi;


use Swoole\Coroutine\Http\Client;


/**
 * 对接API（资源方一）
 */
class Api
{

    private $baseUrl;
    private $domain;


    public function __construct()
    {
        $this->baseUrl = 'https://zqdql.svenkvint.com/';
        $this->domain = "zqdql.svenkvint.com";
    }


    /**
     * 获取签名
     *
     * 2-1验签参数排序
     * 将请求参数中的channel，以及每个接口中指定需要参与验签的参数按照参数名称，进行字符升序排列，
     * 如有重复参数名，那么重复的参数再按照参数值的字符升序排列，最后在排序好的验签参数后添加secretkey参数（平台提供）。
     * 注意：secretkey只参与签名的生成，不可参与请求传递。如若发现secretkey泄露，请及时联系平台方刷新。
     *
     * 2-2验签参数拼接
     * 假定: channel=test secretkey=afgaafd
     * 将排好序(升序)的验签参数和其对应值使用=号进行拼接，每个键值对间直接进行拼接，得到如下样式字符串:
     * channel=testkeyA=v1keyB=v2afgaafd
     *
     * 2-3签名获取
     * 将第二步得到的字符串进行MD5运算，获取其MD5值(非大写)，即为此次请求的签名，伪代码如下：
     * sign=Md5(channel=testkeyA=v1keyB=v2afgaafd)
     */
    private function getSign($para, $secretkey)
    {
        // 1、参数数组按键名升序排序
        ksort($para);

        // 2、字符串拼接
        $str = '';
        foreach ($para as $k => $v) {
            $str .= "{$k}={$v}";
        }
        $str .= $secretkey;

        // 3、md5加密
        $sign = md5($str);

        return $sign;
    }


    /**
     * 下单接口
     * @param $param
     * @param $channelData
     * @return bool|mixed|string
     */
    public function order($param, $channelData)
    {
        $url = '/api/order';
        $data = $this->requestSwooleCurlPost($url, $param, $channelData);
        $data = json_decode($data, true);

        return $data;
    }


    /**
     * 验证码获取接口
     * @param $param
     * @param $channelData
     * @return bool|mixed|string
     */
    public function code($param, $channelData)
    {
        $url = '/api/code';
        $data = $this->requestSwooleCurlPost($url, $param, $channelData);
        $data = json_decode($data, true);

        return $data;
    }


    /**
     * 释放手机号
     * @param $param
     * @param $channelData
     * @return bool|mixed|string
     */
    public function releasePhone($param, $channelData)
    {
        $url = '/api/releasePhone';
        $data = $this->requestSwooleCurlPost($url, $param, $channelData);
        $data = json_decode($data, true);

        return $data;
    }


    /**
     * 获取余额
     * @param $param
     * @param $channelData
     * @return bool|mixed|string
     */
    public function queryScore($param, $channelData)
    {
        $url = '/api/queryScore';
        $data = $this->requestSwooleCurlPost($url, $param, $channelData);
        $data = json_decode($data, true);

        return $data;
    }


    /**
     * 使用swoole Client 发送post请求
     * @param $url
     * @param $para
     * @param $channelData
     * @return string
     */
    private function requestSwooleCurlPost($url, $para, $channelData)
    {
        try {
            // 头信息
            $headers = [
                'Content-Type' => 'application/x-www-form-urlencoded',
            ];

            // 签名处理
            $para['t'] = time();
            $para['channel'] = $channelData['channel'];
            $para['sign'] = $this->getSign($para, $channelData['secretkey']);

            // 出口IP
            $curl_ip = $channelData['curl_ip'] ?? '';

            $clientsConfig = [
                'timeout' => 5,
                // 如果需要忽略服务器证书验证，可以设置如下（生产环境不建议这样做）
                'ssl_verify_peer' => false,
                'ssl_allow_self_signed' => true,
            ];
            if ($curl_ip) {
                $clientsConfig['bind_address'] = $curl_ip;
            }

            $clients = new Client($this->domain, 443, true);
            $clients->set($clientsConfig);
            $clients->setMethod('POST');
            // 数据转换为URL编码格式
            $clients->setData(http_build_query($para));
            // 设置Content-Type
            $clients->setHeaders($headers);
            $clients->execute($url);
            if ($clients->statusCode == 200) {
                $response = $clients->body;
                // 处理响应内容
            } else {
                $response = "errCode: " . $clients->errCode . " errMsg: " . $clients->errMsg;
                this_log("请求报错：" . $response . "，当前请求链接：{$url}", 'api');
            }
            $clients->close();
        } catch (\Exception $e) {
            $response = "Exception: " . $e->getMessage();
            this_log("请求报错：" . $response . "，当前请求链接：{$url}", 'api');
        }

        return $response;
    }


    /**
     * 发送http请求
     * @param $url
     * @param $para
     * @param $channelData
     * @return bool|string
     */
    private function requestCurlPOST($url, $para, $channelData)
    {
        // 签名处理
        $para['t'] = time();
        $para['channel'] = $channelData['channel'];
        $para['sign'] = $this->getSign($para, $channelData['secretkey']);

        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_HEADER, 0); // 过滤HTTP头
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);// 显示输出结果
        curl_setopt($curl, CURLOPT_POST, true); // post传输数据
        curl_setopt($curl, CURLOPT_TIMEOUT, 5); // 超时时间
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
            this_log("请求报错：" . json_encode($error) . "，当前请求链接：{$url}", 'api');
        }
        curl_close($curl);
        return $responseJson;
    }


}



