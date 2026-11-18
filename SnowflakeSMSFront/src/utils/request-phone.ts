import axios from "axios";

// 配置新建一个 axios 实例
const service = axios.create({
  baseURL: import.meta.env.VITE_API_URL,
  timeout: 50000,
});

export const phone = axios.create({
  baseURL: import.meta.env.VITE_API_URL,
  timeout: 50000,
  headers: {'Content-Type': 'application/x-www-form-urlencoded'},
});
// phone.defaults.headers.post['Content-Type'] = 'application/x-www-form-urlencoded';


export default service;
