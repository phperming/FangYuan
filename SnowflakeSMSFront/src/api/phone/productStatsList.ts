import request from "@/utils/request";

const enum Api {
    productStatsList = "/api/import_pool/productStatsList",
}

export const productStatsListApi = (data) => {
  return request.post<any, any>(Api.productStatsList, data);
};