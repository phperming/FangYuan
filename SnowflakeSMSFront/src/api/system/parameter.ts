import request from "@/utils/request";

const enum Api {
  getParameter = "/api/sys_config/list",
  removeParameter = "/api/sys_config/delete",
  addOrUpdageParameter = "/api/sys_config/add",
  resetParameter = "/api/sys_config/reset",
}

export const getParameterApi = (data) => {
  return request.post<any, any>(Api.getParameter, data);
};

export const addOrUpdageParameterApi = (data) => {
  return request.post<any, any>(Api.addOrUpdageParameter, data);
};

export const deleteParameterApi = (id) => {
  return request.delete(Api.removeParameter + `?config_ids=${id}`);
};

export const resetParameterApi = (data) => {
  return request.post(Api.resetParameter, data);
};
