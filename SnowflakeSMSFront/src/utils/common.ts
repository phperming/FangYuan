import { isNumber, isString } from "lodash";
export function validateAndFormatNumber(value, options = {} as any) {
    const {
        allowNegative = false,
        allowFloat = false,
        decimalPlaces = 2,
        min = -Infinity,
        max = Infinity
    } = options;

    // 如果值为空，直接返回
    if (value === null || value === undefined || value === '') {
        return '';
    }

    // 移除所有非数字、非小数点、非负号的字符
    let cleanedValue = value.toString().replace(/[^\d.-]/g, '');

    // 处理负号
    if (!allowNegative) {
        cleanedValue = cleanedValue.replace('-', '');
    } else {
        // 负号只能出现在最前面
        cleanedValue = cleanedValue.replace(/-/g, (match, offset) => offset === 0 ? '-' : '');
    }

    // 处理小数点
    if (!allowFloat) {
        cleanedValue = cleanedValue.replace(/\./g, '');
    } else {
        // 只能有一个小数点
        cleanedValue = cleanedValue.replace(/\.+/g, '.');
        // 小数点不能在开头或结尾
        cleanedValue = cleanedValue.replace(/^\.+|\.+$/g, '');
    }

    // 处理首位为 0 的情况
    if (cleanedValue.startsWith('0') && cleanedValue.length > 1 && cleanedValue[1] !== '.' && cleanedValue[1] !== '-') {
        cleanedValue = cleanedValue.substring(1);
    }

    // 限制小数位数
    if (allowFloat) {
        const decimalIndex = cleanedValue.indexOf('.');
        if (decimalIndex !== -1) {
            const decimalPart = cleanedValue.substring(decimalIndex + 1);
            if (decimalPart.length > decimalPlaces) {
                cleanedValue = cleanedValue.substring(0, decimalIndex + 1 + decimalPlaces);
            }
        }
    }

    // 转换为数值类型进行范围限制
    let numericValue;
    if (cleanedValue === '') {
        numericValue = '';
    } else {
        numericValue = allowFloat ? parseFloat(cleanedValue) : parseInt(cleanedValue, 10);
    }

    // 应用最小值和最大值限制
    if (numericValue !== '') {
        if (numericValue < min) {
            numericValue = min;
        } else if (numericValue > max) {
            numericValue = max;
        }

        // 将数值转换回字符串，保持格式一致性
        if (allowFloat && numericValue !== '') {
            cleanedValue = numericValue.toFixed(decimalPlaces);
        } else {
            cleanedValue = numericValue.toString();
        }
    }

    return cleanedValue;
}
// 键盘按下事件处理函数，阻止非数字输入并限制输入范围
export function numberOnly(form, key, params?: {
    [key: string]: any,
    min?: number,
    max?: number
}) {
    // 获取当前输入框的值，并清理所有非数字字符
    let cleanedValue = form[key];
    cleanedValue = isString(cleanedValue) ? cleanedValue : cleanedValue.toString();
    cleanedValue = cleanedValue.replace(/[^0-9-]/g, '');
    // 如果允许小数，并且值中包含小数点，则需要进一步处理
    // 检查是否超出最大值或最小值
    if (isNumber(params?.max) || isNumber(params?.min)) {
        // console.log(1)
        if (cleanedValue > params?.max) {
            // 如果超过最大值，则设置为最大值
            cleanedValue = params.max;
        }
        if (!cleanedValue || cleanedValue < params?.min) {
            // 如果低于最小值，则设置为最小值
            cleanedValue = params.min;
        }
    }
    if (!cleanedValue && !['0', 0].includes(cleanedValue)) {
        form[key] = "";
    } else {
        form[key] = cleanedValue.replace(/^0+(?!$)/, '') || ""
    }
}
// 去除文件后缀名
export function removeExtension(fileName) {
    // 使用lastIndexOf方法找到最后一个点的位置
    var lastIndex = fileName.lastIndexOf('.');

    // 如果找到了点，并且不是在字符串的开头
    if (lastIndex > 0) {
        // 使用substring方法去掉最后一个点及其后面的所有字符
        return fileName.substring(0, lastIndex);
    } else {
        // 如果没有找到点，或者点在字符串的开头，返回原始文件名
        return fileName;
    }
}
export function checkAndAppendSuffix(str, fileSuffix) {
    // 检查字符串是否以点结尾
    if (str.endsWith('.')) {
        // 获取点后面的字段
        const suffix = str.substring(str.lastIndexOf('.') + 1);
        // 检查该字段是否为 'xxx'
        if (suffix !== fileSuffix) {
            // 如果不是 'xxx'，则添加 '.xxx' 后缀
            str = str + fileSuffix;
        }
    } else {
        // 如果字符串不以点结尾，直接添加 '.xxx'
        str = str + fileSuffix;
    }
    return str;
}