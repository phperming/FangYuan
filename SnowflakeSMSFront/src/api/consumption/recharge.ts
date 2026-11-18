import request from "@/utils/request";
import { downloadFile } from "@/utils/download";

const enum Api {
  rechargeListExport = "/api/recharge/rechargeListExport",
  getRechargeList = "/api/recharge/rechargeList",
}

export const getRechargeListApi = (data) => {
  return request.post<any, any>(Api.getRechargeList, data);
};

export const rechargeListExportApi = ({
  username,
  order_name,
  begin_time,
  end_time,
}) => {
  // return request.post<any, any>(Api.rechargeListExport, data);
  downloadFile(
    `${import.meta.env.VITE_API_URL}${
      Api.rechargeListExport
    }?username=${username}&order_name=${order_name}&begin_time=${begin_time}&end_time=${end_time}`,
    "充值列表.xlsx"
  );
};
