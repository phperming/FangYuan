import request from "@/utils/request";
import request_phone from "@/utils/request-phone";
import { phone } from "@/utils/request-phone";
const enum Api {
  getHomeData = "/home/data",
  getUserData = "/user/data",
  addOrder = "/api/sms_api/order",
  releasePhone = "/api/sms_api/releasePhone",
  phoneCode = "/api/sms_api/phoneCode",
}

export const phoneCodeApi = (data) => {
  return request_phone.post<any, any>(Api.phoneCode, data);
};

export const releasePhoneApi = (data) => {
  return request_phone.post<any, any>(Api.releasePhone, data);
};

export const addOrderApi = (params) => {
  return phone.post<any, any>(Api.addOrder, params);
};

/**
 * 获取动态路由表
 * @returns any
 */
export const getUserDataApi = () => {
  return request.get<any, any>(Api.getUserData);
};
