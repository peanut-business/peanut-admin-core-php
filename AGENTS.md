# peanut-admin-core-php

**层级定位（PHP Core 技术内核层）**：本仓仅提供 PHP 技术内核、Scope、模块机制与 ThinkPHP 接入原语；完整共用业务（身份、文件、文档、业务状态等）归 `peanut-module-code`，宿主外壳归 `peanut-admin-code`，行业业务归各自业务应用。禁止反向依赖 Code；仅本仓真实变化时发版。

## 维护与交付边界

- 维护者任务按需直接查阅私有 `peanut-admin-project/AGENTS.md` 及 `project-rules/README.md` 对应规则文档；变更只验证受影响的 Core 行为测试。
- 日常单任务串行直接在主目录 `dev` 完成，多端或同仓多任务并行写代码默认使用独立 worktree 隔离；正常提交并推送 `dev`，不向公开仓写入私有规则、凭据或客户数据。`main`、公开发行、部署与许可证变更须相应授权。
- 实例管理员凭据归已安装应用自身所有；PHP Core 仅提供技术原语，不读取、生成或存储实例凭据文件。
