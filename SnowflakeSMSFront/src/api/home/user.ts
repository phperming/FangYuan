import request from "@/utils/request";

const enum Api {
  login = "/api/login/login",
  logout = "/api/user/logout",
  getCode = "/api/login/refreshCode",
  getUserInfo = "/api/user/userInfo",
  showInfo = "/api/home/showInfo",
}

export const loginApi = (data) => {
  return request.post<any, any>(Api.login, data);
};

export const getUserInfoApi = () => {
  return request.post<any, any>(Api.getUserInfo);
};

export const logoutApi = () => {
  // return request.post(Api.logout);
};

export const showInfoApi = () => {
  return request.post<any, any>(Api.showInfo);
};
