import request from "@/utils/request";
import { downloadFile } from "@/utils/download";

const enum Api {
  getUserList = "/api/user/userList",
  updatePassword = "/api/user/modifyPassword",
  // 添加用户时查询角色列表
  getRoleList = "/api/user/rolesList",
  setExchangeRate = "/api/user/setExchangeRate",
  addOrUpdateUser = "/api/user/userAdd",
  addIntegral = "/api/user/integralAdd",
  setUserPrice = "/api/user/setUserPrice",
  userDelete = "/api/user/userDelete",
  generateSecret = "/api/user/generateSecret",
  productsList = "/api/user/productsList",
  channelList = "/api/user/channelList",
  countryList = "/api/user/countryList",
  userListExport = "/api/user/userListExport",
}
export const userListExportApi = ({ begin_time, end_time }) => {
  downloadFile(
    `${import.meta.env.VITE_API_URL}${Api.userListExport
    }?begin_time=${begin_time}&end_time=${end_time}`,
    "用户列表.xlsx"
  );
};

export const getCountryListApi = (data) => {
  return request.post(Api.countryList, data);
};

export const getChannelListApi = () => {
  return request.post(Api.channelList);
};


export const getProductsListApi = (type?) => {
  return request.post(Api.productsList, { is_all: type });
};

export const generateSecretApi = (data) => {
  return request.post(Api.generateSecret, data);
};

export const userDeleteApi = (data) => {
  return request.post(Api.userDelete, data);
};

export const addOrUpdateUserApi = (data) => {
  return request.post(Api.addOrUpdateUser, data);
};

export const addIntegralApi = (data) => {
  return request.post(Api.addIntegral, data);
};

export const getUserListApi = (data) => {
  return request.post(Api.getUserList, data);
};

export const updatePasswordApi = (id, password) => {
  return request.post(Api.updatePassword, { user_id: id, password });
};

export const getRoleListApi = () => {
  return request.post(Api.getRoleList);
};

export const setUserPriceApi = (data) => {
  return request.post(Api.setUserPrice, data);
};

export const setExchangeRateApi = (id, rate) => {
  return request.post(Api.setExchangeRate, {
    user_id: id,
    exchange_rate: rate,
  });
};
// 用户管理——产品列表下拉框选择
export const getUserProductApi = (data) => {
  return request.post("/api/user/getUserProduct", data);
};
// 用户管理——获取指定用户渠道下拉列表
export const getUserChannelApi = (data) => {
  return request.post("/api/user/getUserChannel", data);
};
// 用户管理——精细运营——渠道国家配置
export const setChannelCountryConfigApi = (data) => {
  return request.post("/api/user/setChannelCountryConfig", data);
}
// 用户管理——精细运营——国家比重配置
export const setCountryWeightConfigApi = (data) => {
  return request.post("/api/user/setCountryWeightConfig", data);
}