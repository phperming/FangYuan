<?php
namespace app\api\validate;


use think\Validate;

class SmsCallBackValidate extends Validate
{
    protected $rule = [
        'taskstatus' => 'require',
        'taskid' => 'require',
        'vcode' => 'require',
        'phone' => 'require',
    ];

}
