<?php

namespace app\api\controller;


use app\BaseController;
use think\App;
use think\facade\Request;

/**
 * 不用校验token，需要校验sign
 */
class OpenBase extends BaseController
{


    public function __construct(App $app)
    {
        parent::__construct($app);

        // sign校验
        $appKey = Request::instance()->header('appKey');
        $t = Request::instance()->header('t');
        $sign = Request::instance()->header('sign');
        checkSign(['appKey' => $appKey, 't' => $t, 'sign' => $sign]);
    }

}




