# BoxPHP Writer

基于BoxPHP框架的微写作与社交媒体平台

## 快速开始

### 安装

```bash
# 从Git克隆
c git clone https://github.com/boxphp/boxphp-writer.git

# 或通过Composer创建项目
c composer create-project boxphp/boxphp-writer myapp

# 进入项目目录
cd myapp

# 安装依赖
composer install

# 初始化配置
c php box setup

# 启动服务器
c ./box serve
```

### 基本使用

```php
<?php
require 'vendor/autoload.php';

use BoxPHP\Writer\Writer; // 核心Writer类

// 初始化Writer
$writer = new Writer();

// 发布状态
$writer->post('/posts', function ($request) {
    $content = $request->input('content');
    $userId = $request->input('user_id');

    // 创建帖子
    $postId = $writer->posts()->create([
        'user_id' => $userId,
        'content' => $content,
        'type' => 'text'
    ]);

    return $writer->response()->json(['id' => $postId], 201);
});

// 获取动态
$writer->get('/timeline/{userId}', function ($request) {
    $userId = $request->param('userId');
    $page = $request->input('page', 1);

    $timeline = $writer->posts()->getTimeline($userId, $page);
    return $writer->response()->json($timeline);
});
```

## 功能概述

### 核心功能

1. **📝 内容发布**
   - 文字状态（支持Markdown格式）
   - 图片上传与管理
   - 视频嵌入支持
   - 富文本编辑器

2. **👥 社交互动**
   - 关注/粉丝系统
   - 实时动态推送
   - 评论与回复
   - 点赞与收藏

3. **📊 多媒体支持**
   - 图片上传与水印
   - 视频封面提取
   - 自动链接预览
   - 内容安全审查

4. **🛡️ 安全与隐私**
   - 内容审核系统
   - 隐私设置
   - 防垃圾推送
   - 安全会话

## 项目结构

```
boxphp-writer/
├── src/
│   ├── BoxPHP/
│   │   └── Writer/           # 核心代码
│   │       ├── Models/        # 数据模型
│   │       ├── Repositories/   # 数据库仓库
│   │       ├── Controllers/    # HTTP控制器
│   │       ├── Services/       # 业务服务
│   │       ├── Events/         # 事件系统
│   │       └── Middleware/     # 中间件
│   ├── routes/                # 路由定义
│   ├── config/                # 配置文件
│   └── database/              # 数据库迁移
├── storage/                  # 静态文件
│   ├── uploads/              # 用户上传
│   ├── avatars/              # 用户头像
│   └── cache/                # 缓存文件
├── tests/                    # 测试文件
├── docs/                     # 文档
├── examples/                 # 示例代码
└── tmp/                      # 临时文件
```

## 技术架构

### 系统优势

- **🚀 高性能表现**
  - Workerman驱动，低延迟
  - 事件驱动架构
  - Redis缓存加速
  - 连接池管理

- **🔧 完善生态**
  - BoxPHP 7大核心包
  - 用户中心认证体系
  - 图像处理支持
  - 消息队列系统

- **🛡️ 多租户架构**
  - 数据隔离安全
  - 独立配置
  - 按需扩展
  - 管理便捷

- **📱 移动端优化**
  - 响应式设计
  - 移动App API
  - 离线支持
  - PWA应用

## 版本计划

| 版本 | 状态 | 主要功能 |
|------|------|----------|
| v1.0.0 | ✅ 已完成 | 基础微博功能 |v1.1.0 | ⏳ 开发中 | 视频支持、私信系统 |
| v2.0.0 | 📋 计划中 | 直播、商业化、AI助手 |

### 开发路线图

- **阶段1 (v1.0.0)**: ✅ 完成
  - 核心微博功能
  - 状态发布与图片分享
  - 基本社交互动

- **阶段2 (v1.1.0)**: ⏳ 开发中
  - 视频支持
  - 私信系统
  - 互动功能增强

- **阶段3 (v2.0.0)**: 📋 计划中
  - 直播功能
  - 商业化支持
  - AI助手集成

## 许可

此项目采用Apache 2.0许可。见LICENSE文件了解详情。

## 版权

Copyright 2026 BoxPHP By tvjojo, asterhuang, 黄波涛; 5viv.com

## 联系方式

- 网站: https://boxphp.com
- GitHub: https://github.com/boxphp/boxphp-writer
- 文档: https://docs.boxphp.com
- Discord: https://discord.gg/boxphp

## 后续计划

1. **正式发布**: 计划在2026年6月发布1.0.0版本
2. **社区建设**: 建立BoxPHP写作社区
3. **商业化**: 提供托管服务方案
4. **扩展生态**: 开发插件系统
5. **国际化**: 支持多种语言版本
