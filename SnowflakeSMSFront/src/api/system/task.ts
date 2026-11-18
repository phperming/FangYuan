import request from "@/utils/request";

const enum Api {
  getTaskList = "/api/task/list",
  updateTask = "/api/task/update",
  triggerTask = "/api/task/trigger",
  getTaskLogs = "/api/task/logs",
}

export const getTaskListApi = (data) => {
  return request.post<any, any>(Api.getTaskList, data);
};

export const updateTaskApi = (data) => {
  return request.post<any, any>(Api.updateTask, data);
};

export const triggerTaskApi = (data) => {
  return request.post<any, any>(Api.triggerTask, data);
};

export const getTaskLogsApi = (data) => {
  return request.post<any, any>(Api.getTaskLogs, data);
};
