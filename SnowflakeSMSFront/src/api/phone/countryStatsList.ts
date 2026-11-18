import request from "@/utils/request";

const enum Api {
  countryStatsList = "/api/import_pool/countryStatsList",
}

export const countryStatsListApi = (data) => {
  return request.post<any, any>(Api.countryStatsList, data);
};
