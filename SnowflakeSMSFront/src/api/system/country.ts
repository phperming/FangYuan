import request from "@/utils/request";

const enum Api {
  sourceCountryMachineList = "/api/pool_config/sourceCountryMachineList",
  sourceCountryMachineAdd = "/api/pool_config/sourceCountryMachineAdd",
}

export const sourceCountryMachineListApi = (data) => {
  return request.post<any, any>(Api.sourceCountryMachineList, data);
};

export const sourceCountryMachineAddApi = (data) => {
  return request.post<any, any>(Api.sourceCountryMachineAdd, data);
};
