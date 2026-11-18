// 配置主题
export const setThemeColor = ({ primary, success, warning, danger }) => {
    // primary 主题色
    document.documentElement.style.setProperty('--el-color-primary', primary);
    Object.entries(generateLightColors('primary', primary)).forEach(([key, value]: any) => {
        document.documentElement.style.setProperty(key, value);
    })
    Object.entries(generateDarkColors('primary', primary)).forEach(([key, value]: any) => {
        document.documentElement.style.setProperty(key, value);
    })
    // success 成功色
    document.documentElement.style.setProperty('--el-color-success', success);
    Object.entries(generateLightColors('success', success)).forEach(([key, value]: any) => {
        document.documentElement.style.setProperty(key, value);
    })
    Object.entries(generateDarkColors('success', success)).forEach(([key, value]: any) => {
        document.documentElement.style.setProperty(key, value);
    })
    // warning 警告色
    document.documentElement.style.setProperty('--el-color-warning', warning);
    Object.entries(generateLightColors('warning', warning)).forEach(([key, value]: any) => {
        document.documentElement.style.setProperty(key, value);
    })
    Object.entries(generateDarkColors('warning', warning)).forEach(([key, value]: any) => {
        document.documentElement.style.setProperty(key, value);
    })
    // danger 错误色
    document.documentElement.style.setProperty('--el-color-danger', danger);
    Object.entries(generateLightColors('danger', danger)).forEach(([key, value]: any) => {
        document.documentElement.style.setProperty(key, value);
    })
    Object.entries(generateDarkColors('danger', danger)).forEach(([key, value]: any) => {
        document.documentElement.style.setProperty(key, value);
    })
    // 侧边栏色
    document.documentElement.style.setProperty('--el-menu-color', "#222222");
};

// 将十六进制颜色转换为 RGB 格式
function hexToRGB(hex) {
    const r = parseInt(hex.slice(1, 3), 16);
    const g = parseInt(hex.slice(3, 5), 16);
    const b = parseInt(hex.slice(5, 7), 16);
    return { r, g, b };
}

// 将 RGB 格式转换为十六进制颜色
function rgbToHex(r, g, b) {
    return `#${r.toString(16).padStart(2, '0')}${g.toString(16).padStart(2, '0')}${b.toString(16).padStart(2, '0')}`;
}

// 混合两种颜色
function mixColors(color1, color2, weight) {
    const rgb1 = hexToRGB(color1);
    const rgb2 = hexToRGB(color2);
    const r = Math.round(rgb1.r * (1 - weight) + rgb2.r * weight);
    const g = Math.round(rgb1.g * (1 - weight) + rgb2.g * weight);
    const b = Math.round(rgb1.b * (1 - weight) + rgb2.b * weight);
    return rgbToHex(r, g, b);
}

// 生成浅色版本的颜色变量
function generateLightColors(type, color) {
    const white = '#ffffff';
    const lightColors = {};
    for (let i = 1; i <= 9; i++) {
        const weight = i / 10;
        lightColors[`--el-color-${type}-light-${i}`] = mixColors(color, white, weight);
    }
    return lightColors;
}
// 生成深色版本的颜色变量
function generateDarkColors(type, color) {
    const black = '#000000';
    const darkColors = {};
    for (let i = 1; i <= 9; i++) {
        const weight = i / 10;
        darkColors[`--el-color-${type}-dark-${i}`] = mixColors(color, black, weight);
    }
    return darkColors;
}