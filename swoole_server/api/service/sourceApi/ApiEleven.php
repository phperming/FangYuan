<?php

namespace api\service\sourceApi;


use api\common;

require_once(dirname(dirname(__DIR__)) . "/common.php");

/**
 * 对接API（资源方四）
 */
class ApiEleven
{

    private $baseUrl;

    public $countryMap = [
        '94' => '54.203.112.29:9292',
        '51' => '16.145.140.154',
        '240' => '3.131.249.33:9292',
        '591' => '52.205.118.14:9191',
        '254' => '54.203.112.29:9191',
        '60' => '54.203.112.29',
        '55' => '52.200.133.129:9191',
        '52' => '16.79.32.85:9292',
        '57' => '52.200.133.129',
        '93' => '3.131.249.33:9191',
        '258' => '3.151.34.220:9191',
        '92' => '3.150.35.42:9292',
        '244' => '3.13.204.74:9191',
        '243' => '3.150.180.40:9191',
        '880' => '3.13.204.74',
        '263' => '3.20.77.13',
        '267' => '3.148.63.239',
        '238' => '3.131.249.33',
        '266' => '3.150.180.40',
        '856' => ['3.150.35.42','3.150.35.42:9191'],
        '241' => '3.151.9.194',
        '222' => '16.79.32.85',
        '223' => '16.145.140.154:9191',
        '383' => '3.150.244.111',
        '226' => '3.151.34.220',
        '62' => ['16.79.32.85:9191','3.150.180.40:9292'],
        '251' => '3.151.9.194:9191',
        '976' => '3.20.77.13:9191',
        '504' => '3.20.77.13:9393',
        '590' => '16.79.32.85:9393',
        '595' => '3.20.133.224:9393',
        '960' => '52.205.118.14',
        '670' => ['3.20.133.224','3.20.133.224:9191','3.20.133.224:9292'],

    ];

    public $countryCodeMap = [
        'ZW' => '60',
        'BD' => '880',
        'CV' => '238',
        'LS' => '266',
        'LA' => '856',
        'GA' => '241',
        'MR' => '222',
        'YK' => '383',
        'BF' => '226',
        'ET' => '251',
        'TL' => '670',
        'CG' => '243',
        'CD' => '243',
        'AO' => '244',
        'MN' => '975',
        'PK' => '92',
        'MZ' => '258',
        'AF' => '93',
        'CO' => '57',
        'BR' => '55',
        'MX' => '52',
        'MY' => '60',
        'KE' => '254',
        'MV' => '960',
        'BO' => '591',
        'GQ' => '240',
        'PE' => '51',
        'LK' => '94',
        'ID' => '62',
        'ML' => '223',
        'BW' => '267',
        'HN' => '504',
        'GF' => '590',
        'PF' => '590',
        'MF' => '590',
        'PY' => '595',
    ];


    public function __construct()
    {
        $this->baseUrl = 'http://52.14.162.178:80/custom';
    }


    /**
     * 下单接口
     * @param $param
     * @param $channelData
     * @return bool|mixed|string
     */
    public function phone($param, $channelData)
    {
        $abbr = $param['infos'][0]['abbr'];
        $countryId = $this->countryCodeMap[$abbr] ?? 0;
        $ip_addr = $this->countryMap[$countryId] ?? '';
        if (empty($ip_addr)) {
            return ['status' => -1,'msg' => '不支持的国家'];
	}

	$param['infos'][0]['abbr'] = $countryId;
        if (is_array($ip_addr)) {
            $num = mt_rand(0,count($ip_addr) -1);
            $ip_addr_str = $ip_addr[$num];
        } else {
            $ip_addr_str = $ip_addr;
        }
        $url = "http://" .$ip_addr_str. '/custom/api/phone';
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
        $abbr = $param['abbr'];
        $countryId = $this->countryCodeMap[$abbr] ?? 0;
        $ip_addr = $this->countryMap[$countryId] ?? '';
        if (empty($ip_addr)) {
            return ['status' => -1,'msg' => '不支持的国家'];
        }
        if (is_array($ip_addr)) {
            $num = mt_rand(0,count($ip_addr) -1);
            $ip_addr_str = $ip_addr[$num];
        } else {
            $ip_addr_str = $ip_addr;
        }
        unset($param['abbr']);
        $url = "http://" .$ip_addr_str. '/custom/api/phone';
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



