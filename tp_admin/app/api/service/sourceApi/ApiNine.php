<?php

namespace app\api\service\sourceApi;


use api\common;

require_once(dirname(dirname(__DIR__)) . "/common.php");

/**
 * 对接API（资源方四）
 */
class ApiNine
{

    private $baseUrl;


    public function __construct()
    {
//        $this->baseUrl = 'https://cwurr.luckabc.xyz/vqawf';
        $this->baseUrl = 'http://d2m8f.sfuhi.com/vqawf';
    }


    /**
     * 下单接口
     * @param $param
     * @param $channelData
     * @return bool|mixed|string
     */
    public function phone($param, $channelData)
    {
        $url = $this->baseUrl.'/uyhni';
        $data = $this->requestCurlPOSTRaw($url, $param, $channelData);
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
        $url = $this->baseUrl.'/dibvy';
        $data = $this->requestCurlPOSTRaw($url, $param, $channelData);
        $data = json_decode($data, true);

        return $data;
    }

    /**
     * 查询库存
     * @param $param
     * @param $channelData
     * @return bool|mixed|string
     */
    public function inventory($param, $channelData)
    {
        $url =  $this->baseUrl .'/mzrsb';
        $data = $this->requestCurlPOSTRaw($url, $param, $channelData);
        $data = json_decode($data, true);

        return $data;
    }

    /**
     * 查询库存
     * @param $param
     * @param $channelData
     * @return bool|mixed|string
     */
    public function cancel($param, $channelData)
    {
        $url =  $this->baseUrl . '/ylwvq';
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
            "sign:{$channelData['secretkey']}",
        ];

        // 组装key
        $para['a'] = $channelData['channel']; //$channelData['channel']
        $para['b'] = time();
//        this_log("请求参数：" . json_encode($para)."请求链接：".$url,"api");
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

//        this_log("返回结果：" .$responseJson,"api");
        //echo curl_error($curl);exit;
        //echo json_encode($responseJson);exit;
        $error = curl_error($curl);
        if ($error) {
            //this_log("请求报错：" . json_encode($error) . "，当前请求链接：{$url}","api");
        }
        curl_close($curl);
        return $responseJson;
    }


}



