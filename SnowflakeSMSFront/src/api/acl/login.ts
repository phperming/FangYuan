import request from "@/utils/request";
import type { GetUserInfoApiResponse } from "./model/loginModel";

const enum Api {
  login = "/admin/acl/index/login",
  logout = "/admin/acl/index/logout",
  getUserInfo = "/admin/acl/index/info",
}

/**
 * 登录
 * @param username 用户名
 * @param password 密码
 * @returns { token: string }
 */
export const loginApi = (username: string, password: string) => {
  return request.post<any, { token: string }>(Api.login, {
    username,
    password,
  });
};

/**
 * 退出登录
 * @returns null
 */
export const logoutApi = () => {
  return request.post<any, null>(Api.logout);
};

/**
 * 获取用户数据
 * @returns GetUserInfoApiResponse
 */
export const getUserInfoApi = () => {
  return request.get<any, GetUserInfoApiResponse>(Api.getUserInfo);
};
