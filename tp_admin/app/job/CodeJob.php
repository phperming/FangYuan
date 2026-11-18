<?php

namespace app\job;
use app\api\service\BaseService;
use think\facade\Db;
use think\queue\Job;

class CodeJob
{
    public function fire(Job $job, $data){
        $table_name = $data['order']['table_name'];
        $task_id = $data['order']['task_id'];


        echo $task_id."开始处理".PHP_EOL;
        // 有些任务在到达消费者时，可能已经不再需要执行了
        $isJobStillNeedToBeDone = $this->checkDatabaseToSeeIfJobNeedToBeDone($table_name,$task_id);
        if (!$isJobStillNeedToBeDone) {
            echo $task_id."无需处理".PHP_EOL;
            $job->delete();
            return;
        }

        //....这里执行具体的任务
        $service = new BaseService();

        $res = $service->handleOrder($data['order'],$data['api_param'],true,true);

        if ($res) {
            echo $task_id."处理成功".PHP_EOL;
            //如果任务执行成功后 记得删除任务，不然这个任务会重复执行，直到达到最大重试次数后失败后，执行failed方法
            $job->delete();
        } else {
            echo $task_id."处理失败".PHP_EOL;
            if ($job->attempts() > 3) {
                $job->delete();
                return;
                //通过这个方法可以检查这个任务已经重试了几次了
            }
        }

    }

    private function checkDatabaseToSeeIfJobNeedToBeDone($table_name,$task_id)
    {

        $ors = Db::table($table_name)
            ->field("status")
            ->where('task_id', $task_id)
            ->find();

        if (!empty($ors) && $ors['status'] == 0) {
            return true;
        } else {
            return false;
        }
    }
}