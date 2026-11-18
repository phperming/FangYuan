import request from "@/utils/request";

const enum Api {
    KeyList = "/api/remain/redisPoolKey",
}

export const getKeyListApi = (data) => {
  return request.post<any, any>(Api.KeyList, data);
};
