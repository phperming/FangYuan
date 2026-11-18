import request from "@/utils/request";
import { downloadFile } from "@/utils/download";

const enum Api {
  getProductList = "/api/recharge/productList",
  productListExport = "/api/recharge/productListExport",
}

export const getProductListApi = (data) => {
  return request.post<any, any>(Api.getProductList, data);
};

export const productListExportApi = ({
  username,
  channelname,
  productname,
  begin_time,
  end_time,
}) => {
  downloadFile(
    `${import.meta.env.VITE_API_URL}${
      Api.productListExport
    }?username=${username}&channelname=${channelname}&productname=${productname}&begin_time=${begin_time}&end_time=${end_time}`,
    "项目消费列表.xlsx"
  );
};
