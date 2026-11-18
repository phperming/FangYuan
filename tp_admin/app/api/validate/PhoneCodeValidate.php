<?php
namespace app\api\validate;


use think\Validate;

class PhoneCodeValidate extends Validate
{
    protected $rule = [
        'task_id' => 'require|max:50',
    ];

}
