import request from "@/utils/request";
import { downloadFile } from "@/utils/download";

const enum Api {
  getChannelStatList = "/api/order/productCountryStatList",
  channelStatListExport = "/api/order/productCountryStatListExport",
  getUsedProductList = "/api/order/getUsedProductList",
}

export const getChannelStatListApi = (data) => {
  return request.post<any, any>(Api.getChannelStatList, data);
};

export const channelStatListExportApi = ({
  product_id,
  country_code,
  begin_time,
  end_time,
  type
}) => {
  downloadFile(
    `${import.meta.env.VITE_API_URL}${
      Api.channelStatListExport
    }?product_id=${product_id}&country_code=${country_code}&begin_time=${begin_time}&end_time=${end_time}&type=${type}`,
    "渠道统计列表.csv"
  );
};

export const getUsedProductListApi = () => {
  return request.post<any, any>(Api.getUsedProductList);
};
