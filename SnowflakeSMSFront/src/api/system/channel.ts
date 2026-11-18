import request from "@/utils/request";

const enum Api {
  channelList = "/api/channel_config/channelList",
  channelAdd = "/api/channel_config/channelAdd",
  channelDel = "/api/channel_config/channelDel",
  setChannelLimit = "/api/channel_config/setChannelLimit",
  getAllSourceType = "/api/channel_config/getAllSourceType",
}

export const getChannelListApi = (data) => {
  return request.post<any, any>(Api.channelList, data);
};

export const channelAddApi = (data) => {
  return request.post<any, any>(Api.channelAdd, data);
};

export const channelDelApi = (id) => {
  return request.post<any, any>(Api.channelDel, { id });
};

export const setChannelLimitApi = (data) => {
  return request.post<any, any>(Api.setChannelLimit, data);
};

export const getAllSourceTypeApi = () => {
  return request.post<any, any>(Api.getAllSourceType);
};
// 渠道管理—国家价格配置
export const setCountryPriceApi = (data) => {
  return request.post<any, any>("api/channel_config/setCountryPrice", data);
};
// 渠道管理—渠道国家配置
export const setCountryApi = (data) => {
  return request.post<any, any>("/api/channel_config/setCountry", data);
};