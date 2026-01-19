#!/bin/bash
# Hyperf 启动脚本 - 自动处理端口占用

BASE_PATH=$(cd $(dirname $0)/.. && pwd)
PID_FILE="$BASE_PATH/runtime/hyperf.pid"
PORT=9501

# 颜色输出
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m'

echo -e "${GREEN}[Hyperf]${NC} 启动服务..."

# 1. 先尝试通过 PID 文件停止旧进程
if [ -f "$PID_FILE" ]; then
    OLD_PID=$(cat "$PID_FILE")
    if [ -n "$OLD_PID" ] && kill -0 "$OLD_PID" 2>/dev/null; then
        echo -e "${YELLOW}[Hyperf]${NC} 发现旧进程 (PID: $OLD_PID)，正在停止..."
        kill "$OLD_PID" 2>/dev/null
        sleep 1
        # 如果还没停止，强制杀掉
        if kill -0 "$OLD_PID" 2>/dev/null; then
            kill -9 "$OLD_PID" 2>/dev/null
        fi
    fi
    rm -f "$PID_FILE"
fi

# 2. 检查端口占用并杀掉占用进程
check_and_kill_port() {
    local port=$1
    local pids=$(lsof -t -i:$port 2>/dev/null)

    if [ -n "$pids" ]; then
        echo -e "${YELLOW}[Hyperf]${NC} 端口 $port 被占用，正在释放..."
        for pid in $pids; do
            echo -e "${YELLOW}[Hyperf]${NC} 杀掉进程 PID: $pid"
            kill -9 $pid 2>/dev/null
        done
        sleep 1
    fi
}

check_and_kill_port $PORT

# 3. 再次确认端口已释放
if lsof -i:$PORT >/dev/null 2>&1; then
    echo -e "${RED}[Hyperf]${NC} 错误: 端口 $PORT 仍被占用，无法启动"
    exit 1
fi

# 4. 启动 Hyperf
echo -e "${GREEN}[Hyperf]${NC} 端口 $PORT 可用，正在启动..."
cd "$BASE_PATH"
php bin/hyperf.php start
