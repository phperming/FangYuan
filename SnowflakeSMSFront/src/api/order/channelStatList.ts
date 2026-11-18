import request from "@/utils/request";
import { downloadFile } from "@/utils/download";

const enum Api {
  getChannelStatList = "/api/order/channelStatList",
  channelStatListExport = "/api/order/channelStatListExport",
  getUsedProductList = "/api/order/getUsedProductList",
}

export const getChannelStatListApi = (data) => {
  return request.post<any, any>(Api.getChannelStatList, data);
};

export const channelStatListExportApi = ({
  product_id,
  channelname,
  begin_time,
  end_time,
}) => {
  downloadFile(
    `${import.meta.env.VITE_API_URL}${Api.channelStatListExport
    }?product_id=${product_id}&channelname=${channelname}&begin_time=${begin_time}&end_time=${end_time}`,
    "渠道统计列表.xlsx"
  );
};

export const getUsedProductListApi = () => {
  return request.post<any, any>(Api.getUsedProductList);
};
// Order - 订单管理-渠道放量统计-请求响应数分析图表
export const orderStatRequestNumChartApi = (data) => {
  return request.post<any, any>("/api/order/orderStatRequestNumChart", data);
};
// Order - 订单管理-渠道放量统计-生成订单数分析图表
export const orderStatHourChartApi = (data) => {
  return request.post<any, any>("/api/order/orderStatHourChart", data);
};
// Order - 订单管理-渠道放量统计-渠道来源统计列表
export const orderStatSourceTypeApi = (data) => {
  return request.post<any, any>("/api/order/orderStatSourceType", data);
};
// Order - 订单管理-渠道放量统计-渠道来源统计列表-导出
export const orderStatSourceTypeExportApi = ({
  source_type,
  product_id,
  channel_id,
  begin_time,
  end_time,
}) => {
  return downloadFile(
    `${import.meta.env.VITE_API_URL}${Api.channelStatListExport
    }?source_type=${source_type}&product_id=${product_id}&
    channel_id=${channel_id}&begin_time=${begin_time||0}&end_time=${end_time||0}`,
    "渠道放量统计.xlsx"
  );
};