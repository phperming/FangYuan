<?php
namespace app\api\validate;


use think\Validate;

class ReleasePhoneValidate extends Validate
{
    protected $rule = [
        'phone' => 'require|max:50',
        'task_id' => 'require|max:50',
    ];

}
