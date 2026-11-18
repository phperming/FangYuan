<?php

namespace app\api\controller;


use think\facade\Db;

/**
 * 文件上传相关接口，需要校验token，校验sign
 */
class Upload extends ApiBase
{

    /**
     * @api {post} /api/upload/fileUpload   文件上传
     * @apiVersion 1.0.0
     * @apiGroup Upload
     *
     * @apiParam {int} file                   文件
     *
     * @apiSuccess {string} url               路径URL
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": {
     * "url": "/uploads/20230620/ef15eabc25321d71a065fd2abea1a1c61.txt"
     * }
     * }
     */
    public function fileUpload()
    {
        try {
            // 获取表单上传文件
            $file = request()->file('file');

            if ($file) {
                try {

                    // 文件类型限制
                    //$fileExtension = $file->extension();
                    //if ($fileExtension != 'txt') {
                    //    return returnJson(-1, "文件格式错误");     // 文件格式错误
                    //}

                    // 上传到本地服务器
                    $savename = \think\facade\Filesystem::disk('public')->putFile('', $file);

                    // 特殊处理，如果存在\\，则转换成/
                    $savename = str_replace('\\', '/', $savename);

                    $url = "/storage/{$savename}";

                    return returnJson(0, 'success', ['url' => $url]);

                } catch (\think\exception\ValidateException $e) {
                    return returnJson(-1, $e->getMessage());
                }
            } else {
                return returnJson(-1, "文件上传失败");      // 文件上传失败
            }
        } catch (\Throwable $throwable) {
            return returnJson(-1, $throwable->getMessage());
        }
    }

}




