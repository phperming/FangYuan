import request from "@/utils/request";
export const listApi = (data) => {
  return request.post<any, any>("/api/channel_score_report/list", data);
};

export const syncApi = (data) => {
  return request.post<any, any>("/api/channel_score_report/sync", data);
};
