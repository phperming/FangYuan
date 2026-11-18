import axios from "axios";
import { ElMessage, ElMessageBox } from "element-plus";
import pinia from "@/stores/index";
import { useUserInfoStore } from "../stores/userInfo";
import { getSign } from "../utils/sign-utils";

// 配置新建一个 axios 实例
const service = axios.create({
  // 请求前缀
  // import.meta.env读取环境变量，开发模式下 /app-dev
  baseURL: import.meta.env.VITE_API_URL,
  timeout: 50000,
  // headers: { "Content-Type": "application/x-www-form-urlencoded" },
});

// 添加请求拦截器
service.interceptors.request.use((config) => {
  // 将来添加token参数
  const userInfoStore = useUserInfoStore();
  const token = userInfoStore.token;
  const sign = getSign();
  const appKey = import.meta.env.VITE_APP_KEY;
  const t = sessionStorage.getItem("Stamp");
  if (token) {
    (config.headers as any).token = token;
  }
  if (sign) {
    (config.headers as any).sign = sign;
  }
  if (appKey) {
    (config.headers as any).appKey = appKey;
  }
  (config.headers as any).t = t;
  return config;
});

// 添加响应拦截器
service.interceptors.response.use(
  /* 约束一下response */
  async (response) => {
    const userInfoStore = useUserInfoStore();
    // 对响应数据做点什么
    const res = response.data;
    if (res.result !== 0 && res.result !== 0) {
      /* 成功数据的code值为20000/200 */
      if (res.result === 1001) {
        userInfoStore.reset();
        setTimeout(() => {
          window.location.reload();
        }, 1000);
      }
      // 统一的错误提示
      ElMessage({
        message: res.tips,
        type: "error",
        duration: 5 * 1000,
      });
      return Promise.reject("请重新登录");
    } else {
      return res; /* 返回成功响应数据中的data属性数据 */
    }
  },
  async (error) => {
    // `token` 过期或者账号已在别处登录
    if (error.status === 401) {
      const storeUserInfo = useUserInfoStore(pinia);
      await storeUserInfo.reset();
      window.location.href = "/"; // 去登录页
      ElMessageBox.alert("你已被登出，请重新登录", "提示", {});
    }
    // 对响应错误做点什么
    if (error.message.indexOf("timeout") != -1) {
      ElMessage.error("网络超时");
    } else if (error.message == "Network Error") {
      ElMessage.error("网络连接错误");
    } else {
      if (error.response.data) ElMessage.error(error.response.statusText);
      else ElMessage.error("接口路径找不到");
    }
    return Promise.reject(error);
  }
);

export default service;
