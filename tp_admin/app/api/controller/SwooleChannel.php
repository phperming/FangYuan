<?php

namespace app\api\controller;


use app\api\service\ChannelScoreService;
use app\BaseController;
use think\facade\Db;


/**
 * 渠道管理相关接口，需要校验token，校验sign
 */
class SwooleChannel extends BaseController
{


    /**
     * 通过swoole调用资源方接口，获取渠道余额等信息
     */
    public function swooleGetSourceScore()
    {
        $service = new ChannelScoreService();
        $data = $service->swooleGetSourceScore();
        return $data;
    }

}




