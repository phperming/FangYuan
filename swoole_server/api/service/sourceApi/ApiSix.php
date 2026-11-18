<?php

namespace api\service\sourceApi;


use api\common;

require_once(dirname(dirname(__DIR__)) . "/common.php");

/**
 * 对接API（资源方七）
 */
class ApiSix
{

    private $baseUrl;


    public function __construct()
    {
        $this->baseUrl = 'https://smsbower.page/stubs/handler_api.php';
    }


    /**
     * 下单接口
     * @param $param
     * @param $channelData
     * @return bool|mixed|string
     */
    public function getNumber($param, $channelData)
    {
        $url = $this->baseUrl . "?api_key={$channelData['secretkey']}&action=getNumber&service={$param['appCode']}&country={$param['countryCode']}";
        if (in_array($param['appCode'],['wa','tg','lf'])) {
            $channelPrice = ['wa' => 100,'tg' => 100,'lf'=> 100];
            $max_price = $channelPrice[$param['appCode']] ?? 100;
            $url .= "&maxPrice={$max_price}";
        }

        $response = $this->requestCurlGet($url);

        common::this_log("请求结果:".$response. "请求链接：".$url,"debug");
        return $response;
    }



    /**
     * 验证码获取接口
     * @param $param
     * @param $channelData
     * @return bool|mixed|string
     */
    public function getStatus($param, $channelData)
    {
        $url = $this->baseUrl . "?api_key={$channelData['secretkey']}&action=getStatus&id={$param['orderNo']}";
        $response = $this->requestCurlGet($url);

        return $response;
    }

    /**
     * 获取余额
     * @param $param
     * @param $channelData
     * @return bool|mixed|string
     */
    public function getBalance($param, $channelData)
    {
        $url = $this->baseUrl . "?api_key={$channelData['secretkey']}&action=getBalance";
        $data = $this->requestCurlGet($url);
        $data = json_decode($data, true);

        return $data;
    }

    public function releasePhone($param, $channelData)
    {
        $url = $this->baseUrl . "?api_key={$channelData['secretkey']}&action=setStatus&status=8&id={$param['orderId']}";
        $data = $this->requestCurlGet($url);

        return $data;
    }

    public function getCountryIdByCode($code) {
        $countries = $this->getCountries();

        return $countries[$code] ?? 0;

    }

