<?php

namespace app\api\controller;


use app\api\service\SmsApiService;
use app\BaseController;
use think\facade\Db;

/**
 * 回调
 */
class Sms extends BaseController
{


    /**
     * @api {post} /api/sms/smsCallBack      验证码回调接口（给资源方调用）
     * @apiVersion 1.0.0
     * @apiGroup API
     *
     * @apiParam {int} code                  状态码
     * @apiParam {string} msg                状态信息
     * @apiParam {int} taskstatus            订单状态,1-完成 2-过期 3-已取消
     * @apiParam {string} taskid             订单ID
     * @apiParam {string} vcode              验证码
     * @apiParam {string} nexttaskid         多条短信的任务，在返回第一个任务的验证码的时候会返回下一个任务的任务ID，下一个任务的验证码需要用此任务ID来获取
     * @apiParam {string} phone              手机号
     * @apiParam {string} sign               签名
     *
     * @apiSuccessExample Success-Response:
     * {
     * "Code": 0,
     * "ErrMsg": "Success",
     * "Data": []
     * }
     */
    public function smsCallBack()
    {
        $param = $this->request->param();
        $service = new SmsApiService();
        $data = $service->smsCallBack($param);
        return $data;
    }


    /**
     * @api {post} /api/sms/smsCallBackPush      验证码回调接口（给资源方十四调用）
     * @apiVersion 1.0.0
     * @apiGroup API
     *
     * @apiParam {int} country               本平台国家代码
     * @apiParam {string} iid                本平台项目ID
     * @apiParam {int} mobile                手机号
     * @apiParam {string} code               验证码（已提取出来的）
     * @apiParam {string} sms                完整短信内容
     *
     * @apiSuccessExample Success-Response:
     * {
     * "Code": 0,
     * "ErrMsg": "Success",
     * "Data": []
     * }
     */
    public function smsCallBackPush()
    {
        // 暂时不做这个，因为没存country、mobile字段，要做的话需要订单表加字段
    }


}




