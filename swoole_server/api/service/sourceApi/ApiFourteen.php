<?php

namespace api\service\sourceApi;


use api\common;

require_once(dirname(dirname(__DIR__)) . "/common.php");

/**
 * 对接API（资源方二）
 */
class ApiFourteen
{

    private $baseUrl;


    public function __construct()
    {
        $this->baseUrl = 'http://www.vcex.site:8088/capi/';
    }


    /**
     * 下单接口
     * @param $param
     * @param $channelData
     * @return bool|mixed|string
     */
    public function phone($param, $channelData)
    {
        $url = $this->baseUrl ."getnum?key={$channelData['secretkey']}&app={$param['act']}&country={$param['country']}";
        $data = $this->requestCurlGet($url);
	//common::this_log("请求结果:".$data. "请求链接：".$url,"debug");
	$data = json_decode($data, true);
	//common::this_log("请求结果:".$response. "请求链接：".$url,"debug");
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
        $url = $this->baseUrl ."getcode?key={$channelData['secretkey']}&app={$param['act']}&num={$param['num']}";
        $data = $this->requestCurlGet($url);
        $data = json_decode($data, true);

        return $data;
    }


    /**
     * 手机号释放接口
     * @param $param
     * @param $channelData
     * @return bool|mixed|string
     */
    public function releaseInfo($param, $channelData)
    {
        $url = $this->baseUrl . "releaseInfo?userid={$channelData['channel']}&token={$channelData['secretkey']}&orderId={$param['orderId']}";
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
//	common::this_log("返回结果:".$responseJson. "请求链接：".$url,"debug");
        $error = curl_error($curl);
        if ($error) {
            common::this_api("请求报错：" . json_encode($error) . "，当前请求链接：{$url}");
        }
        curl_close($curl);
        return $responseJson;
    }


}



