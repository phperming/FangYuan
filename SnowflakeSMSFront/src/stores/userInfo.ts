import { defineStore } from "pinia";
import { getToken, removeToken, setToken } from "../utils/token-utils";
import { getUserInfoApi } from "@/api/home/user";
import { loginApi, logoutApi } from "@/api/home/user";
import { getSign } from "../utils/sign-utils";
import { staticRoutes, allAsyncRoutes, anyRoute } from "@/router/routes";
import type { RouteRecordRaw } from "vue-router";
import rabbit from "@/assets/logo1733@2x.png";
import cloneDeep from "lodash/cloneDeep";
import router from "@/router";

const getAllNames = (arr) => {
  let names = [];
  arr.forEach((item) => {
    if (item.name) {
      names.push(item.name);
    }
    if (item.children && item.children.length !== 0) {
      names = names.concat(getAllNames(item.children));
    }
  });
  return names;
};

const filterAsyncRoutes = (asyncRoutes, routes) => {
  let routeList;
  if (typeof routes[0] !== "string") {
    routeList = getAllNames(routes);
  } else {
    routeList = routes;
  }
  return asyncRoutes.filter((route) => {
    // 判断遍历的单个路由的name在不在routes中
    if (routeList.includes(route.name)) {
      // 包含，保留
      if (route.children) {
        // 还有子菜单，还需要对子菜单进行过滤
        // 问题：一开始a账号，只保留两个子菜单，修改原数据，导致后面用户登录时也只有2个子菜单
        // 解决：不能修改原数据, 使用深度克隆
        route.children = filterAsyncRoutes(route.children, routeList);
      }
      return true;
    }
    // 不包含, 过滤
    return false;
  });
};

/**
 * 动态追加路由
 * @param hasPermissionRoutes 拥有访问权限路由菜单
 */
const addRoutes = (hasPermissionRoutes: Array<RouteRecordRaw>) => {
  hasPermissionRoutes.forEach((route) => {
    // 动态添加路由
    router.addRoute(route);
  });
};

const addComponent = (routes: any) => {
  routes.forEach((route: any) => {
    route.component = () => import(route.component);
    if (route.children && route.children.length) {
      addComponent(route.children);
    }
  });
};
/**
 * 用户信息
 * @methods setUserInfos 设置用户信息
 */
export const useUserInfoStore = defineStore("userInfo", {
  state: () => ({
    token: getToken() as string,
    sign: getSign() as string,
    name: "",
    id: "",
    role_id: 0,
    is_admin: 0,
    type: 0,
    avatar: "",
    status: 0,
    integral: "",
    freezing_integral: "",
    api_token: "",
    api_down_url: "",
    menuRoutes: [],
    routes: [],
  }),
  actions: {
    async login(username: string, password: string, code: string) {
      const res = await loginApi({ username, password, code });
      this.token = res.data.token;
      setToken(this.token);
      return res;
    },

    async logout() {
      await logoutApi(); // 发送请求，退出登录
      this.reset(); // 清空本地数据
    },
    async getIntegral() {
      const res = await getUserInfoApi();
      this.integral = res.data.integral;
      this.freezing_integral = res.data.freezing_integral;
    },
    async getInfo() {
      const res = await getUserInfoApi();
      this.name = res.data.username;
      this.routes = res.data.menus;
      this.id = res.data.id;
      this.role_id = res.data.role_id;
      this.avatar = rabbit;
      this.status = res.data.status;
      this.type = res.data.type;
      this.is_admin = res.data.is_admin;
      this.integral = res.data.integral;
      this.freezing_integral = res.data.freezing_integral;
      this.api_token = res.data.api_token;
      this.api_down_url = res.data.api_down_url;
      const hasPermissionRoutes = filterAsyncRoutes(
        cloneDeep(allAsyncRoutes),
        res.data.menus
      );
      addRoutes([...hasPermissionRoutes, anyRoute]);
      this.menuRoutes = [...staticRoutes, ...hasPermissionRoutes];
      // this.menuRoutes = [...staticRoutes, ...allAsyncRoutes];
      return {
        name: this.name,
        avatar: this.avatar,
        token: this.token,
      };
    },

    reset() {
      // 删除local中保存的token
      removeToken();
      // 提交重置用户信息的mutation
      this.token = "";
      this.name = "";
      this.avatar = "";
    },
  },
});
