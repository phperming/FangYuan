import { getSign } from "@/utils/sign-utils";
import { useUserInfoStore } from "@/stores/userInfo";

const userInfoStore = useUserInfoStore();
export const downloadFile = (path, name) => {
  return new Promise((resolve, reject) => {
    const xhr = new XMLHttpRequest();
    xhr.open("get", path);
    xhr.responseType = "blob";
    xhr.setRequestHeader("token", userInfoStore.token);
    xhr.setRequestHeader("sign", getSign());
    xhr.setRequestHeader("appKey", import.meta.env.VITE_APP_KEY);
    xhr.setRequestHeader("t", sessionStorage.getItem("Stamp"));
    xhr.send();
    xhr.onload = function () {
      if (this.status === 200 || this.status === 304) {
        if (this.response.is_not_phone_file === 0) return 0;
        const fileReader = new FileReader();
        fileReader.readAsDataURL(this.response);
        fileReader.onload = function () {
          resolve(true);
          const a: any = document.createElement("a");
          a.style.display = "none";
          a.href = this.result;
          a.download = name;
          document.body.appendChild(a);
          a.click();
          document.body.removeChild(a);
        };
      }
    };
  })
};