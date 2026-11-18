// global.d.ts
type TableInstance = import('element-plus').TableInstance;
// 自定义封装table中table的函数方法类型
declare interface tableType {
    element: TableInstance;
    getList: () => void;
    getResponse: () => any;
}
// 用于自定义tag标签对应值处理
declare interface Options {
    label: string;
    value: number | string;
    type: TagProps['type'];
}