# 人脸识别系统安装指南

## 快速开始（5分钟部署）

### 步骤1：安装XAMPP

1. 下载XAMPP：https://www.apachefriends.org/
2. 安装到默认位置：`C:\xampp\`
3. 启动XAMPP控制面板

### 步骤2：启动服务

1. 在XAMPP控制面板中，点击 **Apache** 的 `Start` 按钮
2. 点击 **MySQL** 的 `Start` 按钮
3. 等待两个服务都显示为绿色运行状态

### 步骤3：导入数据库

1. 点击MySQL旁边的 `Admin` 按钮，打开phpMyAdmin
2. 点击左侧的 `New` 创建新数据库
3. 数据库名称输入：`face_recognition`
4. 字符集选择：`utf8mb4_unicode_ci`
5. 点击 `Create` 创建数据库
6. 选择刚创建的数据库
7. 点击顶部的 `Import` 标签
8. 点击 `Choose File`，选择项目中的 `database.sql` 文件
9. 点击 `Go` 导入

### 步骤4：配置项目

1. 确认项目文件夹在：`C:\xampp\htdocs\scan face\`
2. 检查 `config/database.php` 中的数据库配置：
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', '');  // XAMPP默认没有密码
   define('DB_NAME', 'face_recognition');
   ```

### 步骤5：测试系统

1. 打开浏览器（推荐Chrome）
2. 访问：`http://localhost/scan%20face/index.html`
3. 如果看到首页，说明安装成功！

---

## 详细测试流程

### 测试1：用户注册

1. 点击首页的 **"用户注册"** 按钮
2. 点击 **"启动摄像头"**
3. 浏览器会弹出权限请求，点击 **"允许"**
4. 等待模型加载（首次需要下载，约10-30秒）
5. 调整位置，使人脸在画面中央
6. 点击 **"拍照注册"**
7. 填写信息：
   - 姓名：张三
   - 年龄：25
   - 电话：13800138000
8. 点击 **"提交注册"**
9. 看到"注册成功"提示

### 测试2：人脸识别

1. 从注册页面会自动跳转到识别页面，或手动点击 **"开始识别"**
2. 点击 **"启动摄像头"**
3. 系统显示：已加载 1 个用户数据
4. 点击 **"开始识别"**
5. 将刚才注册的人脸对准摄像头
6. 系统自动识别并显示：
   - 照片
   - 姓名：张三
   - 年龄：25岁
   - 电话：13800138000
   - 匹配度：90%以上

### 测试3：多用户注册

1. 返回注册页面
2. 用另一个人的脸或自己换个角度注册
3. 填写不同的信息（不同电话号码）
4. 再次进入识别页面测试

---

## 常见安装问题

### 问题1：Apache无法启动

**原因：** 端口80被占用

**解决方法：**
1. 关闭占用80端口的程序（如IIS、Skype）
2. 或修改Apache端口：
   - XAMPP控制面板 → Apache的 `Config` → `httpd.conf`
   - 找到 `Listen 80` 改为 `Listen 8080`
   - 重启Apache
   - 访问 `http://localhost:8080/scan%20face/`

### 问题2：MySQL无法启动

**原因：** 端口3306被占用

**解决方法：**
1. 检查是否安装了其他MySQL服务
2. 停止其他MySQL服务
3. 重启XAMPP的MySQL

### 问题3：摄像头无法启动

**原因：** 浏览器权限未授予

**解决方法：**
1. Chrome：地址栏左侧 → 点击锁图标 → 摄像头设置为"允许"
2. 刷新页面
3. 如果使用localhost无法访问摄像头，尝试使用127.0.0.1

### 问题4：人脸检测不到

**原因：** 模型加载失败或人脸不清晰

**解决方法：**
1. 检查浏览器控制台（F12）是否有错误
2. 确保网络正常（需要下载模型文件）
3. 改善光线条件
4. 确保人脸正对摄像头
5. 距离摄像头30-60厘米

### 问题5：照片上传失败

**原因：** 目录权限不足

**解决方法：**
1. Windows：右键 `uploads` 文件夹 → 属性 → 安全 → 编辑 → 添加Everyone完全控制
2. Linux：`chmod -R 777 uploads`

### 问题6：数据库连接失败

**原因：** 数据库配置不正确

**解决方法：**
1. 确认MySQL已启动
2. 检查 `config/database.php` 配置
3. 在phpMyAdmin中验证数据库是否存在
4. 检查用户名密码是否正确

### 问题7：识别不准确

**原因：** 环境因素或数据质量

**解决方法：**
1. 确保注册时人脸清晰
2. 注册和识别时光线一致
3. 避免戴口罩、墨镜等遮挡物
4. 正面对准摄像头
5. 保持表情自然

---

## 性能优化建议

### 1. 本地部署模型文件

**优点：** 加载更快，不依赖外网

**步骤：**
1. 创建 `models` 目录
2. 下载模型文件：https://github.com/vladmandic/face-api/tree/master/model
3. 修改 `js/face-detection.js` 中的 `MODEL_URL` 为 `'./models'`

### 2. 调整识别频率

**在 `recognize.html` 中修改：**
```javascript
// 将 500ms 改为 1000ms（降低CPU占用）
}, 500);  // 改为 }, 1000);
```

### 3. 图片压缩

**在 `api/register.php` 中添加：**
```php
// 使用GD库压缩图片
$image = imagecreatefromjpeg($filepath);
imagejpeg($image, $filepath, 85); // 85%质量
imagedestroy($image);
```

---

## 安全加固

### 1. 修改数据库密码

```sql
-- 在phpMyAdmin的SQL标签中执行
ALTER USER 'root'@'localhost' IDENTIFIED BY '你的密码';
```

然后修改 `config/database.php` 中的密码。

### 2. 启用HTTPS

1. 生成SSL证书
2. 配置Apache的SSL
3. 取消 `.htaccess` 中HTTPS重定向的注释

### 3. 限制上传大小

在 `php.ini` 中设置：
```ini
upload_max_filesize = 5M
post_max_size = 5M
```

---

## 系统要求

### 最低配置
- CPU：双核处理器
- 内存：4GB RAM
- 硬盘：500MB 可用空间
- 摄像头：VGA（640×480）

### 推荐配置
- CPU：四核处理器
- 内存：8GB RAM
- 硬盘：2GB 可用空间
- 摄像头：HD（1280×720）或更高

---

## 技术支持

如遇到其他问题，请检查：

1. **PHP错误日志：** `C:\xampp\php\logs\php_error_log`
2. **Apache错误日志：** `C:\xampp\apache\logs\error.log`
3. **浏览器控制台：** 按F12查看JavaScript错误
4. **MySQL日志：** phpMyAdmin → 状态 → 查看日志

---

## 下一步

系统安装完成后，您可以：

1. ✅ 注册多个测试用户
2. ✅ 测试识别准确性
3. ✅ 自定义UI样式（修改 `css/style.css`）
4. ✅ 添加更多功能（考勤记录、访客登记等）
5. ✅ 部署到生产环境

祝您使用愉快！ 🎉

