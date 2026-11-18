import request from "@/utils/request";

const enum Api {
  getImportLogList = "/api/import_pool/importLogList",
  delImportPhone = "/api/import_pool/delImportPhone",
}

export const getImportLogListApi = (data) => {
  return request.post<any, any>(Api.getImportLogList, data);
};

export const delImportPhoneApi = (data) => {
  return request.post<any, any>(Api.delImportPhone, data);
};
