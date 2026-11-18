<?php

namespace app\api\controller;


use app\BaseController;
use think\facade\Db;


/**
 * 国家统计接口
 */
class CountryStat extends BaseController
{


    /**
     * 按天统计国家注册数据
     */
    public function statDay()
    {
        $param = $this->request->param();

        $begin_time = $param['begin_time'] ?? 0;
        $end_time = $param['end_time'] ?? 0;

        if (!$begin_time) {
            // 默认昨天
            $begin_time = strtotime(date('Y-m-d', strtotime("-1 day")));
        }
        if (!$end_time) {
            $end_time = $begin_time + 86399;
        }

        $tableName = "order_" . date('Ym', $begin_time);

        $sql = "SELECT
                    country_code,
                    count(*) AS order_num,
                    HOUR (FROM_UNIXTIME(create_time)) as hours,
                    sum(IF( `status` = 1, 1, 0 )) AS code_num 
                FROM
                    {$tableName} 
                WHERE
                    country_code <> '' 
                    AND create_time >= {$begin_time} and create_time <= {$end_time} and product_id = 2
                GROUP BY
                    country_code, HOUR (FROM_UNIXTIME(create_time))";

        $data = Db::query($sql);

        return returnJson(0, 'success', $data);
    }

}




