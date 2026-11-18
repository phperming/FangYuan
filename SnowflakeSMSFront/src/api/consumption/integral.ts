import request from "@/utils/request";
import { downloadFile } from "@/utils/download";

const enum Api {
  getRemainIntegralList = "/api/recharge/remainIntegralList",
  remainIntegralListExport = "/api/recharge/remainIntegralListExport",
}

export const getRemainIntegralListApi = (data) => {
  return request.post<any, any>(Api.getRemainIntegralList, data);
};

export const remainIntegralListExportApi = ({
  username,
  begin_time,
  end_time,
  page,
  size,
}) => {
  downloadFile(
    `${import.meta.env.VITE_API_URL}${
      Api.remainIntegralListExport
    }?username=${username}&begin_time=${begin_time}&end_time=${end_time}&page=${page}&size=${size}`,
    "积分列表.xlsx"
  );
};
