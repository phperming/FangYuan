import request from "@/utils/request";
import { downloadFile } from "@/utils/download";

const enum Api {
  getChannelConsumeList = "/api/recharge/channelConsumeList",
  channelConsumeListExport = "/api/recharge/channelConsumeListExport",
}

export const getChannelConsumeListApi = (data) => {
  return request.post<any, any>(Api.getChannelConsumeList, data);
};

export const channelConsumeListExportApi = ({ channelname, begin_time, end_time }) => {
  downloadFile(
    `${import.meta.env.VITE_API_URL}${
      Api.channelConsumeListExport
    }?channelname=${channelname}&begin_time=${begin_time}&end_time=${end_time}`,
    "渠道消费列表.xlsx"
  );
};
