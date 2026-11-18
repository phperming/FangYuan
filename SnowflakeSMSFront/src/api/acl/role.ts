import request from "@/utils/request";

const enum Api {
  getRoleList = "/api/roles/list",
  addOrUpdateRole = "/api/roles/add",
  getMenuList = "/api/roles/searchMenusList",
  delRole = "/api/roles/del",
}

export const getRoleListApi = (data) => {
  return request.post(Api.getRoleList, data);
};

export const getMenuListApi = (id) => {
  return request.post(Api.getMenuList, { role_id: id });
};

export const delRoleApi = (id) => {
  return request.post(Api.delRole, { role_id: id });
};

export const addOrUpdateRoleApi = (data) => {
  return request.post(Api.addOrUpdateRole, data);
};
