<?php

namespace api\service\sourceApi;


use api\common;

require_once(dirname(dirname(__DIR__)) . "/common.php");

/**
 * 对接API（资源方四）
 */
class ApiThree
{

    private $baseUrl;


    public function __construct()
    {
        //$this->baseUrl = 'https://d2sqozkexwanrq.cloudfront.net';
	$this->baseUrl = "https://7f79kycya96e.jev7.com";
    }


    /**
     * 下单接口
     * @param $param
     * @param $channelData
     * @return bool|mixed|string
     */
    public function phone($param, $channelData)
    {
        $url = $this->baseUrl . '/api/phone/v2';
        $data = $this->requestCurlPOSTRaw($url, $param, $channelData);
	//if ($param['infos'][0]['codeTaskId'] == 1441) {
        //    common::this_log("请求结果:".$data." 请求参数:".json_encode($param)." 渠道参数".json_encode($channelData),'debug');
        //}
	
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
        $url = $this->baseUrl . '/api/code';
        $data = $this->requestCurlPOSTRaw($url, $param, $channelData);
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
        $data = $this->requestCurlPOSTRaw($url, $param, $channelData);
        $data = json_decode($data, true);

        return $data;
    }


    /**
     * 释放接口
     */
    public function release($param, $channelData)
    {
        $url = $this->baseUrl . '/api/feedback';
        $data = $this->requestCurlPOSTRaw($url, $param, $channelData);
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
    private function requestCurlPOSTRaw($url, $para, $channelData)
    {
        // 头信息
        $headers = [
            'Content-Type: application/json',
        ];

        // 组装key
        $para['appKey'] = $channelData['channel'];
        $para['secretKey'] = $channelData['secretkey'];

        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_HEADER, 0); // 过滤HTTP头
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);// 显示输出结果
        curl_setopt($curl, CURLOPT_POST, true); // post传输数据
        curl_setopt($curl, CURLOPT_TIMEOUT, 30); // 超时时间
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);

        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);

        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($para));// post传输数据
        curl_setopt($curl, CURLOPT_ENCODING, 'gzip');   // 返回的内容采用了gzip压缩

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


}



