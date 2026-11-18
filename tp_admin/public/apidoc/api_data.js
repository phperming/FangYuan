define({ "api": [
  {
    "type": "post",
    "url": "/api/report_api/unofficial",
    "title": "非官方手机号上报",
    "version": "1.0.0",
    "group": "API",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "task_id",
            "description": "<p>订单ID</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "phone",
            "description": "<p>手机号</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"code\": 0,\n\"msg\": \"success\",\n\"data\": []\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/ReportApi.php",
    "groupTitle": "API",
    "name": "PostApiReport_apiUnofficial",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/report_api/unofficial"
      }
    ]
  },
  {
    "type": "post",
    "url": "/api/sms/smsCallBack",
    "title": "验证码回调接口（给资源方调用）",
    "version": "1.0.0",
    "group": "API",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "code",
            "description": "<p>状态码</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "msg",
            "description": "<p>状态信息</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "taskstatus",
            "description": "<p>订单状态,1-完成 2-过期 3-已取消</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "taskid",
            "description": "<p>订单ID</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "vcode",
            "description": "<p>验证码</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "nexttaskid",
            "description": "<p>多条短信的任务，在返回第一个任务的验证码的时候会返回下一个任务的任务ID，下一个任务的验证码需要用此任务ID来获取</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "phone",
            "description": "<p>手机号</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "sign",
            "description": "<p>签名</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"Code\": 0,\n\"ErrMsg\": \"Success\",\n\"Data\": []\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/Sms.php",
    "groupTitle": "API",
    "name": "PostApiSmsSmscallback",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/sms/smsCallBack"
      }
    ]
  },
  {
    "type": "post",
    "url": "/api/sms/smsCallBackPush",
    "title": "验证码回调接口（给资源方十四调用）",
    "version": "1.0.0",
    "group": "API",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "country",
            "description": "<p>本平台国家代码</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "iid",
            "description": "<p>本平台项目ID</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "mobile",
            "description": "<p>手机号</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "code",
            "description": "<p>验证码（已提取出来的）</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "sms",
            "description": "<p>完整短信内容</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"Code\": 0,\n\"ErrMsg\": \"Success\",\n\"Data\": []\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/Sms.php",
    "groupTitle": "API",
    "name": "PostApiSmsSmscallbackpush",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/sms/smsCallBackPush"
      }
    ]
  },
  {
    "type": "post",
    "url": "/api/sms_api/order",
    "title": "订单接口",
    "version": "1.0.0",
    "group": "API",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "uid",
            "description": "<p>用户uid</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "token",
            "description": "<p>token</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "product_id",
            "description": "<p>产品ID</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "country_code",
            "description": "<p>国家编码</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "callback",
            "description": "<p>回调地址</p>"
          }
        ]
      }
    },
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "task_id",
            "description": "<p>订单ID</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "phone",
            "description": "<p>手机号</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"Code\": 0,\n\"ErrMsg\": \"success\",\n\"Data\": {\n\"task_id\": \"202308031691053755\",\n\"phone\": \"+91691053755\"\n}\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/SmsApi.php",
    "groupTitle": "API",
    "name": "PostApiSms_apiOrder",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/sms_api/order"
      }
    ]
  },
  {
    "type": "post",
    "url": "/api/sms_api/phoneCode",
    "title": "验证码获取接口",
    "version": "1.0.0",
    "group": "API",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "uid",
            "description": "<p>用户uid</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "token",
            "description": "<p>token</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "task_id",
            "description": "<p>订单ID</p>"
          }
        ]
      }
    },
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "phone",
            "description": "<p>手机号</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "phone_code",
            "description": "<p>验证码</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"Code\": 0,\n\"ErrMsg\": \"success\",\n\"Data\": {\n\"phone\": \"+91691117360\",\n\"phone_code\": \"123456\"\n}\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/SmsApi.php",
    "groupTitle": "API",
    "name": "PostApiSms_apiPhonecode",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/sms_api/phoneCode"
      }
    ]
  },
  {
    "type": "post",
    "url": "/api/sms_api/releasePhone",
    "title": "释放手机号",
    "version": "1.0.0",
    "group": "API",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "uid",
            "description": "<p>用户uid</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "token",
            "description": "<p>token</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "task_id",
            "description": "<p>订单ID</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "phone",
            "description": "<p>手机号</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"Code\": 1000,\n\"ErrMsg\": \"Fail\",\n\"Data\": []\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/SmsApi.php",
    "groupTitle": "API",
    "name": "PostApiSms_apiReleasephone",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/sms_api/releasePhone"
      }
    ]
  },
  {
    "type": "post",
    "url": "/",
    "title": "用户鉴权校验（统一在请求头传递）",
    "version": "1.0.0",
    "group": "Auto",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "token",
            "description": "<p>token</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "appKey",
            "description": "<p>用户标识</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "t",
            "description": "<p>当前时间戳</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "sign",
            "description": "<p>sign签名</p>"
          }
        ]
      }
    },
    "filename": "app/api/controller/ApiBase.php",
    "groupTitle": "Auto",
    "name": "Post",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/channel_config/channelAdd",
    "title": "渠道管理-添加/编辑",
    "version": "1.0.0",
    "group": "ChannelConfig",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "id",
            "description": "<p>渠道ID，编辑时必传</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "name",
            "description": "<p>渠道名称</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "channel",
            "description": "<p>渠道号</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "secretkey",
            "description": "<p>秘钥</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "status",
            "description": "<p>状态，1启用，2禁用</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "remark",
            "description": "<p>备注</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "source_type",
            "description": "<p>渠道来源，1：资源方一、2：资源方二</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "curl_ip",
            "description": "<p>请求出口IP</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "currency",
            "description": "<p>币种</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": []\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/ChannelConfig.php",
    "groupTitle": "ChannelConfig",
    "name": "GetApiChannel_configChanneladd",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/channel_config/channelAdd"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/channel_config/channelDel",
    "title": "渠道管理-删除",
    "version": "1.0.0",
    "group": "ChannelConfig",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "id",
            "description": "<p>渠道ID</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": []\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/ChannelConfig.php",
    "groupTitle": "ChannelConfig",
    "name": "GetApiChannel_configChanneldel",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/channel_config/channelDel"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/channel_config/channelList",
    "title": "渠道管理-列表",
    "version": "1.0.0",
    "group": "ChannelConfig",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "name",
            "description": "<p>渠道名称</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "status",
            "description": "<p>状态，1启用，2禁用，3已删除</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "page",
            "description": "<p>页码</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "size",
            "description": "<p>每页数量</p>"
          }
        ]
      }
    },
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "id",
            "description": "<p>渠道ID</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "name",
            "description": "<p>渠道名称</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "channel",
            "description": "<p>渠道号</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "secretkey",
            "description": "<p>秘钥</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "status",
            "description": "<p>状态，1启用，2禁用，3已删除</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "remark",
            "description": "<p>备注</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "source_type",
            "description": "<p>渠道来源，1：资源方一、2：资源方二</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "source_name",
            "description": "<p>渠道来源名称</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "limit_pids",
            "description": "<p>已经限制拿号的产品，多个用逗号隔开</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "limit_product_name",
            "description": "<p>已经限制拿号的产品名称</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "create_time",
            "description": "<p>创建时间</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "limit_config.product_id",
            "description": "<p>产品ID</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "limit_config.channel_limit",
            "description": "<p>限制数量</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "chn",
            "description": "<p>渠道国家配置，国家编码，多个用逗号隔开</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": {\n\"total\": 1,\n\"current_page\": \"1\",\n\"data\": [\n{\n\"id\": 1,\n\"name\": \"a\",\n\"channel\": \"123\",\n\"secretkey\": \"234\",\n\"status\": 1,\n\"remark\": \"\",\n\"source_type\": 1,\n\"create_time\": \"2023-07-28 16:16:01\",\n\"update_time\": 0,\n\"limit_config\": {\n\"channel_id\": 1,\n\"product_id\": 2,\n\"channel_limit\": 1000\n}\n}\n]\n}\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/ChannelConfig.php",
    "groupTitle": "ChannelConfig",
    "name": "GetApiChannel_configChannellist",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/channel_config/channelList"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/channel_config/getAllSourceType",
    "title": "渠道管理-获取所有渠道来源",
    "version": "1.0.0",
    "group": "ChannelConfig",
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "source_type",
            "description": "<p>资源方ID</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "name",
            "description": "<p>名称</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": [\n{\n\"source_type\": 1,\n\"name\": \"资源方一\"\n}\n]\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/ChannelConfig.php",
    "groupTitle": "ChannelConfig",
    "name": "GetApiChannel_configGetallsourcetype",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/channel_config/getAllSourceType"
      }
    ]
  },
  {
    "type": "post",
    "url": "/api/channel_config/setChannelLimit",
    "title": "渠道管理—渠道限制配置",
    "version": "1.0.0",
    "group": "ChannelConfig",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "channel_id",
            "description": "<p>渠道ID</p>"
          },
          {
            "group": "Parameter",
            "type": "array",
            "optional": false,
            "field": "config",
            "description": "<p>配置json串，格式：[{&quot;product_id&quot;:1, &quot;channel_limit&quot;:1000},{&quot;product_id&quot;:2, &quot;channel_limit&quot;:1000}]，如果没有传[]</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": []\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/ChannelConfig.php",
    "groupTitle": "ChannelConfig",
    "name": "PostApiChannel_configSetchannellimit",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/channel_config/setChannelLimit"
      }
    ]
  },
  {
    "type": "post",
    "url": "/api/channel_config/setCountry",
    "title": "渠道管理—渠道国家配置",
    "version": "1.0.0",
    "group": "ChannelConfig",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "channel_id",
            "description": "<p>渠道ID</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "country",
            "description": "<p>国家编码，多个用逗号隔开</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": []\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/ChannelConfig.php",
    "groupTitle": "ChannelConfig",
    "name": "PostApiChannel_configSetcountry",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/channel_config/setCountry"
      }
    ]
  },
  {
    "type": "post",
    "url": "/api/channel_config/setCountryPrice",
    "title": "渠道管理—国家价格配置（目前只支持资源方十四）",
    "version": "1.0.0",
    "group": "ChannelConfig",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "channel_id",
            "description": "<p>渠道ID</p>"
          },
          {
            "group": "Parameter",
            "type": "array",
            "optional": false,
            "field": "config",
            "description": "<p>配置json串，格式：[{&quot;country&quot;:&quot;TH&quot;,&quot;price&quot;:2.4},{&quot;country&quot;:&quot;US&quot;,&quot;price&quot;:1.7}]，如果没有传[]</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": []\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/ChannelConfig.php",
    "groupTitle": "ChannelConfig",
    "name": "PostApiChannel_configSetcountryprice",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/channel_config/setCountryPrice"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/channel_score/channelScoreAdd",
    "title": "渠道余额-添加/编辑",
    "version": "1.0.0",
    "group": "ChannelScore",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "id",
            "description": "<p>渠道余额ID，编辑时必传</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "name",
            "description": "<p>渠道名称</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "source_account",
            "description": "<p>资源方账号</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "source_password",
            "description": "<p>资源方密码（加密）</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "remark",
            "description": "<p>备注</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "source_type",
            "description": "<p>渠道来源，1：资源方一、2：资源方二</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": []\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/ChannelScore.php",
    "groupTitle": "ChannelScore",
    "name": "GetApiChannel_scoreChannelscoreadd",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/channel_score/channelScoreAdd"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/channel_score/channelScoreDel",
    "title": "渠道余额-删除",
    "version": "1.0.0",
    "group": "ChannelScore",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "id",
            "description": "<p>渠道余额ID</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": []\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/ChannelScore.php",
    "groupTitle": "ChannelScore",
    "name": "GetApiChannel_scoreChannelscoredel",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/channel_score/channelScoreDel"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/channel_score/channelScoreList",
    "title": "渠道余额-列表",
    "version": "1.0.0",
    "group": "ChannelScore",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "name",
            "description": "<p>渠道名称</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "page",
            "description": "<p>页码</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "size",
            "description": "<p>每页数量</p>"
          }
        ]
      }
    },
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "last_sync_time",
            "description": "<p>最新一次的同步时间</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "id",
            "description": "<p>渠道余额ID</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "name",
            "description": "<p>渠道名称</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "source_score",
            "description": "<p>资源方账号余额</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "source_account",
            "description": "<p>资源方账号</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "source_password",
            "description": "<p>资源方密码（加密）</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "sync_time",
            "description": "<p>余额同步时间</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "sync_msg",
            "description": "<p>余额同步信息</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "remark",
            "description": "<p>备注</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "source_type",
            "description": "<p>渠道来源，1：资源方一、2：资源方二</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "create_time",
            "description": "<p>创建时间</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": {\n\"last_sync_time\": \"2023-10-20 13:53:19\",\n\"total\": 1,\n\"current_page\": \"1\",\n\"data\": [\n{\n\"id\": 1,\n\"name\": \"a\",\n\"status\": 1,\n\"remark\": \"\",\n\"source_type\": 1,\n\"source_score\": 615215,\n\"source_account\": \"ben1990\",\n\"source_password\": \"eYYhwzu8adyoaPLojYrGlw==\",\n\"sync_time\": \"2023-10-20 13:53:19\",\n\"sync_msg\": \"success\",\n\"create_time\": \"2023-10-20 11:04:09\",\n\"update_time\": 1697771830\n}\n]\n}\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/ChannelScore.php",
    "groupTitle": "ChannelScore",
    "name": "GetApiChannel_scoreChannelscorelist",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/channel_score/channelScoreList"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/channel_score/getSourceScore",
    "title": "渠道余额-同步最新余额",
    "version": "1.0.0",
    "group": "ChannelScore",
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": []\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/ChannelScore.php",
    "groupTitle": "ChannelScore",
    "name": "GetApiChannel_scoreGetsourcescore",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/channel_score/getSourceScore"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/channel_score_report/list",
    "title": "余额报表-列表",
    "version": "1.0.0",
    "group": "ChannelScoreReport",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "page",
            "description": "<p>页码</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "size",
            "description": "<p>每页数量</p>"
          }
        ]
      }
    },
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "day",
            "description": "<p>同步日期</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "file_name",
            "description": "<p>文件名</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "file_url",
            "description": "<p>文件路径,xlsx格式</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "create_time",
            "description": "<p>创建时间</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": {\n\"total\": 1,\n\"current_page\": \"1\",\n\"data\": [\n{\n\"id\": 1,\n\"day\": \"2024-10-18\",\n\"file_name\": \"2024-10-18_1729217587\",\n\"file_url\": \"/storage/20241018/70c75b916b889e4db402066bf3f18df4/2024-10-18_1729217587.xlsx\",\n\"create_time\": \"2024-10-18 10:13:07\"\n}\n]\n}\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/ChannelScoreReport.php",
    "groupTitle": "ChannelScoreReport",
    "name": "GetApiChannel_score_reportList",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/channel_score_report/list"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/channel_score_report/sync",
    "title": "余额报表-手动同步",
    "version": "1.0.0",
    "group": "ChannelScoreReport",
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"后台运行中, 请稍后查看结果\",\n\"data\": []\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/ChannelScoreReport.php",
    "groupTitle": "ChannelScoreReport",
    "name": "GetApiChannel_score_reportSync",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/channel_score_report/sync"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/import_pool/countryStatsList",
    "title": "国家计数列表",
    "version": "1.0.0",
    "group": "ImportPool",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "product_id",
            "description": "<p>产品ID</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "country_code",
            "description": "<p>国家筛选</p>"
          }
        ]
      }
    },
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "country_code",
            "description": "<p>国家编号</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "country_name",
            "description": "<p>国家</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "num",
            "description": "<p>可用号码数</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": {\n\"total\": 3,\n\"current_page\": 1,\n\"data\": [\n{\n\"country_code\": \"IR\",\n\"num\": 8,\n\"country_name\": \"伊朗\"\n},\n{\n\"country_code\": \"KZ\",\n\"num\": 5,\n\"country_name\": \"哈萨克斯坦\"\n},\n{\n\"country_code\": \"ME\",\n\"num\": 5,\n\"country_name\": \"黑山\"\n}\n]\n}\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/ImportPool.php",
    "groupTitle": "ImportPool",
    "name": "GetApiImport_poolCountrystatslist",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/import_pool/countryStatsList"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/import_pool/delImportPhone",
    "title": "号码池——删除号码池数据",
    "version": "1.0.0",
    "group": "ImportPool",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "id",
            "description": "<p>记录ID</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": []\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/ImportPool.php",
    "groupTitle": "ImportPool",
    "name": "GetApiImport_poolDelimportphone",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/import_pool/delImportPhone"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/import_pool/getProductList",
    "title": "获取产品列表下拉列表",
    "version": "1.0.0",
    "group": "ImportPool",
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "id",
            "description": "<p>产品ID</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "name",
            "description": "<p>产品名称</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": [\n{\n\"id\": 1,\n\"name\": \"wa\"\n},\n{\n\"id\": 2,\n\"name\": \"wa\"\n},\n{\n\"id\": 5,\n\"name\": \"tg\"\n},\n{\n\"id\": 6,\n\"name\": \"google\"\n}\n]\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/ImportPool.php",
    "groupTitle": "ImportPool",
    "name": "GetApiImport_poolGetproductlist",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/import_pool/getProductList"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/import_pool/import",
    "title": "号码池——号码导入",
    "version": "1.0.0",
    "group": "ImportPool",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "product_id",
            "description": "<p>产品ID</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "file_url",
            "description": "<p>文件路径</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": []\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/ImportPool.php",
    "groupTitle": "ImportPool",
    "name": "GetApiImport_poolImport",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/import_pool/import"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/import_pool/importLogList",
    "title": "导入记录——列表",
    "version": "1.0.0",
    "group": "ImportPool",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "page",
            "description": "<p>页码</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "size",
            "description": "<p>每页数量</p>"
          }
        ]
      }
    },
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "file_url",
            "description": "<p>导入文件路径</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "fail_url",
            "description": "<p>失败文件路径</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "total_num",
            "description": "<p>总数量</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "success_num",
            "description": "<p>成功数量</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "create_time",
            "description": "<p>创建时间</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "username",
            "description": "<p>用户名</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": {\n\"total\": 2,\n\"current_page\": \"1\",\n\"data\": [\n{\n\"id\": 1,\n\"user_id\": 10001,\n\"file_url\": \"/storage/20231225/5a21c16bcd632aaacdd48c6e95aeba5a.txt\",\n\"fail_url\": \"/storage/20231225/5a21c16bcd632aaacdd48c6e95aeba5a_fail.txt\",\n\"total_num\": 24,\n\"success_num\": 15,\n\"create_time\": \"2023-12-25 17:01:32\",\n\"update_time\": 0,\n\"username\": \"admin2\"\n}\n]\n}\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/ImportPool.php",
    "groupTitle": "ImportPool",
    "name": "GetApiImport_poolImportloglist",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/import_pool/importLogList"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/import_pool/phoneList",
    "title": "号码池——号码列表",
    "version": "1.0.0",
    "group": "ImportPool",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "product_id",
            "description": "<p>产品ID</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "country_code",
            "description": "<p>国家筛选</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "status",
            "description": "<p>状态筛选</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "page",
            "description": "<p>页码</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "size",
            "description": "<p>每页数量</p>"
          }
        ]
      }
    },
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "country_code",
            "description": "<p>国家</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "phone",
            "description": "<p>手机号</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "used1_name",
            "description": "<p>使用人1</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "used2_name",
            "description": "<p>使用人2</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "used3_name",
            "description": "<p>使用人3</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "status",
            "description": "<p>状态，0未使用，1使用中，2已完成，3已删除</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "create_time",
            "description": "<p>创建时间</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": {\n\"total\": 15,\n\"current_page\": \"1\",\n\"data\": [\n{\n\"id\": 1,\n\"user_id\": 10001,\n\"product_id\": 2,\n\"country_code\": \"IR\",\n\"phone\": \"9898639341\",\n\"code_url\": \"https://attsms.com/sms.php?token=wdzv9o8dlzo5xrwra3dsmdn8z6wlbgd1nrnc1j1educvp6q53x23e9h2\",\n\"used1\": 0,\n\"used2\": 0,\n\"status\": 0,\n\"create_time\": \"2023-12-25 17:01:32\",\n\"update_time\": 0,\n\"used1_name\": \"\",\n\"used2_name\": \"\"\n}\n]\n}\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/ImportPool.php",
    "groupTitle": "ImportPool",
    "name": "GetApiImport_poolPhonelist",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/import_pool/phoneList"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/import_pool/productStatsList",
    "title": "产品计数列表",
    "version": "1.0.0",
    "group": "ImportPool",
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "product_id",
            "description": "<p>产品ID</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "product_name",
            "description": "<p>产品名称</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "num",
            "description": "<p>可用号码数</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": {\n\"total\": 4,\n\"current_page\": 1,\n\"data\": [\n{\n\"product_id\": 2,\n\"product_name\": \"wa\",\n\"num\": 18\n},\n{\n\"product_id\": 5,\n\"product_name\": \"tg\",\n\"num\": 15\n},\n{\n\"product_id\": 6,\n\"product_name\": \"google\",\n\"num\": 98\n}\n]\n}\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/ImportPool.php",
    "groupTitle": "ImportPool",
    "name": "GetApiImport_poolProductstatslist",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/import_pool/productStatsList"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/login/refreshCode",
    "title": "生成验证码",
    "version": "1.0.0",
    "group": "Login",
    "filename": "app/api/controller/Login.php",
    "groupTitle": "Login",
    "name": "GetApiLoginRefreshcode",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/login/refreshCode"
      }
    ]
  },
  {
    "type": "post",
    "url": "/api/login/login",
    "title": "用户登录",
    "version": "1.0.0",
    "group": "Login",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "username",
            "description": "<p>账号</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "password",
            "description": "<p>密码</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "code",
            "description": "<p>验证码</p>"
          }
        ]
      }
    },
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "id",
            "description": "<p>用户ID</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "username",
            "description": "<p>用户名</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "role_id",
            "description": "<p>角色ID</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "integral",
            "description": "<p>可用积分</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "freezing_integral",
            "description": "<p>冻结积分</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "token",
            "description": "<p>用户token</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "status",
            "description": "<p>状态，1启用，2禁用，3已删除</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "last_login_time",
            "description": "<p>最后登录时间</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "is_admin",
            "description": "<p>是否是后台角色（后台角色能看到所有用户信息）0否，1是</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "api_token",
            "description": "<p>API秘钥</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "api_down_url",
            "description": "<p>API文档下载地址</p>"
          },
          {
            "group": "Success 200",
            "type": "array",
            "optional": false,
            "field": "menus",
            "description": "<p>菜单权限</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": {\n\"id\": 10000,\n\"username\": \"admin\",\n\"role_id\": 1,\n\"integral\": 358101,\n\"freezing_integral\": 31599,\n\"token\": \"eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJpc3MiOiIiLCJhdWQiOiIiLCJpYXQiOjE2OTA1MjYwMTAsImV4cCI6MTY5MDU0NzYxMCwiZGF0YSI6eyJpZCI6MTAwMDAsImV4cGlyZV90aW1lIjoxNjkwNTQ3NjEwfX0.RtUD8k-tWUJN98QKmUhq_JYmmGHhh2bp0rYkZaAC4RU\",\n\"status\": 1,\n\"last_login_time\": 1690514798,\n\"is_admin\": 1,\n\"api_token\": \"\",\n\"api_down_url\": \"\",\n\"menus\": []\n}\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/Login.php",
    "groupTitle": "Login",
    "name": "PostApiLoginLogin",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/login/login"
      }
    ]
  },
  {
    "type": "post",
    "url": "/api/user/logout",
    "title": "用户注销",
    "version": "1.0.0",
    "group": "Login",
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": []\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/User.php",
    "groupTitle": "Login",
    "name": "PostApiUserLogout",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/user/logout"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/order/channelStatList",
    "title": "订单管理-渠道统计列表",
    "version": "1.0.0",
    "group": "Order",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "product_id",
            "description": "<p>产品ID</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "channelname",
            "description": "<p>渠道名称</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "begin_time",
            "description": "<p>开始时间</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "end_time",
            "description": "<p>结束时间</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "page",
            "description": "<p>页码</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "size",
            "description": "<p>每页数量</p>"
          }
        ]
      }
    },
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "period",
            "description": "<p>日期</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "request_num",
            "description": "<p>请求数</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "order_num",
            "description": "<p>生成订单数</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "success_num",
            "description": "<p>成功订单数</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "fail_num",
            "description": "<p>未成功订单数</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "success_ratio",
            "description": "<p>获码成功率</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "request_ratio",
            "description": "<p>请求成功率</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "channelname",
            "description": "<p>渠道名称</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": {\n\"total\": 331,\n\"current_page\": \"1\",\n\"data\": [\n{\n\"period\": \"20230920\",\n\"channel_id\": 2,\n\"request_num\": \"0\",\n\"order_num\": \"28156\",\n\"success_num\": \"1058\",\n\"fail_num\": \"27098\",\n\"channelname\": \"五\",\n\"request_ratio\": \"0%\",\n\"success_ratio\": \"3.75%\"\n}\n]\n}\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/Order.php",
    "groupTitle": "Order",
    "name": "GetApiOrderChannelstatlist",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/order/channelStatList"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/order/channelStatListExport",
    "title": "订单管理-渠道统计列表-导出",
    "version": "1.0.0",
    "group": "Order",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "product_id",
            "description": "<p>产品ID</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "channelname",
            "description": "<p>渠道名称</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "begin_time",
            "description": "<p>开始时间</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "end_time",
            "description": "<p>结束时间</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/Order.php",
    "groupTitle": "Order",
    "name": "GetApiOrderChannelstatlistexport",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/order/channelStatListExport"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/order/getUsedProductList",
    "title": "订单管理-获取正在使用的产品",
    "version": "1.0.0",
    "group": "Order",
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "product_id",
            "description": "<p>产品ID</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "productname",
            "description": "<p>产品名称</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": [\n{\n\"product_id\": 2,\n\"productname\": \"WhatsApp 混合\"\n}\n]\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/Order.php",
    "groupTitle": "Order",
    "name": "GetApiOrderGetusedproductlist",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/order/getUsedProductList"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/order/orderList",
    "title": "订单管理-订单列表",
    "version": "1.0.0",
    "group": "Order",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "username",
            "description": "<p>用户名称</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "channelname",
            "description": "<p>渠道名称</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "productid",
            "description": "<p>产品ID</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "productname",
            "description": "<p>产品名称</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "status",
            "description": "<p>状态筛选，订单状态，0:获取中、1:已完成、2:已过期、3:已取消</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "begin_time",
            "description": "<p>开始时间</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "end_time",
            "description": "<p>结束时间</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "page",
            "description": "<p>页码</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "size",
            "description": "<p>每页数量</p>"
          }
        ]
      }
    },
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "task_id",
            "description": "<p>订单ID</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "user_id",
            "description": "<p>用户ID</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "product_id",
            "description": "<p>产品ID</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "channel_id",
            "description": "<p>渠道ID</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "country_code",
            "description": "<p>国家编码</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "phone",
            "description": "<p>手机号</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "phone_code",
            "description": "<p>验证码</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "integral",
            "description": "<p>扣除积分</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "before_integral",
            "description": "<p>扣除前积分</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "after_integral",
            "description": "<p>扣除后积分</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "status",
            "description": "<p>订单状态，0:获取中、1:已完成、2:已过期、3:已取消</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "create_time",
            "description": "<p>创建时间</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "username",
            "description": "<p>用户名称</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "channelname",
            "description": "<p>渠道名称</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "productname",
            "description": "<p>产品名称</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": {\n\"total\": 1,\n\"current_page\": \"1\",\n\"data\": [\n{\n\"id\": 1,\n\"task_id\": \"1234567890\",\n\"user_id\": 10000,\n\"product_id\": 1,\n\"channel_id\": 1,\n\"country_code\": \"CN\",\n\"phone\": \"+91425462225\",\n\"phone_code\": \"123456\",\n\"callback\": \"\",\n\"integral\": 100,\n\"return_integral\": 0,\n\"before_integral\": 0,\n\"after_integral\": 0,\n\"status\": 0,\n\"create_time\": \"2023-08-02 14:54:54\",\n\"update_time\": 1690959294,\n\"username\": \"admin\",\n\"channelname\": \"渠道名称\",\n\"productname\": \"Whatsapp 印度\"\n}\n]\n}\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/Order.php",
    "groupTitle": "Order",
    "name": "GetApiOrderOrderlist",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/order/orderList"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/order/orderStatHourChart",
    "title": "订单管理-渠道放量统计-生成订单数分析图表",
    "version": "1.0.0",
    "group": "Order",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "source_type",
            "description": "<p>资源方ID</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "product_id",
            "description": "<p>产品ID</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "day",
            "description": "<p>日期，格式：Y-m-d</p>"
          }
        ]
      }
    },
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "array",
            "optional": false,
            "field": "dayData",
            "description": "<p>日期</p>"
          },
          {
            "group": "Success 200",
            "type": "array",
            "optional": false,
            "field": "numData",
            "description": "<p>每个小时对应的订单数</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": {\n\"dayData\": [\n\"20241205\",\n\"20241204\",\n\"20241128\"\n],\n\"numData\": {\n\"20241205\": [\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n\"12\",\n0,\n0,\n0,\n0,\n0,\n0\n],\n\"20241204\": [\n0,\n\"4\",\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0\n],\n\"20241128\": [\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0\n]\n}\n}\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/Order.php",
    "groupTitle": "Order",
    "name": "GetApiOrderOrderstathourchart",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/order/orderStatHourChart"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/order/orderStatList",
    "title": "订单管理-订单统计列表",
    "version": "1.0.0",
    "group": "Order",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "username",
            "description": "<p>用户名称</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "productname",
            "description": "<p>产品名称</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "channelname",
            "description": "<p>渠道名称</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "begin_time",
            "description": "<p>开始时间</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "end_time",
            "description": "<p>结束时间</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "page",
            "description": "<p>页码</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "size",
            "description": "<p>每页数量</p>"
          }
        ]
      }
    },
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "period",
            "description": "<p>日期</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "user_id",
            "description": "<p>用户ID</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "product_id",
            "description": "<p>产品ID</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "request_num",
            "description": "<p>请求数</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "order_num",
            "description": "<p>生成订单数</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "success_num",
            "description": "<p>成功订单数</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "fail_num",
            "description": "<p>未成功订单数</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "success_ratio",
            "description": "<p>获码成功率</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "request_ratio",
            "description": "<p>请求成功率</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "total_integral",
            "description": "<p>消费积分</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "create_time",
            "description": "<p>创建时间</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "username",
            "description": "<p>用户名称</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "productname",
            "description": "<p>产品名称</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "channelname",
            "description": "<p>渠道名称</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": {\n\"total\": 1,\n\"current_page\": \"1\",\n\"data\": [\n{\n\"id\": 1,\n\"period\": \"20230802\",\n\"user_id\": 10000,\n\"product_id\": 1,\n\"order_num\": 2,\n\"success_num\": 1,\n\"fail_num\": 1,\n\"success_ratio\": \"50%\",\n\"total_integral\": 100,\n\"create_time\": \"2023-08-02 14:54:54\",\n\"update_time\": 0,\n\"username\": \"admin\",\n\"productname\": \"Whatsapp 印度\"\n}\n]\n}\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/Order.php",
    "groupTitle": "Order",
    "name": "GetApiOrderOrderstatlist",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/order/orderStatList"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/order/orderStatListExport",
    "title": "订单管理-订单统计列表-导出",
    "version": "1.0.0",
    "group": "Order",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "username",
            "description": "<p>用户名称</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "productname",
            "description": "<p>产品名称</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "begin_time",
            "description": "<p>开始时间</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "end_time",
            "description": "<p>结束时间</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/Order.php",
    "groupTitle": "Order",
    "name": "GetApiOrderOrderstatlistexport",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/order/orderStatListExport"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/order/orderStatRequestNumChart",
    "title": "订单管理-渠道放量统计-请求响应数分析图表",
    "version": "1.0.0",
    "group": "Order",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "source_type",
            "description": "<p>资源方ID</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "product_id",
            "description": "<p>产品ID</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "day",
            "description": "<p>日期，格式：Y-m-d</p>"
          }
        ]
      }
    },
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "array",
            "optional": false,
            "field": "dayData",
            "description": "<p>日期</p>"
          },
          {
            "group": "Success 200",
            "type": "array",
            "optional": false,
            "field": "numData",
            "description": "<p>每个小时对应的订单数</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": {\n\"dayData\": [\n\"2024-12-10\",\n\"2024-12-16\",\n\"2024-12-17\"\n],\n\"hourData\": [\n\"00\",\n\"01\",\n\"02\",\n\"03\",\n\"04\",\n\"05\",\n\"06\",\n\"07\",\n\"08\",\n\"09\",\n\"10\",\n\"11\",\n\"12\",\n\"13\",\n\"14\",\n\"15\",\n\"16\",\n\"17\",\n\"18\",\n\"19\",\n\"20\",\n\"21\",\n\"22\",\n\"23\"\n],\n\"numData\": {\n\"20241210\": [\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0\n],\n\"20241216\": [\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n\"3\",\n0,\n0,\n0,\n0,\n0\n],\n\"20241217\": [\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0,\n0\n]\n}\n}\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/Order.php",
    "groupTitle": "Order",
    "name": "GetApiOrderOrderstatrequestnumchart",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/order/orderStatRequestNumChart"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/order/orderStatSourceType",
    "title": "订单管理-渠道放量统计-渠道来源统计列表",
    "version": "1.0.0",
    "group": "Order",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "source_type",
            "description": "<p>渠道来源ID</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "product_id",
            "description": "<p>产品ID</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "channel_id",
            "description": "<p>渠道ID，如果查询全部传0，如果不查询传-1</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "begin_time",
            "description": "<p>筛选开始时间，时间戳</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "end_time",
            "description": "<p>筛选开始时间，时间戳</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "page",
            "description": "<p>页码</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "size",
            "description": "<p>每页显示数量</p>"
          }
        ]
      }
    },
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "period",
            "description": "<p>日期</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "sourcename",
            "description": "<p>资源方</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "productname",
            "description": "<p>产品名称</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "channelname",
            "description": "<p>渠道名称</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "request_num",
            "description": "<p>请求数</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "request_ok_num",
            "description": "<p>响应请求数</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "request_ok_ratio",
            "description": "<p>响应请求率</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "order_num",
            "description": "<p>生成订单数</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "success_num",
            "description": "<p>成功订单数</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "success_ratio",
            "description": "<p>获码成功率</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "request_ratio",
            "description": "<p>请求成功率</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "total_integral",
            "description": "<p>消费积分</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": {\n\"total\": 3,\n\"current_page\": \"1\",\n\"data\": [\n{\n\"period\": \"20241204\",\n\"product_id\": 2,\n\"source_type\": 7,\n\"channel_id\": 0,\n\"request_num\": 20,\n\"request_error_num\": \"2\",\n\"request_ok_num\": 18,\n\"order_num\": 2,\n\"success_num\": 0,\n\"fail_num\": 2,\n\"total_integral\": 10,\n\"sourcename\": \"资源方七\",\n\"productname\": \"WhatsApp 混合\",\n\"channelname\": \"\",\n\"request_ratio\": \"11.11%\",\n\"request_ok_ratio\": \"90.00%\",\n\"success_ratio\": \"0.00%\"\n}\n]\n}\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/Order.php",
    "groupTitle": "Order",
    "name": "GetApiOrderOrderstatsourcetype",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/order/orderStatSourceType"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/order/orderStatSourceTypeExport",
    "title": "订单管理-渠道放量统计-渠道来源统计列表-导出",
    "version": "1.0.0",
    "group": "Order",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "source_type",
            "description": "<p>渠道来源ID</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "product_id",
            "description": "<p>产品ID</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "channel_id",
            "description": "<p>渠道ID，如果查询全部传0，如果不查询传-1</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "begin_time",
            "description": "<p>筛选开始时间，时间戳</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "end_time",
            "description": "<p>筛选开始时间，时间戳</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/Order.php",
    "groupTitle": "Order",
    "name": "GetApiOrderOrderstatsourcetypeexport",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/order/orderStatSourceTypeExport"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/order/productCountryStatList",
    "title": "订单管理-项目国家统计列表",
    "version": "1.0.0",
    "group": "Order",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "product_id",
            "description": "<p>产品ID</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "country_code",
            "description": "<p>国家编码</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "begin_time",
            "description": "<p>开始时间</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "end_time",
            "description": "<p>结束时间</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "page",
            "description": "<p>页码</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "size",
            "description": "<p>每页数量</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "type",
            "description": "<p>类型：1：指定国家订单、2：混合国家订单</p>"
          }
        ]
      }
    },
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "period",
            "description": "<p>日期</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "request_num",
            "description": "<p>请求数</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "order_num",
            "description": "<p>生成订单数</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "success_num",
            "description": "<p>成功订单数</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "fail_num",
            "description": "<p>未成功订单数</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "success_ratio",
            "description": "<p>获码成功率</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "request_ratio",
            "description": "<p>请求成功率</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "productname",
            "description": "<p>产品名称</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "country_code",
            "description": "<p>国家编码</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "country_name",
            "description": "<p>国家名称</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "username",
            "description": "<p>用户名称</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "channelname",
            "description": "<p>渠道名称</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": {\n\"total\": 219,\n\"current_page\": \"1\",\n\"data\": [\n{\n\"period\": \"20240103\",\n\"product_id\": 2,\n\"country_code\": \"\",\n\"request_num\": \"0\",\n\"order_num\": \"13\",\n\"success_num\": \"2\",\n\"fail_num\": \"11\",\n\"productname\": \"WhatsApp 混合\",\n\"country_name\": \"\",\n\"request_ratio\": \"0%\",\n\"success_ratio\": \"15.38%\"\n}\n]\n}\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/Order.php",
    "groupTitle": "Order",
    "name": "GetApiOrderProductcountrystatlist",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/order/productCountryStatList"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/order/productCountryStatListExport",
    "title": "订单管理-项目国家统计列表-导出",
    "version": "1.0.0",
    "group": "Order",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "product_id",
            "description": "<p>产品ID</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "channelname",
            "description": "<p>渠道名称</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "begin_time",
            "description": "<p>开始时间</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "end_time",
            "description": "<p>结束时间</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "type",
            "description": "<p>类型：1：指定国家订单、2：混合国家订单</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/Order.php",
    "groupTitle": "Order",
    "name": "GetApiOrderProductcountrystatlistexport",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/order/productCountryStatListExport"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/pool_config/add",
    "title": "拿码配置——添加/编辑",
    "version": "1.0.0",
    "group": "PoolConfig",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "id",
            "description": "<p>配置ID，编辑时传</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "country_code",
            "description": "<p>国家编码</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "thread_num",
            "description": "<p>线程数</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "status",
            "description": "<p>状态，1生效，2未生效</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": []\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/PoolConfig.php",
    "groupTitle": "PoolConfig",
    "name": "GetApiPool_configAdd",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/pool_config/add"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/pool_config/list",
    "title": "拿码配置——列表",
    "version": "1.0.0",
    "group": "PoolConfig",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "status",
            "description": "<p>状态筛选</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "page",
            "description": "<p>页码</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "size",
            "description": "<p>每页数量</p>"
          }
        ]
      }
    },
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "id",
            "description": "<p>配置ID</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "country_code",
            "description": "<p>国家编码</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "thread_num",
            "description": "<p>线程数</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "status",
            "description": "<p>状态，1生效，2未生效</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "create_time",
            "description": "<p>创建时间</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": {\n\"total\": 1,\n\"current_page\": \"1\",\n\"data\": [\n{\n\"id\": 1,\n\"country_code\": \"IN\",\n\"thread_num\": 5,\n\"status\": 1,\n\"create_time\": \"2023-12-29 11:00:55\",\n\"update_time\": 1703818929\n}\n]\n}\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/PoolConfig.php",
    "groupTitle": "PoolConfig",
    "name": "GetApiPool_configList",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/pool_config/list"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/pool_config/sourceCountryMachineAdd",
    "title": "拿码国家配置——添加/编辑",
    "version": "1.0.0",
    "group": "PoolConfig",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "id",
            "description": "<p>配置ID，编辑时传</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "machine_id",
            "description": "<p>机器ID</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "source_type",
            "description": "<p>资源方ID</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "country_code",
            "description": "<p>国家编码，多个用逗号隔开</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "status",
            "description": "<p>状态，1生效，2未生效</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": []\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/PoolConfig.php",
    "groupTitle": "PoolConfig",
    "name": "GetApiPool_configSourcecountrymachineadd",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/pool_config/sourceCountryMachineAdd"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/pool_config/sourceCountryMachineList",
    "title": "拿码国家配置——列表",
    "version": "1.0.0",
    "group": "PoolConfig",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "status",
            "description": "<p>状态筛选</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "page",
            "description": "<p>页码</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "size",
            "description": "<p>每页数量</p>"
          }
        ]
      }
    },
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "id",
            "description": "<p>配置ID</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "source_type",
            "description": "<p>资源方ID</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "machine_id",
            "description": "<p>机器ID</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "country",
            "description": "<p>国家</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "status",
            "description": "<p>状态，1生效，2未生效</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "create_time",
            "description": "<p>创建时间</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": {\n\"total\": 1,\n\"current_page\": \"1\",\n\"data\": [\n{\n\"id\": 1,\n\"source_type\": 1,\n\"machine_id\": 1,\n\"country\": \"IN\",\n\"status\": 1,\n\"create_time\": \"2024-01-05 13:59:00\",\n\"update_time\": 0\n}\n]\n}\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/PoolConfig.php",
    "groupTitle": "PoolConfig",
    "name": "GetApiPool_configSourcecountrymachinelist",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/pool_config/sourceCountryMachineList"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/recharge/channelConsumeList",
    "title": "消费管理-渠道消费列表",
    "version": "1.0.0",
    "group": "Recharge",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "channelname",
            "description": "<p>渠道名称筛选</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "begin_time",
            "description": "<p>开始时间</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "end_time",
            "description": "<p>结束时间</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "page",
            "description": "<p>页码</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "size",
            "description": "<p>每页数量</p>"
          }
        ]
      }
    },
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "channel_id",
            "description": "<p>渠道ID</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "total_integral",
            "description": "<p>积分</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "type",
            "description": "<p>类型 1、充值 2、退还 3、支出</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "channelname",
            "description": "<p>渠道名称</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": {\n\"total\": 1,\n\"current_page\": \"1\",\n\"data\": [\n{\n\"channel_id\": 0,\n\"total_integral\": \"70000\",\n\"type\": 3,\n\"channelname\": \"\"\n}\n]\n}\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/Recharge.php",
    "groupTitle": "Recharge",
    "name": "GetApiRechargeChannelconsumelist",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/recharge/channelConsumeList"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/recharge/channelConsumeListExport",
    "title": "消费管理-渠道消费列表-导出",
    "version": "1.0.0",
    "group": "Recharge",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "channelname",
            "description": "<p>渠道名称</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "begin_time",
            "description": "<p>开始时间</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "end_time",
            "description": "<p>结束时间</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/Recharge.php",
    "groupTitle": "Recharge",
    "name": "GetApiRechargeChannelconsumelistexport",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/recharge/channelConsumeListExport"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/recharge/productList",
    "title": "消费管理-项目消费列表",
    "version": "1.0.0",
    "group": "Recharge",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "username",
            "description": "<p>用户名称筛选</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "channelname",
            "description": "<p>渠道名称筛选</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "productname",
            "description": "<p>产品名称筛选</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "begin_time",
            "description": "<p>开始时间</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "end_time",
            "description": "<p>结束时间</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "page",
            "description": "<p>页码</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "size",
            "description": "<p>每页数量</p>"
          }
        ]
      }
    },
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "user_id",
            "description": "<p>用户uid</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "product_id",
            "description": "<p>产品ID</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "channel_id",
            "description": "<p>渠道ID</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "total_integral",
            "description": "<p>积分</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "type",
            "description": "<p>类型 1、充值 2、退还 3、支出</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "username",
            "description": "<p>用户名称</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "channelname",
            "description": "<p>渠道名称</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "productname",
            "description": "<p>产品名称</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": {\n\"total\": 1,\n\"current_page\": \"1\",\n\"data\": [\n{\n\"user_id\": 10003,\n\"product_id\": 0,\n\"channel_id\": 0,\n\"total_integral\": \"70000\",\n\"type\": 3,\n\"username\": \"添加用户\",\n\"channelname\": \"\",\n\"productname\": \"\"\n}\n]\n}\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/Recharge.php",
    "groupTitle": "Recharge",
    "name": "GetApiRechargeProductlist",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/recharge/productList"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/recharge/productListExport",
    "title": "消费管理-项目消费列表-导出",
    "version": "1.0.0",
    "group": "Recharge",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "username",
            "description": "<p>用户名称筛选</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "channelname",
            "description": "<p>渠道名称筛选</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "productname",
            "description": "<p>产品名称筛选</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "begin_time",
            "description": "<p>开始时间</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "end_time",
            "description": "<p>结束时间</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/Recharge.php",
    "groupTitle": "Recharge",
    "name": "GetApiRechargeProductlistexport",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/recharge/productListExport"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/recharge/rechargeList",
    "title": "消费管理-充值记录列表",
    "version": "1.0.0",
    "group": "Recharge",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "username",
            "description": "<p>用户名称</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "order_name",
            "description": "<p>订单名称</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "begin_time",
            "description": "<p>开始时间</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "end_time",
            "description": "<p>结束时间</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "page",
            "description": "<p>页码</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "size",
            "description": "<p>每页数量</p>"
          }
        ]
      }
    },
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "id",
            "description": "<p>id</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "user_id",
            "description": "<p>用户ID</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "type",
            "description": "<p>类型 1、充值 2、退还 3、支出</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "money",
            "description": "<p>充值金额（美元）</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "rate",
            "description": "<p>汇率</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "integral",
            "description": "<p>充值积分</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "give_integral",
            "description": "<p>赠送积分</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "order_name",
            "description": "<p>订单名称</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "order_sn",
            "description": "<p>订单编号</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "remark",
            "description": "<p>备注</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "before_integral",
            "description": "<p>充值前积分</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "after_integral",
            "description": "<p>充值后积分</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "create_time",
            "description": "<p>创建时间</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "username",
            "description": "<p>用户名</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": {\n\"total\": 3,\n\"current_page\": \"1\",\n\"data\": [\n{\n\"id\": 3,\n\"user_id\": 10003,\n\"type\": 1,\n\"product_id\": 0,\n\"channel_id\": 0,\n\"money\": 100,\n\"rate\": \"7\",\n\"integral\": 70000,\n\"give_integral\": 0,\n\"order_name\": \"\",\n\"order_sn\": \"\",\n\"remark\": \"测试备注呀\",\n\"before_integral\": 0,\n\"after_integral\": 70000,\n\"create_time\": \"2023-07-31 14:40:26\",\n\"update_time\": 0,\n\"username\": \"添加用户\"\n}\n]\n}\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/Recharge.php",
    "groupTitle": "Recharge",
    "name": "GetApiRechargeRechargelist",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/recharge/rechargeList"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/recharge/rechargeListExport",
    "title": "消费管理-充值记录列表-导出",
    "version": "1.0.0",
    "group": "Recharge",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "username",
            "description": "<p>用户名称</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "order_name",
            "description": "<p>订单名称</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "begin_time",
            "description": "<p>开始时间</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "end_time",
            "description": "<p>结束时间</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/Recharge.php",
    "groupTitle": "Recharge",
    "name": "GetApiRechargeRechargelistexport",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/recharge/rechargeListExport"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/recharge/remainIntegralList",
    "title": "消费管理-客户积分列表",
    "version": "1.0.0",
    "group": "Recharge",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "username",
            "description": "<p>用户名称筛选</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "begin_time",
            "description": "<p>开始时间</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "end_time",
            "description": "<p>结束时间</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "page",
            "description": "<p>页码</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "size",
            "description": "<p>每页数量</p>"
          }
        ]
      }
    },
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "period",
            "description": "<p>日期</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "user_id",
            "description": "<p>用户uid</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "username",
            "description": "<p>用户名称</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "before_integral",
            "description": "<p>前一天剩余积分</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "total_integral",
            "description": "<p>当天消费积分</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "after_integral",
            "description": "<p>当天剩余积分</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": {\n\"total\": 10,\n\"current_page\": \"1\",\n\"data\": [\n{\n\"user_id\": 10009,\n\"username\": \"测试用户2\",\n\"before_integral\": 0,\n\"before_order_name\": \"\",\n\"before_remark\": \"\",\n\"before_order_time\": \"\",\n\"total_integral\": 0,\n\"after_integral\": 350000,\n\"after_order_name\": \"\",\n\"after_remark\": \"\",\n\"after_order_time\": \"2023-08-30 14:02:23\"\n}\n]\n}\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/Recharge.php",
    "groupTitle": "Recharge",
    "name": "GetApiRechargeRemainintegrallist",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/recharge/remainIntegralList"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/recharge/remainIntegralListExport",
    "title": "消费管理-客户积分列表导出",
    "version": "1.0.0",
    "group": "Recharge",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "username",
            "description": "<p>用户名称</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "begin_time",
            "description": "<p>开始时间</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "end_time",
            "description": "<p>结束时间</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "page",
            "description": "<p>页码</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "size",
            "description": "<p>每页数量</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/Recharge.php",
    "groupTitle": "Recharge",
    "name": "GetApiRechargeRemainintegrallistexport",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/recharge/remainIntegralListExport"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/recharge/userConsumeList",
    "title": "消费管理-用户消费列表",
    "version": "1.0.0",
    "group": "Recharge",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "username",
            "description": "<p>用户名称</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "begin_time",
            "description": "<p>开始时间</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "end_time",
            "description": "<p>结束时间</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "page",
            "description": "<p>页码</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "size",
            "description": "<p>每页数量</p>"
          }
        ]
      }
    },
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "user_id",
            "description": "<p>用户ID</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "total_integral",
            "description": "<p>积分</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "type",
            "description": "<p>类型 1、充值 2、退还 3、支出</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "username",
            "description": "<p>用户名称</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": {\n\"total\": 1,\n\"current_page\": \"1\",\n\"data\": [\n{\n\"user_id\": 10003,\n\"total_integral\": \"70000\",\n\"type\": 3,\n\"username\": \"添加用户\"\n}\n]\n}\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/Recharge.php",
    "groupTitle": "Recharge",
    "name": "GetApiRechargeUserconsumelist",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/recharge/userConsumeList"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/recharge/userConsumeListExport",
    "title": "消费管理-用户消费列表-导出",
    "version": "1.0.0",
    "group": "Recharge",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "username",
            "description": "<p>用户名称</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "begin_time",
            "description": "<p>开始时间</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "end_time",
            "description": "<p>结束时间</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/Recharge.php",
    "groupTitle": "Recharge",
    "name": "GetApiRechargeUserconsumelistexport",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/recharge/userConsumeListExport"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/remain/redisPoolKey",
    "title": "拿码池情况——查询redis号码池剩余数量",
    "version": "1.0.0",
    "group": "Remain",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "product_id",
            "description": "<p>产品ID筛选</p>"
          }
        ]
      }
    },
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "country_code",
            "description": "<p>国家</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "product_id",
            "description": "<p>产品ID</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "source_type",
            "description": "<p>资源方</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "key",
            "description": "<p>redis键值</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "num",
            "description": "<p>可用数量</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": {\n\"total\": 3,\n\"data\": [\n{\n\"key\": \"sms:pool:DZ:2:7\",\n\"num\": 1,\n\"country_code\": \"DZ\",\n\"product_id\": \"2\",\n\"source_type\": \"7\"\n}\n]\n}\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/Remain.php",
    "groupTitle": "Remain",
    "name": "GetApiRemainRedispoolkey",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/remain/redisPoolKey"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/roles/list",
    "title": "角色管理-列表",
    "version": "1.0.0",
    "group": "Roles",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "rolename",
            "description": "<p>角色名称</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "status",
            "description": "<p>状态，1启用，2禁用</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "page",
            "description": "<p>页码</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "size",
            "description": "<p>每页数量</p>"
          }
        ]
      }
    },
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "id",
            "description": "<p>角色ID</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "rolename",
            "description": "<p>角色名称</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "remark",
            "description": "<p>备注</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "purview",
            "description": "<p>权限规则ID，默认用逗号分割</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "status",
            "description": "<p>状态，1启用，2禁用</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "is_admin",
            "description": "<p>是否是后台角色（后台角色能看到所有用户信息）0否，1是</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "create_time",
            "description": "<p>创建时间</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": {\n\"total\": 3,\n\"current_page\": \"1\",\n\"data\": [\n{\n\"id\": 3,\n\"pid\": 1,\n\"top_id\": 3,\n\"rolename\": \"管理员\",\n\"remark\": \"管理员\",\n\"purview\": \"9,10,11,48,12,13,49,14,15,16,18,19,23,24,25,26,27,28,29,30,54,55,33,34,35,36,41,42,43,44,50,51,52,32\",\n\"status\": 1,\n\"is_admin\": 1,\n\"create_time\": \"2023-06-15 19:45:04\",\n\"update_time\": 1689572893\n},\n{\n\"id\": 2,\n\"pid\": 0,\n\"top_id\": 0,\n\"rolename\": \"客户\",\n\"remark\": \"客户\",\n\"purview\": \"9,10,11,12,13,32,33,34,35,36,41,42,43,44,48,49,50,51\",\n\"status\": 1,\n\"is_admin\": 0,\n\"create_time\": \"2023-06-15 19:45:04\",\n\"update_time\": 1686829504\n},\n{\n\"id\": 1,\n\"pid\": 0,\n\"top_id\": 0,\n\"rolename\": \"超级管理员\",\n\"remark\": \"超级管理员\",\n\"purview\": null,\n\"status\": 1,\n\"is_admin\": 1,\n\"create_time\": \"2023-06-15 19:45:04\",\n\"update_time\": 1686829504\n}\n]\n}\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/Roles.php",
    "groupTitle": "Roles",
    "name": "GetApiRolesList",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/roles/list"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/roles/searchMenusList",
    "title": "角色管理-添加角色时查询菜单权限信息",
    "version": "1.0.0",
    "group": "Roles",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "role_id",
            "description": "<p>角色ID，添加时传当前登录用户角色ID，编辑时传要编辑的角色ID</p>"
          }
        ]
      }
    },
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "array",
            "optional": false,
            "field": "allMenus",
            "description": "<p>菜单权限</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "id",
            "description": "<p>权限ID</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "name",
            "description": "<p>权限名称</p>"
          },
          {
            "group": "Success 200",
            "type": "array",
            "optional": false,
            "field": "children",
            "description": "<p>子权限</p>"
          },
          {
            "group": "Success 200",
            "type": "array",
            "optional": false,
            "field": "selected",
            "description": "<p>已经勾选的权限</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": {\n\"allMenus\": [\n{\n\"id\": 4,\n\"pid\": 0,\n\"name\": \"系统配置\",\n\"weigh\": 0,\n\"menu_type\": 0,\n\"is_inherit\": 1,\n\"children\": [\n{\n\"id\": 5,\n\"pid\": 4,\n\"name\": \"参数管理\",\n\"weigh\": 0,\n\"menu_type\": 1,\n\"is_inherit\": 1,\n\"children\": [\n{\n\"id\": 6,\n\"pid\": 5,\n\"name\": \"列表展示\",\n\"weigh\": 0,\n\"menu_type\": 2,\n\"is_inherit\": 1,\n\"children\": []\n},\n{\n\"id\": 7,\n\"pid\": 5,\n\"name\": \"添加/编辑\",\n\"weigh\": 0,\n\"menu_type\": 2,\n\"is_inherit\": 1,\n\"children\": []\n},\n{\n\"id\": 8,\n\"pid\": 5,\n\"name\": \"删除\",\n\"weigh\": 0,\n\"menu_type\": 2,\n\"is_inherit\": 1,\n\"children\": []\n}\n]\n}\n]\n},\n{\n\"id\": 9,\n\"pid\": 0,\n\"name\": \"消费管理\",\n\"weigh\": 0,\n\"menu_type\": 0,\n\"is_inherit\": 1,\n\"children\": [\n{\n\"id\": 10,\n\"pid\": 9,\n\"name\": \"消费记录\",\n\"weigh\": 0,\n\"menu_type\": 1,\n\"is_inherit\": 1,\n\"children\": [\n{\n\"id\": 11,\n\"pid\": 10,\n\"name\": \"列表展示\",\n\"weigh\": 0,\n\"menu_type\": 2,\n\"is_inherit\": 1,\n\"children\": []\n}\n]\n},\n{\n\"id\": 12,\n\"pid\": 9,\n\"name\": \"充值记录\",\n\"weigh\": 0,\n\"menu_type\": 1,\n\"is_inherit\": 1,\n\"children\": [\n{\n\"id\": 13,\n\"pid\": 12,\n\"name\": \"列表展示\",\n\"weigh\": 0,\n\"menu_type\": 2,\n\"is_inherit\": 1,\n\"children\": []\n}\n]\n}\n]\n}\n],\n\"selected\": [\n\"4\",\n\"5\",\n\"6\",\n\"7\",\n\"8\",\n\"9\",\n\"10\",\n\"11\",\n\"12\",\n\"13\"\n]\n}\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/Roles.php",
    "groupTitle": "Roles",
    "name": "GetApiRolesSearchmenuslist",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/roles/searchMenusList"
      }
    ]
  },
  {
    "type": "post",
    "url": "/api/roles/add",
    "title": "角色管理-添加/编辑角色",
    "version": "1.0.0",
    "group": "Roles",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "role_id",
            "description": "<p>角色ID，添加时传空，编辑时传要编辑的角色ID</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "rolename",
            "description": "<p>角色名称</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "remark",
            "description": "<p>角色描述</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "status",
            "description": "<p>状态，1启用，2禁用</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "is_admin",
            "description": "<p>是否是后台角色（后台角色能看到所有用户信息）0否，1是</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "purview",
            "description": "<p>权限规则ID，默认用逗号分割，选择了子权限也要把对应的上级权限ID传过来</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": []\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/Roles.php",
    "groupTitle": "Roles",
    "name": "PostApiRolesAdd",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/roles/add"
      }
    ]
  },
  {
    "type": "post",
    "url": "/api/roles/del",
    "title": "角色管理-删除角色",
    "version": "1.0.0",
    "group": "Roles",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "role_id",
            "description": "<p>角色ID</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": []\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/Roles.php",
    "groupTitle": "Roles",
    "name": "PostApiRolesDel",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/roles/del"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/sys_config/add",
    "title": "参数管理-添加/修改",
    "version": "1.0.0",
    "group": "SysConfig",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "config_id",
            "description": "<p>配置ID，添加操作时ID传空</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "config_name",
            "description": "<p>参数名称</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "config_key",
            "description": "<p>参数键名</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "config_value",
            "description": "<p>参数键值</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "config_type",
            "description": "<p>系统内置，0否，1是</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "remark",
            "description": "<p>备注</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": []\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/SysConfig.php",
    "groupTitle": "SysConfig",
    "name": "GetApiSys_configAdd",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/sys_config/add"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/sys_config/delete",
    "title": "参数管理-删除",
    "version": "1.0.0",
    "group": "SysConfig",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "config_ids",
            "description": "<p>配置ID，可批量删除，多个用逗号隔开</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": []\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/SysConfig.php",
    "groupTitle": "SysConfig",
    "name": "GetApiSys_configDelete",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/sys_config/delete"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/sys_config/list",
    "title": "参数管理-列表",
    "version": "1.0.0",
    "group": "SysConfig",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "config_name",
            "description": "<p>参数名称</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "config_key",
            "description": "<p>参数键名</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "config_type",
            "description": "<p>系统内置，0否，1是</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "begin_time",
            "description": "<p>时间筛选，开始时间戳</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "end_time",
            "description": "<p>时间筛选，结束时间戳</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "page",
            "description": "<p>页码</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "size",
            "description": "<p>每页数量</p>"
          }
        ]
      }
    },
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "config_id",
            "description": "<p>配置ID</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "config_name",
            "description": "<p>参数名称</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "config_key",
            "description": "<p>参数键名</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "config_value",
            "description": "<p>参数键值</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "config_type",
            "description": "<p>系统内置，0否，1是</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "remark",
            "description": "<p>备注</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "create_time",
            "description": "<p>创建时间</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": {\n\"total\": 1,\n\"current_page\": \"1\",\n\"data\": [\n{\n\"config_id\": 1,\n\"config_name\": \"转换费率\",\n\"config_key\": \"exchangeRate\",\n\"config_value\": \"7\",\n\"config_type\": 1,\n\"remark\": \"转换费率，示例：7\",\n\"create_time\": \"2023-06-15 10:57:54\",\n\"update_time\": 1690194094\n}\n]\n}\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/SysConfig.php",
    "groupTitle": "SysConfig",
    "name": "GetApiSys_configList",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/sys_config/list"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/sys_config/reset",
    "title": "参数管理-一键重置",
    "version": "1.0.0",
    "group": "SysConfig",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "type",
            "description": "<p>重置类型，exchangeRate：汇率重置</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": []\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/SysConfig.php",
    "groupTitle": "SysConfig",
    "name": "GetApiSys_configReset",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/sys_config/reset"
      }
    ]
  },
  {
    "type": "post",
    "url": "/api/upload/fileUpload",
    "title": "文件上传",
    "version": "1.0.0",
    "group": "Upload",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "file",
            "description": "<p>文件</p>"
          }
        ]
      }
    },
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "url",
            "description": "<p>路径URL</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": {\n\"url\": \"/uploads/20230620/ef15eabc25321d71a065fd2abea1a1c61.txt\"\n}\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/Upload.php",
    "groupTitle": "Upload",
    "name": "PostApiUploadFileupload",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/upload/fileUpload"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/user/channelList",
    "title": "用户管理——渠道列表下拉框选择",
    "version": "1.0.0",
    "group": "User",
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "id",
            "description": "<p>渠道ID</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "name",
            "description": "<p>渠道名称</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": [\n{\n\"id\": 2,\n\"name\": \"渠道名称2\"\n},\n{\n\"id\": 3,\n\"name\": \"渠道名称3\"\n},\n{\n\"id\": 4,\n\"name\": \"渠道名称5\"\n}\n]\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/User.php",
    "groupTitle": "User",
    "name": "GetApiUserChannellist",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/user/channelList"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/user/countryList",
    "title": "国家列表下拉框",
    "version": "1.0.0",
    "group": "User",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "is_used",
            "description": "<p>是否正在使用中（提前拿号），0否，1是，默认为空</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "is_add_all",
            "description": "<p>是否加上所有国家（国家比重配置），0否，1是，默认为空</p>"
          }
        ]
      }
    },
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "id",
            "description": "<p>国家编码</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "name",
            "description": "<p>国家名称</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": [\n{\n\"id\": CN,\n\"name\": \"CN-中国\"\n},\n]\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/User.php",
    "groupTitle": "User",
    "name": "GetApiUserCountrylist",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/user/countryList"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/user/getUserChannel",
    "title": "用户管理——获取指定用户渠道下拉列表",
    "version": "1.0.0",
    "group": "User",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "user_id",
            "description": "<p>用户ID</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "product_id",
            "description": "<p>产品ID</p>"
          }
        ]
      }
    },
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "id",
            "description": "<p>渠道ID</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "name",
            "description": "<p>渠道名称</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": [\n{\n\"id\": 2,\n\"name\": \"渠道名称2\"\n},\n{\n\"id\": 3,\n\"name\": \"渠道名称3\"\n},\n{\n\"id\": 4,\n\"name\": \"渠道名称5\"\n}\n]\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/User.php",
    "groupTitle": "User",
    "name": "GetApiUserGetuserchannel",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/user/getUserChannel"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/user/getUserProduct",
    "title": "用户管理——获取指定用户产品下拉列表",
    "version": "1.0.0",
    "group": "User",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "user_id",
            "description": "<p>用户ID</p>"
          }
        ]
      }
    },
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "product_id",
            "description": "<p>产品ID</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "name",
            "description": "<p>产品名称</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": [\n{\n\"product_id\": 1,\n\"name\": \"Whatsapp 印度\"\n},\n{\n\"product_id\": 2,\n\"name\": \"WhatsApp 混合\"\n}\n]\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/User.php",
    "groupTitle": "User",
    "name": "GetApiUserGetuserproduct",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/user/getUserProduct"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/user/productsList",
    "title": "用户管理——产品列表下拉框选择",
    "version": "1.0.0",
    "group": "User",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "is_all",
            "description": "<p>是否展示全部数据，0否，1是，不传默认1</p>"
          }
        ]
      }
    },
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "product_id",
            "description": "<p>产品ID</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "name",
            "description": "<p>产品名称</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": [\n{\n\"product_id\": 1,\n\"name\": \"Whatsapp 印度\"\n},\n{\n\"product_id\": 2,\n\"name\": \"WhatsApp 混合\"\n}\n]\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/User.php",
    "groupTitle": "User",
    "name": "GetApiUserProductslist",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/user/productsList"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/user/userList",
    "title": "用户管理——用户列表",
    "version": "1.0.0",
    "group": "User",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "username",
            "description": "<p>用户名筛选</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "status",
            "description": "<p>状态筛选，1启用，2禁用</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "begin_time",
            "description": "<p>时间筛选，开始时间戳</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "end_time",
            "description": "<p>时间筛选，结束时间戳</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "page",
            "description": "<p>页码</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "size",
            "description": "<p>每页数量</p>"
          }
        ]
      }
    },
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "id",
            "description": "<p>用户ID</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "username",
            "description": "<p>账号名称</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "role_id",
            "description": "<p>角色ID</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "rolename",
            "description": "<p>角色名称</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "integral",
            "description": "<p>积分</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "status",
            "description": "<p>状态，1启用，2禁用</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "exchange_rate",
            "description": "<p>转换汇率</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "create_time",
            "description": "<p>创建时间</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "api_token",
            "description": "<p>api_token</p>"
          },
          {
            "group": "Success 200",
            "type": "array",
            "optional": false,
            "field": "price_config",
            "description": "<p>项目配置</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "price_config.user_id",
            "description": "<p>用户UID</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "price_config.product_id",
            "description": "<p>产品ID</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "price_config.channel_ids",
            "description": "<p>渠道ID，多个逗号隔开</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "price_config.price",
            "description": "<p>价格</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "price_config.max_limit",
            "description": "<p>拿号数量限制，默认0不限制</p>"
          },
          {
            "group": "Success 200",
            "type": "array",
            "optional": false,
            "field": "price_config.channel",
            "description": "<p>渠道限制</p>"
          },
          {
            "group": "Success 200",
            "type": "array",
            "optional": false,
            "field": "cw_cfg",
            "description": "<p>渠道权重配置</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "cw_cfg.channel_ids",
            "description": "<p>渠道ID，多个用逗号隔开</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "cw_cfg.weight",
            "description": "<p>权重值</p>"
          },
          {
            "group": "Success 200",
            "type": "array",
            "optional": false,
            "field": "nw_cfg",
            "description": "<p>国家权重配置</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "nw_cfg.country",
            "description": "<p>国家编号，多个用逗号隔开</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "nw_cfg.weight",
            "description": "<p>权重值</p>"
          },
          {
            "group": "Success 200",
            "type": "array",
            "optional": false,
            "field": "chn_cfg",
            "description": "<p>渠道国家配置</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "chn_cfg.channel_ids",
            "description": "<p>渠道ID</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "chn_cfg.country",
            "description": "<p>国家编码</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": {\n\"total\": 1,\n\"current_page\": \"1\",\n\"data\": [\n{\n\"id\": 10004,\n\"username\": \"api_user_test\",\n\"role_id\": 2,\n\"integral\": 100000,\n\"status\": 1,\n\"exchange_rate\": \"7.3\",\n\"create_time\": \"2023-08-03 11:08:22\",\n\"remark\": \"测试备注呀\",\n\"rolename\": \"客户\",\n\"api_token\": \"d8f30ca7ea92aad48042ffa0855f8040\",\n\"price_config\": [\n{\n\"user_id\": 10004,\n\"product_id\": 2,\n\"channel_ids\": \"34,33,35\",\n\"price\": 18,\n\"max_limit\": 1000,\n\"cw_cfg\": \"34_33-50,35-50\",\n\"nw_cfg\": \"US-0,RU-30,CA-20\",\n\"chn_cfg\": \"{\\\"33,34\\\":\\\"US,TH\\\"}\",\n\"channel\": [\n{\n\"channel_ids\": \"34,33\",\n\"weight\": \"50\"\n},\n{\n\"channel_ids\": \"35\",\n\"weight\": \"50\"\n}\n]\n},\n{\n\"user_id\": 10004,\n\"product_id\": 1,\n\"channel_ids\": \"34,33,35\",\n\"price\": 17,\n\"max_limit\": 1000,\n\"cw_cfg\": \"34_33-50,35-50\",\n\"nw_cfg\": \"ALL-20,ZA-30,EG-30\",\n\"chn_cfg\": \"\",\n\"channel\": [\n{\n\"channel_ids\": \"34,33\",\n\"weight\": \"50\"\n},\n{\n\"channel_ids\": \"35\",\n\"weight\": \"50\"\n}\n]\n}\n],\n\"nw_cfg\": {\n\"2\": [\n{\n\"country\": \"US\",\n\"weight\": 0\n},\n{\n\"country\": \"RU\",\n\"weight\": 30\n},\n{\n\"country\": \"CA\",\n\"weight\": 20\n}\n],\n\"1\": [\n{\n\"country\": \"ALL\",\n\"weight\": 20\n},\n{\n\"country\": \"ZA,EG\",\n\"weight\": 30\n}\n]\n},\n\"chn_cfg\": [\n{\n\"channel_ids\": \"33,34\",\n\"country\": \"US,TH\"\n}\n]\n}\n]\n}\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/User.php",
    "groupTitle": "User",
    "name": "GetApiUserUserlist",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/user/userList"
      }
    ]
  },
  {
    "type": "get",
    "url": "/api/user/userListExport",
    "title": "用户管理——用户列表-导出",
    "version": "1.0.0",
    "group": "User",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "username",
            "description": "<p>用户名筛选</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "status",
            "description": "<p>状态筛选，1启用，2禁用</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "begin_time",
            "description": "<p>时间筛选，开始时间戳</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "end_time",
            "description": "<p>时间筛选，结束时间戳</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/User.php",
    "groupTitle": "User",
    "name": "GetApiUserUserlistexport",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/user/userListExport"
      }
    ]
  },
  {
    "type": "post",
    "url": "/api/user/generateSecret",
    "title": "用户管理——用户秘钥生成/重置",
    "version": "1.0.0",
    "group": "User",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "user_id",
            "description": "<p>用户ID</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": []\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/User.php",
    "groupTitle": "User",
    "name": "PostApiUserGeneratesecret",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/user/generateSecret"
      }
    ]
  },
  {
    "type": "post",
    "url": "/api/user/integralAdd",
    "title": "用户管理——添加积分",
    "version": "1.0.0",
    "group": "User",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "user_id",
            "description": "<p>用户ID</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "money",
            "description": "<p>充值金额，负数代表扣除</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "rate",
            "description": "<p>汇率</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "integral",
            "description": "<p>充值积分</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "give_integral",
            "description": "<p>赠送积分，没有要传0</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "remark",
            "description": "<p>备注</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": []\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/User.php",
    "groupTitle": "User",
    "name": "PostApiUserIntegraladd",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/user/integralAdd"
      }
    ]
  },
  {
    "type": "post",
    "url": "/api/user/modifyPassword",
    "title": "用户管理——修改密码",
    "version": "1.0.0",
    "group": "User",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "user_id",
            "description": "<p>用户ID</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "password",
            "description": "<p>密码</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": []\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/User.php",
    "groupTitle": "User",
    "name": "PostApiUserModifypassword",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/user/modifyPassword"
      }
    ]
  },
  {
    "type": "post",
    "url": "/api/user/rolesList",
    "title": "用户管理——添加用户时查询角色列表",
    "version": "1.0.0",
    "group": "User",
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "id",
            "description": "<p>角色ID</p>"
          },
          {
            "group": "Success 200",
            "type": "string",
            "optional": false,
            "field": "rolename",
            "description": "<p>角色名称</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": {\n\"total\": 3,\n\"current_page\": 1,\n\"data\": [\n{\n\"id\": 2,\n\"pid\": 0,\n\"top_id\": 0,\n\"rolename\": \"客户\",\n\"remark\": \"客户\",\n\"purview\": \"4,5,6,7,8,9,10,11,12,13\",\n\"status\": 1,\n\"create_time\": \"2023-06-15 19:45:04\",\n\"update_time\": 1686829504\n},\n{\n\"id\": 3,\n\"pid\": 1,\n\"top_id\": 3,\n\"rolename\": \"管理员\",\n\"remark\": \"管理员\",\n\"purview\": \"4,5,6,7,8,9,10,11,12,13,20\",\n\"status\": 1,\n\"create_time\": \"2023-06-15 19:45:04\",\n\"update_time\": 1686829504\n},\n{\n\"id\": 4,\n\"pid\": 3,\n\"top_id\": 3,\n\"rolename\": \"测试角色\",\n\"remark\": \"测试\",\n\"purview\": \"4,5,6,7,8,9,10,11,12\",\n\"status\": 1,\n\"create_time\": \"2023-06-16 17:31:42\",\n\"update_time\": 1686908390\n}\n]\n}\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/User.php",
    "groupTitle": "User",
    "name": "PostApiUserRoleslist",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/user/rolesList"
      }
    ]
  },
  {
    "type": "post",
    "url": "/api/user/setChannelCountryConfig",
    "title": "用户管理——精细运营——渠道国家配置",
    "version": "1.0.0",
    "group": "User",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "user_id",
            "description": "<p>用户ID</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "product_id",
            "description": "<p>产品ID</p>"
          },
          {
            "group": "Parameter",
            "type": "array",
            "optional": false,
            "field": "config",
            "description": "<p>配置json串，格式：[{&quot;channel_ids&quot;:&quot;1,2&quot;, &quot;country&quot;:&quot;US,TH&quot;},{&quot;channel_ids&quot;:&quot;3&quot;, &quot;country&quot;:&quot;AA&quot;}]，如果没有传[]</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": []\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/User.php",
    "groupTitle": "User",
    "name": "PostApiUserSetchannelcountryconfig",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/user/setChannelCountryConfig"
      }
    ]
  },
  {
    "type": "post",
    "url": "/api/user/setChannelWeightConfig",
    "title": "用户管理——精细运营——渠道比重配置（废弃使用）",
    "version": "1.0.0",
    "group": "User",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "user_id",
            "description": "<p>用户ID</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "product_id",
            "description": "<p>产品ID</p>"
          },
          {
            "group": "Parameter",
            "type": "array",
            "optional": false,
            "field": "config",
            "description": "<p>配置json串，格式：[{&quot;channel_ids&quot;:&quot;1,2&quot;, &quot;weight&quot;:20},{&quot;channel_ids&quot;:&quot;1,2&quot;, &quot;weight&quot;:80}]，如果没有传[]</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": []\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/User.php",
    "groupTitle": "User",
    "name": "PostApiUserSetchannelweightconfig",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/user/setChannelWeightConfig"
      }
    ]
  },
  {
    "type": "post",
    "url": "/api/user/setCountryWeightConfig",
    "title": "用户管理——精细运营——国家比重配置",
    "version": "1.0.0",
    "group": "User",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "user_id",
            "description": "<p>用户ID</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "product_id",
            "description": "<p>产品ID</p>"
          },
          {
            "group": "Parameter",
            "type": "array",
            "optional": false,
            "field": "config",
            "description": "<p>配置json串，格式：[{&quot;country&quot;:&quot;ALL&quot;,&quot;weight&quot;:50},{&quot;country&quot;:&quot;US&quot;,&quot;weight&quot;:60}]，如果没有传[]</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": []\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/User.php",
    "groupTitle": "User",
    "name": "PostApiUserSetcountryweightconfig",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/user/setCountryWeightConfig"
      }
    ]
  },
  {
    "type": "post",
    "url": "/api/user/setExchangeRate",
    "title": "用户管理——用户汇率设置",
    "version": "1.0.0",
    "group": "User",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "user_id",
            "description": "<p>要设置汇率的用户ID</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "exchange_rate",
            "description": "<p>汇率值</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n \"result\": 0,\n \"tips\": \"success\",\n \"data\": []\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/User.php",
    "groupTitle": "User",
    "name": "PostApiUserSetexchangerate",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/user/setExchangeRate"
      }
    ]
  },
  {
    "type": "post",
    "url": "/api/user/setUserPrice",
    "title": "用户管理——添加项目（配置价格）",
    "version": "1.0.0",
    "group": "User",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "user_id",
            "description": "<p>用户ID</p>"
          },
          {
            "group": "Parameter",
            "type": "array",
            "optional": false,
            "field": "config",
            "description": "<p>价格配置json串，格式：[{&quot;product_id&quot;:1, &quot;price&quot;:17, &quot;max_limit&quot;:1000, &quot;channel&quot;:[{&quot;channel_ids&quot;:&quot;1,2&quot;,&quot;weight&quot;:50},{&quot;channel_ids&quot;:&quot;3&quot;,&quot;weight&quot;:50}]},{&quot;product_id&quot;:2, &quot;price&quot;:18, &quot;max_limit&quot;:1000, &quot;channel&quot;:[{&quot;channel_ids&quot;:&quot;1,2&quot;,&quot;weight&quot;:50},{&quot;channel_ids&quot;:&quot;3&quot;,&quot;weight&quot;:50}]}]，如果没有传[]</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": []\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/User.php",
    "groupTitle": "User",
    "name": "PostApiUserSetuserprice",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/user/setUserPrice"
      }
    ]
  },
  {
    "type": "post",
    "url": "/api/user/userAdd",
    "title": "用户管理——用户添加/编辑",
    "version": "1.0.0",
    "group": "User",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "user_id",
            "description": "<p>用户ID，编辑用户时传值，添加时传空</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "username",
            "description": "<p>用户名</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "password",
            "description": "<p>密码</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "role_id",
            "description": "<p>关联的角色ID</p>"
          },
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "status",
            "description": "<p>状态，1启用，2禁用</p>"
          },
          {
            "group": "Parameter",
            "type": "string",
            "optional": false,
            "field": "remark",
            "description": "<p>备注</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": []\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/User.php",
    "groupTitle": "User",
    "name": "PostApiUserUseradd",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/user/userAdd"
      }
    ]
  },
  {
    "type": "post",
    "url": "/api/user/userDelete",
    "title": "用户管理——删除用户",
    "version": "1.0.0",
    "group": "User",
    "parameter": {
      "fields": {
        "Parameter": [
          {
            "group": "Parameter",
            "type": "int",
            "optional": false,
            "field": "user_id",
            "description": "<p>用户ID</p>"
          }
        ]
      }
    },
    "success": {
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": []\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/User.php",
    "groupTitle": "User",
    "name": "PostApiUserUserdelete",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/user/userDelete"
      }
    ]
  },
  {
    "type": "post",
    "url": "/api/user/userInfo",
    "title": "获取当前用户信息",
    "version": "1.0.0",
    "group": "User",
    "success": {
      "fields": {
        "Success 200": [
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "id",
            "description": "<p>用户ID</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "username",
            "description": "<p>用户名</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "role_id",
            "description": "<p>角色ID</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "integral",
            "description": "<p>可用积分</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "freezing_integral",
            "description": "<p>冻结积分</p>"
          },
          {
            "group": "Success 200",
            "type": "String",
            "optional": false,
            "field": "token",
            "description": "<p>用户token</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "status",
            "description": "<p>状态，1启用，2禁用，3已删除</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "last_login_time",
            "description": "<p>最后登录时间</p>"
          },
          {
            "group": "Success 200",
            "type": "int",
            "optional": false,
            "field": "is_admin",
            "description": "<p>是否是后台角色（后台角色能看到所有用户信息）0否，1是</p>"
          },
          {
            "group": "Success 200",
            "type": "array",
            "optional": false,
            "field": "menus",
            "description": "<p>菜单权限</p>"
          }
        ]
      },
      "examples": [
        {
          "title": "Success-Response:",
          "content": "{\n\"result\": 0,\n\"tips\": \"success\",\n\"data\": {\n\"id\": 3,\n\"username\": \"user2\",\n\"role_id\": 3,\n\"platform_id\": 1,\n\"integral\": 100000,\n\"freezing_integral\": 0,\n\"token\": \"eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJpc3MiOiIiLCJhdWQiOiIiLCJpYXQiOjE2ODcxNDQ0NTksImV4cCI6MTY4NzE2NjA1OSwiZGF0YSI6eyJpZCI6MywiZXhwaXJlX3RpbWUiOjE2ODcxNjYwNTl9fQ.Sk9-La4AS3x3kPViMdoH0rGUwVXIMJhUpXKyC5jSG-o\",\n\"status\": 1,\n\"last_login_time\": 1687144459,\n\"menus\": [\n{\n\"id\": 4,\n\"pid\": 0,\n\"name\": \"系统配置\",\n\"weigh\": 0,\n\"menu_type\": 0,\n\"is_inherit\": 1,\n\"children\": [\n{\n\"id\": 5,\n\"pid\": 4,\n\"name\": \"参数管理\",\n\"weigh\": 0,\n\"menu_type\": 1,\n\"is_inherit\": 1,\n\"children\": []\n}\n]\n},\n{\n\"id\": 9,\n\"pid\": 0,\n\"name\": \"消费管理\",\n\"weigh\": 0,\n\"menu_type\": 0,\n\"is_inherit\": 1,\n\"children\": [\n{\n\"id\": 10,\n\"pid\": 9,\n\"name\": \"消费记录\",\n\"weigh\": 0,\n\"menu_type\": 1,\n\"is_inherit\": 1,\n\"children\": []\n},\n{\n\"id\": 12,\n\"pid\": 9,\n\"name\": \"充值记录\",\n\"weigh\": 0,\n\"menu_type\": 1,\n\"is_inherit\": 1,\n\"children\": []\n}\n]\n}\n]\n}\n}",
          "type": "json"
        }
      ]
    },
    "filename": "app/api/controller/User.php",
    "groupTitle": "User",
    "name": "PostApiUserUserinfo",
    "sampleRequest": [
      {
        "url": "http://192.168.3.28:90/api/user/userInfo"
      }
    ]
  }
] });
