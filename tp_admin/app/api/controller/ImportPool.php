<?php

namespace app\api\controller;


use app\api\service\ImportPoolService;


/**
 * 号码池相关接口，需要校验token，校验sign
 */
class ImportPool extends ApiBase
{

    /**
     * @api {get} /api/import_pool/import     号码池——号码导入
     * @apiVersion 1.0.0
     * @apiGroup ImportPool
     *
     * @apiParam {string} product_id        产品ID
     * @apiParam {string} file_url          文件路径
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": []
     * }
     */
    public function import()
    {
        $param = $this->request->param();
        $service = new ImportPoolService();
        $data = $service->import($param);
        return $data;
    }


    /**
     * @api {get} /api/import_pool/phoneList    号码池——号码列表
     * @apiVersion 1.0.0
     * @apiGroup ImportPool
     *
     * @apiParam {string} product_id             产品ID
     * @apiParam {string} country_code           国家筛选
     * @apiParam {int} status                    状态筛选
     * @apiParam {int} page                      页码
     * @apiParam {int} size                      每页数量
     *
     * @apiSuccess {string} country_code            国家
     * @apiSuccess {string} phone                   手机号
     * @apiSuccess {string} used1_name              使用人1
     * @apiSuccess {string} used2_name              使用人2
     * @apiSuccess {string} used3_name              使用人3
     * @apiSuccess {string} status                  状态，0未使用，1使用中，2已完成，3已删除
     * @apiSuccess {string} create_time             创建时间
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": {
     * "total": 15,
     * "current_page": "1",
     * "data": [
     * {
     * "id": 1,
     * "user_id": 10001,
     * "product_id": 2,
     * "country_code": "IR",
     * "phone": "9898639341",
     * "code_url": "https://attsms.com/sms.php?token=wdzv9o8dlzo5xrwra3dsmdn8z6wlbgd1nrnc1j1educvp6q53x23e9h2",
     * "used1": 0,
     * "used2": 0,
     * "status": 0,
     * "create_time": "2023-12-25 17:01:32",
     * "update_time": 0,
     * "used1_name": "",
     * "used2_name": ""
     * }
     * ]
     * }
     * }
     */
    public function phoneList()
    {
        $param = $this->request->param();
        $service = new ImportPoolService();
        $data = $service->phoneList($param);
        return $data;
    }


    /**
     * @api {get} /api/import_pool/importLogList    导入记录——列表
     * @apiVersion 1.0.0
     * @apiGroup ImportPool
     *
     * @apiParam {int} page             页码
     * @apiParam {int} size             每页数量
     *
     * @apiSuccess {string} file_url                     导入文件路径
     * @apiSuccess {string} fail_url                     失败文件路径
     * @apiSuccess {string} total_num                    总数量
     * @apiSuccess {string} success_num                  成功数量
     * @apiSuccess {string} create_time                  创建时间
     * @apiSuccess {string} username                     用户名
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": {
     * "total": 2,
     * "current_page": "1",
     * "data": [
     * {
     * "id": 1,
     * "user_id": 10001,
     * "file_url": "/storage/20231225/5a21c16bcd632aaacdd48c6e95aeba5a.txt",
     * "fail_url": "/storage/20231225/5a21c16bcd632aaacdd48c6e95aeba5a_fail.txt",
     * "total_num": 24,
     * "success_num": 15,
     * "create_time": "2023-12-25 17:01:32",
     * "update_time": 0,
     * "username": "admin2"
     * }
     * ]
     * }
     * }
     */
    public function importLogList()
    {
        $param = $this->request->param();
        $service = new ImportPoolService();
        $data = $service->importLogList($param);
        return $data;
    }


    /**
     * @api {get} /api/import_pool/getProductList     获取产品列表下拉列表
     * @apiVersion 1.0.0
     * @apiGroup ImportPool
     *
     * @apiSuccess {string} id                     产品ID
     * @apiSuccess {string} name                   产品名称
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": [
     * {
     * "id": 1,
     * "name": "wa"
     * },
     * {
     * "id": 2,
     * "name": "wa"
     * },
     * {
     * "id": 5,
     * "name": "tg"
     * },
     * {
     * "id": 6,
     * "name": "google"
     * }
     * ]
     * }
     */
    public function getProductList()
    {
        $param = $this->request->param();
        $service = new ImportPoolService();
        $data = $service->getProductList($param);
        return $data;
    }


    /**
     * @api {get} /api/import_pool/countryStatsList     国家计数列表
     * @apiVersion 1.0.0
     * @apiGroup ImportPool
     *
     * @apiParam {string} product_id             产品ID
     * @apiParam {string} country_code           国家筛选
     *
     * @apiSuccess {string} country_code           国家编号
     * @apiSuccess {string} country_name           国家
     * @apiSuccess {string} num                    可用号码数
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": {
     * "total": 3,
     * "current_page": 1,
     * "data": [
     * {
     * "country_code": "IR",
     * "num": 8,
     * "country_name": "伊朗"
     * },
     * {
     * "country_code": "KZ",
     * "num": 5,
     * "country_name": "哈萨克斯坦"
     * },
     * {
     * "country_code": "ME",
     * "num": 5,
     * "country_name": "黑山"
     * }
     * ]
     * }
     * }
     */
    public function countryStatsList()
    {
        $param = $this->request->param();
        $service = new ImportPoolService();
        $data = $service->countryStatsList($param);
        return $data;
    }


    /**
     * @api {get} /api/import_pool/productStatsList     产品计数列表
     * @apiVersion 1.0.0
     * @apiGroup ImportPool
     *
     * @apiSuccess {string} product_id             产品ID
     * @apiSuccess {string} product_name           产品名称
     * @apiSuccess {string} num                    可用号码数
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": {
     * "total": 4,
     * "current_page": 1,
     * "data": [
     * {
     * "product_id": 2,
     * "product_name": "wa",
     * "num": 18
     * },
     * {
     * "product_id": 5,
     * "product_name": "tg",
     * "num": 15
     * },
     * {
     * "product_id": 6,
     * "product_name": "google",
     * "num": 98
     * }
     * ]
     * }
     * }
     */
    public function productStatsList()
    {
        $param = $this->request->param();
        $service = new ImportPoolService();
        $data = $service->productStatsList($param);
        return $data;
    }


    /**
     * @api {get} /api/import_pool/delImportPhone     号码池——删除号码池数据
     * @apiVersion 1.0.0
     * @apiGroup ImportPool
     *
     * @apiParam {int} id        记录ID
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": []
     * }
     */
    public function delImportPhone()
    {
        $param = $this->request->param();
        $service = new ImportPoolService();
        $data = $service->delImportPhone($param);
        return $data;
    }


}




