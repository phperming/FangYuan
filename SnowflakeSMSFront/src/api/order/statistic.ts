import request from "@/utils/request";
import { downloadFile } from "@/utils/download";

const enum Api {
  getOrderStatList = "/api/order/orderStatList",
  orderStatListExport = "/api/order/orderStatListExport",
}

export const getOrderStatListApi = (data) => {
  return request.post<any, any>(Api.getOrderStatList, data);
};

export const orderStatListExportApi = ({
  username,
  productname,
  channelname,
  begin_time,
  end_time,
}) => {
  downloadFile(
    `${import.meta.env.VITE_API_URL}${
      Api.orderStatListExport
    }?username=${username}&productname=${productname}&channelname=${channelname}&begin_time=${begin_time}&end_time=${end_time}`,
    "订单统计列表.xlsx"
  );
};
