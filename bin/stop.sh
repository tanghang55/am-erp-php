#!/bin/bash
# Hyperf 停止脚本

BASE_PATH=$(cd $(dirname $0)/.. && pwd)
PID_FILE="$BASE_PATH/runtime/hyperf.pid"
PORT=9501

RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m'

echo -e "${GREEN}[Hyperf]${NC} 停止服务..."

# 1. 通过 PID 文件停止
if [ -f "$PID_FILE" ]; then
    PID=$(cat "$PID_FILE")
    if [ -n "$PID" ] && kill -0 "$PID" 2>/dev/null; then
        echo -e "${YELLOW}[Hyperf]${NC} 停止进程 PID: $PID"
        kill "$PID" 2>/dev/null
        sleep 1
        if kill -0 "$PID" 2>/dev/null; then
            kill -9 "$PID" 2>/dev/null
        fi
    fi
    rm -f "$PID_FILE"
fi

# 2. 确保端口上的进程都被杀掉
pids=$(lsof -t -i:$PORT 2>/dev/null)
if [ -n "$pids" ]; then
    for pid in $pids; do
        echo -e "${YELLOW}[Hyperf]${NC} 杀掉端口占用进程 PID: $pid"
        kill -9 $pid 2>/dev/null
    done
fi

echo -e "${GREEN}[Hyperf]${NC} 服务已停止"
