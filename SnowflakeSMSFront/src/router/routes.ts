import type { RouteRecordRaw } from "vue-router";
/**
 * 路由meta对象参数说明
 * meta: {
 *      title:          菜单栏及 tagsView 栏、菜单搜索名称（国际化）
 *      hidden：        是否隐藏此路由
 *      icon：          菜单、tagsView 图标，阿里：加 `iconfont xxx`，fontawesome：加 `fa xxx`
 * }
 */

/**
 * 静态路由（默认路由）
 */
export const staticRoutes: Array<RouteRecordRaw> = [
  {
    path: "/login",
    name: "Login",
    component: () => import("@/views/login/index.vue"),
    meta: {
      hidden: true,
    },
  },

  {
    path: "/404",
    name: "404",
    component: () => import("@/views/error/404.vue"),
    meta: {
      hidden: true,
    },
  },

  {
    path: "/",
    component: () => import("@/layout/index.vue"),
    redirect: "/home",
    children: [
      {
        path: "home",
        name: "Home",
        component: () => import("@/views/home/index.vue"),
        // 1. 决定左侧菜单显示什么内容 2. 决定网站的title
        meta: {
          title: "首页",
          icon: "ele-HomeFilled",
        },
      },
    ],
  },
];

/**
 * 定义动态路由
 */
export const allAsyncRoutes: Array<RouteRecordRaw> = [
  //系统配置路由
  {
    path: "/system",
    component: () => import("@/layout/index.vue"),
    redirect: "/system/channel/list",
    name: "配置管理",
    meta: {
      title: "配置管理",
      icon: "ele-Setting",
    },
    children: [
      {
        path: "channel/list",
        name: "渠道管理",
        component: () => import("@/views/system/channel/index.vue"),
        meta: {
          title: "渠道管理",
        },
      },
      {
        path: "parameter/list",
        name: "参数管理",
        component: () => import("@/views/system/parameter/index.vue"),
        meta: {
          title: "参数管理",
        },
      },
      {
        path: "balance/list",
        name: "渠道余额",
        component: () => import("@/views/system/balance/index.vue"),
        meta: {
          title: "渠道余额",
        },
      },
      {
        path: "report/list",
        name: "余额报表",
        component: () => import("@/views/system/report/index.vue"),
        meta: {
          title: "余额报表",
        },
      },
      {
        path: "pool/list",
        name: "拿码配置",
        component: () => import("@/views/system/pool/index.vue"),
        meta: {
          title: "拿码线程配置",
        },
      },
      {
        path: "country/list",
        name: "拿码国家配置",
        component: () => import("@/views/system/country/index.vue"),
        meta: {
          title: "机器国家配置",
        },
      },
      {
        path: "number/list",
        name: "拿码池情况",
        component: () => import("@/views/system/number/index.vue"),
        meta: {
          title: "拿码池情况",
        },
      },
      {
        path: "task/list",
        name: "任务管理",
        component: () => import("@/views/system/task/index.vue"),
        meta: {
          title: "任务管理",
        },
      },
    ],
  },
  //权限管理路由
  {
    path: "/acl",
    component: () => import("@/layout/index.vue"),
    redirect: "/acl/role/list",
    name: "权限管理",
    meta: {
      title: "权限管理",
      icon: "ele-Stamp",
    },
    children: [
      {
        path: "role/list",
        component: () => import("@/views/acl/role/index.vue"),
        name: "角色管理",
        meta: {
          title: "角色管理",
        },
      },
      {
        path: "user/list",
        component: () => import("@/views/acl/user/index.vue"),
        name: "用户管理",
        meta: {
          title: "用户管理",
        },
      },
    ],
  },
  /* 消费记录路由 */
  {
    path: "/consumption",
    component: () => import("@/layout/index.vue"),
    redirect: "/consumption/recharge/list",
    name: "消费管理",
    meta: {
      title: "消费管理",
      icon: "ele-DataLine",
    },
    children: [
      {
        path: "recharge/list",
        component: () => import("@/views/consumption/recharge/index.vue"),
        name: "充值记录",
        meta: {
          title: "充值记录",
        },
      },
      {
        path: "integral/list",
        component: () => import("@/views/consumption/integral/index.vue"),
        name: "客户积分",
        meta: {
          title: "客户积分",
        },
      },
      {
        path: "record/list",
        component: () => import("@/views/consumption/record/index.vue"),
        name: "用户消费汇总",
        meta: {
          title: "用户消费汇总",
        },
      },
      {
        path: "channel/list",
        component: () => import("@/views/consumption/channel/index.vue"),
        name: "渠道消费汇总",
        meta: {
          title: "渠道消费汇总",
        },
      },
      {
        path: "item/list",
        component: () => import("@/views/consumption/item/index.vue"),
        name: "项目消费明细",
        meta: {
          title: "项目消费明细",
        },
      },
    ],
  },
  /* 订单管理路由 */
  {
    path: "/order",
    component: () => import("@/layout/index.vue"),
    redirect: "/order/orderlist/list",
    name: "订单管理",
    meta: {
      title: "订单管理",
      icon: "ele-Clock",
    },
    children: [
      {
        path: "menu/list",
        component: () => import("@/views/order/orderlist/index.vue"),
        name: "订单列表",
        meta: {
          title: "订单列表",
        },
      },
      {
        path: "statistics/list",
        component: () => import("@/views/order/statistics/index.vue"),
        name: "订单统计",
        meta: {
          title: "订单统计",
        },
      },
      {
        path: "channelStatList/list",
        component: () => import("@/views/order/channelStatList/index.vue"),
        name: "渠道统计列表",
        meta: {
          title: "渠道统计",
        },
      },
      {
        path: "volumeStatistics/list",
        component: () => import("@/views/phone/volumeStatistics/index.vue"),
        name: "渠道放量统计",
        meta: {
          title: "渠道放量统计",
        },
      },
      {
        path: "productCountryStatList/list",
        component: () => import("@/views/order/productCountryStatList/index.vue"),
        name: "项目国家统计",
        meta: {
          title: "项目国家统计",
        },
      },
    ],
  },
  /* 号码池路由 */
  {
    path: "/phone",
    component: () => import("@/layout/index.vue"),
    redirect: "/phone/phoneList/list",
    name: "号码池管理",
    meta: {
      title: "号码池管理",
      icon: "ele-Clock",
    },
    children: [
      {
        path: "phoneList/list",
        component: () => import("@/views/phone/phoneList/index.vue"),
        name: "号码池",
        meta: {
          title: "号码池",
        },
      },
      {
        path: "importLogList/list",
        component: () => import("@/views/phone/importLogList/index.vue"),
        name: "导入记录",
        meta: {
          title: "导入记录",
        },
      },
      {
        path: "productStatsList/list",
        component: () => import("@/views/phone/productStatsList/index.vue"),
        name: "产品计数列表",
        meta: {
          title: "产品计数",
        },
      },
      {
        path: "countryStatsList/list",
        component: () => import("@/views/phone/countryStatsList/index.vue"),
        name: "国家计数列表",
        meta: {
          title: "国家计数",
        },
      },
    ],
  },
];

/* 匹配任意的路由 必须最后注册 */
export const anyRoute = {
  path: "/:pathMatch(.*)",
  name: "Any",
  redirect: "/404",
  meta: {
    hidden: true,
  },
};
