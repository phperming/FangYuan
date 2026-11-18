<?php

namespace app\api\service;


use think\Cache;
use think\facade\Db;
use think\Exception;
use think\Validate;

/**
 * 删除日志文件，每天凌晨删除
 */
class DelLogFileService extends BaseService
{

    private $log_class = 'DelLogFileService';


    // 默认保留30天
    private $fileValidityDay = 30;


    // 要删除的目录
    private $mainDirArr;


    public function __construct()
    {
        // 要删除的目录
        $this->mainDirArr = [
            '/home/wwwroot/tpSnowflakeSms/log',
            '/home/wwwroot/tpSnowflakeSms/public/log',
            '/home/wwwroot/swooleSnowflakeSms/log',
            '/home/wwwroot/swooleSnowflakeSms_2/log',
            '/home/wwwroot/swooleSnowflakeSms_3/log',
        ];
    }


    /**
     * 删除过期文件
     */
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
        // 删除截止日期
        $beforeDeleteDate = date('Ymd', time() - ($this->fileValidityDay * 86400));
        // 如果是按月存储的
        $beforeDeleteMonth = date('Ym');

        this_log("{$this->log_class} 需要删除 {$beforeDeleteDate} 之前的数据, {$beforeDeleteMonth} 之前的数据");

        foreach ($this->mainDirArr as $dir) {
            // 逻辑处理
            $this->del_mkdir($dir, $beforeDeleteDate, $beforeDeleteMonth);
        }

        return true;
    }


    /**
     * 处理逻辑
     */
    public function del_mkdir($dir, $beforeDeleteDate, $beforeDeleteMonth)
    {
        // 打开指定目录
        if ($handle = @opendir($dir)) {
            while (($file = readdir($handle)) !== false) {
                if (($file == ".") || ($file == "..")) {
                    continue;
                }

                if (is_dir($dir . '/' . $file)) {

                    // 是否要删除
                    $is_del = 0;
                    // 校验是否是日期格式
                    $date_pattern = "/^[0-9]{4}[0-9]{2}[0-9]{2}$/";
                    if (preg_match($date_pattern, $file)) {

                        // 如果是日期格式，判断是否在有效期内
                        // 还在有效期内
                        if ($file >= $beforeDeleteDate) {
                            continue;
                        }

                        $is_del = 1;
                    }
                    // 校验是否是日期格式
                    $month_pattern = "/^[0-9]{4}[0-9]{2}$/";
                    if (preg_match($month_pattern, $file)) {

                        // 如果是日期格式，判断是否在有效期内
                        // 还在有效期内
                        if ($file >= $beforeDeleteMonth) {
                            continue;
                        }

                        $is_del = 1;
                    }
                    if ($is_del) {
                        // 递归目录，直接删除目录会报错，需要递归把子文件删除，最后再删除空目录
                        $this->del_mkdir($dir . '/' . $file, $beforeDeleteDate, $beforeDeleteMonth);
                    }
                } else {
                    // 删除文件
                    unlink($dir . '/' . $file);
                    this_log("{$this->log_class} 删除文件：" . $dir . '/' . $file);
                }
            }
            @closedir($handle);
            if (!in_array($dir, $this->mainDirArr)) {
                // 删除空目录
                rmdir($dir);
                this_log("{$this->log_class} 删除目录：" . $dir);
            }
        }
    }

}




