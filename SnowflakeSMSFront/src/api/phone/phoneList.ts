import request from "@/utils/request";

const enum Api {
  getPhoneList = "/api/import_pool/phoneList",
  getProductList = "/api/import_pool/getProductList",
  import = "/api/import_pool/import",
}

export const getPhoneListApi = (data) => {
  return request.post<any, any>(Api.getPhoneList, data);
};

export const importApi = (data) => {
  return request.post<any, any>(Api.import, data);
};

export const getProductListApi = () => {
  return request.post<any, any>(Api.getProductList);
};