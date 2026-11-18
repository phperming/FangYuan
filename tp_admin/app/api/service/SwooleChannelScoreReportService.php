<?php

namespace app\api\service;


use app\api\service\export\DownloadExcel;
use app\api\service\sourceApi\Api;
use app\api\service\sourceApi\ApiFour;
use app\api\service\sourceApi\ApiTwo;
use Swoole\Coroutine;
use think\Cache;
use think\facade\Db;
use think\Exception;
use think\Validate;

/**
 * 渠道余额报表生成
 */
class SwooleChannelScoreReportService extends BaseService
{

    private $log_class = 'SwooleChannelScoreReportService';


    public function __construct($date = '')
    {

    }


    public function exec()
    {
        try {
            this_log("{$this->log_class} begin");
            $startTime = $this->microtime_float();

            $this->settle();

            $endTime = $this->microtime_float();
            this_log("{$this->log_class} end, execution time：" . ($endTime - $startTime) . " s");

        } catch (\Exception $exception) {

            this_log("{$this->log_class} Script execution exception:" . $exception->getMessage());
            this_log("{$this->log_class} Script execution exception File:" . $exception->getFile() . " Line:" . $exception->getLine());
            this_log("{$this->log_class} Script execution exception:" . $exception->getTraceAsString());
        }
    }


    /**
     * 处理逻辑
     */
    public function settle()
    {
        $channelData = Db::table('channel_config' . ' a')
            ->leftJoin('channel_score' . ' b', 'a.name = b.name')
            ->where('a.status', 1)
            ->field('a.*, b.source_account, b.source_password')
            ->select()->toArray();

        if (!$channelData) {
            this_log("{$this->log_class} 获取渠道余额报表, 数据未找到");
            return false;
        }

        $count = count($channelData);
        this_log("{$this->log_class} 查询到 {$count} 条数据");

        $chan = new Coroutine\Channel($count);
        foreach ($channelData as $channelValue) {

            // 使用协程方式
            Coroutine::create(function () use ($channelValue, $chan) {

                // 订单处理
                $this->settleOrder($channelValue, $chan);

            });

        }

        // 生成一份excel文件，保存到服务器
        $xlsx_title = ["渠道名称", "渠道ID", "渠道号", "秘钥", "渠道来源", "余额", "查询备注", "截止时间", "渠道备注"];
        $xlsx_data = [];

        // 使用Coroutine\Channel方式，挂起等待，来一个处理一个
        for ($i = 1; $i <= $count; $i++) {
            $item = $chan->pop();
            $handleChannel = $item['channel'];
            $handleApiParam = $item['api_param'];

            if (!$handleChannel || !$handleApiParam) {
                continue;
            }

            $score = $handleApiParam['score'];
            // 加上币种
            if ($handleChannel['currency']) {
                $score .= $handleChannel['currency'];
            } else {
                $score .= "积分";
            }

            $xlsx_data[] = [
                $handleChannel['name'],
                $handleChannel['id'],
                $handleChannel['channel'],
                $handleChannel['secretkey'],
                $this->sourceTypeMap()[$handleChannel['source_type']] ?? '',
                $score,
                $handleApiParam['dsp'],
                date('Y-m-d H:i:s', time()),
                $handleChannel['remark'],
            ];
        }

        // 文件名称
        $file_name = date('Y-m-d') . "_" . time();
        $xlsx_file_url = uniqueFileName('xlsx', $file_name);

        this_log("{$this->log_class}, 文件名: {$file_name}, 路径: {$xlsx_file_url}, 文件生成中...");

        $downloadExcel = new DownloadExcel();
        $downloadExcel->save($xlsx_title, $xlsx_data, $xlsx_file_url);

        this_log("{$this->log_class}, 文件名: {$file_name}, 路径: {$xlsx_file_url}, 文件保存成功");

        // 记录数据库日志
        Db::table('channel_score_report')
            ->insert([
                'day' => date('Y-m-d', time()),
                'file_name' => $file_name,
                'file_url' => $xlsx_file_url,
                'create_time' => time(),
            ]);

        this_log("{$this->log_class}, 文件名: {$file_name}, 路径: {$xlsx_file_url}, 数据库日志记录成功");
    }


    /**
     * 订单处理
     * @param $channelValue
     * @param $chan
     */
    public function settleOrder($channelValue, $chan)
    {
        try {
            // 积分
            $score = 0;
            // 冻结积分
            $lockScore = 0;
            // 描述
            $dsp = "查询成功";

            $channel_id = $channelValue['id'];
            $source_type = $channelValue['source_type'];
            $channel = $channelValue['channel'];
            $secretkey = $channelValue['secretkey'];
            $curl_ip = $channelValue['curl_ip'];
            $source_account = $channelValue['source_account'] ?? '';
            $source_password = $channelValue['source_password'] ?? '';

            // 调用API
            $apiChannel = [
                'channel' => $channel,
                'secretkey' => $secretkey,
                'curl_ip' => $curl_ip,
            ];

            $apiResult = [];
            switch ($source_type) {
                case 1:
                    $api = new Api();
                    $apiResult = $api->queryScore([], $apiChannel);

                    $score = $apiResult['score'] ?? 0;
                    $lockScore = $apiResult['lockScore'] ?? 0;

                    $code = $apiResult['code'] ?? -1;
                    if ($code != 0) {
                        $msg = $apiResult['msg'] ?? '';
                        $dsp = "接口报错: {$msg}";
                    }

                    break;

                case 2:
                    $apiTwo = new ApiTwo();
                    $apiResult = $apiTwo->userBalance([], $apiChannel);

                    $score = $apiResult['data']['integral'] ?? 0;

                    $code = $apiResult['code'] ?? -1;
                    if ($code != 1001) {
                        $msg = $apiResult['message'] ?? '';
                        $dsp = "接口报错: {$msg}";
                    }

                    break;
                case 3:
                case 5:
                case 6:
                    $dsp = "暂不支持查询";

                    break;
                case 4:
                    $apiFour = new ApiFour();
                    $apiResult = $apiFour->balance([], $apiChannel);

                    $score = $apiResult['balance'] ?? 0;

                    $code = $apiResult['status'] ?? -1;
                    if ($code != 0) {
                        $dsp = "接口报错: " . json_encode($apiResult);
                    }

                    break;

            }

            this_log("{$this->log_class} 余额查询，channel_id: {$channel_id}, source_type: {$source_type}, channel: {$channel}, secretkey: {$secretkey}, apiResult: " . json_encode($apiResult));


            // 数据返回
            $chan->push([
                'channel' => $channelValue,
                'api_param' => [
                    'score' => $score,
                    'lockScore' => $lockScore,
                    'dsp' => $dsp,
                ],
            ]);

        } catch (\Exception $e) {
            $chan->push([
                'channel' => '',
                'api_param' => '',
            ]);
        } catch (\Throwable $throwable) {
            $chan->push([
                'channel' => '',
                'api_param' => '',
            ]);
        }
    }


}