    public function getCountries() {
        $countries = [
            'UA' => '1',
            'KZ' => '2',
            'CN' => '3',
            'PH' => '4',
            'MM' => '5',
            'ID' => '6',
            'MY' => '7',
            'KE' => '8',
            'TZ' => '9',
            'VN' => '10',
            'KG' => '11',
            'LI' => '12',
            'IL' => '13',
            'HK' => '14',
            'PL' => '15',
            'GB' => '16',
            'MG' => '17',
            'CD' => '18',
            'NG' => '19',
            'MO' => '20',
            'EG' => '21',
            'IN' => '22',
            'IE' => '23',
            'KH' => '24',
            'LA' => '25',
            'HT' => '26',
            'CI' => '27',
            'GM' => '28',
            'RS' => '29',
            'YE' => '30',
            'ZA' => '31',
            'RO' => '32',
            'CO' => '33',
            'EE' => '34',
            'AZ' => '35',
            'CA' => '36',
            'MA' => '37',
            'GH' => '38',
            'AR' => '39',
            'UZ' => '40',
            'CM' => '41',
            'TD' => '42',
            'DE' => '43',
            'LT' => '44',
            'HR' => '45',
            'SE' => '46',
            'IQ' => '47',
            'NL' => '48',
            'LV' => '49',
            'AT' => '50',
            'BY' => '51',
            'TH' => '52',
            'SA' => '53',
            'MX' => '54',
            'TW' => '55',
            'ES' => '56',
            'IR' => '57',
            'DZ' => '58',
            'SI' => '59',
            'BD' => '60',
            'SN' => '61',
            'TR' => '62',
            'CZ' => '63',
            'LK' => '64',
            'PE' => '65',
            'PK' => '66',
            'NZ' => '67',
            'GN' => '68',
            'ML' => '69',
            'VE' => '70',
            'ET' => '71',
            'MN' => '72',
            'BR' => '73',
            'AF' => '74',
            'UG' => '75',
            'AO' => '76',
            'CY' => '77',
            'FR' => '78',
            'PG' => '79',
            'MZ' => '80',
            'NP' => '81',
            'BE' => '82',
            'BG' => '83',
            'HU' => '84',
            'MD' => '85',
            'IT' => '86',
            'PY' => '87',
            'HN' => '88',
            'TN' => '89',
            'NI' => '90',
            'TL' => '91',
            'BO' => '92',
            'CR' => '93',
            'AE' => '95',
            'GT' => '94',
            'ZW' => '96',
            'PR' => '97',
            'SD' => '98',
            'TG' => '99',
            'KW' => '100',
            'SV' => '101',
            'LY' => '102',
            'JM' => '103',
            'TT' => '104',
            'EC' => '105',
            'SZ' => '106',
            'OM' => '107',
            'BA' => '108',
            'DO' => '109',
            'SY' => '110',
            'QA' => '111',
            'PA' => '112',
            'CU' => '113',
            'MR' => '114',
            'SL' => '115',
            'JO' => '116',
            'PT' => '117',
            'BB' => '118',
            'BI' => '119',
            'BJ' => '120',
            'BN' => '121',
            'BS' => '122',
            'BW' => '123',
            'BZ' => '124',
            'CF' => '125',
            'DM' => '126',
            'GD' => '127',
            'GE' => '128',
            'GR' => '129',
            'GW' => '130',
            'GY' => '131',
            'IS' => '132',
            'KM' => '133',
            'KN' => '134',
            'LR' => '135',
            'LS' => '136',
            'MW' => '137',
            'NA' => '138',
            'NE' => '139',
            'RW' => '140',
            'SK' => '141',
            'SR' => '142',
            'TJ' => '143',
            'MC' => '144',
            'BH' => '145',
            'RE' => '146',
            'ZM' => '147',
            'AM' => '148',
            'SO' => '149',
            'CG' => '150',
            'CL' => '151',
            'BF' => '152',
            'LB' => '153',
            'GA' => '154',
            'AL' => '155',
            'UY' => '156',
            'MU' => '157',
            'BT' => '158',
            'MV' => '159',
            'GP' => '160',
            'TM' => '161',
            'GF' => '162',
            'FI' => '163',
            'LC' => '164',
            'LU' => '165',
            'VC' => '166',
            'GQ' => '167',
            'DJ' => '168',
            'AG' => '169',
            'KY' => '170',
            'ME' => '171',
            'DK' => '172',
            'CH' => '173',
            'NO' => '174',
            'AU' => '175',
            'ER' => '176',
            'SS' => '177',
            'ST' => '178',
            'AW' => '179',
            'MS' => '180',
            'AI' => '181',
            'MK' => '183',
            'SC' => '184',
            'NC' => '185',
            'CV' => '186',
            'US' => '187',
            'FJ' => '189',
            'PS' => '190',
            'JP' => '191',
            'KR' => '192',
            'MT' => '193',
            'NR' => '194',
            'MQ' => '195',
            'SG' => '196',
            'KV' => '197',
            'FO' => '199',
            'SB' => '200',
            'GI' => '201',
            'TC' => '202',
            'AD' => '204',
            'BM' => '205',
            'CK' => '206',
            'CW' => '207',
            'FK' => '208',
            'PF' => '209',
            'GL' => '210',
            'GU' => '211',
            'KI' => '212',
            'KP' => '213',
            'MH' => '215',
        ];

        return $countries;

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
            common::this_api("请求报错：" . json_encode($error) . "，当前请求链接：{$url}");
        }
        curl_close($curl);
        return $responseJson;
    }


}



