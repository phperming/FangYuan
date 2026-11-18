import request from "@/utils/request";

const enum Api {
  addPool = "/api/pool_config/add",
  poolList = "/api/pool_config/list",
}

export const getPoolListApi = (data) => {
  return request.post<any, any>(Api.poolList, data);
};

export const addPoolApi = (data) => {
  return request.post<any, any>(Api.addPool, data);
};
