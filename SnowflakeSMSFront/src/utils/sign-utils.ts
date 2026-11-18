import md5 from "js-md5";

export function getSign() {
  const appKey = import.meta.env.VITE_APP_KEY;;
  const security = import.meta.env.VITE_SECURITY;
  const stamp = parseInt((new Date().getTime() / 1000) as any);
  const signStr = "appKey=" + appKey + "t=" + stamp + security;
  sessionStorage.setItem("Stamp", stamp.toString());
  return md5(signStr).toLowerCase();
}
