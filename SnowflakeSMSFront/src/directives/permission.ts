import type { App } from "vue";
import { useUserInfoStore } from "@/stores/userInfo";

const hasPermission = (route, id) => {
  for (const item of route) {
    if (item.id === id) {
      return true; // 如果当前对象的id等于7，则返回true
    } else if (item.children && item.children.length > 0) {
      if (hasPermission(item.children, id)) {
        return true; // 递归遍历当前对象的children数组，如果找到id为7的对象，则返回true
      }
    }
  }
  return false; // 遍历完所有对象之后，如果还没有找到id为7的对象，则返回false
};

const registerPermissionDirective = (app: App) => {
  // app.directive("permission", {
  //   // 在绑定元素的 attribute 前
  //   // 或事件监听器应用前调用
  //   created(el, binding, vnode, prevVnode) {
  //     // 下面会介绍各个参数的细节
  //   },
  //   // 在元素被插入到 DOM 前调用
  //   beforeMount(el, binding, vnode, prevVnode) {},
  //   // 在绑定元素的父组件
  //   // 及他自己的所有子节点都挂载完成后调用
  //   mounted(el, binding, vnode, prevVnode) {},
  //   // 绑定元素的父组件更新前调用
  //   beforeUpdate(el, binding, vnode, prevVnode) {},
  //   // 在绑定元素的父组件
  //   // 及他自己的所有子节点都更新后调用
  //   updated(el, binding, vnode, prevVnode) {},
  //   // 绑定元素的父组件卸载前调用
  //   beforeUnmount(el, binding, vnode, prevVnode) {},
  //   // 绑定元素的父组件卸载后调用
  //   unmounted(el, binding, vnode, prevVnode) {},
  // });

  app.directive("permission", (el, binding) => {
    // 这会在 `mounted` 和 `updated` 时都调用
    // el就是绑定指令的DOM元素
    // binding代表指令信息对象（包含指令名称，指令值）
    // console.log(el, binding);
    const userInfoStore = useUserInfoStore();
    if (!hasPermission(userInfoStore.routes, binding.value)) {
      el.remove();
    }
  });
};

export default registerPermissionDirective;
