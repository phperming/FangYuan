<?php
namespace app\api\validate;


use think\Validate;

class OrderValidate extends Validate
{
    protected $rule = [
        'product_id' => 'require|number',
        'country_code' => 'max:20',
        'callback' => 'url|max:255',
    ];

}
