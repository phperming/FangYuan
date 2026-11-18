import request from "@/utils/request";

const enum Api {
  channelScoreList = "/api/channel_score/channelScoreList",
  channelScoreAdd = "/api/channel_score/channelScoreAdd",
  channelScoreDel = "/api/channel_score/channelScoreDel",
  getSourceScore = "/api/channel_score/getSourceScore",
}

export const getChannelScoreListApi = (data) => {
  return request.post<any, any>(Api.channelScoreList, data);
};

export const channelScoreAddApi = (data) => {
  return request.post<any, any>(Api.channelScoreAdd, data);
};

export const channelScoreDelApi = (id) => {
  return request.post<any, any>(Api.channelScoreDel, { id });
};

export const getSourceScoreApi = () => {
  return request.post<any, any>(Api.getSourceScore);
};
