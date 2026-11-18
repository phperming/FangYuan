import request from "@/utils/request";
import type { GetRolePermissionListApiResponse } from "./model/roleModel";

const enum Api {
  getPermissionList = "/admin/acl/permission",
}

/**
 * 获取菜单列表
 * @returns GetRolePermissionListApiResponse
 */
export const getPermissionList = () => {
  return request.get<any, GetRolePermissionListApiResponse>(
    Api.getPermissionList
  );
};
