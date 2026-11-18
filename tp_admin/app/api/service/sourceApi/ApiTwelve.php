<?php

namespace app\api\service\sourceApi;


use api\common;

require_once(dirname(dirname(__DIR__)) . "/common.php");

/**
 * 对接API（资源方四）
 */
class ApiTwelve
{

    private $baseUrl;


    public function __construct()
    {
        $this->baseUrl = 'http://www.smsbnb.com:8059/api/sms_api';
    }


    /**
     * 下单接口
     * @param $param
     * @param $channelData
     * @return bool|mixed|string
     */
    public function phone($param, $channelData)
    {
        $url = $this->baseUrl . '/order';
        $data = $this->requestCurlPOST($url, $param, $channelData);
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
        $url = $this->baseUrl . '/phoneCode';
        $data = $this->requestCurlPOST($url, $param, $channelData);
        $data = json_decode($data, true);

        return $data;
    }


    /**
     * 获取余额
     * @param $param
     * @param $channelData
     * @return bool|mixed|string
     */
    public function balance($param, $channelData)
    {
        $url = $this->baseUrl . '/api/balance';
        $data = $this->requestCurlPOST($url, $param, $channelData);
        $data = json_decode($data, true);

        return $data;
    }


    /**
     * 发送http请求   application/json
     * @param $url
     * @param array $para 数组
     * @param array $channelData
     * @return bool|string
     */
    function requestCurlPOST($url, $para, $channelData)
    {
        $para['uid'] = $channelData['channel'];
        $para ['token'] = $channelData['secretkey'];

        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_HEADER, 0); // 过滤 HTTP 头
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);// 显示输出结果
        curl_setopt($curl, CURLOPT_POST, true); // post 传输数据
        curl_setopt($curl, CURLOPT_TIMEOUT, 30); // 超时时间
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($curl, CURLOPT_HTTPHEADER, ["Content-Type:application/x-www-form-urlencoded"]);
        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($para)); // post 传输数据
        curl_setopt($curl, CURLOPT_ENCODING, 'gzip'); // 返回的内容采用了 gzip 压缩
        $responseJson = curl_exec($curl);
        $error = curl_error($curl);
        if ($error) {
            this_log("请求报错：" . json_encode($error) . "，当前请求链接：{$url}","api");
        }
        curl_close($curl);

        return $responseJson;
}


}



