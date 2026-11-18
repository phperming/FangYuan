<?php

namespace api\controller;


use api\common;
use api\service\SmsApiService;
use Swoole\Database\RedisPool;
use Swoole\Database\PDOPool;
use Swoole\Http\Request;
use Swoole\Http\Response;
use Swoole\Table;

require_once(dirname(__DIR__) . "/controller/OpenApiBase.php");
require_once(dirname(__DIR__) . "/service/SmsApiService.php");
require_once(dirname(__DIR__) . "/common.php");


/**
 * 对外提供API
 */
class SmsApi extends OpenApiBase
{

    public function __construct(Request $request, Response $response, RedisPool $redisPool, PDOPool $dbPool, Table $table, Table $channelTable)
    {
        parent::__construct($request, $response, $redisPool, $dbPool, $table, $channelTable);
    }


    /**
     * @api {post} /api/registerApi/getNumber      获取手机号
     * @apiVersion 1.0.0
     * @apiGroup API
     *
     * @apiParam {int} uid                  用户uid
     * @apiParam {string} secret            用户secret
     * @apiParam {int} pid                  产品ID
     * @apiParam {string} country           国家编码
     *
     * @apiSuccess {string} orderId         订单ID
     * @apiSuccess {string} phone           手机号
     *
     * @apiSuccessExample Success-Response:
     * {
     * "code": 0,
     * "msg": "success",
     * "data": {
     * "orderId": "114202308031691053755",
     * "phone": "+91691053755"
     * }
     * }
     */
    public function getPhone()
    {
        try {
            // 用户鉴权
            $isAuthCode = $this->userAuth();
            if ($isAuthCode > 0) {
                // 鉴权不通过
                return common::returnApiJson($isAuthCode);
            }

	    $service = new SmsApiService();
	    $start_time = time();
            $data = $service->order($this->post, $this->dbPool, $this->redisPool, $this->table, $this->channelTable, $this->is_mark);
	    $diff_time = time() - $start_time;
	    if($this->post['clientId'] ==10009){
		    common::this_log("订单处理时间:{$diff_time},UID:{$this->post['clientId']},ip:{$this->request->server['remote_addr']}");
	    }
	    return $data;

        } catch (\Throwable $e) {
            common::this_log("getNumber error: " . $e->getMessage() . ", line: " . $e->getLine() . ", file: " . $e->getFile(), 'error');
            return common::returnApiJson(1000, $e->getMessage());
        }
    }


    /**
     * @api {post} /api/registerApi/getCode   获取验证码
     * @apiVersion 1.0.0
     * @apiGroup API
     *
     * @apiParam {int} uid                  用户uid
     * @apiParam {string} secret            用户secret
     * @apiParam {string} orderId           订单ID
     *
     * @apiSuccess {string} phone          手机号
     * @apiSuccess {int} smsCode           验证码
     *
     * @apiSuccessExample Success-Response:
     * {
     * "code": 0,
     * "msg": "success",
     * "data": {
     * "phone": "+91691053755",
     * "smsCode": "123456"
     * }
     * }
     */
    public function getCode()
    {
        try {
            // 用户鉴权
            $isAuthCode = $this->userAuth();
            if ($isAuthCode > 0) {
                // 鉴权不通过
                return common::returnApiJson($isAuthCode);
            }

            $service = new SmsApiService();
            $data = $service->phoneCode($this->post, $this->dbPool, $this->redisPool, $this->channelTable);
            return $data;

        } catch (\Throwable $e) {
            common::this_log("getCode error: " . $e->getMessage() . ", line: " . $e->getLine() . ", file: " . $e->getFile(), 'error');
            return common::returnApiJson(1000, $e->getMessage());
        }
    }


    /**
     * @api {post} /api/registerApi/release    释放手机号
     * @apiVersion 1.0.0
     * @apiGroup API
     *
     * @apiParam {int} uid                  用户uid
     * @apiParam {string} secret            用户secret
     * @apiParam {string} orderId           订单ID
     *
     * @apiSuccessExample Success-Response:
     * {
     * "code": 0,
     * "msg": "success"
     * }
     */
    public function release()
    {
        try {
            // 用户鉴权
            $isAuthCode = $this->userAuth();
            if ($isAuthCode > 0) {
                // 鉴权不通过
                return common::returnApiJson($isAuthCode);
            }

            $service = new SmsApiService();
            $data = $service->releasePhone($this->post, $this->dbPool, $this->redisPool, $this->channelTable);
            return $data;

        } catch (\Throwable $e) {
            common::this_log("release error: " . $e->getMessage() . ", line: " . $e->getLine() . ", file: " . $e->getFile(), 'error');
            return common::returnApiJson(1000, $e->getMessage());
        }
    }


    /**
     * @api {post} /api/registerApi/userInfo   获取用户积分
     * @apiVersion 1.0.0
     * @apiGroup API
     *
     * @apiParam {int} uid                   用户uid
     * @apiParam {string} secret             用户secret
     *
     * @apiSuccess {int} integral            可用积分
     * @apiSuccess {int} freezeIntegral      冻结积分
     *
     * @apiSuccessExample Success-Response:
     * {
     * "code": 0,
     * "msg": "success",
     * "data": {
     * "integral": "100000",
     * "freezeIntegral": "2596"
     * }
     * }
     */
    public function userInfo()
    {
        try {
            // 用户鉴权
            $isAuthCode = $this->userAuth();
            if ($isAuthCode > 0) {
                // 鉴权不通过
                return common::returnApiJson($isAuthCode);
            }

            $service = new SmsApiService();
            $data = $service->userInfo($this->post, $this->dbPool, $this->redisPool);
            return $data;

        } catch (\Throwable $e) {
            common::this_log("userInfo error: " . $e->getMessage() . ", line: " . $e->getLine() . ", file: " . $e->getFile(), 'error');
            return common::returnApiJson(1000, $e->getMessage());
        }
    }


    /**
     * @api {post} /api/registerApi/getPrice   获取用户配置价格
     * @apiVersion 1.0.0
     * @apiGroup API
     *
     *
     * @apiParam {int} pid                   产品ID，不传默认查询全部
     *
     * @apiSuccess {int} pid                 产品ID
     * @apiSuccess {int} price               价格
     *
     * @apiSuccessExample Success-Response:
     * {
     * "code": 0,
     * "msg": "success",
     * "data": [
     * {
     * "pid": 2,
     * "price": 200
     * }
     * ]
     * }
     */
    public function getPrice()
    {
        try {
            // 用户鉴权
            $isAuthCode = $this->userAuth();
            if ($isAuthCode > 0) {
                // 鉴权不通过
                return common::returnApiJson($isAuthCode);
            }

            $service = new SmsApiService();
            $data = $service->getPrice($this->post, $this->dbPool, $this->redisPool, $this->channelTable);
            return $data;

        } catch (\Throwable $e) {
            common::this_log("getPrice error: " . $e->getMessage() . ", line: " . $e->getLine() . ", file: " . $e->getFile(), 'error');
            return common::returnApiJson(1000, $e->getMessage());
        }
    }

}




