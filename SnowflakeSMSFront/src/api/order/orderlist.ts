import request from "@/utils/request";

const enum Api {
  getOrderList = "/api/order/orderList",
}

export const getOrderListApi = (data) => {
  return request.post<any, any>(Api.getOrderList, data);
};
