# 人脸识别系统

基于PHP + MySQL + face-api.js构建的人脸识别与管理系统

## 功能特点

- ✅ 用户注册（采集人脸、姓名、年龄、电话）
- ✅ 实时人脸识别
- ✅ 自动匹配并显示用户资料
- ✅ 识别记录日志
- ✅ 现代化响应式UI设计

## 技术栈

- **前端：** HTML5, CSS3, JavaScript (ES6+)
- **后端：** PHP 7.4+
- **数据库：** MySQL 8.0+
- **人脸识别：** face-api.js (基于TensorFlow.js)

## 安装步骤

### 1. 环境要求

- XAMPP / WAMP / LAMP (Apache + PHP + MySQL)
- PHP 7.4 或更高版本
- MySQL 8.0 或更高版本
- 现代浏览器（Chrome、Edge、Firefox）

### 2. 数据库配置

1. 启动 XAMPP 中的 Apache 和 MySQL 服务
2. 打开 phpMyAdmin (`http://localhost/phpmyadmin`)
3. 导入数据库文件 `database.sql`

```sql
-- 或者手动执行以下SQL命令
CREATE DATABASE face_recognition;
USE face_recognition;
-- 然后复制 database.sql 中的内容执行
```

### 3. 配置数据库连接

编辑 `config/database.php` 文件，修改数据库连接信息：

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'face_recognition');
```

### 4. 下载face-api.js模型文件

由于face-api.js需要模型文件，系统会自动从CDN加载。如果需要离线使用，请执行以下步骤：

1. 创建 `models` 目录
2. 从 [face-api.js模型仓库](https://github.com/vladmandic/face-api/tree/master/model) 下载以下模型：
   - tiny_face_detector_model-weights_manifest.json
   - face_landmark_68_model-weights_manifest.json
   - face_recognition_model-weights_manifest.json
   - ssd_mobilenetv1_model-weights_manifest.json

3. 将所有模型文件放入 `models` 目录

### 5. 权限设置

确保 `uploads/photos/` 目录有写入权限：

```bash
chmod -R 777 uploads
```

（Windows系统通常不需要此步骤）

### 6. 启动系统

1. 将项目文件夹放入 `C:\xampp\htdocs\`
2. 访问 `http://localhost/scan%20face/index.html`
3. 开始使用系统

## 使用说明

### 用户注册流程

1. 打开 `register.html` 注册页面
2. 点击"启动摄像头"按钮
3. 等待系统加载人脸识别模型
4. 调整位置，使人脸清晰可见
5. 点击"拍照注册"按钮采集人脸
6. 填写姓名、年龄、电话号码
7. 点击"提交注册"完成注册

### 人脸识别流程

1. 打开 `recognize.html` 识别页面
2. 点击"启动摄像头"按钮
3. 系统自动加载所有注册用户数据
4. 点击"开始识别"按钮
5. 将脸部对准摄像头
6. 系统自动识别并显示用户资料

## 项目结构

```
scan face/
├── index.html              # 首页
├── register.html           # 用户注册页面
├── recognize.html          # 人脸识别页面
├── database.sql           # 数据库结构文件
├── README.md              # 项目说明文档
├── config/
│   └── database.php       # 数据库配置
├── api/
│   ├── register.php       # 注册接口
│   ├── recognize.php      # 识别接口
│   └── log_recognition.php # 识别日志接口
├── js/
│   └── face-detection.js  # 人脸检测核心功能
├── css/
│   └── style.css          # 样式文件
├── uploads/
│   └── photos/            # 用户照片存储目录
└── models/                # face-api.js模型文件（可选）
```

## 数据库表结构

### users 表
- `id` - 用户ID
- `name` - 姓名
- `age` - 年龄
- `phone` - 电话号码
- `photo_path` - 照片路径
- `face_descriptor` - 人脸特征描述符
- `created_at` - 创建时间
- `updated_at` - 更新时间

### recognition_logs 表
- `id` - 记录ID
- `user_id` - 用户ID
- `recognition_time` - 识别时间
- `confidence` - 识别置信度

## 安全特性

- ✅ SQL注入防护（使用PDO预处理语句）
- ✅ 文件上传验证（只允许JPG/PNG格式）
- ✅ 输入数据验证和清理
- ✅ CORS跨域安全配置
- ✅ 唯一电话号码验证

## 浏览器兼容性

- ✅ Chrome 60+
- ✅ Edge 79+
- ✅ Firefox 55+
- ✅ Safari 11+
- ❌ Internet Explorer（不支持）

## 常见问题

### 1. 摄像头无法启动
- 检查浏览器权限设置
- 确保使用 HTTPS 或 localhost
- 检查摄像头是否被其他程序占用

### 2. 人脸识别不准确
- 确保光线充足
- 保持人脸正对摄像头
- 避免遮挡物（眼镜、口罩等）
- 距离摄像头30-60厘米

### 3. 模型加载失败
- 检查网络连接
- 确保能访问CDN
- 或下载模型文件到本地

### 4. 照片上传失败
- 检查 `uploads/photos/` 目录权限
- 确保目录存在
- 检查磁盘空间

## 开发团队

本系统由AI助手基于用户需求开发完成

## 许可证

MIT License

## 更新日志

### v1.0.0 (2025-10-14)
- ✅ 完成用户注册功能
- ✅ 完成人脸识别功能
- ✅ 实现资料自动显示
- ✅ 添加识别日志记录
- ✅ 完善UI界面设计

## 技术支持

如有问题，请检查：
1. PHP错误日志
2. 浏览器控制台
3. MySQL错误日志
4. Apache错误日志

