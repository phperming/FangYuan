<?php

namespace app\api\service\sourceApi;


use api\common;

require_once(dirname(dirname(__DIR__)) . "/common.php");

/**
 * 对接API（资源方五）
 */
class ApiEight
{

    private $baseUrl;


    public function __construct()
    {
        $this->baseUrl = 'http://13.114.128.9:4631/Api.ashx';
    }


    /**
     * 下单接口
     * @param $param
     * @param $channelData
     * @return bool|mixed|string
     */
    public function getPhone($param, $channelData)
    {
        $url = $this->baseUrl . "?method=getPhone&token={$channelData['secretkey']}&country={$param['country']}&business={$param['business']}";
        $data = $this->requestCurlGet($url);
        $data = json_decode($data, true);

        return $data;
    }


    /**
     * 验证码获取接口
     * @param $param
     * @param $channelData
     * @return bool|mixed|string
     */
    public function getCode($param, $channelData)
    {
        $url = $this->baseUrl . "?method=getCode&token={$channelData['secretkey']}&orderNo={$param['orderNo']}";
        $data = $this->requestCurlGet($url);
        $data = json_decode($data, true);

        return $data;
    }


    /**
     * php访问url路径，get请求
     * @param $url
     * @return bool|string
     */
    private function requestCurlGet($url)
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
            this_log("请求报错：" . json_encode($error) . "，当前请求链接：{$url}","api");
        }
        curl_close($curl);
        return $responseJson;
    }


}



