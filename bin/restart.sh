#!/bin/bash
# Hyperf 重启脚本

BASE_PATH=$(cd $(dirname $0)/.. && pwd)

echo "[Hyperf] 重启服务..."

# 先停止
$BASE_PATH/bin/stop.sh

# 等待端口释放
sleep 1

# 再启动
$BASE_PATH/bin/start.sh
