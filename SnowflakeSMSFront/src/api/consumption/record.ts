import request from "@/utils/request";
import { downloadFile } from "@/utils/download";

const enum Api {
  getConsumptionList = "/api/recharge/userConsumeList",
  userConsumeListExport = "/api/recharge/userConsumeListExport",
}

export const getConsumptionListApi = (data) => {
  return request.post<any, any>(Api.getConsumptionList, data);
};

export const userConsumeListExportApi = ({
  username,
  begin_time,
  end_time,
}) => {
  downloadFile(
    `${import.meta.env.VITE_API_URL}${
      Api.userConsumeListExport
    }?username=${username}&begin_time=${begin_time}&end_time=${end_time}`,
    "消费列表.xlsx"
  );
};


